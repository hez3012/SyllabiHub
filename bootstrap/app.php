<?php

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
        // Approach B finalization (contract 5.10.1, D-49). Prepending to the
        // web group makes this middleware wrap StartSession, so activation runs
        // on the response path only after the standard session save.
        $middleware->web(prepend: [
            \App\Http\Middleware\FinalizeFrrsHandoff::class,
        ]);

        // Contract 5.15 (D-42, OPEN-029). Replace the framework CSRF
        // middleware with a SyllabiHub-owned cookie name so FRRS and
        // SyllabiHub cannot overwrite or expire each other's CSRF token.
        // CSRF verification itself is unchanged and remains enabled.
        $middleware->web(replace: [
            \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class
                => \App\Http\Middleware\SyllabiHubRequestForgery::class,
        ]);

        // Route-level authorization gate for protected SyllabiHub requests.
        $middleware->alias([
            'frrs.context' => \App\Http\Middleware\EnsureFrrsContextIsValid::class,
            'frrs.permission' => \App\Http\Middleware\EnsurePermission::class,
            'frrs.module' => \App\Http\Middleware\EnsureModuleAccess::class,
            'frrs.writable' => \App\Http\Middleware\EnsureWritable::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
