<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\PrescriptionModel;
use App\Models\AuditLogModel;
use CodeIgniter\HTTP\ResponseInterface;

class PatientController extends BaseController
{
    protected $prescriptionModel;
    protected $auditLogModel;
    protected $db;

    public function __construct()
    {
        $this->prescriptionModel = new PrescriptionModel();
        $this->auditLogModel = new AuditLogModel();
        $this->db = \Config\Database::connect();
    }

    /**
     * GET /api/patient/prescriptions
     * Get all prescriptions for the authenticated patient
     */
    public function prescriptions(): ResponseInterface
    {
        try {
            $user = $this->request->user ?? null;

            // Check role
            $roleCheck = requireRole($user, 'patient');
            if ($roleCheck !== null) {
                return $roleCheck;
            }

            // Get prescriptions for this patient
            $prescriptions = $this->prescriptionModel->getByPatientId($user['id']);

            // Log how many prescriptions were found
            log_message('debug', 'Found ' . count($prescriptions) . ' prescriptions for patient ID: ' . $user['id']);

            // Decrypt prescription text using patient's derived key (Zero Trust)
            // Only the authenticated patient can decrypt their own prescriptions
            $decryptedPrescriptions = [];
            foreach ($prescriptions as $prescription) {
                try {
                    // Check if encrypted_text exists and is not empty
                    if (empty($prescription['encrypted_text'])) {
                        log_message('error', 'Prescription ID ' . $prescription['id'] . ' has empty encrypted_text');
                        continue;
                    }

                    // Decrypt using patient's unique derived key
                    // This ensures only this patient can decrypt their data
                    $decryptedText = decryptForUser($user['id'], $prescription['encrypted_text']);
                    
                    // Get doctor details
                    $prescriptionDetails = $this->prescriptionModel->getWithDetails($prescription['id'], $user['id']);
                    
                    if (!$prescriptionDetails) {
                        // If getWithDetails returns null, try to get basic info
                        $doctor = $this->db->table('users')
                            ->select('name, email')
                            ->where('id', $prescription['doctor_id'])
                            ->get()
                            ->getRowArray();
                        
                        $prescriptionDetails = [
                            'doctor_name' => $doctor['name'] ?? 'Unknown Doctor',
                            'doctor_email' => $doctor['email'] ?? ''
                        ];
                    }
                    
                    $decryptedPrescriptions[] = [
                        'id' => $prescription['id'],
                        'doctor_name' => $prescriptionDetails['doctor_name'] ?? 'Unknown',
                        'doctor_email' => $prescriptionDetails['doctor_email'] ?? '',
                        'text' => $decryptedText,
                        'created_at' => $prescription['created_at']
                    ];
                } catch (\RuntimeException $e) {
                    // Handle decryption errors (invalid key, corrupted data, etc.)
                    log_message('error', 'Prescription decrypt error for ID ' . $prescription['id'] . ': ' . $e->getMessage());
                    $this->auditLogModel->logAction($user['id'], 'prescription_decrypt_error', [
                        'prescription_id' => $prescription['id'],
                        'error' => $e->getMessage()
                    ]);
                    // Skip this prescription - cannot be decrypted
                    continue;
                } catch (\Exception $e) {
                    // Log other decryption errors
                    log_message('error', 'Prescription decrypt error for ID ' . $prescription['id'] . ': ' . $e->getMessage());
                    $this->auditLogModel->logAction($user['id'], 'prescription_decrypt_error', [
                        'prescription_id' => $prescription['id'],
                        'error' => $e->getMessage()
                    ]);
                    continue; // Skip this prescription
                }
            }

            log_message('debug', 'Successfully decrypted ' . count($decryptedPrescriptions) . ' prescriptions');

            // Log access
            $this->auditLogModel->logAction($user['id'], 'prescriptions_viewed', [
                'count' => count($decryptedPrescriptions)
            ]);

            // Debug: Log the response data
            log_message('debug', 'Returning ' . count($decryptedPrescriptions) . ' prescriptions');

            return $this->response->setJSON([
                'status' => 'success',
                'data' => $decryptedPrescriptions,
                'debug' => [
                    'total_found' => count($prescriptions),
                    'total_decrypted' => count($decryptedPrescriptions),
                    'patient_id' => $user['id']
                ]
            ]);
        } catch (\Exception $e) {
            // Ensure we always return JSON, even on errors
            log_message('error', 'PatientController::prescriptions error: ' . $e->getMessage());
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'An error occurred while fetching prescriptions'
            ])->setStatusCode(500);
        }
    }
}

