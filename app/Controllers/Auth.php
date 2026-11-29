<?php

namespace App\Controllers;

use App\Models\UserModel;
use Throwable;

class Auth extends BaseController
{
    // Instance model untuk entitas pengguna (users)
    private UserModel $userModel;

    // Konstruktor controller untuk menginisialisasi model pengguna
    public function __construct()
    {
        $this->userModel = new UserModel();
    }

    // Menampilkan halaman formulir login
    public function login(): \CodeIgniter\HTTP\RedirectResponse|string
    {
        // Pengalihan otomatis jika pengguna sudah memiliki session aktif
        if (session()->get('is_logged_in')) {
            $role = session()->get('role');
            if (in_array($role, ['tenant', 'owner', 'association_admin', 'superadmin'], true)) {
                if (session()->get('must_change_password')) {
                    return redirect()->to(base_url('/account/profile'));
                }
                return redirect()->to(base_url($this->dashboardForRole($role)));
            }
            session()->destroy();
        }
        return view('login');
    }

    // Menampilkan halaman formulir registrasi akun baru
    public function register(string $role = 'tenant'): \CodeIgniter\HTTP\RedirectResponse|string
    {
        // Pengalihan otomatis jika pengguna sudah memiliki session aktif
        if (session()->get('is_logged_in')) {
            $role = session()->get('role');
            if (in_array($role, ['tenant', 'owner', 'association_admin', 'superadmin'], true)) {
                if (session()->get('must_change_password')) {
                    return redirect()->to(base_url('/account/profile'));
                }
                return redirect()->to(base_url($this->dashboardForRole($role)));
            }
            session()->destroy();
        }
        if (!in_array($role, ['tenant', 'owner'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        return view('register', ['registrationRole' => $role]);
    }

    // Memproses registrasi akun baru pencari kost (Tenant)
    public function attemptRegister(): \CodeIgniter\HTTP\RedirectResponse
    {
        return $this->createAccount('tenant');
    }

    public function attemptOwnerRegister(): \CodeIgniter\HTTP\RedirectResponse
    {
        return $this->createAccount('owner');
    }

    private function createAccount(string $role): \CodeIgniter\HTTP\RedirectResponse
    {
        // Aturan validasi pendaftaran akun
        $rules = [
            'username' => 'required|min_length[3]|max_length[100]|is_unique[users.username]',
            'email'    => 'required|valid_email|max_length[150]|is_unique[users.email]',
            'password' => 'required|min_length[8]|max_length[72]'
        ];

        // Jalankan pemeriksaan validasi input
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', $this->validator->listErrors());
        }

        // Siapkan struktur data akun pengguna baru
        $userData = [
            'username' => $this->request->getPost('username'),
            'email'    => $this->request->getPost('email'),
            'password' => password_hash((string)$this->request->getPost('password'), PASSWORD_BCRYPT),
            'role'     => $role
        ];

        // Simpan data pengguna baru dan jangan laporkan sukses bila insert gagal.
        $db = \Config\Database::connect();
        try {
            if (! $db->transBegin()) {
                throw new \RuntimeException('Could not start account registration.');
            }
            if ($this->userModel->insert($userData) === false) {
                $db->transRollback();
                return redirect()->back()->withInput()->with('error', 'Pendaftaran gagal disimpan. Periksa kembali data akun Anda.');
            }
            if ($role === 'owner' && ! $db->table('owner_verifications')->insert([
                'owner_id' => (int)$this->userModel->getInsertID(),
                'status' => 'pending',
            ])) {
                throw new \RuntimeException('Could not initialize owner verification.');
            }
            if ($db->transStatus() === false || ! $db->transCommit()) {
                throw new \RuntimeException('Could not commit account registration.');
            }
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Account registration failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->withInput()->with('error', 'Pendaftaran gagal disimpan. Periksa kembali data akun Anda.');
        }

        $accountType = $role === 'owner' ? 'pemilik kost' : 'pencari kost';
        return redirect()->to(base_url('/login'))->with('success', "Pendaftaran akun {$accountType} berhasil. Silakan login!");
    }

    // Memproses otentikasi login pengguna
    public function attemptLogin(): \CodeIgniter\HTTP\RedirectResponse
    {
        // Tangkap data kredensial dari request POST
        $emailInput    = $this->request->getPost('email');
        $passwordInput = $this->request->getPost('password');
        $email         = is_string($emailInput) ? trim($emailInput) : '';
        $password      = is_string($passwordInput) ? $passwordInput : '';

        $ipKey = hash('sha256', $this->request->getIPAddress());
        $emailKey = hash('sha256', mb_strtolower($email));
        $throttler = service('throttler');
        if (! $throttler->check('login-ip-' . $ipKey, 20, 60)
            || ! $throttler->check('login-account-ip-' . $emailKey . '-' . $ipKey, 5, 60)) {
            return redirect()->back()->with('error', 'Terlalu banyak percobaan masuk. Silakan coba kembali sebentar lagi.');
        }

        // Cari data pengguna di database berdasarkan email
        $user = $this->userModel->where('email', $email)->first();

        // Verifikasi keberadaan akun dan keabsahan kata sandi
        if ($user && password_verify((string)$password, (string)$user['password'])) {
            session()->regenerate();

            // Role harus eksplisit dan dikenal; jangan memberi hak owner secara default.
            $userRole = $user['role'] ?? null;
            if (!in_array($userRole, ['tenant', 'owner', 'association_admin', 'superadmin'], true)) {
                session()->destroy();
                return redirect()->back()->with('error', 'Akun tidak memiliki role yang valid. Hubungi administrator.');
            }

            $association = $userRole === 'association_admin'
                ? \Config\Database::connect()->table('association_admins')->join('associations', 'associations.id = association_admins.association_id')->select('association_admins.association_id')->where('association_admins.user_id', (int)$user['id'])->where('associations.is_active', 1)->get()->getRowArray()
                : null;
            if ($userRole === 'association_admin' && ! $association) {
                session()->destroy();
                return redirect()->back()->with('error', 'Akun verifikator tidak aktif. Hubungi superadmin.');
            }
            session()->set([
                'user_id'      => (int)$user['id'],
                'username'     => $user['username'],
                'email'        => $user['email'],
                'role'         => $userRole,
                'is_logged_in' => true,
                'must_change_password' => (int)($user['must_change_password'] ?? 0) === 1,
                'association_id' => $association ? (int)$association['association_id'] : null,
            ]);

            if ((int)($user['must_change_password'] ?? 0) === 1) {
                return redirect()->to(base_url('/account/profile'))->with('error', 'Ganti password awal sebelum memakai akun ini.');
            }
            return redirect()->to(base_url($this->dashboardForRole($userRole)));
        }

        return redirect()->back()->with('error', 'Kombinasi Email atau Password tidak sesuai!');
    }

    // Memproses keluar dari sistem dan penghancuran session
    public function logout(): \CodeIgniter\HTTP\RedirectResponse
    {
        // Hancurkan seluruh data session aktif
        session()->destroy();
        return redirect()->to(base_url('/login'));
    }

    private function dashboardForRole(string $role): string
    {
        return match ($role) {
            'tenant' => '/tenant/dashboard',
            'owner' => '/owner/dashboard',
            'association_admin' => '/association/dashboard',
            'superadmin' => '/superadmin/dashboard',
            default => '/login',
        };
    }
}
