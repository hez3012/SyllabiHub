<?php

namespace App\Http\Controllers;

use App\Support\Http\ActorContext;
use App\Support\Maintenance\MaintenanceService;
use App\Support\Rbac\PermissionEvaluator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Maintenance switches and notices (FoR Module 1).
 */
final class MaintenanceController extends Controller
{
    public function __construct(
        private readonly MaintenanceService $maintenance,
        private readonly PermissionEvaluator $permissions,
    ) {}

    public function index(Request $request): View
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);
        abort_unless($this->permissions->allows($actor, 'maintenance.view'), 403);

        return view('maintenance.index', [
            'actor' => $actor,
            'settings' => $this->maintenance->all(),
            'canManage' => $this->permissions->allows($actor, 'maintenance.manage'),
            'canBypass' => $this->maintenance->canBypass($actor),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);

        if (! $this->permissions->allows($actor, 'maintenance.manage')) {
            abort(403, 'This action is not authorized.');
        }

        $data = $request->validate([
            'notice_enabled' => ['nullable', 'boolean'],
            'notice_message' => ['nullable', 'string', 'max:200'],
            'workspace_readonly' => ['nullable', 'boolean'],
            'public_paused' => ['nullable', 'boolean'],
        ]);

        $this->maintenance->update(
            $actor,
            $request->boolean('notice_enabled'),
            (string) ($data['notice_message'] ?? ''),
            $request->boolean('workspace_readonly'),
            $request->boolean('public_paused'),
        );

        return back()->with('status', 'Maintenance settings saved.');
    }
}
