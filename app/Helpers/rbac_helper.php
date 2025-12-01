<?php

/**
 * Role-Based Access Control Helper Functions
 */

if (!function_exists('hasRole')) {
    /**
     * Check if user has a specific role
     *
     * @param array|null $user User array from database
     * @param string|array $roles Role(s) to check
     * @return bool
     */
    function hasRole($user, $roles): bool
    {
        if (!$user || !isset($user['role'])) {
            return false;
        }
        
        if (is_array($roles)) {
            return in_array($user['role'], $roles);
        }
        
        return $user['role'] === $roles;
    }
}

if (!function_exists('requireRole')) {
    /**
     * Require user to have a specific role, return error response if not
     *
     * @param array|null $user User array from database
     * @param string|array $roles Required role(s)
     * @return \CodeIgniter\HTTP\ResponseInterface|null Returns error response if role check fails, null if passes
     */
    function requireRole($user, $roles)
    {
        if (!hasRole($user, $roles)) {
            return service('response')->setJSON([
                'status' => 'error',
                'message' => 'Insufficient permissions. Required role: ' . (is_array($roles) ? implode(' or ', $roles) : $roles)
            ])->setStatusCode(403);
        }
        
        return null;
    }
}

if (!function_exists('isAdmin')) {
    /**
     * Check if user is admin
     *
     * @param array|null $user User array from database
     * @return bool
     */
    function isAdmin($user): bool
    {
        return hasRole($user, 'admin');
    }
}

if (!function_exists('isDoctor')) {
    /**
     * Check if user is doctor
     *
     * @param array|null $user User array from database
     * @return bool
     */
    function isDoctor($user): bool
    {
        return hasRole($user, 'doctor');
    }
}

if (!function_exists('isPatient')) {
    /**
     * Check if user is patient
     *
     * @param array|null $user User array from database
     * @return bool
     */
    function isPatient($user): bool
    {
        return hasRole($user, 'patient');
    }
}

