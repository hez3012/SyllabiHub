<?php

namespace App\Http\Controllers;

use App\Models\PermissionOverride;
use App\Models\RbacDelegation;
use App\Models\RolePermissionDefault;
use App\Models\SyllabihubAuditEvent;
use App\Support\Audit\SyllabiHubAudit;
use App\Support\Http\ActorContext;
use App\Support\Rbac\PermissionEvaluator;
use App\Support\Rbac\PermissionRegistry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Permission governance (Module 5).
 *
 * Every mutation is authorized twice: the route-level permission middleware
 * (where one exists) and an explicit evaluator check here, because an Admin's
 * authority comes from a bounded delegation rather than a global key.
 */
final class RbacController extends Controller
{
    public function __construct(private readonly PermissionEvaluator $permissions) {}

    public function checklists(Request $request): View
    {
        $actor = ActorContext::actor($request, $this->permissions);

        return view('rbac.checklists', [
            'actor' => $actor,
            'profiles' => PermissionRegistry::PROFILES,
            'categories' => PermissionRegistry::CATEGORIES,
            'byCategory' => PermissionRegistry::byCategory(),
            'scopes' => PermissionRegistry::SCOPE_LABELS,
            'defaults' => RolePermissionDefault::query()->get()->keyBy(
                fn (RolePermissionDefault $row): string => $row->profile_key.'.'.$row->permission_key
            ),
            'canEdit' => $this->permissions->canManageDefaults($actor),
            'recentChanges' => SyllabihubAuditEvent::query()
                ->where('event_type', 'AUD-003')
                ->latest('occurred_at')
                ->limit(10)
                ->get(),
        ]);
    }

    public function updateChecklists(Request $request): RedirectResponse
    {
        $actor = ActorContext::actor($request, $this->permissions);

        if (! $this->permissions->canManageDefaults($actor)) {
            $this->deny($request, $actor, 'rbac.checklists.update', 'global_checklist_denied');
        }

        $submitted = $request->input('defaults', []);

        if (! is_array($submitted)) {
            abort(422, 'Invalid permission payload.');
        }

        $changes = [];

        DB::transaction(function () use ($submitted, &$changes): void {
            foreach (array_keys(PermissionRegistry::PROFILES) as $profileKey) {
                foreach (array_keys(PermissionRegistry::all()) as $permissionKey) {
                    // Protected keys are never part of the submitted form and
                    // are skipped even if a crafted request includes them.
                    if (PermissionRegistry::isProtected($permissionKey)) {
                        continue;
                    }

                    $effect = (string) ($submitted[$profileKey][$permissionKey] ?? PermissionRegistry::EFFECT_DENY);

                    if (! in_array($effect, [PermissionRegistry::EFFECT_ALLOW, PermissionRegistry::EFFECT_DENY], true)) {
                        abort(422, 'Invalid permission effect.');
                    }

                    $row = RolePermissionDefault::query()
                        ->where('profile_key', $profileKey)
                        ->where('permission_key', $permissionKey)
                        ->firstOrFail();

                    if ($row->effect !== $effect) {
                        $changes[] = [
                            'profile' => $profileKey,
                            'permission' => $permissionKey,
                            'from' => $row->effect,
                            'to' => $effect,
                        ];
                        $row->update(['effect' => $effect]);
                    }
                }
            }

            if (! $this->permissions->governancePathIsIntact()) {
                throw new \RuntimeException('Governance protection refused the change.');
            }
        });

        SyllabiHubAudit::record(
            'AUD-003',
            'rbac.global_defaults.updated',
            'success',
            $request,
            $actor,
            'role_permission_defaults',
            'global',
            null,
            ['changes' => $changes]
        );

        return redirect('/rbac/checklists')->with('status', 'Global permission defaults updated.');
    }

    public function overrides(Request $request): View
    {
        $actor = ActorContext::actor($request, $this->permissions);

        if (! $this->canViewOrManageOverrides($actor)) {
            $this->deny($request, $actor, 'rbac.overrides', 'override_view_denied');
        }

        $isAdmin = $actor !== null && $actor['role_key'] === 'admin';
        $query = PermissionOverride::query();

        if ($isAdmin) {
            // Admin sees only overrides created under one of its own live
            // delegations, never the global override table.
            $delegationIds = array_map(
                static fn (RbacDelegation $delegation): int => (int) $delegation->id,
                $this->permissions->activeDelegationsForActor($actor)
            );
            $query->whereIn('rbac_delegation_id', $delegationIds === [] ? [-1] : $delegationIds);
        }

        $scope = $this->delegationScope($actor);

        $preview = null;
        $previewSubject = (string) $request->query('preview_subject', '');
        $previewProfile = (string) $request->query('preview_profile', '');

        if ($previewSubject !== '' && $previewProfile !== ''
            && $this->permissions->canInspectAccount($actor, $previewSubject, $previewProfile)
        ) {
            $effective = [];

            foreach (array_keys(PermissionRegistry::all()) as $permissionKey) {
                if ($isAdmin && ! in_array($permissionKey, $scope['permission_keys'], true)) {
                    continue;
                }

                if ($this->permissions->allowsFor(
                    (string) $actor['issuer'],
                    $previewSubject,
                    $previewProfile,
                    $permissionKey
                )) {
                    $effective[] = $permissionKey;
                }
            }

            $preview = [
                'subject' => $previewSubject,
                'profile' => $previewProfile,
                'permissions' => $effective,
            ];
        }

        return view('rbac.overrides', [
            'actor' => $actor,
            'profiles' => PermissionRegistry::PROFILES,
            'byCategory' => PermissionRegistry::byCategory(),
            'overrides' => $query->latest()->get(),
            'canManage' => $this->permissions->allowsActor($actor, 'rbac.overrides.manage')
                || ($actor !== null && $actor['role_key'] === 'admin' && $this->permissions->activeDelegationsForActor($actor) !== []),
            'scope' => $scope,
            'preview' => $preview,
        ]);
    }

    public function storeOverride(Request $request): RedirectResponse
    {
        $actor = ActorContext::actor($request, $this->permissions);
        $data = $request->validate([
            'target_subject' => ['required', 'string', 'regex:/^\d+$/'],
            'target_role_key' => ['required', 'string'],
            'permission_key' => ['required', 'string'],
            'effect' => ['required', 'in:allow,deny'],
            'reason' => ['required', 'string', 'max:255'],
            'expires_at' => ['required', 'date', 'after:now'],
        ]);

        if (! $this->permissions->canManageOverrides(
            $actor,
            $data['target_subject'],
            $data['target_role_key'],
            $data['permission_key']
        )) {
            $this->deny($request, $actor, 'rbac.overrides.store', 'override_out_of_scope');
        }

        $active = PermissionOverride::query()
            ->where('issuer', $actor['issuer'])
            ->where('external_subject', $data['target_subject'])
            ->where('role_key', $data['target_role_key'])
            ->where('permission_key', $data['permission_key'])
            ->whereNull('revoked_at')
            ->where(function ($query): void {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->exists();

        if ($active) {
            abort(422, 'An active override already exists for this exact scope.');
        }

        $delegation = $actor['role_key'] === 'admin'
            ? $this->permissions->delegationFor(
                $actor,
                $data['target_subject'],
                $data['target_role_key'],
                $data['permission_key']
            )
            : null;

        $override = PermissionOverride::create([
            'rbac_delegation_id' => $delegation?->id,
            'issuer' => $actor['issuer'],
            'external_subject' => $data['target_subject'],
            'role_key' => $data['target_role_key'],
            'permission_key' => $data['permission_key'],
            'effect' => $data['effect'],
            'granted_by_issuer' => $actor['issuer'],
            'granted_by_subject' => $actor['subject'],
            'reason' => $data['reason'],
            'expires_at' => $data['expires_at'],
        ]);

        SyllabiHubAudit::record(
            'AUD-004',
            'rbac.override.created',
            'success',
            $request,
            $actor,
            'permission_override',
            (string) $override->id,
            null,
            [
                'target_subject' => $data['target_subject'],
                'target_role' => $data['target_role_key'],
                'permission' => $data['permission_key'],
                'effect' => $data['effect'],
                'expires_at' => $data['expires_at'],
            ]
        );

        return redirect('/rbac/overrides')->with('status', 'Permission override created.');
    }

    public function revokeOverride(Request $request, PermissionOverride $override): RedirectResponse
    {
        $actor = ActorContext::actor($request, $this->permissions);

        if (! $this->permissions->canManageOverrides(
            $actor,
            (string) $override->external_subject,
            (string) $override->role_key,
            (string) $override->permission_key
        )) {
            $this->deny($request, $actor, 'rbac.overrides.revoke', 'override_revoke_denied');
        }

        $override->update([
            'revoked_at' => now(),
            'revoked_reason' => 'revoked_by_authorized_manager',
        ]);

        SyllabiHubAudit::record(
            'AUD-004',
            'rbac.override.revoked',
            'success',
            $request,
            $actor,
            'permission_override',
            (string) $override->id,
            null,
            ['permission' => $override->permission_key]
        );

        return redirect('/rbac/overrides')->with('status', 'Permission override revoked.');
    }

    public function delegations(Request $request): View
    {
        return view('rbac.delegations', [
            'actor' => ActorContext::actor($request, $this->permissions),
            'profiles' => PermissionRegistry::PROFILES,
            'byCategory' => PermissionRegistry::byCategory(),
            'delegations' => RbacDelegation::query()->latest()->get(),
        ]);
    }

    public function storeDelegation(Request $request): RedirectResponse
    {
        $actor = ActorContext::actor($request, $this->permissions);

        if (! $this->permissions->canManageDelegations($actor)) {
            $this->deny($request, $actor, 'rbac.delegations.store', 'delegation_denied');
        }

        $data = $request->validate([
            'delegatee_subject' => ['required', 'string', 'regex:/^\d+$/'],
            'target_subjects' => ['required', 'string'],
            'target_profile_keys' => ['required', 'array', 'min:1'],
            'target_profile_keys.*' => ['string'],
            'permission_keys' => ['required', 'array', 'min:1'],
            'permission_keys.*' => ['string'],
            'reason' => ['required', 'string', 'max:255'],
            'expires_at' => ['required', 'date', 'after:now', 'before:+1 year'],
        ]);

        if ($data['delegatee_subject'] === $actor['subject']) {
            abort(422, 'Self-delegation is not permitted.');
        }

        $targetSubjects = array_values(array_filter(
            array_map('trim', explode(',', $data['target_subjects'])),
            fn (string $subject): bool => preg_match('/^\d+$/', $subject) === 1
        ));

        if ($targetSubjects === []) {
            abort(422, 'At least one numeric target FRRS subject is required.');
        }

        foreach ($data['target_profile_keys'] as $profileKey) {
            if (! array_key_exists($profileKey, PermissionRegistry::PROFILES) || $profileKey === 'superadmin') {
                abort(422, 'Delegation cannot target the Super Admin profile.');
            }
        }

        foreach ($data['permission_keys'] as $permissionKey) {
            if (! PermissionRegistry::has($permissionKey) || PermissionRegistry::isProtected($permissionKey)) {
                abort(422, 'Delegation cannot include unknown or protected permissions.');
            }
        }

        $delegation = RbacDelegation::create([
            'grantor_issuer' => $actor['issuer'],
            'grantor_subject' => $actor['subject'],
            'delegatee_issuer' => $actor['issuer'],
            'delegatee_subject' => $data['delegatee_subject'],
            'target_profile_keys' => array_values(array_unique($data['target_profile_keys'])),
            'target_subjects' => array_values(array_unique($targetSubjects)),
            'permission_keys' => array_values(array_unique($data['permission_keys'])),
            'expires_at' => $data['expires_at'],
            'reason' => $data['reason'],
        ]);

        SyllabiHubAudit::record(
            'RBAC_DELEGATION_CREATED',
            'rbac.delegation.created',
            'success',
            $request,
            $actor,
            'rbac_delegation',
            (string) $delegation->id,
            null,
            [
                'delegatee_subject' => $data['delegatee_subject'],
                'target_profiles' => $data['target_profile_keys'],
                'target_subjects' => $targetSubjects,
                'permissions' => $data['permission_keys'],
                'expires_at' => $data['expires_at'],
            ]
        );

        return redirect('/rbac/delegations')->with('status', 'Admin override delegation created.');
    }

    public function revokeDelegation(Request $request, RbacDelegation $delegation): RedirectResponse
    {
        $actor = ActorContext::actor($request, $this->permissions);

        if (! $this->permissions->canManageDelegations($actor)) {
            $this->deny($request, $actor, 'rbac.delegations.revoke', 'delegation_revoke_denied');
        }

        $delegation->update([
            'revoked_at' => now(),
            'revoked_reason' => 'revoked_by_superadmin',
        ]);

        SyllabiHubAudit::record(
            'RBAC_DELEGATION_REVOKED',
            'rbac.delegation.revoked',
            'success',
            $request,
            $actor,
            'rbac_delegation',
            (string) $delegation->id
        );

        return redirect('/rbac/delegations')->with('status', 'Admin override delegation revoked.');
    }

    public function history(Request $request): View
    {
        return view('rbac.history', [
            'actor' => ActorContext::actor($request, $this->permissions),
            'events' => SyllabihubAuditEvent::query()
                ->whereIn('event_type', ['AUD-003', 'AUD-004', 'RBAC_DELEGATION_CREATED', 'RBAC_DELEGATION_REVOKED'])
                ->latest('occurred_at')
                ->limit(200)
                ->get(),
        ]);
    }

    /**
     * The exact bounds an Admin may act within. Empty for every other profile.
     *
     * @param  array{issuer:string,subject:string,role_key:string,context_id?:string}|null  $actor
     * @return array{targets:array<int,string>,profiles:array<int,string>,permission_keys:array<int,string>,expires_at:?string}
     */
    private function delegationScope(?array $actor): array
    {
        $empty = ['targets' => [], 'profiles' => [], 'permission_keys' => [], 'expires_at' => null];

        if ($actor === null || $actor['role_key'] !== 'admin') {
            return $empty;
        }

        $delegations = $this->permissions->activeDelegationsForActor($actor);

        if (count($delegations) !== 1) {
            return $empty;
        }

        $delegation = $delegations[0];

        return [
            'targets' => array_values($delegation->target_subjects ?? []),
            'profiles' => array_values($delegation->target_profile_keys ?? []),
            'permission_keys' => array_values($delegation->permission_keys ?? []),
            'expires_at' => $delegation->expires_at?->toIso8601String(),
        ];
    }

    /** @param array{issuer:string,subject:string,role_key:string,context_id?:string}|null $actor */
    private function canViewOrManageOverrides(?array $actor): bool
    {
        if ($actor === null) {
            return false;
        }

        if ($actor['role_key'] === 'superadmin') {
            return true;
        }

        if ($this->permissions->allowsActor($actor, 'rbac.overrides.view')
            || $this->permissions->allowsActor($actor, 'rbac.overrides.manage')
        ) {
            return true;
        }

        return $this->permissions->activeDelegationsForActor($actor) !== [];
    }

    private function deny(Request $request, ?array $actor, string $action, string $reason): never
    {
        SyllabiHubAudit::record(
            'PERMISSION_DENIED',
            $action,
            'denied',
            $request,
            $actor,
            'permission_governance',
            $action,
            $reason
        );

        abort(403, 'This permission-management operation is not authorized for the current context.');
    }
}
