<?php

namespace App\Http\Controllers;

use App\Models\SystemSetting;
use App\Support\Audit\SyllabiHubAudit;
use App\Support\Http\ActorContext;
use App\Support\Rbac\PermissionEvaluator;
use App\Support\Rbac\PermissionRegistry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Module 8 — SyllabiHub-owned configuration only.
 *
 * A strict allow-list prevents this surface from ever reading or writing
 * credentials, keys, FRRS settings or arbitrary application configuration.
 */
final class SettingsController extends Controller
{
    public function __construct(private readonly PermissionEvaluator $permissions) {}

    public function index(Request $request): View
    {
        $actor = ActorContext::actor($request, $this->permissions);

        return view('settings.index', [
            'actor' => $actor,
            'profile' => $this->profile($actor),
            'settings' => collect(SystemSetting::ALLOWED)->mapWithKeys(
                fn (string $key): array => [$key => SystemSetting::value($key, '')]
            ),
            'canManage' => $this->allowed($request, 'system_config.manage'),
            'environment' => [
                'Application environment' => app()->environment(),
                'Locale / timezone' => config('app.locale').' / '.config('app.timezone'),
                'Session driver' => (string) config('session.driver'),
                'Session cookie' => (string) config('session.cookie'),
                'FRRS integration' => config('services.frrs.enabled') ? 'Enabled in this process' : 'Disabled in this process',
                'Submission endpoint' => config('services.frrs.submission_endpoint') ? 'Configured' : 'Not configured (receipt cannot be verified)',
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $actor = ActorContext::actor($request, $this->permissions);

        if (! $this->allowed($request, 'system_config.manage')) {
            SyllabiHubAudit::record('PERMISSION_DENIED', 'system_config.manage', 'denied', $request, $actor, 'system_setting', null, 'permission_denied');
            abort(403, 'System configuration management is not authorized for the current profile.');
        }

        $data = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*.key' => ['required', 'string', Rule::in(SystemSetting::ALLOWED)],
            'settings.*.value' => ['nullable', 'string', 'max:2000'],
        ]);

        $changes = [];

        foreach ($data['settings'] as $row) {
            $key = (string) $row['key'];
            $value = (string) ($row['value'] ?? '');
            $current = SystemSetting::value($key, '');

            if ($current !== $value) {
                SystemSetting::query()->updateOrCreate(
                    ['key' => $key],
                    ['value' => $value, 'updated_by_subject' => $actor['subject']]
                );
                $changes[] = ['key' => $key, 'from' => $current, 'to' => $value];
            }
        }

        SyllabiHubAudit::record(
            'AUD-801',
            'system_config.updated',
            'success',
            $request,
            $actor,
            'system_setting',
            'allow_list',
            null,
            ['changes' => $changes]
        );

        return redirect('/settings')->with('status', 'SyllabiHub configuration updated.');
    }

    private function allowed(Request $request, string $permission): bool
    {
        return in_array($permission, ActorContext::effective($request, $this->permissions), true);
    }

    private function profile(array $actor): string
    {
        return PermissionRegistry::PROFILES[$actor['role_key']] ?? $actor['role_key'];
    }
}
