<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\PrescriptionModel;
use App\Models\AuditLogModel;
use App\Models\PatientDoctorModel;
use CodeIgniter\HTTP\ResponseInterface;

class PrescriptionController extends BaseController
{
    protected $prescriptionModel;
    protected $auditLogModel;
    protected $patientDoctorModel;

    public function __construct()
    {
        $this->prescriptionModel = new PrescriptionModel();
        $this->auditLogModel = new AuditLogModel();
        $this->patientDoctorModel = new PatientDoctorModel();
    }

    /**
     * POST /api/doctor/prescription/create
     * Create a new prescription (Doctor only)
     */
    public function create(): ResponseInterface
    {
        $user = $this->request->user ?? null;

        // Check role
        $roleCheck = requireRole($user, 'doctor');
        if ($roleCheck !== null) {
            return $roleCheck;
        }

        $json = $this->request->getJSON(true);

        if (!$json || !isset($json['patient_id']) || !isset($json['text'])) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'patient_id and text are required'
            ])->setStatusCode(400);
        }

        $patientId = (int) $json['patient_id'];
        $text = $json['text'];

        // Verify doctor-patient relationship (Zero Trust: verify every access)
        if (!$this->patientDoctorModel->relationshipExists($patientId, $user['id'])) {
            $this->auditLogModel->logAction($user['id'], 'prescription_create_denied', [
                'reason' => 'no_relationship',
                'patient_id' => $patientId
            ]);
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'You do not have permission to create prescriptions for this patient'
            ])->setStatusCode(403);
        }

        // Encrypt prescription text using patient's derived key (Zero Trust)
        // Note: Data is encrypted for the PATIENT, not the doctor
        try {
            $encryptedText = encryptForUser($patientId, $text);
        } catch (\Exception $e) {
            log_message('error', 'Prescription encryption failed: ' . $e->getMessage());
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Failed to encrypt prescription'
            ])->setStatusCode(500);
        }

        // Save prescription (encrypted with patient's unique key)
        $prescriptionId = $this->prescriptionModel->insert([
            'patient_id' => $patientId,
            'doctor_id' => $user['id'],
            'encrypted_text' => $encryptedText,
            'key_version' => 1 // Keep for backward compatibility, but not used with per-user keys
        ]);

        if (!$prescriptionId) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Failed to create prescription'
            ])->setStatusCode(500);
        }

        // Log action
        $this->auditLogModel->logAction($user['id'], 'prescription_created', [
            'prescription_id' => $prescriptionId,
            'patient_id' => $patientId
        ]);

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Prescription created successfully',
            'data' => [
                'prescription_id' => $prescriptionId
            ]
        ])->setStatusCode(201);
    }
}

