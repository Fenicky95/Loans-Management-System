<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;

class PropagateApiTokenOnRedirects
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if ($response instanceof RedirectResponse) {
            // Try to read api_token from bearer, query, or input
            $token = $request->bearerToken() ?: $request->query('api_token') ?: $request->input('api_token');
            if ($token) {
                try {
                    $target = $response->getTargetUrl();
                    // Normalize to absolute URL for parsing
                    $url = str_starts_with($target, 'http') ? $target : url($target);
                    $parsed = parse_url($url);
                    $query = [];
                    if (!empty($parsed['query'])) parse_str($parsed['query'], $query);
                    if (!isset($query['api_token'])) {
                        $query['api_token'] = $token;
                        $rebuilt = ($parsed['scheme'] ?? 'http') . '://' . ($parsed['host'] ?? $request->getHost());
                        if (!empty($parsed['port'])) $rebuilt .= ':' . $parsed['port'];
                        $rebuilt .= ($parsed['path'] ?? '/');
                        $rebuilt .= '?' . http_build_query($query);
                        if (!empty($parsed['fragment'])) $rebuilt .= '#' . $parsed['fragment'];
                        $response->setTargetUrl($rebuilt);
                    }
                } catch (\Throwable $e) {
                    // Silently ignore on failures to avoid breaking the redirect
                }
            }
        }

        return $response;
    }
}

