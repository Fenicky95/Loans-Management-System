<?php

use Illuminate\Support\Facades\Auth;

/**
 * Check if the current user has admin access.
 * Returns a redirect response if access is denied, or null if access is granted.
 */
if (!function_exists('checkAdminAccess')) {
    function checkAdminAccess() {
        if (!Auth::check()) {
            return redirect('/login')->with('error', 'Please login to access this page.');
        }
        
        if (!Auth::user()->isAdmin()) {
            return redirect('/client-details')->with('error', 'Access denied. Administrator privileges required.');
        }
        
        return null; // No redirect needed, access granted
    }
}
