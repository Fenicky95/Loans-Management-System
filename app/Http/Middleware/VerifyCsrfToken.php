<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array<int, string>
     */
    protected $except = [
        'login', // Exclude the default Laravel login POST route for NativePHP/Electron
        '/login', // Exclude the /login path as well
        // You can add NativePHP-specific routes here if needed, e.g.:
        // 'loans/*/receipt/*',
    ];
}
