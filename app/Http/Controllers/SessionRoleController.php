<?php

namespace App\Http\Controllers;

use App\Models\AuthContext;
use App\Support\Audit\AuditService;
use App\Support\Frrs\FrrsClient;
use App\Support\Http\ActorContext;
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

    public function __construct(private readonly FrrsClient $frrs) {}

    public function index(Request $request): JsonResponse
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);

        try {
            $roles = $this->frrs->roles($actor['context_id']);
        } catch (\Throwable) {
            return response()->json([
                'data' => [],
                'error' => 'FRRS could not list your roles right now.',
            ], 502);
        }

        return response()->json(['data' => $roles]);
    }

    public function switch(Request $request): RedirectResponse
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);

        $data = $request->validate([
            'role_id' => ['required', 'integer'],
        ]);

        try {
            $result = $this->frrs->switchRole($actor['context_id'], (int) $data['role_id']);
        } catch (\Throwable $exception) {
            return back()->with('error', 'Could not switch role. '.$exception->getMessage());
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

        return redirect()
            ->route('modules.index')
            ->with('status', 'You are now using SyllabiHub as '.ucfirst($result['role_key']).'.');
    }
}
