<?php

namespace App\Http\Middleware;

use App\Support\Http\ActorContext;
use App\Support\Rbac\PermissionEvaluator;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsurePermission
{
    public function __construct(private readonly PermissionEvaluator $permissions) {}

    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $actor = ActorContext::fromRequest($request);

        if (! $actor || ! $this->permissions->allows($actor, $permission)) {
            abort(403, 'This action is not authorized.');
        }

        return $next($request);
    }
}
