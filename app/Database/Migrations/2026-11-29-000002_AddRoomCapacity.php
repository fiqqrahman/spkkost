<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddRoomCapacity extends Migration
{
    public function up(): void
    {
        if (! $this->db->fieldExists('total_rooms', 'kosts')) {
            $this->forge->addColumn('kosts', [
                'total_rooms' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1, 'after' => 'is_full'],
            ]);
        }

        $this->db->query(
            "UPDATE kosts k SET is_full = 1 WHERE k.is_full = 0 AND (
                SELECT COUNT(*) FROM bookings b
                WHERE b.kost_id = k.id AND b.status IN ('approved', 'termination_requested')
            ) >= k.total_rooms",
        );
    }

    public function down(): void
    {
        if ($this->db->fieldExists('total_rooms', 'kosts')) {
            $this->forge->dropColumn('kosts', 'total_rooms');
        }
    }
}
