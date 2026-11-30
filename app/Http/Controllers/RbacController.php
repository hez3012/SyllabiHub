<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Models\PermissionOverride;
use App\Models\RbacDelegation;
use App\Models\RolePermissionDefault;
use App\Support\Audit\AuditService;
use App\Support\Http\ActorContext;
use App\Support\Rbac\PermissionEvaluator;
use App\Support\Rbac\PermissionRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

final class RbacController extends Controller
{
    public function __construct(private readonly PermissionEvaluator $permissions) {}

    public function checklists(Request $request): View
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor && $this->permissions->canEditGlobalChecklists($actor), 403);

        $profile = (string) $request->query('profile', 'faculty');

        if (! in_array($profile, PermissionRegistry::PROFILES, true)) {
            $profile = 'faculty';
        }

        return view('rbac.checklists', [
            'actor' => $actor,
            'profile' => $profile,
            'profiles' => PermissionRegistry::PROFILES,
            'keys' => PermissionRegistry::keys(),
            'categories' => PermissionRegistry::CATEGORY_LABELS,
            'defaults' => RolePermissionDefault::query()
                ->where('profile_key', $profile)
                ->pluck('effect', 'permission_key'),
        ]);
    }

    public function updateChecklists(Request $request): RedirectResponse
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor && $this->permissions->canEditGlobalChecklists($actor), 403);

        $data = $request->validate([
            'profile' => ['required', 'in:faculty,admin,director,superadmin'],
            'permissions' => ['required', 'array'],
            'permissions.*' => ['required', 'in:allow,deny'],
        ]);

        $profile = (string) $data['profile'];
        $changes = [];

        try {
            DB::transaction(function () use ($data, $profile, $actor, &$changes): void {
                foreach ($data['permissions'] as $key => $effect) {
                    if (! PermissionRegistry::has($key) || PermissionRegistry::isProtected($key)) {
                        continue;
                    }

                    $row = RolePermissionDefault::firstOrCreate(
                        ['profile_key' => $profile, 'permission_key' => $key],
                        ['effect' => PermissionRegistry::DENY]
                    );

                    if ($row->effect !== $effect) {
                        $changes[$key] = ['before' => $row->effect, 'after' => $effect];
                        $row->effect = $effect;
                        $row->save();
                    }
                }

                if (! $this->permissions->governancePathIsIntact()) {
                    throw new \RuntimeException('governance_path_broken');
                }

                AuditService::record(
                    'RBAC_CHECKLIST_UPDATED',
                    'rbac.checklist.updated',
                    $actor,
                    ['profile' => $profile, 'changes' => $changes],
                    'success',
                    null,
                    'role_profile',
                    $profile
                );
            });
        } catch (\Throwable) {
            return back()->withErrors([
                'permissions' => 'The change was rejected because it would break the protected Super Admin governance path.',
            ]);
        }

        return redirect()
            ->route('rbac.checklists', ['profile' => $profile])
            ->with('status', 'Permission checklist saved.');
    }

    public function overrides(Request $request): View
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor && $this->permissions->allows($actor, 'rbac.overrides.view'), 403);

        $query = PermissionOverride::query()->latest('id')->limit(100);

        if ($actor['role_key'] === 'admin') {
            $query->whereIn('permission_key', $this->adminKeys());
        }

        return view('rbac.overrides', [
            'actor' => $actor,
            'overrides' => $query->get(),
            'keys' => PermissionRegistry::keys(),
            'categories' => PermissionRegistry::CATEGORY_LABELS,
            'profiles' => PermissionRegistry::PROFILES,
        ]);
    }

    public function storeOverride(Request $request): RedirectResponse
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor && $this->permissions->allows($actor, 'rbac.overrides.manage'), 403);

        $data = $request->validate([
            'target_issuer' => ['required', 'string', 'max:255'],
            'target_subject' => ['required', 'string', 'max:128'],
            'target_role' => ['required', 'in:faculty,admin,director,superadmin'],
            'permission_key' => ['required', 'string'],
            'effect' => ['required', 'in:allow,deny'],
            'expires_at' => ['nullable', 'date', 'after:now'],
            'reason' => ['nullable', 'string', 'max:200'],
        ]);

        if (! PermissionRegistry::has($data['permission_key'])) {
            return back()->withErrors(['permission_key' => 'Unknown permission key.']);
        }

        if ($data['target_issuer'] === $actor['issuer'] && $data['target_subject'] === $actor['subject']) {
            return back()->withErrors(['target_subject' => 'You cannot change your own permissions.']);
        }

        if (! $this->permissions->canManageOverrides($actor, $data['target_role'], $data['permission_key'])) {
            abort(403, 'This override is outside your authority.');
        }

        $delegationId = $actor['role_key'] === 'admin'
            ? $this->permissions->delegationFor($actor, $data['target_role'], $data['permission_key'])?->id
            : null;

        PermissionOverride::create([
            'issuer' => $data['target_issuer'],
            'subject' => $data['target_subject'],
            'role_key' => $data['target_role'],
            'permission_key' => $data['permission_key'],
            'effect' => $data['effect'],
            'grantor_issuer' => $actor['issuer'],
            'grantor_subject' => $actor['subject'],
            'grantor_role_key' => $actor['role_key'],
            'delegation_id' => $delegationId,
            'expires_at' => $data['expires_at'] ?? null,
        ]);

        AuditService::record(
            'RBAC_OVERRIDE_CREATED',
            'rbac.override.created',
            $actor,
            [
                'target_issuer' => $data['target_issuer'],
                'target_subject' => $data['target_subject'],
                'target_role' => $data['target_role'],
                'permission_key' => $data['permission_key'],
                'effect' => $data['effect'],
                'reason' => $data['reason'] ?? null,
            ],
            'success',
            null,
            'permission_override',
            $data['target_role'].':'.$data['permission_key']
        );

        return back()->with('status', 'Account override saved.');
    }

    public function revokeOverride(Request $request, PermissionOverride $override): RedirectResponse
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor && $this->permissions->allows($actor, 'rbac.overrides.manage'), 403);

        if (! $this->permissions->canManageOverrides($actor, $override->role_key, $override->permission_key)) {
            abort(403, 'This override is outside your authority.');
        }

        if ($override->revoked_at === null) {
            $override->forceFill([
                'revoked_at' => now(),
                'revoked_reason' => 'manual',
            ])->save();

            AuditService::record(
                'RBAC_OVERRIDE_REVOKED',
                'rbac.override.revoked',
                $actor,
                [
                    'target_issuer' => $override->issuer,
                    'target_subject' => $override->subject,
                    'target_role' => $override->role_key,
                    'permission_key' => $override->permission_key,
                ],
                'success',
                null,
                'permission_override',
                (string) $override->id
            );
        }

        return back()->with('status', 'Override revoked.');
    }

    public function delegations(Request $request): View
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor && $this->permissions->allows($actor, 'rbac.overrides.delegate'), 403);

        return view('rbac.delegations', [
            'actor' => $actor,
            'delegations' => RbacDelegation::latest('id')->limit(100)->get(),
            'keys' => PermissionRegistry::keys(),
            'categories' => PermissionRegistry::CATEGORY_LABELS,
        ]);
    }

    public function storeDelegation(Request $request): RedirectResponse
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor && $this->permissions->allows($actor, 'rbac.overrides.delegate'), 403);

        $data = $request->validate([
            'delegated_issuer' => ['required', 'string', 'max:255'],
            'delegated_subject' => ['required', 'string', 'max:128'],
            'target_profiles' => ['required', 'array', 'min:1'],
            'target_profiles.*' => ['in:faculty,director,admin'],
            'permission_keys' => ['required', 'string'],
            'modules' => ['nullable', 'string'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ]);

        $permissionKeys = $this->csv($data['permission_keys']);
        $modules = $this->csv($data['modules'] ?? '');

        foreach ($permissionKeys as $key) {
            if (! PermissionRegistry::has($key) || PermissionRegistry::isProtected($key)) {
                return back()->withErrors(['permission_keys' => "Permission '{$key}' cannot be delegated."]);
            }
        }

        $delegation = RbacDelegation::create([
            'grantor_issuer' => $actor['issuer'],
            'grantor_subject' => $actor['subject'],
            'delegated_issuer' => $data['delegated_issuer'],
            'delegated_subject' => $data['delegated_subject'],
            'delegated_role_key' => 'admin',
            'target_profiles' => array_values($data['target_profiles']),
            'permission_keys' => $permissionKeys,
            'modules' => $modules,
            'expires_at' => $data['expires_at'] ?? null,
        ]);

        AuditService::record(
            'RBAC_DELEGATION_CREATED',
            'rbac.delegation.created',
            $actor,
            [
                'delegation_id' => $delegation->id,
                'delegated_subject' => $delegation->delegated_subject,
                'permission_keys' => $permissionKeys,
                'modules' => $modules,
            ],
            'success',
            null,
            'rbac_delegation',
            (string) $delegation->id
        );

        return back()->with('status', 'Delegation created.');
    }

    public function revokeDelegation(Request $request, RbacDelegation $delegation): RedirectResponse
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor && $this->permissions->allows($actor, 'rbac.overrides.delegate'), 403);

        if ($delegation->revoked_at === null) {
            DB::transaction(function () use ($delegation, $actor): void {
                $delegation->forceFill([
                    'revoked_at' => now(),
                    'revoked_reason' => 'manual',
                ])->save();

                PermissionOverride::query()
                    ->where('delegation_id', $delegation->id)
                    ->whereNull('revoked_at')
                    ->update([
                        'revoked_at' => now(),
                        'revoked_reason' => 'delegation_revoked',
                    ]);

                AuditService::record(
                    'RBAC_DELEGATION_REVOKED',
                    'rbac.delegation.revoked',
                    $actor,
                    ['delegation_id' => $delegation->id],
                    'success',
                    null,
                    'rbac_delegation',
                    (string) $delegation->id
                );
            });
        }

        return back()->with('status', 'Delegation revoked.');
    }

    public function history(Request $request): View
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor && $this->permissions->allows($actor, 'rbac.permissions.audit.view'), 403);

        return view('rbac.history', [
            'actor' => $actor,
            'events' => AuditEvent::query()
                ->where('event_key', 'like', 'RBAC_%')
                ->latest('id')
                ->limit(100)
                ->get(),
        ]);
    }

    /**
     * @return list<string>
     */
    private function adminKeys(): array
    {
        return array_values(array_filter(
            array_keys(PermissionRegistry::keys()),
            fn (string $key): bool => PermissionRegistry::isAdminOverrideable($key)
        ));
    }

    /**
     * @return list<string>
     */
    private function csv(string $value): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $value))));
    }
}
