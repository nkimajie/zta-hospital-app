<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddKeyVersionToPrescriptions extends Migration
{
    public function up()
    {
        $this->forge->addColumn('prescriptions', [
            'key_version' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'default'    => 1,
                'null'       => false,
                'after'      => 'encrypted_text',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('prescriptions', 'key_version');
    }
}

