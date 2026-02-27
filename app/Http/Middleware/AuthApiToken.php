<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class AuthApiToken
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken();

        if (!$token) {
            $token = $request->query('api_token');
        }

        if (!$token) {
            // Also accept api_token from POST/GET body
            $token = $request->input('api_token');
        }

        if (!$token) {
            $token = session('api_token');
        }

        if ($token) {
            // Explicitly use the 'nativephp' database connection for token lookup
            $user = User::on('nativephp')->where('api_token', hash('sha256', $token))->first();

            if ($user) {
                Auth::login($user);
                session(['api_token' => $token]);
                return $next($request);
            }
            \Log::warning('AuthApiToken: token provided but user not found', [
                'path' => $request->path(),
                'has_token' => true,
                'query_sample' => substr($request->getQueryString() ?? '', 0, 200),
            ]);
        }
        \Log::info('AuthApiToken: unauthorized, no valid token detected', [
            'path' => $request->path(),
            'query' => $request->query(),
            'has_bearer' => (bool) $request->bearerToken(),
            'has_query_token' => (bool) $request->query('api_token'),
            'has_input_token' => (bool) $request->input('api_token'),
        ]);
        return redirect('/login')->with('error', 'Unauthorized. Please login again.');
    }
}
