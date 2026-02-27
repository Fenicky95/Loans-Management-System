<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\DB;

class RefreshDatabaseConnection
{
    public function handle($request, Closure $next)
    {
        // Use session or default connection
        $database = session('user_database', 'sqlite');
        DB::purge($database);
        DB::reconnect($database);
        return $next($request);
    }
}
