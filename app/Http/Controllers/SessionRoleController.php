<?php

namespace App\Http\Controllers;

use App\Models\AuthContext;
use App\Support\Audit\AuditService;
use App\Support\Frrs\FrrsClient;
use App\Support\Frrs\RoleDirectory;
use App\Support\Http\ActorContext;
use App\Support\Modules\ModuleRegistry;
use App\Support\Rbac\PermissionEvaluator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Role switching inside SyllabiHub (DEC-178).
 *
 * SyllabiHub never decides which roles exist: the list and the switch both come
 * from FRRS, and FRRS rewrites its own session role so `Go back to FRRS` lands
 * on the role the user chose here.
 */
final class SessionRoleController extends Controller
{
    private const PROFILES = ['faculty', 'admin', 'director', 'superadmin'];

    public function __construct(
        private readonly FrrsClient $frrs,
        private readonly RoleDirectory $directory,
        private readonly PermissionEvaluator $permissions,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);

        $roles = $this->directory->for($actor);

        abort_unless($this->directory->canSwitch($roles), 403);

        return response()->json(['data' => $roles]);
    }

    public function switch(Request $request): RedirectResponse
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);

        $roles = $this->directory->for($actor);

        if (! $this->directory->canSwitch($roles)) {
            return back()->with('error', 'This FRRS account has no other role to switch to.');
        }

        $data = $request->validate([
            'role_id' => ['required', 'integer'],
        ]);

        $available = collect($this->directory->for($actor))
            ->firstWhere('role_id', (int) $data['role_id']);

        if ($available === null) {
            return back()->with('error', 'That role is not available for your FRRS account.');
        }

        if (! $this->directory->allowed($actor, $available['role_key'])) {
            return back()->with('error', 'That role is not enabled for SyllabiHub.');
        }

        try {
            $result = $this->frrs->switchRole($actor['context_id'], (int) $data['role_id']);
        } catch (\Throwable $exception) {
            return back()->with(
                'error',
                'We could not switch your role. FRRS did not allow it, so your current role is unchanged.',
            );
        }

        if (! in_array($result['role_key'], self::PROFILES, true)) {
            return back()->with('error', 'That FRRS role has no SyllabiHub profile.');
        }

        $context = AuthContext::find($actor['context_db_id']);

        if ($context === null) {
            return back()->with('error', 'Your SyllabiHub session could not be updated.');
        }

        $previous = (string) $context->role_key;
        $context->update(['role_key' => $result['role_key']]);

        $this->directory->forget();

        AuditService::record(
            'FRRS_ROLE_SWITCHED',
            'Switch the SyllabiHub profile with the FRRS role',
            [
                'issuer' => $actor['issuer'],
                'subject' => $actor['subject'],
                'role_key' => $result['role_key'],
            ],
            ['from' => $previous, 'to' => $result['role_key']],
            resourceType: 'auth_context',
            resourceRef: (string) $context->id,
        );

        // Land on the new role's home page, never on the module overview.
        $landing = ModuleRegistry::landingFor(
            [...$actor, 'role_key' => $result['role_key']],
            $this->permissions,
        );

        return redirect()
            ->to($landing)
            ->with('status', 'You are now using SyllabiHub as '.ucfirst($result['role_key']).'.');
    }
}
