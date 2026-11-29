<?php

namespace App\Controllers;

use App\Libraries\UploadFileManager;
use Throwable;

class OwnerVerification extends BaseController
{
    public function index(): string
    {
        $db = \Config\Database::connect();
        $ownerId = (int) session()->get('user_id');
        $verification = $db->table('owner_verifications')->where('owner_id', $ownerId)->get()->getRowArray();
        $documents = [];
        if ($verification) {
            $documents = $db->table('verification_documents')->where('verification_id', $verification['id'])->get()->getResultArray();
        }

        return view('owner_verification', [
            'verification' => $verification,
            'documents' => $documents,
            'associations' => $db->table('associations')->where('is_active', 1)->orderBy('name')->get()->getResultArray(),
        ]);
    }

    public function submit(): \CodeIgniter\HTTP\RedirectResponse
    {
        $db = \Config\Database::connect();
        $ownerId = (int) session()->get('user_id');
        $current = $db->table('owner_verifications')->where('owner_id', $ownerId)->get()->getRowArray();
        if ($current && $current['status'] === 'approved') {
            return redirect()->back()->with('error', 'Akun ini sudah diverifikasi. Hubungi asosiasi untuk mengubah data verifikasi.');
        }

        $rules = [
            'association_id' => 'required|is_natural_no_zero',
            'business_name' => 'required|min_length[2]|max_length[180]',
            'nib' => 'required|numeric|exact_length[13]',
            'kbli' => 'required|numeric|exact_length[5]',
            'operator_type' => 'required|in_list[owner,manager]',
            'consent' => 'required|in_list[1]',
            'nib_document' => 'uploaded[nib_document]|mime_in[nib_document,application/pdf,image/jpg,image/jpeg,image/png,image/webp]|max_size[nib_document,4096]',
            'authorization_document' => 'permit_empty|mime_in[authorization_document,application/pdf,image/jpg,image/jpeg,image/png,image/webp]|max_size[authorization_document,4096]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', $this->validator->listErrors());
        }

        $associationId = (int)$this->request->getPost('association_id');
        $association = $db->table('associations')->where('id', $associationId)->where('is_active', 1)->get()->getRowArray();
        if (! $association) {
            return redirect()->back()->withInput()->with('error', 'Asosiasi tidak valid atau sudah tidak aktif.');
        }

        $operatorType = (string)$this->request->getPost('operator_type');
        $authorizationFile = $this->request->getFile('authorization_document');
        if ($operatorType === 'manager' && (! $authorizationFile || $authorizationFile->getError() !== UPLOAD_ERR_OK)) {
            return redirect()->back()->withInput()->with('error', 'Pengelola wajib melampirkan surat kuasa atau perjanjian pengelolaan.');
        }

        $fileManager = new UploadFileManager();
        $directory = WRITEPATH . 'uploads/owner-verification/';
        $storedFiles = [];
        $oldFiles = $current
            ? array_column($db->table('verification_documents')->where('verification_id', $current['id'])->get()->getResultArray(), 'file_name')
            : [];
        $transactionOpen = false;
        try {
            $nibFile = $this->request->getFile('nib_document');
            $storedFiles[] = ['document_type' => 'nib', 'file_name' => $fileManager->store($nibFile, $directory)];
            if ($authorizationFile && $authorizationFile->getError() === UPLOAD_ERR_OK) {
                $storedFiles[] = ['document_type' => 'authorization', 'file_name' => $fileManager->store($authorizationFile, $directory)];
            }

            if (! $db->transBegin()) {
                throw new \RuntimeException('Could not start verification submission.');
            }
            $transactionOpen = true;
            $verificationData = [
                'owner_id' => $ownerId,
                'association_id' => $associationId,
                'business_name' => trim((string)$this->request->getPost('business_name')),
                'nib' => (string)$this->request->getPost('nib'),
                'kbli' => (string)$this->request->getPost('kbli'),
                'operator_type' => $operatorType,
                'status' => 'pending',
                'consent_at' => date('Y-m-d H:i:s'),
                'submitted_at' => date('Y-m-d H:i:s'),
                'reviewed_by' => null,
                'reviewed_at' => null,
                'decision_note' => null,
            ];
            if ($current) {
                $verificationId = (int)$current['id'];
                if (! $db->table('owner_verifications')->where('id', $verificationId)->update($verificationData)) {
                    throw new \RuntimeException('Could not update verification.');
                }
                if (! $db->table('verification_documents')->where('verification_id', $verificationId)->delete()) {
                    throw new \RuntimeException('Could not replace verification documents.');
                }
            } else {
                if (! $db->table('owner_verifications')->insert($verificationData)) {
                    throw new \RuntimeException('Could not create verification.');
                }
                $verificationId = (int)$db->insertID();
            }
            foreach ($storedFiles as $document) {
                if (! $db->table('verification_documents')->insert($document + ['verification_id' => $verificationId])) {
                    throw new \RuntimeException('Could not save verification document.');
                }
            }
            if ($db->transStatus() === false || ! $db->transCommit()) {
                throw new \RuntimeException('Could not commit verification submission.');
            }
            $transactionOpen = false;
        } catch (Throwable $exception) {
            if ($transactionOpen) {
                $db->transRollback();
            }
            $fileManager->deleteMany($directory, array_column($storedFiles, 'file_name'));
            log_message('error', 'Owner verification submission failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->withInput()->with('error', 'Pengajuan verifikasi gagal disimpan. Coba lagi.');
        }

        $fileManager->deleteMany($directory, $oldFiles);
        return redirect()->to(base_url('/owner/verification'))->with('success', 'Pengajuan verifikasi terkirim dan menunggu pemeriksaan asosiasi.');
    }
}
