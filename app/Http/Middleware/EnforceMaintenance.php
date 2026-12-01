<?php

namespace App\Http\Middleware;

use App\Support\Http\ActorContext;
use App\Support\Maintenance\MaintenanceService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies the maintenance switches.
 *
 * `maintenance:writes` blocks state-changing requests while the workspace is
 * read-only, except for profiles with `maintenance.bypass`.
 * `maintenance:public` closes the public catalogue.
 */
final class EnforceMaintenance
{
    public function __construct(private readonly MaintenanceService $maintenance) {}

    public function handle(Request $request, Closure $next, string $mode = 'writes'): Response
    {
        if ($mode === 'public') {
            if ($this->maintenance->publicPaused()) {
                return response()->view('maintenance.paused', [], 503);
            }

            return $next($request);
        }

        if (! $this->maintenance->workspaceReadOnly() || $request->isMethodSafe()) {
            return $next($request);
        }

        $actor = ActorContext::fromRequest($request);

        if ($actor !== null && $this->maintenance->canBypass($actor)) {
            return $next($request);
        }

        $message = 'SyllabiHub is in read-only maintenance mode. Nothing can be saved right now.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 423);
        }

        return back()->with('error', $message);
    }
}
