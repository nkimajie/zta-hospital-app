<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\UserModel;
use App\Models\AuditLogModel;
use CodeIgniter\HTTP\ResponseInterface;

class AuthController extends BaseController
{
    protected $userModel;
    protected $auditLogModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
        $this->auditLogModel = new AuditLogModel();
    }

    /**
     * POST /api/auth/login
     * Login endpoint - returns token on success
     */
    public function login(): ResponseInterface
    {
        $json = $this->request->getJSON(true);
        
        if (!$json || !isset($json['email']) || !isset($json['password'])) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Email and password are required'
            ])->setStatusCode(400);
        }

        $email = $json['email'];
        $password = $json['password'];

        // Find user by email
        $user = $this->userModel->findByEmail($email);

        if (!$user) {
            $this->auditLogModel->logAction(null, 'login_failed', ['email' => $email, 'reason' => 'user_not_found']);
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Invalid credentials'
            ])->setStatusCode(401);
        }

        // Verify password
        if (!password_verify($password, $user['password_hash'])) {
            $this->auditLogModel->logAction($user['id'], 'login_failed', ['email' => $email, 'reason' => 'invalid_password']);
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Invalid credentials'
            ])->setStatusCode(401);
        }

        // Generate token (short-lived for Zero Trust - 1 hour)
        $token = bin2hex(random_bytes(32));
        $expiresIn = 3600; // 1 hour

        // Update user token
        $this->userModel->updateToken($user['id'], $token, $expiresIn);

        // Log successful login
        $this->auditLogModel->logAction($user['id'], 'login_success', ['email' => $email]);

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Login successful',
            'data' => [
                'token' => $token,
                'expires_in' => $expiresIn,
                'user' => [
                    'id' => $user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'role' => $user['role']
                ]
            ]
        ]);
    }

    /**
     * POST /api/auth/logout
     * Logout endpoint - clears token
     */
    public function logout(): ResponseInterface
    {
        $user = $this->request->user ?? null;

        if ($user) {
            $this->userModel->clearToken($user['id']);
            $this->auditLogModel->logAction($user['id'], 'logout', []);
        }

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Logged out successfully'
        ]);
    }
}

