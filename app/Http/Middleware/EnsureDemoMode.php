<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDemoMode
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('app.demo_mode')) {
            abort_if($request->user()?->email === User::DEMO_ADMIN_EMAIL && ! $request->routeIs('logout'), 403);

            return $next($request);
        }

        abort_if($request->is('api/*'), 403, 'La API está desactivada en la demo.');
        abort_unless(
            $request->isMethodSafe() || $request->routeIs('logear'),
            403,
            'La demo pública es de solo lectura.',
        );

        return $next($request);
    }
}
