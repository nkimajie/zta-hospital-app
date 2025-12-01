/**
 * Hospital Portal - Main JavaScript File
 * Zero Trust Architecture - API-driven UI
 */

// Base URL for API calls
const API_BASE = '/api';

/**
 * Fetch with authentication token
 * Helper function for all authenticated API calls
 */
function fetchWithAuth(url, options = {}) {
    const token = localStorage.getItem('token');
    
    if (!token) {
        window.location.href = '/login';
        return Promise.reject('No token found');
    }

    const headers = {
        'Content-Type': 'application/json',
        'Authorization': `Bearer ${token}`,
        ...options.headers
    };

    return fetch(url, {
        ...options,
        headers
    }).then(response => {
        if (response.status === 401) {
            // Token expired or invalid
            localStorage.removeItem('token');
            localStorage.removeItem('user');
            window.location.href = '/login';
            return Promise.reject('Unauthorized');
        }
        return response;
    });
}

/**
 * Login function
 * POST /api/auth/login
 */
function login(event) {
    if (event) {
        event.preventDefault();
    }

    const email = document.getElementById('email').value;
    const password = document.getElementById('password').value;

    const errorDiv = document.getElementById('errorMessage');
    const successDiv = document.getElementById('successMessage');

    // Hide previous messages
    errorDiv.classList.remove('show');
    successDiv.classList.remove('show');

    fetch(`${API_BASE}/auth/login`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            email: email,
            password: password
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            // Store token and user data
            localStorage.setItem('token', data.data.token);
            localStorage.setItem('user', JSON.stringify(data.data.user));

            // Redirect based on role
            const role = data.data.user.role;
            if (role === 'admin') {
                window.location.href = '/admin-dashboard';
            } else if (role === 'doctor') {
                window.location.href = '/doctor-dashboard';
            } else if (role === 'patient') {
                window.location.href = '/patient-dashboard';
            } else {
                window.location.href = '/';
            }
        } else {
            errorDiv.textContent = data.message || 'Login failed';
            errorDiv.classList.add('show');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        errorDiv.textContent = 'An error occurred during login';
        errorDiv.classList.add('show');
    });
}

/**
 * Logout function
 * POST /api/auth/logout
 */
function logout() {
    const token = localStorage.getItem('token');
    
    if (token) {
        fetchWithAuth(`${API_BASE}/auth/logout`, {
            method: 'POST'
        }).catch(error => {
            console.error('Logout error:', error);
        });
    }

    // Clear local storage
    localStorage.removeItem('token');
    localStorage.removeItem('user');
    
    // Redirect to login
    window.location.href = '/login';
}

/**
 * Submit prescription (Doctor only)
 * POST /api/doctor/prescription/create
 */
function submitPrescription(event) {
    if (event) {
        event.preventDefault();
    }

    const patientId = document.getElementById('patient_id').value;
    const prescriptionText = document.getElementById('prescription_text').value;

    const messageDiv = document.getElementById('message');
    messageDiv.classList.remove('show', 'error', 'success');

    fetchWithAuth(`${API_BASE}/doctor/prescription/create`, {
        method: 'POST',
        body: JSON.stringify({
            patient_id: parseInt(patientId),
            text: prescriptionText
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            messageDiv.textContent = 'Prescription created successfully!';
            messageDiv.classList.add('show', 'success');
            
            // Clear form
            document.getElementById('prescriptionForm').reset();
            
            // Hide message after 3 seconds
            setTimeout(() => {
                messageDiv.classList.remove('show');
            }, 3000);
        } else {
            messageDiv.textContent = data.message || 'Failed to create prescription';
            messageDiv.classList.add('show', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        messageDiv.textContent = 'An error occurred while creating the prescription';
        messageDiv.classList.add('show', 'error');
    });
}

/**
 * Fetch patient prescriptions
 * GET /api/patient/prescriptions
 */
function fetchPatientPrescriptions() {
    const prescriptionsList = document.getElementById('prescriptionsList');
    if (!prescriptionsList) {
        console.error('prescriptionsList element not found');
        return;
    }
    
    prescriptionsList.innerHTML = '<div class="loading">Loading prescriptions...</div>';

    fetchWithAuth(`${API_BASE}/patient/prescriptions`)
        .then(async response => {
            const contentType = response.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                // If response is not JSON, get text to see what we got
                const text = await response.text();
                console.error('Non-JSON response received:', text.substring(0, 200));
                throw new Error('Server returned non-JSON response. Check console for details.');
            }
            
            if (!response.ok) {
                return response.json().then(err => {
                    throw new Error(err.message || 'Failed to fetch prescriptions');
                });
            }
            return response.json();
        })
        .then(data => {
            console.log('Prescriptions data:', data); // Debug log
            if (data.status === 'success') {
                if (!data.data || data.data.length === 0) {
                    prescriptionsList.innerHTML = '<div class="empty-state">No prescriptions found</div>';
                    return;
                }

                let html = '';
                data.data.forEach(prescription => {
                    const date = new Date(prescription.created_at).toLocaleString();
                    html += `
                        <div class="prescription-item">
                            <div class="prescription-header">
                                <div class="prescription-doctor">Dr. ${prescription.doctor_name || 'Unknown'}</div>
                                <div class="prescription-date">${date}</div>
                            </div>
                            <div class="prescription-text">${escapeHtml(prescription.text)}</div>
                        </div>
                    `;
                });
                prescriptionsList.innerHTML = html;
            } else {
                prescriptionsList.innerHTML = `<div class="empty-state">Error: ${data.message || 'Failed to load prescriptions'}</div>`;
            }
        })
        .catch(error => {
            console.error('Error fetching prescriptions:', error);
            prescriptionsList.innerHTML = `<div class="empty-state">Error: ${error.message || 'Failed to load prescriptions'}</div>`;
        });
}

/**
 * Helper function to escape HTML
 */
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

/**
 * Check authentication on page load
 * Redirect to login if no token
 */
document.addEventListener('DOMContentLoaded', function() {
    // Skip auth check on login page
    if (window.location.pathname === '/login' || window.location.pathname === '/') {
        return;
    }

    const token = localStorage.getItem('token');
    if (!token) {
        window.location.href = '/login';
    }
});

