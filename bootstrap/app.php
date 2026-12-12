<?php

use App\Http\Middleware\AuthenticateApiClient;
use App\Http\Middleware\EnsureDemoMode;
use App\Http\Middleware\EnsureNotBlocked;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\LogSecurityResponses;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(LogSecurityResponses::class);
        $middleware->alias([
            'role' => EnsureRole::class,
            'api.client' => AuthenticateApiClient::class,
        ]);

        // Las cuentas suspendidas pierden el acceso en la siguiente peticion.
        $middleware->web(append: [
            EnsureNotBlocked::class,
            EnsureDemoMode::class,
        ]);
        $middleware->api(prepend: [EnsureDemoMode::class]);

        // Railway termina TLS en su proxy y reenvía X-Forwarded-Proto.
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
