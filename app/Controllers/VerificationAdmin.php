<?php

namespace App\Controllers;

use App\Models\UserModel;
use Throwable;

class VerificationAdmin extends BaseController
{
    public function superadmin(): string
    {
        $db = \Config\Database::connect();
        $verifications = $db->table('owner_verifications')
            ->select('owner_verifications.*, users.username AS owner_name, users.email AS owner_email, associations.name AS association_name')
            ->join('users', 'users.id = owner_verifications.owner_id')
            ->join('associations', 'associations.id = owner_verifications.association_id', 'left')
            ->whereIn('owner_verifications.status', ['pending', 'needs_info'])
            ->orderBy('owner_verifications.submitted_at', 'ASC')
            ->get()->getResultArray();
        $approvedHistory = $this->approvedHistory(null);

        return view('verification_admin', [
            'verifications' => $verifications,
            'documentsByVerification' => $this->documentsByVerification($verifications),
            'approvedVerifications' => $approvedHistory['rows'],
            'approvedDocumentsByVerification' => $this->documentsByVerification($approvedHistory['rows']),
            'approvedTotal' => $approvedHistory['total'],
            'approvedPage' => $approvedHistory['page'],
            'approvedPageCount' => $approvedHistory['pageCount'],
            'associations' => $db->table('associations')->orderBy('name')->get()->getResultArray(),
            'verifiers' => $db->table('association_admins')->select('users.id, users.username, users.email, associations.name AS association_name')->join('users', 'users.id = association_admins.user_id')->join('associations', 'associations.id = association_admins.association_id')->orderBy('associations.name')->get()->getResultArray(),
            'isSuperadmin' => true,
        ]);
    }

    public function association(): string
    {
        $associationId = (int)session()->get('association_id');
        $db = \Config\Database::connect();
        $verifications = $db->table('owner_verifications')
            ->select('owner_verifications.*, users.username AS owner_name, users.email AS owner_email, associations.name AS association_name')
            ->join('users', 'users.id = owner_verifications.owner_id')
            ->join('associations', 'associations.id = owner_verifications.association_id')
            ->where('owner_verifications.association_id', $associationId)
            ->whereIn('owner_verifications.status', ['pending', 'needs_info'])
            ->orderBy('owner_verifications.submitted_at', 'ASC')
            ->get()->getResultArray();
        $approvedHistory = $this->approvedHistory($associationId);

        return view('verification_admin', [
            'verifications' => $verifications,
            'documentsByVerification' => $this->documentsByVerification($verifications),
            'approvedVerifications' => $approvedHistory['rows'],
            'approvedDocumentsByVerification' => $this->documentsByVerification($approvedHistory['rows']),
            'approvedTotal' => $approvedHistory['total'],
            'approvedPage' => $approvedHistory['page'],
            'approvedPageCount' => $approvedHistory['pageCount'],
            'associations' => [],
            'verifiers' => [],
            'isSuperadmin' => false,
        ]);
    }

    public function createAssociation(): \CodeIgniter\HTTP\RedirectResponse
    {
        $rules = [
            'association_name' => 'required|min_length[3]|max_length[150]',
            'admin_username' => 'required|min_length[3]|max_length[100]|is_unique[users.username]',
            'admin_email' => 'required|valid_email|max_length[150]|is_unique[users.email]',
            'admin_password' => 'required|min_length[12]|max_length[72]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', $this->validator->listErrors());
        }

        $db = \Config\Database::connect();
        $transactionOpen = false;
        try {
            if (! $db->transBegin()) {
                throw new \RuntimeException('Could not start association setup.');
            }
            $transactionOpen = true;
            $db->table('associations')->insert([
                'name' => trim((string)$this->request->getPost('association_name')),
                'created_by' => (int)session()->get('user_id'),
            ]);
            if ($db->affectedRows() !== 1) {
                throw new \RuntimeException('Could not create association.');
            }
            $associationId = (int)$db->insertID();
            $adminId = (new UserModel())->insert([
                'username' => trim((string)$this->request->getPost('admin_username')),
                'email' => strtolower(trim((string)$this->request->getPost('admin_email'))),
                'password' => password_hash((string)$this->request->getPost('admin_password'), PASSWORD_BCRYPT),
                'role' => 'association_admin',
                'must_change_password' => 1,
            ]);
            if ($adminId === false || ! $db->table('association_admins')->insert([
                'association_id' => $associationId,
                'user_id' => (int)$adminId,
            ])) {
                throw new \RuntimeException('Could not create association verifier account.');
            }
            $db->table('platform_audit_logs')->insert([
                'actor_id' => (int)session()->get('user_id'),
                'action' => 'association_verifier_created',
                'target_type' => 'association',
                'target_id' => $associationId,
                'details' => 'Created verifier user id ' . (int)$adminId,
            ]);
            if ($db->transStatus() === false || ! $db->transCommit()) {
                throw new \RuntimeException('Could not commit association setup.');
            }
            $transactionOpen = false;
        } catch (Throwable $exception) {
            if ($transactionOpen) {
                $db->transRollback();
            }
            log_message('error', 'Association setup failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->withInput()->with('error', 'Asosiasi atau akun verifikator gagal dibuat.');
        }

        return redirect()->to(base_url('/superadmin/dashboard'))->with('success', 'Asosiasi dan akun verifikator berhasil dibuat. Bagikan kredensial awal secara aman.');
    }

    public function revokeVerifier(int $userId): \CodeIgniter\HTTP\RedirectResponse
    {
        $db = \Config\Database::connect();
        $verifier = $db->table('association_admins')->where('user_id', $userId)->get()->getRowArray();
        if (! $verifier) {
            return redirect()->back()->with('error', 'Akun verifikator tidak ditemukan.');
        }

        if (! $db->transBegin()) {
            return redirect()->back()->with('error', 'Hak akses verifikator gagal dicabut.');
        }
        try {
            if (! $db->table('association_admins')->where('user_id', $userId)->delete()) {
                throw new \RuntimeException('Could not revoke association verifier.');
            }
            $db->table('platform_audit_logs')->insert([
                'actor_id' => (int)session()->get('user_id'),
                'action' => 'association_verifier_revoked',
                'target_type' => 'user',
                'target_id' => $userId,
                'details' => 'Association id ' . (int)$verifier['association_id'],
            ]);
            if (! $db->transCommit()) {
                throw new \RuntimeException('Could not commit verifier revocation.');
            }
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Verifier revocation failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->with('error', 'Hak akses verifikator gagal dicabut.');
        }

        return redirect()->back()->with('success', 'Hak akses verifikator berhasil dicabut.');
    }

    public function review(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $role = (string)session()->get('role');
        $action = $this->request->getPost('action');
        if (! in_array($action, ['approve', 'request_info', 'reject'], true)) {
            return redirect()->back()->with('error', 'Aksi pemeriksaan tidak valid.');
        }
        $note = trim((string)$this->request->getPost('note'));
        if (($action === 'reject' || $action === 'request_info') && mb_strlen($note) < 5) {
            return redirect()->back()->with('error', 'Tuliskan alasan atau dokumen yang masih diperlukan.');
        }

        $db = \Config\Database::connect();
        $rejectedFiles = [];
        if (! $db->transBegin()) {
            return redirect()->back()->with('error', 'Pemeriksaan gagal disimpan.');
        }
        try {
            $verification = $db->query('SELECT * FROM owner_verifications WHERE id = ? FOR UPDATE', [$id])->getRowArray();
            if (! $verification || ! in_array($verification['status'], ['pending', 'needs_info'], true)) {
                throw new \RuntimeException('VERIFICATION_UNAVAILABLE');
            }
            if ($role === 'association_admin' && (int)$verification['association_id'] !== (int)session()->get('association_id')) {
                throw new \RuntimeException('VERIFICATION_OUT_OF_SCOPE');
            }

            $status = match ($action) {
                'approve' => 'approved',
                'request_info' => 'needs_info',
                default => 'rejected',
            };
            if (! $db->table('owner_verifications')->where('id', $id)->update([
                'status' => $status,
                'reviewed_by' => (int)session()->get('user_id'),
                'reviewed_at' => date('Y-m-d H:i:s'),
                'decision_note' => $note === '' ? null : $note,
            ])) {
                throw new \RuntimeException('Could not save verification decision.');
            }
            if (! $db->table('verification_reviews')->insert([
                'verification_id' => $id,
                'reviewer_id' => (int)session()->get('user_id'),
                'action' => $action,
                'note' => $note === '' ? null : $note,
            ])) {
                throw new \RuntimeException('Could not save review audit log.');
            }
            if ($action === 'reject') {
                $rejectedFiles = array_column(
                    $db->table('verification_documents')->select('file_name')->where('verification_id', $id)->get()->getResultArray(),
                    'file_name',
                );
                if (! $db->table('verification_documents')->where('verification_id', $id)->delete()) {
                    throw new \RuntimeException('Could not remove rejected verification documents.');
                }
            }
            if ($db->transStatus() === false || ! $db->transCommit()) {
                throw new \RuntimeException('Could not commit verification decision.');
            }
        } catch (Throwable $exception) {
            $db->transRollback();
            if (in_array($exception->getMessage(), ['VERIFICATION_UNAVAILABLE', 'VERIFICATION_OUT_OF_SCOPE'], true)) {
                return redirect()->back()->with('error', 'Pengajuan tidak tersedia untuk akun atau status Anda.');
            }
            log_message('error', 'Owner verification review failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->with('error', 'Keputusan verifikasi gagal disimpan.');
        }

        if ($rejectedFiles !== []) {
            (new \App\Libraries\UploadFileManager())->deleteMany(WRITEPATH . 'uploads/owner-verification/', $rejectedFiles);
        }

        return redirect()->back()->with('success', 'Keputusan verifikasi berhasil dicatat.');
    }

    private function documentsByVerification(array $verifications): array
    {
        if ($verifications === []) {
            return [];
        }
        $documents = \Config\Database::connect()->table('verification_documents')
            ->whereIn('verification_id', array_map('intval', array_column($verifications, 'id')))
            ->get()->getResultArray();
        $grouped = [];
        foreach ($documents as $document) {
            $grouped[(int)$document['verification_id']][] = $document;
        }
        return $grouped;
    }

    /** @return array{rows: array, total: int, page: int, pageCount: int} */
    private function approvedHistory(?int $associationId): array
    {
        $db = \Config\Database::connect();
        $totalQuery = $db->table('owner_verifications')->where('status', 'approved');
        if ($associationId !== null) {
            $totalQuery->where('association_id', $associationId);
        }
        $total = $totalQuery->countAllResults();
        $pageSize = 10;
        $pageCount = max(1, (int)ceil($total / $pageSize));
        $requestedPage = filter_var($this->request->getGet('history_page'), FILTER_VALIDATE_INT);
        $page = max(1, min($pageCount, $requestedPage === false ? 1 : $requestedPage));

        $query = $db->table('owner_verifications')
            ->select('owner_verifications.*, users.username AS owner_name, users.email AS owner_email, associations.name AS association_name')
            ->join('users', 'users.id = owner_verifications.owner_id')
            ->join('associations', 'associations.id = owner_verifications.association_id', 'left')
            ->where('owner_verifications.status', 'approved');
        if ($associationId !== null) {
            $query->where('owner_verifications.association_id', $associationId);
        }
        $rows = $query->orderBy('owner_verifications.reviewed_at', 'DESC')
            ->limit($pageSize, ($page - 1) * $pageSize)
            ->get()->getResultArray();

        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pageCount' => $pageCount];
    }
}
