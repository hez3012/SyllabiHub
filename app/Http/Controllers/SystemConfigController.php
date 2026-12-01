<?php

namespace App\Http\Controllers;

use App\Support\Configuration\ConfigurationService;
use App\Support\Http\ActorContext;
use App\Support\Rbac\PermissionEvaluator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Allow-listed configuration and read-only status (FoR Module 1, Phase 11C).
 */
final class SystemConfigController extends Controller
{
    public function __construct(
        private readonly ConfigurationService $configuration,
        private readonly PermissionEvaluator $permissions,
    ) {}

    public function index(Request $request): View
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);

        if (! $this->permissions->allows($actor, 'system_config.view')) {
            abort(403, 'This action is not authorized.');
        }

        return view('system-config.index', [
            'actor' => $actor,
            'status' => $this->configuration->status(),
            'values' => $this->configuration->values(),
            'canManage' => $this->permissions->allows($actor, 'system_config.manage'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor, 403);

        if (! $this->permissions->allows($actor, 'system_config.manage')) {
            abort(403, 'This action is not authorized.');
        }

        $data = $request->validate([
            'public_intro' => ['required', 'string', 'max:300'],
            'support_contact' => ['required', 'string', 'max:120'],
            'workspace_intro' => ['required', 'string', 'max:300'],
        ]);

        $this->configuration->update($actor, $data);

        return back()->with('status', 'Configuration saved.');
    }
}
