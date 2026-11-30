<?php

namespace App\Http\Middleware;

use App\Support\Audit\SyllabiHubAudit;
use App\Support\Rbac\PermissionEvaluator;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class EnsurePermission
{
    public function __construct(private readonly PermissionEvaluator $permissions) {}

    public function handle(Request $request, Closure $next, string $permissionKey)
    {
        $actor = $request->attributes->get('syllabihub.actor');
        $effective = $request->attributes->get('syllabihub.effective');

        if (! is_array($effective)) {
            $actor = $this->permissions->subjectFromRequest($request);
            $effective = $this->permissions->effectivePermissions($actor);
        }

        if (! in_array($permissionKey, $effective, true)) {
            SyllabiHubAudit::record(
                'PERMISSION_DENIED',
                $permissionKey,
                'denied',
                $request,
                $actor,
                'permission',
                $permissionKey,
                'permission_denied'
            );

            throw new HttpException(403, 'This SyllabiHub permission is not granted.');
        }

        return $next($request);
    }
}
