<?php

namespace App\Http\Middleware;

use App\Support\Audit\SyllabiHubAudit;
use App\Support\Http\ActorContext;
use App\Support\Modules\ModuleRegistry;
use App\Support\Rbac\PermissionEvaluator;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Module-level authorization gate for the nine approved modules.
 *
 * The route parameter names the module; the actor must hold at least one of
 * that module's access keys. Individual actions are rechecked by their own
 * controller/middleware, so a module landing page can never be used to reach an
 * action the profile does not hold.
 */
final class EnsureModuleAccess
{
    public function __construct(private readonly PermissionEvaluator $permissions) {}

    public function handle(Request $request, Closure $next, ?string $moduleKey = null)
    {
        $moduleKey = $moduleKey ?? (string) $request->route('module');

        if (! ModuleRegistry::has($moduleKey)) {
            throw new NotFoundHttpException('Unknown SyllabiHub module.');
        }

        $actor = ActorContext::actor($request, $this->permissions);
        $effective = ActorContext::effective($request, $this->permissions);
        $hasDelegation = $actor !== null
            && $actor['role_key'] === 'admin'
            && $this->permissions->activeDelegationsForActor($actor) !== [];

        if (! ModuleRegistry::allowsForActor($effective, $moduleKey, $hasDelegation)) {
            SyllabiHubAudit::record(
                'MODULE_ACCESS_DENIED',
                'module.access',
                'denied',
                $request,
                $actor,
                'module',
                $moduleKey,
                'permission_denied'
            );

            throw new HttpException(403, 'This SyllabiHub module is not authorized for the current profile.');
        }

        return $next($request);
    }
}
