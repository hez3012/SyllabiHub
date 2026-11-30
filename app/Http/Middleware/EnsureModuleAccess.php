<?php

namespace App\Http\Middleware;

use App\Support\Http\ActorContext;
use App\Support\Modules\ModuleRegistry;
use App\Support\Rbac\PermissionEvaluator;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureModuleAccess
{
    public function __construct(private readonly PermissionEvaluator $permissions) {}

    public function handle(Request $request, Closure $next, string $module): Response
    {
        if (! ModuleRegistry::has($module)) {
            abort(404);
        }

        $actor = ActorContext::fromRequest($request);

        if (! $actor) {
            abort(403, 'This module is not available.');
        }

        foreach (ModuleRegistry::keysFor($module) as $key) {
            if ($this->permissions->allows($actor, $key)) {
                return $next($request);
            }
        }

        abort(403, 'This module is not available.');
    }
}
