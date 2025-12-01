<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddUuidToUsersTable extends Migration
{
    public function up()
    {
        // First, add column as nullable
        $this->forge->addColumn('users', [
            'uuid' => [
                'type'       => 'VARCHAR',
                'constraint' => '36',
                'null'       => true,
                'after'      => 'id',
            ],
        ]);
        
        // Generate UUIDs for existing users
        $users = $this->db->table('users')->get()->getResultArray();
        foreach ($users as $user) {
            if (empty($user['uuid'])) {
                $uuid = $this->generateUUID();
                $this->db->table('users')
                    ->where('id', $user['id'])
                    ->update(['uuid' => $uuid]);
            }
        }
        
        // Now make it NOT NULL and UNIQUE
        $this->db->query("ALTER TABLE `users` MODIFY `uuid` VARCHAR(36) NOT NULL");
        $this->db->query("ALTER TABLE `users` ADD UNIQUE KEY `uuid` (`uuid`)");
    }

    public function down()
    {
        $this->forge->dropColumn('users', 'uuid');
    }
    
    /**
     * Generate UUID v4
     */
    private function generateUUID(): string
    {
        return sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }
}

