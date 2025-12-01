<?php

namespace App\Models;

use CodeIgniter\Model;

class PrescriptionModel extends Model
{
    protected $table            = 'prescriptions';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['patient_id', 'doctor_id', 'encrypted_text', 'key_version'];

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
     * Get prescriptions for a patient
     */
    public function getByPatientId(int $patientId)
    {
        return $this->where('patient_id', $patientId)
                    ->orderBy('created_at', 'DESC')
                    ->findAll();
    }

    /**
     * Get prescriptions by doctor
     */
    public function getByDoctorId(int $doctorId)
    {
        return $this->where('doctor_id', $doctorId)
                    ->orderBy('created_at', 'DESC')
                    ->findAll();
    }

    /**
     * Get prescription with user details
     */
    public function getWithDetails(int $prescriptionId, ?int $patientId = null)
    {
        $builder = $this->db->table('prescriptions p');
        $builder->select('p.*, 
                         d.name as doctor_name, d.email as doctor_email,
                         pt.name as patient_name, pt.email as patient_email');
        $builder->join('users d', 'd.id = p.doctor_id', 'left');
        $builder->join('users pt', 'pt.id = p.patient_id', 'left');
        $builder->where('p.id', $prescriptionId);
        
        if ($patientId !== null) {
            $builder->where('p.patient_id', $patientId);
        }
        
        return $builder->get()->getRowArray();
    }
}

