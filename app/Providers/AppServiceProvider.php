<?php

namespace App\Providers;

use App\Support\Http\ActorContext;
use App\Support\Modules\ModuleRegistry;
use App\Support\Rbac\PermissionEvaluator;
use App\Support\Rbac\PermissionRegistry;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // The shell navigation is derived from the same authoritative evaluator
        // as the routes. Links are a convenience only: every destination is
        // re-authorized on its own request.
        View::composer('layouts.app', function ($view): void {
            $request = request();
            $evaluator = app(PermissionEvaluator::class);

            $actor = $request === null ? null : ActorContext::actor($request, $evaluator);
            $effective = $request === null ? [] : ActorContext::effective($request, $evaluator);
            $hasDelegation = $actor !== null
                && $actor['role_key'] === 'admin'
                && $evaluator->activeDelegationsForActor($actor) !== [];

            $view->with([
                'navActor' => $actor,
                'navProfile' => $actor === null
                    ? 'Unknown'
                    : (PermissionRegistry::PROFILES[$actor['role_key']] ?? $actor['role_key']),
                'navModules' => ModuleRegistry::MODULES,
                'navAccessibleModules' => array_keys(ModuleRegistry::accessibleForActor($effective, $hasDelegation)),
                'navEffective' => $effective,
                'navHasDelegation' => $hasDelegation,
            ]);
        });
    }
}
