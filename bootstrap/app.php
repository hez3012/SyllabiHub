<?php

use App\Http\Middleware\EnforceMaintenance;
use App\Http\Middleware\EnsureFrrsContextIsValid;
use App\Http\Middleware\EnsureModuleAccess;
use App\Http\Middleware\EnsurePermission;
use App\Http\Middleware\FinalizeFrrsHandoff;
use App\Http\Middleware\SyllabiHubRequestForgery;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Runs around the web stack, so its response path executes after
        // StartSession has persisted the regenerated session.
        $middleware->prepend(FinalizeFrrsHandoff::class);

        $middleware->web(replace: [
            PreventRequestForgery::class => SyllabiHubRequestForgery::class,
        ]);

        $middleware->alias([
            'frrs.context' => EnsureFrrsContextIsValid::class,
            'frrs.permission' => EnsurePermission::class,
            'frrs.module' => EnsureModuleAccess::class,
            'maintenance' => EnforceMaintenance::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
