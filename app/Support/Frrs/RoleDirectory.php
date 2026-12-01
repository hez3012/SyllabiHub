<?php

namespace App\Support\Frrs;

use App\Support\Rbac\PermissionEvaluator;
use Illuminate\Support\Facades\Session;

/**
 * The roles an FRRS account may use in SyllabiHub (DEC-178).
 *
 * The list comes from FRRS, is filtered by SyllabiHub's own launch.access
 * evaluation, and is cached in the session so a page render does not call FRRS
 * on every request.
 */
final class RoleDirectory
{
    private const SESSION_KEY = 'frrs_roles';

    private const TTL = 300;

    public function __construct(
        private readonly FrrsClient $frrs,
        private readonly PermissionEvaluator $permissions,
    ) {}

    /**
     * @param  array{issuer: string, subject: string, role_key: string, context_id: string, context_db_id: int}  $actor
     * @return list<array{role_id: int, role_key: string, label: string, active: bool}>
     */
    public function for(array $actor): array
    {
        $cached = Session::get(self::SESSION_KEY);

        if (is_array($cached)
            && ($cached['context'] ?? null) === $actor['context_db_id']
            && ($cached['at'] ?? 0) > time() - self::TTL) {
            return is_array($cached['roles'] ?? null) ? $cached['roles'] : [];
        }

        $roles = [];

        try {
            $raw = $this->frrs->roles($actor['context_id']);

            foreach ($raw as $role) {
                $roleKey = (string) ($role['role_key'] ?? '');

                if ($roleKey === '' || ! $this->allowed($actor, $roleKey)) {
                    continue;
                }

                $roles[] = [
                    'role_id' => (int) ($role['role_id'] ?? 0),
                    'role_key' => $roleKey,
                    'label' => (string) ($role['label'] ?? ucfirst($roleKey)),
                    'active' => (bool) ($role['active'] ?? false),
                ];
            }
        } catch (\Throwable) {
            // FRRS unavailable: no switch control, and the failure is not cached
            // for long so the next page can try again.
            Session::put(self::SESSION_KEY, [
                'context' => $actor['context_db_id'],
                'at' => time() - self::TTL + 60,
                'roles' => [],
            ]);

            return [];
        }

        Session::put(self::SESSION_KEY, [
            'context' => $actor['context_db_id'],
            'at' => time(),
            'roles' => $roles,
        ]);

        return $roles;
    }

    public function forget(): void
    {
        Session::forget(self::SESSION_KEY);
    }

    /**
     * Roles that may offer the switch control.
     *
     * The rule is account level, not session level: an account that also holds a
     * governance role keeps the control in faculty mode, while a faculty-only
     * account never sees it.
     *
     * @param  list<array{role_key: string}>  $roles
     */
    public function canSwitch(array $roles): bool
    {
        if (count($roles) < 2) {
            return false;
        }

        foreach ($roles as $role) {
            if (in_array($role['role_key'], ['admin', 'director', 'superadmin'], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array{issuer: string, subject: string}  $actor
     */
    public function allowed(array $actor, string $roleKey): bool
    {
        return $this->permissions->allows([
            'issuer' => $actor['issuer'],
            'subject' => $actor['subject'],
            'role_key' => $roleKey,
        ], 'launch.access');
    }
}
