<?php

namespace App\Http\Middleware;

use App\Models\SystemSetting;
use App\Support\Http\ActorContext;
use App\Support\Rbac\PermissionEvaluator;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks SyllabiHub writes while maintenance read-only mode is on.
 *
 * The protected `maintenance.bypass` permission is the only exemption, so an
 * authorized Super Admin can still restore normal operation. Reads, the
 * FRRS integration endpoints and the public catalogue remain available.
 */
final class EnsureWritable
{
    public function __construct(private readonly PermissionEvaluator $permissions) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethodSafe()) {
            return $next($request);
        }

        if (SystemSetting::value('maintenance.read_only', '0') !== '1') {
            return $next($request);
        }

        $effective = ActorContext::effective($request, $this->permissions);

        if (in_array('maintenance.bypass', $effective, true)) {
            return $next($request);
        }

        return response()->view('maintenance.read-only', [
            'message' => SystemSetting::value('maintenance.message', 'SyllabiHub is temporarily read-only.'),
        ], 503);
    }
}
