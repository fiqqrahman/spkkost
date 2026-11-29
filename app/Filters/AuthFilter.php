<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        // Tolak sesi yang tidak lengkap dan pastikan role sesuai dengan area yang diakses.
        $session = session();
        $role = $session->get('role');
        $expectedRole = $arguments[0] ?? null;

        $validRoles = ['owner', 'tenant', 'association_admin', 'superadmin'];
        if (!$session->get('is_logged_in') || !in_array($role, $validRoles, true)) {
            $session->destroy();
            return redirect()->to(base_url('/login'))->with('error', 'Sesi tidak valid. Silakan login kembali.');
        }

        if (in_array($role, ['superadmin', 'association_admin'], true)) {
            $db = \Config\Database::connect();
            $account = $db->table('users')->select('role')->where('id', (int)$session->get('user_id'))->get()->getRowArray();
            if (! $account || $account['role'] !== $role) {
                $session->destroy();
                return redirect()->to(base_url('/login'))->with('error', 'Hak akses akun ini sudah berubah. Silakan login kembali.');
            }
            if ($role === 'association_admin') {
                $membership = $db->table('association_admins')
                    ->join('associations', 'associations.id = association_admins.association_id')
                    ->select('association_admins.association_id')
                    ->where('association_admins.user_id', (int)$session->get('user_id'))
                    ->where('associations.is_active', 1)
                    ->get()->getRowArray();
                if (! $membership || (int)$membership['association_id'] !== (int)$session->get('association_id')) {
                    $session->destroy();
                    return redirect()->to(base_url('/login'))->with('error', 'Akun verifikator tidak lagi aktif. Silakan hubungi superadmin.');
                }
            }
        }

        if ($session->get('must_change_password') && ! str_ends_with(trim($request->getUri()->getPath(), '/'), 'account/profile')) {
            return redirect()->to(base_url('/account/profile'))->with('error', 'Ganti password awal sebelum melanjutkan.');
        }

        if ($expectedRole !== null && $role !== $expectedRole) {
            $target = match ($role) {
                'tenant' => '/tenant/dashboard',
                'owner' => '/owner/dashboard',
                'association_admin' => '/association/dashboard',
                'superadmin' => '/superadmin/dashboard',
                default => '/login',
            };
            return redirect()->to(base_url($target))->with('error', 'Akses ditolak.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Tidak diperlukan tindakan susulan
    }
}
