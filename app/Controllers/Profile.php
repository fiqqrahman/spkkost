<?php

namespace App\Controllers;

use App\Models\UserModel;

class Profile extends BaseController
{
    public function index(): string
    {
        $user = (new UserModel())->find((int) session()->get('user_id'));
        if (! $user) {
            session()->destroy();
            return view('profile', ['user' => [], 'forcePasswordChange' => false]);
        }

        return view('profile', [
            'user' => $user,
            'forcePasswordChange' => (int)($user['must_change_password'] ?? 0) === 1,
        ]);
    }

    public function update(): \CodeIgniter\HTTP\RedirectResponse
    {
        $userId = (int) session()->get('user_id');
        $model = new UserModel();
        $user = $model->find($userId);
        if (! $user) {
            session()->destroy();
            return redirect()->to(base_url('/login'))->with('error', 'Akun tidak ditemukan. Silakan login kembali.');
        }

        $rules = [
            'username' => "required|min_length[3]|max_length[100]|is_unique[users.username,id,{$userId}]",
            'email' => "required|valid_email|max_length[150]|is_unique[users.email,id,{$userId}]",
            'current_password' => 'required',
        ];
        $newPassword = $this->request->getPost('new_password');
        if (is_string($newPassword) && $newPassword !== '') {
            $rules['new_password'] = 'min_length[8]|max_length[72]';
            $rules['confirm_password'] = 'required|matches[new_password]';
        } elseif ((int)($user['must_change_password'] ?? 0) === 1) {
            return redirect()->back()->withInput()->with('error', 'Akun awal wajib mengganti password sebelum digunakan.');
        }

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', $this->validator->listErrors());
        }
        if (! password_verify((string)$this->request->getPost('current_password'), (string)$user['password'])) {
            return redirect()->back()->withInput()->with('error', 'Password saat ini tidak sesuai.');
        }

        $update = [
            'username' => trim((string)$this->request->getPost('username')),
            'email' => strtolower(trim((string)$this->request->getPost('email'))),
            'must_change_password' => 0,
        ];
        if (is_string($newPassword) && $newPassword !== '') {
            $update['password'] = password_hash($newPassword, PASSWORD_BCRYPT);
        }

        if ($model->update($userId, $update) === false) {
            return redirect()->back()->withInput()->with('error', 'Profil gagal diperbarui. Silakan coba lagi.');
        }

        session()->regenerate();
        session()->set([
            'username' => $update['username'],
            'email' => $update['email'],
            'must_change_password' => false,
        ]);

        return redirect()->to(base_url('/account/profile'))->with('success', 'Profil akun berhasil diperbarui.');
    }
}
