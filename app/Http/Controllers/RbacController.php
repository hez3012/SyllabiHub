<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Models\ExternalIdentity;
use App\Models\PermissionOverride;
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
    /**
     * The user checklist may only adjust these profiles. Admin and Super Admin
     * permissions are locked and are managed only through the role checklist.
     */
    private const USER_MANAGEABLE_ROLES = ['faculty', 'director'];

    public function __construct(private readonly PermissionEvaluator $permissions) {}

    /**
     * The Admin and Super Admin role checklists are locked. They may only be
     * changed by a deliberate code decision, never from the UI.
     */
    private const LOCKED_PROFILES = ['admin', 'superadmin'];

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
            'profileLocked' => in_array($profile, self::LOCKED_PROFILES, true),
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

        if (in_array($profile, self::LOCKED_PROFILES, true)) {
            return back()->with('error', 'The Admin and Super Admin permissions are locked. Only Faculty and Director can be changed here.');
        }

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

    public function users(Request $request): View
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor && $this->permissions->allows($actor, 'rbac.overrides.view'), 403);

        $identities = ExternalIdentity::query()
            ->with(['contexts' => fn ($query) => $query->orderByDesc('id')])
            ->orderByDesc('last_seen_at')
            ->limit(200)
            ->get();

        return view('rbac.users', [
            'actor' => $actor,
            'identities' => $identities,
        ]);
    }

    public function userPermissions(Request $request, ExternalIdentity $identity): View|RedirectResponse
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor && $this->permissions->allows($actor, 'rbac.overrides.view'), 403);

        $roles = $identity->contexts
            ->pluck('role_key')
            ->filter()
            ->unique()
            ->intersect(self::USER_MANAGEABLE_ROLES)
            ->values();

        if ($roles->isEmpty()) {
            return redirect()
                ->route('rbac.users')
                ->with('error', 'Only Faculty and Director accounts can be adjusted here. Admin and Super Admin permissions are locked.');
        }

        $requestedRole = (string) $request->query('role', $roles->first());
        $role = $roles->contains($requestedRole) ? $requestedRole : (string) $roles->first();

        $defaults = RolePermissionDefault::query()
            ->where('profile_key', $role)
            ->pluck('effect', 'permission_key')
            ->all();

        $overrides = PermissionOverride::query()
            ->where('issuer', $identity->issuer)
            ->where('subject', $identity->subject)
            ->where('role_key', $role)
            ->whereNull('revoked_at')
            ->pluck('effect', 'permission_key')
            ->all();

        $effective = [];

        foreach (PermissionRegistry::keys() as $key => $definition) {
            $effective[$key] = $overrides[$key] ?? $defaults[$key] ?? 'deny';
        }

        return view('rbac.user-permissions', [
            'actor' => $actor,
            'identity' => $identity,
            'roles' => $roles,
            'role' => $role,
            'effective' => $effective,
            'overrides' => $overrides,
            'keys' => PermissionRegistry::keys(),
            'categories' => PermissionRegistry::CATEGORY_LABELS,
        ]);
    }

    public function updateUserPermissions(Request $request, ExternalIdentity $identity): RedirectResponse
    {
        $actor = ActorContext::fromRequest($request);
        abort_unless($actor && $this->permissions->allows($actor, 'rbac.overrides.manage'), 403);

        $data = $request->validate([
            'role' => ['required', 'in:faculty,admin,director,superadmin'],
            'permissions' => ['required', 'array'],
            'permissions.*' => ['required', 'in:allow,deny'],
        ]);

        $role = (string) $data['role'];

        if (! in_array($role, self::USER_MANAGEABLE_ROLES, true)) {
            return back()->with('error', 'Admin and Super Admin permissions are locked. Only Faculty and Director accounts can be adjusted here.');
        }

        if ($identity->issuer === $actor['issuer'] && $identity->subject === $actor['subject']) {
            return back()->with('error', 'You cannot change your own permissions.');
        }

        $defaults = RolePermissionDefault::query()
            ->where('profile_key', $role)
            ->pluck('effect', 'permission_key')
            ->all();

        $changed = 0;

        DB::transaction(function () use ($data, $role, $identity, $actor, $defaults, &$changed): void {
            foreach ($data['permissions'] as $key => $effect) {
                if (! PermissionRegistry::has((string) $key)) {
                    continue;
                }

                // Admins may not touch the governance keys that decide who can
                // manage permissions at all.
                if ($actor['role_key'] === 'admin' && str_starts_with((string) $key, 'rbac.')) {
                    continue;
                }

                $default = $defaults[$key] ?? 'deny';
                $existing = PermissionOverride::query()
                    ->where('issuer', $identity->issuer)
                    ->where('subject', $identity->subject)
                    ->where('role_key', $role)
                    ->where('permission_key', $key)
                    ->first();

                if ($effect === $default) {
                    if ($existing !== null && $existing->revoked_at === null) {
                        $existing->update([
                            'revoked_at' => now(),
                            'revoked_reason' => 'matches_role_default',
                        ]);
                        $changed++;
                    }

                    continue;
                }

                if ($existing === null) {
                    PermissionOverride::create([
                        'issuer' => $identity->issuer,
                        'subject' => $identity->subject,
                        'role_key' => $role,
                        'permission_key' => $key,
                        'effect' => $effect,
                        'grantor_issuer' => $actor['issuer'],
                        'grantor_subject' => $actor['subject'],
                        'grantor_role_key' => $actor['role_key'],
                    ]);
                    $changed++;
                } elseif ($existing->effect !== $effect || $existing->revoked_at !== null) {
                    $existing->update([
                        'effect' => $effect,
                        'revoked_at' => null,
                        'revoked_reason' => null,
                        'grantor_issuer' => $actor['issuer'],
                        'grantor_subject' => $actor['subject'],
                        'grantor_role_key' => $actor['role_key'],
                    ]);
                    $changed++;
                }
            }
        });

        AuditService::record(
            'RBAC_USER_CHECKLIST_UPDATED',
            'Update one account permission checklist',
            $actor,
            [
                'target_issuer' => $identity->issuer,
                'target_subject' => $identity->subject,
                'target_role' => $role,
                'changes' => $changed,
            ],
            resourceType: 'permission_override',
            resourceRef: $identity->subject,
        );

        return redirect()
            ->route('rbac.users.show', ['identity' => $identity->id, 'role' => $role])
            ->with('status', 'User checklist saved.');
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
    private function csv(string $value): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $value))));
    }
}
