<?php

namespace App\Support\Rbac;

use App\Models\PermissionOverride;
use App\Models\RbacDelegation;
use App\Models\RolePermissionDefault;
use Illuminate\Support\Collection;

final class PermissionEvaluator
{
    /**
     * The cache lives on the current request, never on the service, so a change
     * made during the same process (a worker, a test run, Octane) cannot serve a
     * stale answer. The request is resolved on every call because the container
     * rebinds it per request while this service may be a singleton.
     */
    private const CACHE_ATTRIBUTE = 'rbac_permission_cache';

    /**
     * @param  array{issuer?: string, subject?: string, role_key?: string}  $actor
     */
    public function allows(array $actor, string $key): bool
    {
        if (! PermissionRegistry::has($key)) {
            return false;
        }

        $profile = (string) ($actor['role_key'] ?? '');

        if (! in_array($profile, PermissionRegistry::PROFILES, true)) {
            return false;
        }

        $cacheKey = implode('|', [$profile, $key, (string) ($actor['issuer'] ?? ''), (string) ($actor['subject'] ?? '')]);

        $cached = $this->cached($cacheKey);

        if ($cached !== null) {
            return $cached;
        }

        $default = RolePermissionDefault::query()
            ->where('profile_key', $profile)
            ->where('permission_key', $key)
            ->first();

        if (! $default || ! in_array($default->effect, [PermissionRegistry::ALLOW, PermissionRegistry::DENY], true)) {
            return $this->remember($cacheKey, false);
        }

        // Protected governance keys are never overrideable: the default governs.
        if (PermissionRegistry::isProtected($key)) {
            return $this->remember($cacheKey, $default->effect === PermissionRegistry::ALLOW);
        }

        $overrides = $this->activeOverrides($actor, $profile, $key);

        if ($overrides->count() > 1) {
            return $this->remember($cacheKey, false); // ambiguous
        }

        if ($overrides->isEmpty()) {
            return $this->remember($cacheKey, $default->effect === PermissionRegistry::ALLOW);
        }

        /** @var PermissionOverride $override */
        $override = $overrides->first();

        if ($override->effect === PermissionRegistry::DENY) {
            return $this->remember($cacheKey, false);
        }

        if ($override->effect !== PermissionRegistry::ALLOW) {
            return $this->remember($cacheKey, false);
        }

        // An override may never be self-granted.
        if (
            $override->grantor_issuer === ($actor['issuer'] ?? null)
            && $override->grantor_subject === ($actor['subject'] ?? null)
        ) {
            return $this->remember($cacheKey, false);
        }

        return $this->remember($cacheKey, true);
    }

    /**
     * @param  array{issuer?: string, subject?: string, role_key?: string}  $actor
     * @return array<string, bool>
     */
    public function effectivePermissions(array $actor): array
    {
        $result = [];

        foreach (array_keys(PermissionRegistry::keys()) as $key) {
            $result[$key] = $this->allows($actor, $key);
        }

        return $result;
    }

    /**
     * @param  array{issuer?: string, subject?: string, role_key?: string}  $actor
     */
    public function canEditGlobalChecklists(array $actor): bool
    {
        return ($actor['role_key'] ?? null) === 'superadmin'
            && $this->allows($actor, 'rbac.profiles.manage');
    }

    /**
     * @param  array{issuer?: string, subject?: string, role_key?: string}  $actor
     */
    public function canManageOverrides(array $actor, string $targetProfile, string $key): bool
    {
        if (! PermissionRegistry::has($key) || PermissionRegistry::isProtected($key)) {
            return false;
        }

        if (($actor['role_key'] ?? null) === 'superadmin') {
            return $this->allows($actor, 'rbac.overrides.manage');
        }

        if (($actor['role_key'] ?? null) !== 'admin') {
            return false;
        }

        if (! in_array($targetProfile, ['faculty', 'director'], true)) {
            return false;
        }

        if (! $this->allows($actor, 'rbac.overrides.manage')) {
            return false;
        }

        if (PermissionRegistry::isAdminOverrideable($key)) {
            return true;
        }

        return $this->delegationFor($actor, $targetProfile, $key) !== null;
    }

    /**
     * @param  array{issuer?: string, subject?: string, role_key?: string}  $actor
     */
    public function delegationFor(array $actor, string $targetProfile, string $key): ?RbacDelegation
    {
        if (($actor['role_key'] ?? null) !== 'admin') {
            return null;
        }

        return RbacDelegation::query()
            ->where('delegated_issuer', (string) ($actor['issuer'] ?? ''))
            ->where('delegated_subject', (string) ($actor['subject'] ?? ''))
            ->where('delegated_role_key', 'admin')
            ->whereNull('revoked_at')
            ->latest('id')
            ->get()
            ->first(fn (RbacDelegation $delegation): bool => ($delegation->expires_at === null || $delegation->expires_at->isFuture())
                && in_array($targetProfile, $delegation->target_profiles ?? [], true)
                && in_array($key, $delegation->permission_keys ?? [], true));
    }

    public function governancePathIsIntact(): bool
    {
        foreach ([
            'rbac.profiles.view',
            'rbac.profiles.manage',
            'rbac.overrides.delegate',
            'rbac.delegations.view',
        ] as $key) {
            $row = RolePermissionDefault::query()
                ->where('profile_key', 'superadmin')
                ->where('permission_key', $key)
                ->first();

            if (! $row || $row->effect !== PermissionRegistry::ALLOW) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array{issuer?: string, subject?: string, role_key?: string}  $actor
     * @return Collection<int, PermissionOverride>
     */
    private function activeOverrides(array $actor, string $profile, string $key): Collection
    {
        return PermissionOverride::query()
            ->where('issuer', (string) ($actor['issuer'] ?? ''))
            ->where('subject', (string) ($actor['subject'] ?? ''))
            ->where('role_key', $profile)
            ->where('permission_key', $key)
            ->whereNull('revoked_at')
            ->get()
            ->filter(fn (PermissionOverride $override): bool => $override->expires_at === null || $override->expires_at->isFuture())
            ->values();
    }

    private function remember(string $cacheKey, bool $value): bool
    {
        $request = request();
        $cache = $request->attributes->get(self::CACHE_ATTRIBUTE, []);
        $cache[$cacheKey] = $value;
        $request->attributes->set(self::CACHE_ATTRIBUTE, $cache);

        return $value;
    }

    private function cached(string $cacheKey): ?bool
    {
        $cache = request()->attributes->get(self::CACHE_ATTRIBUTE, []);

        return array_key_exists($cacheKey, $cache) ? (bool) $cache[$cacheKey] : null;
    }
}
