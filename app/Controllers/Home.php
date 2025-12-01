<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

class Home extends BaseController
{
    public function index()
    {
        // Redirect to login by default
        return redirect()->to('/login');
    }

    public function login(): string
    {
        return view('login');
    }

    public function doctorDashboard(): string
    {
        return view('doctor_dashboard');
    }

    public function patientDashboard(): string
    {
        return view('patient_dashboard');
    }

    public function adminDashboard(): string
    {
        return view('admin_dashboard');
    }
}
