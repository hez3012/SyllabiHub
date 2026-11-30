<?php

namespace App\Support\Rbac;

use App\Models\AuthContext;
use App\Models\PermissionOverride;
use App\Models\RbacDelegation;
use App\Models\RolePermissionDefault;
use Illuminate\Http\Request;

/**
 * Central server-side permission evaluator.
 *
 * Deny overrides allow. Missing, ambiguous, expired, revoked or unknown data
 * always denies. This class is the only place where role defaults and account
 * overrides are combined.
 */
final class PermissionEvaluator
{
    /** @return array{issuer:string,subject:string,role_key:string,context_id:string}|null */
    public function subjectFromRequest(Request $request): ?array
    {
        $contextId = $request->session()->get('auth_context_id');

        if (! is_numeric($contextId)) {
            return null;
        }

        $context = AuthContext::query()->with('externalIdentity')->find((int) $contextId);

        if ($context === null || ! $context->isActive() || $context->externalIdentity === null) {
            return null;
        }

        $identity = $context->externalIdentity;

        return [
            'issuer' => (string) $identity->issuer,
            'subject' => (string) $identity->subject,
            'role_key' => (string) $context->role_key,
            'context_id' => (string) $context->context_id,
        ];
    }

    /** @param array{issuer:string,subject:string,role_key:string,context_id?:string}|null $actor */
    public function allowsActor(?array $actor, string $permissionKey): bool
    {
        if ($actor === null) {
            return false;
        }

        return $this->allowsFor(
            $actor['issuer'],
            $actor['subject'],
            $actor['role_key'],
            $permissionKey
        );
    }

    public function allowsFor(string $issuer, string $subject, string $roleKey, string $permissionKey): bool
    {
        if ($issuer === '' || $subject === '' || ! array_key_exists($roleKey, PermissionRegistry::PROFILES)) {
            return false;
        }

        if (! PermissionRegistry::has($permissionKey)) {
            return false;
        }

        $default = RolePermissionDefault::query()
            ->where('profile_key', $roleKey)
            ->where('permission_key', $permissionKey)
            ->get();

        if ($default->count() !== 1) {
            return false;
        }

        $defaultEffect = (string) $default->first()->effect;

        if (! in_array($defaultEffect, [PermissionRegistry::EFFECT_ALLOW, PermissionRegistry::EFFECT_DENY], true)) {
            return false;
        }

        $overrides = PermissionOverride::query()
            ->where('issuer', $issuer)
            ->where('external_subject', $subject)
            ->where('role_key', $roleKey)
            ->where('permission_key', $permissionKey)
            ->whereNull('revoked_at')
            ->where(function ($query): void {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->get();

        // Two active decisions for one scope are ambiguous and must deny.
        if ($overrides->count() > 1) {
            return false;
        }

        if ($overrides->isNotEmpty()) {
            /** @var PermissionOverride $override */
            $override = $overrides->first();

            // Explicit DENY overrides an ALLOW default and is always safe.
            if ($override->effect === PermissionRegistry::EFFECT_DENY) {
                return false;
            }

            if ($override->effect !== PermissionRegistry::EFFECT_ALLOW) {
                return false;
            }

            if (! PermissionRegistry::isOverrideable($permissionKey)) {
                return false;
            }

            if (! $this->overrideWasAuthorized($override, $roleKey, $permissionKey)) {
                return false;
            }

            return true;
        }

        return $defaultEffect === PermissionRegistry::EFFECT_ALLOW;
    }

    /** @param array{issuer:string,subject:string,role_key:string,context_id?:string}|null $actor */
    public function canManageDefaults(?array $actor): bool
    {
        return $this->allowsActor($actor, 'rbac.profiles.manage');
    }

    /** @param array{issuer:string,subject:string,role_key:string,context_id?:string}|null $actor */
    public function canManageDelegations(?array $actor): bool
    {
        return $actor !== null
            && $actor['role_key'] === 'superadmin'
            && $this->allowsActor($actor, 'rbac.overrides.delegate');
    }

    /**
     * @param array{issuer:string,subject:string,role_key:string,context_id?:string}|null $actor
     */
    public function canManageOverrides(?array $actor, string $targetSubject, string $targetRoleKey, string $permissionKey): bool
    {
        if ($actor === null
            || ! array_key_exists($targetRoleKey, PermissionRegistry::PROFILES)
            || ! PermissionRegistry::has($permissionKey)
            || PermissionRegistry::isProtected($permissionKey)
            || $targetRoleKey === 'superadmin'
            || $targetSubject === ''
            || $targetSubject === $actor['subject']
        ) {
            return false;
        }

        if ($actor['role_key'] === 'superadmin') {
            return $this->allowsActor($actor, 'rbac.overrides.manage');
        }

        if ($actor['role_key'] !== 'admin') {
            return false;
        }

        // Admin authority comes only from a live, bounded Super Admin
        // delegation. It never comes from a global Admin checklist grant.
        return $this->delegationFor($actor, $targetSubject, $targetRoleKey, $permissionKey) !== null;
    }

    /**
     * @param array{issuer:string,subject:string,role_key:string,context_id?:string}|null $actor
     * @return array<int, RbacDelegation>
     */
    public function activeDelegationsForActor(?array $actor): array
    {
        if ($actor === null || $actor['role_key'] !== 'admin') {
            return [];
        }

        return RbacDelegation::query()
            ->where('delegatee_issuer', $actor['issuer'])
            ->where('delegatee_subject', $actor['subject'])
            ->where('revoked_at', null)
            ->where('expires_at', '>', now())
            ->get()
            ->all();
    }

    /**
     * @param array{issuer:string,subject:string,role_key:string,context_id?:string}|null $actor
     */
    public function delegationFor(array|null $actor, string $targetSubject, string $targetRoleKey, string $permissionKey): ?RbacDelegation
    {
        if ($actor === null || $actor['role_key'] !== 'admin' || $targetRoleKey === 'superadmin') {
            return null;
        }

        $matches = array_values(array_filter(
            $this->activeDelegationsForActor($actor),
            fn (RbacDelegation $delegation): bool => in_array($targetSubject, $delegation->target_subjects ?? [], true)
                && in_array($targetRoleKey, $delegation->target_profile_keys ?? [], true)
                && in_array($permissionKey, $delegation->permission_keys ?? [], true)
        ));

        // Ambiguous overlapping delegations deny.
        return count($matches) === 1 ? $matches[0] : null;
    }

    /**
     * Every permission key the actor currently holds.
     *
     * Deliberately not cached: role defaults, overrides, revocations and
     * delegation expiry are re-read on every protected request (D-05
     * freshness policy).
     *
     * @param  array{issuer:string,subject:string,role_key:string,context_id?:string}|null  $actor
     * @return array<int, string>
     */
    public function effectivePermissions(?array $actor): array
    {
        if ($actor === null) {
            return [];
        }

        $allowed = [];

        foreach (array_keys(PermissionRegistry::all()) as $permissionKey) {
            if ($this->allowsFor(
                (string) $actor['issuer'],
                (string) $actor['subject'],
                (string) $actor['role_key'],
                $permissionKey
            )) {
                $allowed[] = $permissionKey;
            }
        }

        return $allowed;
    }

    /**
     * `*.own` action on a concrete record. The permission alone is never
     * enough: the record owner must be the authenticated FRRS subject.
     *
     * @param  array{issuer:string,subject:string,role_key:string,context_id?:string}|null  $actor
     */
    public function allowsOwnedResource(?array $actor, string $permissionKey, string $resourceOwnerSubject): bool
    {
        if ($actor === null || ! PermissionRegistry::has($permissionKey)) {
            return false;
        }

        if (! in_array(
            PermissionRegistry::scope($permissionKey),
            [PermissionRegistry::SCOPE_OWN, PermissionRegistry::SCOPE_SELF],
            true
        )) {
            return false;
        }

        return hash_equals((string) $actor['subject'], (string) $resourceOwnerSubject)
            && $this->allowsActor($actor, $permissionKey);
    }

    /**
     * `assigned` action on a concrete record that must be explicitly assigned
     * to the actor by an upstream process (for example an approved template).
     *
     * @param  array{issuer:string,subject:string,role_key:string,context_id?:string}|null  $actor
     */
    public function allowsAssignedResource(
        ?array $actor,
        string $permissionKey,
        bool $isAssigned
    ): bool {
        if ($actor === null || ! $isAssigned) {
            return false;
        }

        return PermissionRegistry::scope($permissionKey) === PermissionRegistry::SCOPE_ASSIGNED
            && $this->allowsActor($actor, $permissionKey);
    }

    /**
     * `delegated` action on a concrete target. All three bounds must match a
     * single live delegation, and the permission must be held.
     *
     * @param  array{issuer:string,subject:string,role_key:string,context_id?:string}|null  $actor
     */
    public function allowsDelegatedResource(
        ?array $actor,
        string $permissionKey,
        string $targetSubject,
        string $targetRoleKey
    ): bool {
        if ($actor === null || ! $this->allowsActor($actor, $permissionKey)) {
            return false;
        }

        return $this->delegationFor($actor, $targetSubject, $targetRoleKey, $permissionKey) !== null;
    }

    /**
     * True when the actor may inspect the effective permissions of a target
     * account scope. Super Admin may inspect any non-Super-Admin profile;
     * Admin only within a live delegation.
     *
     * @param  array{issuer:string,subject:string,role_key:string,context_id?:string}|null  $actor
     */
    public function canInspectAccount(?array $actor, string $targetSubject, string $targetRoleKey): bool
    {
        if ($actor === null || $targetRoleKey === 'superadmin' || $targetSubject === '') {
            return false;
        }

        if ($actor['role_key'] === 'superadmin') {
            return $this->allowsActor($actor, 'rbac.overrides.view');
        }

        if ($actor['role_key'] !== 'admin') {
            return false;
        }

        foreach ($this->activeDelegationsForActor($actor) as $delegation) {
            if (in_array($targetSubject, $delegation->target_subjects ?? [], true)
                && in_array($targetRoleKey, $delegation->target_profile_keys ?? [], true)
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Last-resort save guard: a governance change may never leave the
     * permission system without a usable Super Admin recovery path.
     */
    public function governancePathIsIntact(): bool
    {
        if (! PermissionRegistry::governancePathIntact()) {
            return false;
        }

        return RolePermissionDefault::query()
            ->where('profile_key', 'superadmin')
            ->whereIn('permission_key', PermissionRegistry::GOVERNANCE_KEYS)
            ->where('effect', PermissionRegistry::EFFECT_ALLOW)
            ->count() === count(PermissionRegistry::GOVERNANCE_KEYS);
    }

    private function overrideWasAuthorized(PermissionOverride $override, string $targetRoleKey, string $permissionKey): bool
    {
        if ($override->granted_by_subject === $override->external_subject) {
            return false;
        }

        if ($override->rbac_delegation_id !== null) {
            $delegation = RbacDelegation::query()->find($override->rbac_delegation_id);

            return $delegation !== null
                && $delegation->isActive()
                && $delegation->delegatee_subject === $override->granted_by_subject
                && in_array($override->external_subject, $delegation->target_subjects ?? [], true)
                && in_array($targetRoleKey, $delegation->target_profile_keys ?? [], true)
                && in_array($permissionKey, $delegation->permission_keys ?? [], true);
        }

        // Super Admin-granted overrides remain valid only while the grantor's
        // identity matches the stored issuer. No local Super Admin exists.
        return $override->granted_by_issuer === $override->issuer;
    }
}
