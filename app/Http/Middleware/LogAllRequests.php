<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class LogAllRequests
{
    /**
     * Handle an incoming request and log everything for debugging
     */
    public function handle(Request $request, Closure $next)
    {
        // Log EVERY request with full details
        Log::info('=== REQUEST INTERCEPTED ===', [
            'timestamp' => now()->toDateTimeString(),
            'method' => $request->method(),
            'url' => $request->url(),
            'full_url' => $request->fullUrl(),
            'path' => $request->path(),
            'user_agent' => $request->header('User-Agent'),
            'ip' => $request->ip(),
            'headers' => $request->headers->all(),
            'input' => $request->all(),
            'files' => array_keys($request->allFiles()),
            'has_session' => $request->hasSession(),
            'session_id' => $request->hasSession() ? $request->session()->getId() : null,
            'is_secure' => $request->secure(),
            'server' => $request->server()
        ]);

        $response = $next($request);

        // Log response details too
        Log::info('=== RESPONSE SENT ===', [
            'status_code' => $response->getStatusCode(),
            'redirect_url' => $response instanceof \Illuminate\Http\RedirectResponse ? $response->getTargetUrl() : null,
            'timestamp' => now()->toDateTimeString()
        ]);

        return $response;
    }
}