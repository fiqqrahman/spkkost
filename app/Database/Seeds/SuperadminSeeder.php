<?php

namespace App\Database\Seeds;

use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Seeder;
use RuntimeException;

/** Restores the bootstrap superadmin if its user row was deleted. */
class SuperadminSeeder extends Seeder
{
    private const EMAIL = 'superadmin@gmail.com';

    public function run(): void
    {
        if (! $this->db->tableExists('users') || ! $this->db->fieldExists('must_change_password', 'users')) {
            throw new RuntimeException('Run php spark migrate before seeding the superadmin account.');
        }

        $users = $this->db->table('users');
        $existing = $users->where('email', self::EMAIL)->get()->getRowArray();

        if ($existing !== null) {
            if ($existing['role'] !== 'superadmin') {
                throw new RuntimeException('The superadmin email is already assigned to a non-superadmin account.');
            }

            CLI::write('Superadmin account already exists; no changes made.');
            return;
        }

        $username = 'Superadmin';
        $suffix = 1;
        while ($users->where('username', $username)->countAllResults() > 0) {
            $username = 'Superadmin-' . $suffix++;
        }

        $inserted = $this->db->table('users')->insert([
            'username' => $username,
            'email' => self::EMAIL,
            'password' => password_hash('superadmin123', PASSWORD_BCRYPT),
            'role' => 'superadmin',
            'must_change_password' => 1,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        if (! $inserted) {
            throw new RuntimeException('Failed to create the superadmin account.');
        }

        CLI::write('Superadmin account created. Change its initial password after the first login.');
    }
}
