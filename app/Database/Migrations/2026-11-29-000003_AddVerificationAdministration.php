<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddVerificationAdministration extends Migration
{
    public function up(): void
    {
        $this->db->query("ALTER TABLE users MODIFY role ENUM('owner','tenant','association_admin','superadmin') NOT NULL DEFAULT 'owner'");

        if (! $this->db->fieldExists('must_change_password', 'users')) {
            $this->forge->addColumn('users', [
                'must_change_password' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0, 'after' => 'role'],
            ]);
        }

        $this->createAssociationsTable();
        $this->createAssociationAdminsTable();
        $this->createOwnerVerificationsTable();
        $this->createVerificationDocumentsTable();
        $this->createVerificationReviewsTable();
        $this->createPlatformAuditTable();

        $bootstrapAdmin = $this->db->table('users')->where('email', 'superadmin@gmail.com')->get()->getRowArray();
        if (! $bootstrapAdmin) {
            $bootstrapUsername = 'Superadmin';
            $suffix = 1;
            while ($this->db->table('users')->where('username', $bootstrapUsername)->countAllResults()) {
                $bootstrapUsername = 'Superadmin-' . $suffix++;
            }
            $inserted = $this->db->table('users')->insert([
                'username' => $bootstrapUsername,
                'email' => 'superadmin@gmail.com',
                'password' => password_hash('superadmin123', PASSWORD_BCRYPT),
                'role' => 'superadmin',
                'must_change_password' => 1,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            if (! $inserted) {
                throw new \RuntimeException('Could not create the bootstrap superadmin account.');
            }
        } elseif ($bootstrapAdmin['role'] !== 'superadmin') {
            throw new \RuntimeException('The bootstrap superadmin email is already used by a non-superadmin account.');
        }

        $this->db->query(
            "INSERT IGNORE INTO owner_verifications (owner_id, status, submitted_at, created_at, updated_at)
             SELECT id, 'legacy_review', NOW(), NOW(), NOW() FROM users WHERE role = 'owner'",
        );
    }

    private function createAssociationsTable(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'auto_increment' => true],
            'name' => ['type' => 'VARCHAR', 'constraint' => 150],
            'is_active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_by' => ['type' => 'INT'],
            'created_at' => ['type' => 'TIMESTAMP', 'null' => true, 'default' => new \CodeIgniter\Database\RawSql('CURRENT_TIMESTAMP')],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('created_by');
        $this->forge->createTable('associations', true);
    }

    private function createAssociationAdminsTable(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'auto_increment' => true],
            'association_id' => ['type' => 'INT'],
            'user_id' => ['type' => 'INT'],
            'created_at' => ['type' => 'TIMESTAMP', 'null' => true, 'default' => new \CodeIgniter\Database\RawSql('CURRENT_TIMESTAMP')],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('user_id');
        $this->forge->addKey('association_id');
        $this->forge->addForeignKey('association_id', 'associations', 'id', '', 'CASCADE');
        $this->forge->addForeignKey('user_id', 'users', 'id', '', 'CASCADE');
        $this->forge->createTable('association_admins', true);
    }

    private function createOwnerVerificationsTable(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'auto_increment' => true],
            'owner_id' => ['type' => 'INT'],
            'association_id' => ['type' => 'INT', 'null' => true],
            'business_name' => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
            'nib' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'kbli' => ['type' => 'VARCHAR', 'constraint' => 10, 'null' => true],
            'operator_type' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'pending'],
            'consent_at' => ['type' => 'DATETIME', 'null' => true],
            'submitted_at' => ['type' => 'DATETIME', 'null' => true],
            'reviewed_by' => ['type' => 'INT', 'null' => true],
            'reviewed_at' => ['type' => 'DATETIME', 'null' => true],
            'decision_note' => ['type' => 'TEXT', 'null' => true],
            'created_at' => ['type' => 'TIMESTAMP', 'null' => true, 'default' => new \CodeIgniter\Database\RawSql('CURRENT_TIMESTAMP')],
            'updated_at' => ['type' => 'TIMESTAMP', 'null' => true, 'default' => new \CodeIgniter\Database\RawSql('CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP')],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('owner_id');
        $this->forge->addKey(['association_id', 'status']);
        $this->forge->addForeignKey('owner_id', 'users', 'id', '', 'CASCADE');
        $this->forge->addForeignKey('association_id', 'associations', 'id', '', 'SET NULL');
        $this->forge->addForeignKey('reviewed_by', 'users', 'id', '', 'SET NULL');
        $this->forge->createTable('owner_verifications', true);
    }

    private function createVerificationDocumentsTable(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'auto_increment' => true],
            'verification_id' => ['type' => 'INT'],
            'document_type' => ['type' => 'VARCHAR', 'constraint' => 32],
            'file_name' => ['type' => 'VARCHAR', 'constraint' => 255],
            'uploaded_at' => ['type' => 'TIMESTAMP', 'null' => true, 'default' => new \CodeIgniter\Database\RawSql('CURRENT_TIMESTAMP')],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('verification_id');
        $this->forge->addForeignKey('verification_id', 'owner_verifications', 'id', '', 'CASCADE');
        $this->forge->createTable('verification_documents', true);
    }

    private function createVerificationReviewsTable(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'auto_increment' => true],
            'verification_id' => ['type' => 'INT'],
            'reviewer_id' => ['type' => 'INT'],
            'action' => ['type' => 'VARCHAR', 'constraint' => 24],
            'note' => ['type' => 'TEXT', 'null' => true],
            'created_at' => ['type' => 'TIMESTAMP', 'null' => true, 'default' => new \CodeIgniter\Database\RawSql('CURRENT_TIMESTAMP')],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('verification_id');
        $this->forge->addForeignKey('verification_id', 'owner_verifications', 'id', '', 'CASCADE');
        $this->forge->addForeignKey('reviewer_id', 'users', 'id', '', 'CASCADE');
        $this->forge->createTable('verification_reviews', true);
    }

    private function createPlatformAuditTable(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'actor_id' => ['type' => 'INT', 'null' => true],
            'action' => ['type' => 'VARCHAR', 'constraint' => 64],
            'target_type' => ['type' => 'VARCHAR', 'constraint' => 40],
            'target_id' => ['type' => 'INT', 'null' => true],
            'details' => ['type' => 'TEXT', 'null' => true],
            'created_at' => ['type' => 'TIMESTAMP', 'null' => true, 'default' => new \CodeIgniter\Database\RawSql('CURRENT_TIMESTAMP')],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['target_type', 'target_id']);
        $this->forge->createTable('platform_audit_logs', true);
    }

    public function down(): void
    {
        throw new \RuntimeException('Rollback is disabled for identity and verification data. Restore from a database backup if required.');
    }
}
