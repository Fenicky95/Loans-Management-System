<?php
/**
 * Enhanced debugging middleware for NativePHP
 */

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DebugNativePHP
{
    public function handle(Request $request, Closure $next)
    {
        // Log every request in NativePHP context
        $isNativePHP = function_exists('Native\\Desktop\\app') || 
                      env('APP_ENV') === 'nativephp' || 
                      php_sapi_name() === 'cli';

        if ($isNativePHP) {
            Log::info('=== NATIVEPHP REQUEST DEBUG ===', [
                'url' => $request->fullUrl(),
                'method' => $request->method(),
                'route' => $request->route() ? $request->route()->getName() : 'no-route',
                'all_input' => $request->all(),
                'files' => $request->allFiles(),
                'headers' => $request->headers->all(),
                'user_agent' => $request->userAgent(),
                'timestamp' => now()->toDateTimeString()
            ]);
        }

        $response = $next($request);

        if ($isNativePHP) {
            Log::info('=== NATIVEPHP RESPONSE DEBUG ===', [
                'status' => $response->getStatusCode(),
                'content_type' => $response->headers->get('content-type'),
                'response_size' => strlen($response->getContent()),
                'timestamp' => now()->toDateTimeString()
            ]);
        }

        return $response;
    }
}
?>