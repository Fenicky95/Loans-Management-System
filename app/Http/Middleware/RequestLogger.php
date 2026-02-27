<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class RequestLogger
{
    public function handle(Request $request, Closure $next)
    {
        // Log every request that hits Laravel
        $logData = [
            'method' => $request->getMethod(),
            'url' => $request->url(),
            'path' => $request->path(),
            'query' => $request->query(),
            'headers' => $request->headers->all(),
            'timestamp' => now()->format('Y-m-d H:i:s')
        ];
        
        Log::info('REQUEST_RECEIVED', $logData);
        
        // Also write to a dedicated file for debugging
        file_put_contents(
            storage_path('logs/request_debug.txt'),
            "[" . now()->format('Y-m-d H:i:s') . "] " . 
            $request->getMethod() . " " . $request->path() . "\n",
            FILE_APPEND | LOCK_EX
        );

        return $next($request);
    }
}