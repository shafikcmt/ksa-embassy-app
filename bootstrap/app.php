<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Behind a TLS-terminating reverse proxy (Docker / nginx / Cloudflare) the app must trust
        // X-Forwarded-Proto/Host, otherwise url()/route() build http:// links and the browser blocks
        // fetch() calls from the https page ("ERP search unavailable").
        $middleware->trustProxies(at: '*');
        // Browser-extension API authenticates with a bearer token, not a session cookie.
        $middleware->validateCsrfTokens(except: ['ext-api/*']);
        $middleware->alias([
            'super-admin'         => \App\Http\Middleware\EnsureSuperAdmin::class,
            'agency-access'       => \App\Http\Middleware\EnsureAgencyAccess::class,
            'active-subscription' => \App\Http\Middleware\EnsureActiveSubscription::class,
            'page-access'         => \App\Http\Middleware\EnsurePageAccess::class,
            'ext-token'           => \App\Http\Middleware\AuthenticateExtensionToken::class,
            'pl-unlocked'         => \App\Http\Middleware\EnsurePlUnlocked::class,
            'role'                => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission'          => \Spatie\Permission\Middleware\PermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Logout with a stale CSRF token (session already expired) → just go to the login page.
        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, \Illuminate\Http\Request $request) {
            if ($request->is('logout')) {
                return redirect()->route('login');
            }
        });
    })->create();
