<?php

namespace App\Models;

use CodeIgniter\Model;

class AuditLogModel extends Model
{
    protected $table            = 'audit_logs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['user_id', 'action', 'metadata', 'ip_address', 'user_agent', 'created_at'];

    // Dates - Disable automatic timestamps, we set created_at manually in logAction
    protected $useTimestamps = false;

    // Validation
    protected $validationRules      = [];
    protected $validationMessages   = [];
    protected $skipValidation       = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
    protected $beforeInsert   = [];
    protected $afterInsert    = [];
    protected $beforeUpdate   = [];
    protected $afterUpdate    = [];
    protected $beforeFind     = [];
    protected $afterFind      = [];
    protected $beforeDelete   = [];
    protected $afterDelete    = [];

    /**
     * Log an action
     */
    public function logAction(int $userId = null, string $action, array $metadata = [])
    {
        $request = \Config\Services::request();
        
        // Manually set created_at to avoid timestamp issues
        return $this->insert([
            'user_id' => $userId,
            'action' => $action,
            'metadata' => json_encode($metadata),
            'ip_address' => $request->getIPAddress(),
            'user_agent' => $request->getUserAgent()->getAgentString(),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Get logs by user
     */
    public function getByUserId(int $userId, int $limit = 100)
    {
        return $this->where('user_id', $userId)
                    ->orderBy('created_at', 'DESC')
                    ->limit($limit)
                    ->findAll();
    }

    /**
     * Get all logs with user details
     */
    public function getAllWithUserDetails(int $limit = 100)
    {
        $builder = $this->db->table('audit_logs a');
        $builder->select('a.*, u.name as user_name, u.email as user_email, u.role');
        $builder->join('users u', 'u.id = a.user_id', 'left');
        $builder->orderBy('a.created_at', 'DESC');
        $builder->limit($limit);
        
        return $builder->get()->getResultArray();
    }
}

