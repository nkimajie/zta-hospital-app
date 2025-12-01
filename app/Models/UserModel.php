<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table            = 'users';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['name', 'email', 'role', 'password_hash', 'token', 'token_expires_at', 'uuid'];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    // Validation
    protected $validationRules      = [];
    protected $validationMessages   = [];
    protected $skipValidation       = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
    protected $beforeInsert   = ['generateUUID'];
    protected $afterInsert    = [];
    protected $beforeUpdate   = [];
    protected $afterUpdate    = [];
    protected $beforeFind     = [];
    protected $afterFind      = [];
    protected $beforeDelete   = [];
    protected $afterDelete    = [];
    
    /**
     * Generate UUID before insert if not provided
     */
    protected function generateUUID(array $data)
    {
        if (!isset($data['data']['uuid']) || empty($data['data']['uuid'])) {
            $data['data']['uuid'] = $this->generateUUIDv4();
        }
        return $data;
    }
    
    /**
     * Generate UUID v4
     */
    private function generateUUIDv4(): string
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

    /**
     * Find user by email
     */
    public function findByEmail(string $email)
    {
        return $this->where('email', $email)->first();
    }

    /**
     * Find user by token
     */
    public function findByToken(string $token)
    {
        return $this->where('token', $token)
                    ->where('token_expires_at >', date('Y-m-d H:i:s'))
                    ->first();
    }

    /**
     * Update user token
     */
    public function updateToken(int $userId, string $token, int $expiresInSeconds = 3600)
    {
        $expiresAt = date('Y-m-d H:i:s', time() + $expiresInSeconds);
        return $this->update($userId, [
            'token' => $token,
            'token_expires_at' => $expiresAt
        ]);
    }

    /**
     * Clear user token
     */
    public function clearToken(int $userId)
    {
        return $this->update($userId, [
            'token' => null,
            'token_expires_at' => null
        ]);
    }

    /**
     * Get users by role
     */
    public function getByRole(string $role)
    {
        return $this->where('role', $role)->findAll();
    }
    
    /**
     * Get user UUID by user ID
     */
    public function getUuidById(int $userId): ?string
    {
        $user = $this->find($userId);
        return $user['uuid'] ?? null;
    }
    
    /**
     * Find user by UUID
     */
    public function findByUuid(string $uuid)
    {
        return $this->where('uuid', $uuid)->first();
    }
}

