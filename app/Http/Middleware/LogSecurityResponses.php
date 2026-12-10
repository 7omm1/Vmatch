<?php

namespace App\Http\Middleware;

use App\Support\SecurityLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogSecurityResponses
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (in_array($response->getStatusCode(), [403, 429], true)) {
            SecurityLogger::record(
                $response->getStatusCode() === 403 ? 'access_denied' : 'rate_limited',
                $request,
                ['status' => $response->getStatusCode()],
            );
        }

        return $response;
    }
}
