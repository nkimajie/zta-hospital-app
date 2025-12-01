<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'Home::index');

// Public routes
$routes->get('/login', 'Home::login');
$routes->get('/doctor-dashboard', 'Home::doctorDashboard');
$routes->get('/patient-dashboard', 'Home::patientDashboard');
$routes->get('/admin-dashboard', 'Home::adminDashboard');

// API Routes
$routes->group('api', ['namespace' => 'App\Controllers\Api'], function($routes) {
    // Auth routes (no auth required)
    $routes->post('auth/login', 'AuthController::login');
    $routes->post('auth/logout', 'AuthController::logout', ['filter' => 'auth']);
    
    // Doctor routes (require auth + doctor role)
    $routes->post('doctor/prescription/create', 'PrescriptionController::create', ['filter' => 'auth']);
    
    // Patient routes (require auth + patient role)
    $routes->get('patient/prescriptions', 'PatientController::prescriptions', ['filter' => 'auth']);
    
    // Admin routes (require auth + admin role)
    $routes->get('admin/users', 'AdminController::users', ['filter' => 'auth']);
    $routes->get('admin/logs', 'AdminController::logs', ['filter' => 'auth']);
});
