<?php

namespace App\Models;

use CodeIgniter\Model;

class PatientDoctorModel extends Model
{
    protected $table            = 'patient_doctor';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['patient_id', 'doctor_id'];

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
    protected $beforeInsert   = [];
    protected $afterInsert    = [];
    protected $beforeUpdate   = [];
    protected $afterUpdate    = [];
    protected $beforeFind     = [];
    protected $afterFind      = [];
    protected $beforeDelete   = [];
    protected $afterDelete    = [];

    /**
     * Check if patient-doctor relationship exists
     */
    public function relationshipExists(int $patientId, int $doctorId)
    {
        return $this->where('patient_id', $patientId)
                    ->where('doctor_id', $doctorId)
                    ->first() !== null;
    }

    /**
     * Get patients for a doctor
     */
    public function getPatientsByDoctor(int $doctorId)
    {
        $builder = $this->db->table('patient_doctor pd');
        $builder->select('u.id, u.name, u.email');
        $builder->join('users u', 'u.id = pd.patient_id', 'left');
        $builder->where('pd.doctor_id', $doctorId);
        
        return $builder->get()->getResultArray();
    }

    /**
     * Get doctors for a patient
     */
    public function getDoctorsByPatient(int $patientId)
    {
        $builder = $this->db->table('patient_doctor pd');
        $builder->select('u.id, u.name, u.email');
        $builder->join('users u', 'u.id = pd.doctor_id', 'left');
        $builder->where('pd.patient_id', $patientId);
        
        return $builder->get()->getResultArray();
    }
}

