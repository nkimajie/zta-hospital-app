<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class InitialUsersSeeder extends Seeder
{
    public function run()
    {
        // Generate UUIDs for each user
        $data = [
            [
                'name' => 'Admin User',
                'email' => 'admin@hospital.com',
                'role' => 'admin',
                'password_hash' => password_hash('admin123', PASSWORD_DEFAULT),
                'uuid' => $this->generateUUID(),
                'created_at' => date('Y-m-d H:i:s'),
            ],
            [
                'name' => 'Dr. John Smith',
                'email' => 'doctor@hospital.com',
                'role' => 'doctor',
                'password_hash' => password_hash('doctor123', PASSWORD_DEFAULT),
                'uuid' => $this->generateUUID(),
                'created_at' => date('Y-m-d H:i:s'),
            ],
            [
                'name' => 'Patient Jane Doe',
                'email' => 'patient@hospital.com',
                'role' => 'patient',
                'password_hash' => password_hash('patient123', PASSWORD_DEFAULT),
                'uuid' => $this->generateUUID(),
                'created_at' => date('Y-m-d H:i:s'),
            ],
        ];

        // Using Query Builder
        $this->db->table('users')->insertBatch($data);

        // Create patient-doctor relationship
        $doctor = $this->db->table('users')->where('email', 'doctor@hospital.com')->get()->getRowArray();
        $patient = $this->db->table('users')->where('email', 'patient@hospital.com')->get()->getRowArray();

        if ($doctor && $patient) {
            $this->db->table('patient_doctor')->insert([
                'patient_id' => $patient['id'],
                'doctor_id' => $doctor['id'],
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }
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

