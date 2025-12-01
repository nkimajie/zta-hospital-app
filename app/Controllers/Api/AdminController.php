<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\UserModel;
use App\Models\AuditLogModel;
use CodeIgniter\HTTP\ResponseInterface;

class AdminController extends BaseController
{
    protected $userModel;
    protected $auditLogModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
        $this->auditLogModel = new AuditLogModel();
    }

    /**
     * GET /api/admin/users
     * Get all users (Admin only)
     */
    public function users(): ResponseInterface
    {
        $user = $this->request->user ?? null;

        // Check role
        $roleCheck = requireRole($user, 'admin');
        if ($roleCheck !== null) {
            return $roleCheck;
        }

        // Get all users (excluding sensitive data)
        $users = $this->userModel->findAll();
        $sanitizedUsers = [];

        foreach ($users as $u) {
            $sanitizedUsers[] = [
                'id' => $u['id'],
                'name' => $u['name'],
                'email' => $u['email'],
                'role' => $u['role'],
                'created_at' => $u['created_at']
            ];
        }

        // Log access
        $this->auditLogModel->logAction($user['id'], 'admin_users_viewed', []);

        return $this->response->setJSON([
            'status' => 'success',
            'data' => $sanitizedUsers
        ]);
    }

    /**
     * GET /api/admin/logs
     * Get audit logs (Admin only)
     */
    public function logs(): ResponseInterface
    {
        $user = $this->request->user ?? null;

        // Check role
        $roleCheck = requireRole($user, 'admin');
        if ($roleCheck !== null) {
            return $roleCheck;
        }

        // Get limit from query parameter (default 100)
        $limit = (int) ($this->request->getGet('limit') ?? 100);
        $limit = min($limit, 1000); // Max 1000

        // Get logs with user details
        $logs = $this->auditLogModel->getAllWithUserDetails($limit);

        // Parse metadata JSON
        foreach ($logs as &$log) {
            if (!empty($log['metadata'])) {
                $log['metadata'] = json_decode($log['metadata'], true);
            }
        }

        // Log access
        $this->auditLogModel->logAction($user['id'], 'admin_logs_viewed', ['limit' => $limit]);

        return $this->response->setJSON([
            'status' => 'success',
            'data' => $logs
        ]);
    }
}

