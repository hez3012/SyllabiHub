<?php

namespace App\Http\Controllers;

use App\Models\MaintenanceNotice;
use App\Models\SystemSetting;
use App\Support\Audit\SyllabiHubAudit;
use App\Support\Http\ActorContext;
use App\Support\Rbac\PermissionEvaluator;
use App\Support\Rbac\PermissionRegistry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Module 6 — SyllabiHub-owned maintenance notices and read-only mode.
 *
 * Never touches FRRS maintenance. The read-only switch blocks non-GET
 * SyllabiHub writes through `frrs.writable`; holders of the protected
 * `maintenance.bypass` permission are exempt.
 */
final class MaintenanceController extends Controller
{
    public function __construct(private readonly PermissionEvaluator $permissions) {}

    public function index(Request $request): View
    {
        $actor = ActorContext::actor($request, $this->permissions);

        return view('maintenance.index', [
            'actor' => $actor,
            'profile' => $this->profile($actor),
            'notices' => MaintenanceNotice::query()->latest('id')->paginate(20),
            'readOnly' => SystemSetting::value('maintenance.read_only', '0') === '1',
            'message' => SystemSetting::value('maintenance.message', ''),
            'canManage' => $this->allowed($request, 'maintenance.manage'),
            'canBypass' => $this->allowed($request, 'maintenance.bypass'),
            'visibleNotices' => MaintenanceNotice::query()->currentlyVisible()->latest('id')->limit(5)->get(),
        ]);
    }

    public function storeNotice(Request $request): RedirectResponse
    {
        $actor = ActorContext::actor($request, $this->permissions);
        $this->requireManage($request);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:4000'],
            'severity' => ['required', 'in:info,warning,critical'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
        ]);

        $notice = MaintenanceNotice::create([
            ...$data,
            'is_active' => true,
            'created_by_subject' => $actor['subject'],
        ]);

        SyllabiHubAudit::record('AUD-601', 'maintenance.notice.created', 'success', $request, $actor, 'maintenance_notice', (string) $notice->id);

        return redirect('/maintenance')->with('status', 'Maintenance notice published.');
    }

    public function toggleNotice(Request $request, MaintenanceNotice $notice): RedirectResponse
    {
        $actor = ActorContext::actor($request, $this->permissions);
        $this->requireManage($request);

        $notice->update(['is_active' => ! $notice->is_active]);

        SyllabiHubAudit::record(
            'AUD-601',
            'maintenance.notice.toggled',
            'success',
            $request,
            $actor,
            'maintenance_notice',
            (string) $notice->id,
            null,
            ['is_active' => $notice->is_active]
        );

        return redirect('/maintenance')->with('status', 'Notice visibility updated.');
    }

    public function updateMode(Request $request): RedirectResponse
    {
        $actor = ActorContext::actor($request, $this->permissions);
        $this->requireManage($request);

        $data = $request->validate([
            'read_only' => ['nullable', 'boolean'],
            'message' => ['nullable', 'string', 'max:500'],
        ]);

        SystemSetting::query()->updateOrCreate(
            ['key' => 'maintenance.read_only'],
            ['value' => $request->boolean('read_only') ? '1' : '0', 'updated_by_subject' => $actor['subject']]
        );

        SystemSetting::query()->updateOrCreate(
            ['key' => 'maintenance.message'],
            ['value' => (string) ($data['message'] ?? ''), 'updated_by_subject' => $actor['subject']]
        );

        SyllabiHubAudit::record(
            'AUD-602',
            'maintenance.mode.updated',
            'success',
            $request,
            $actor,
            'system_setting',
            'maintenance.read_only',
            null,
            ['read_only' => $request->boolean('read_only')]
        );

        return redirect('/maintenance')->with('status', 'Maintenance mode updated.');
    }

    private function requireManage(Request $request): void
    {
        if (! $this->allowed($request, 'maintenance.manage')) {
            SyllabiHubAudit::record('PERMISSION_DENIED', 'maintenance.manage', 'denied', $request, ActorContext::actor($request, $this->permissions), 'maintenance', null, 'permission_denied');
            abort(403, 'Maintenance management is not authorized for the current profile.');
        }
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
