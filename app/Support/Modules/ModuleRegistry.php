<?php

namespace App\Support\Modules;

use App\Support\Rbac\PermissionEvaluator;

final class ModuleRegistry
{
    /** @var array<string, array{label: string, icon: string, description: string, phase: string, keys: list<string>, status: string, route: string|null}> */
    public const MODULES = [
        'syllabus_workspace' => [
            'label' => 'Syllabus Workspace',
            'icon' => 'book-open',
            'description' => 'Course and term workspaces, authoring, autosave and working revisions.',
            'phase' => 'Phase 5B · Phase 6',
            'keys' => ['workspace.view', 'workspace.oversight.view', 'workspace.metadata.view', 'workspace.support.access', 'syllabus_authoring.view'],
            'status' => 'ACTIVE',
            'route' => 'workspace.index',
        ],
        'academic_oversight' => [
            'label' => 'Academic Oversight',
            'icon' => 'shield-check',
            'description' => 'Director review decisions, publication and aggregate oversight.',
            'phase' => 'Phase 10',
            'keys' => ['oversight.progress.view_own', 'oversight.reports.view', 'oversight.operational.view', 'oversight.review.decide'],
            'status' => 'ACTIVE',
            'route' => null,
        ],
        'user_permission' => [
            'label' => 'Users and Permissions',
            'icon' => 'users',
            'description' => 'Global role checklists for the Super Admin and per-account checklists for the Admin.',
            'phase' => 'Phase 3',
            'keys' => ['rbac.profile.self.view', 'rbac.profiles.view', 'rbac.overrides.view', 'rbac.delegations.view'],
            'status' => 'ACTIVE',
            'route' => null,
        ],
        'maintenance' => [
            'label' => 'Maintenance',
            'icon' => 'wrench',
            'description' => 'SyllabiHub notices, read-only mode and controlled bypass.',
            'phase' => 'Phase 11',
            'keys' => ['maintenance.view', 'maintenance.manage', 'maintenance.bypass'],
            'status' => 'ACTIVE',
            'route' => 'maintenance.index',
        ],
        'audit' => [
            'label' => 'Audit Trail',
            'icon' => 'history',
            'description' => 'Significant SyllabiHub events with restricted read access.',
            'phase' => 'Phase 11',
            'keys' => ['audit.view.own', 'audit.summary.view', 'audit.operational.view', 'audit.view'],
            'status' => 'ACTIVE',
            'route' => 'audit.index',
        ],
        'system_configuration' => [
            'label' => 'System Configuration',
            'icon' => 'settings',
            'description' => 'Allow-listed SyllabiHub configuration, with secrets never rendered.',
            'phase' => 'Phase 11',
            'keys' => ['system_config.view', 'system_config.manage'],
            'status' => 'ACTIVE',
            'route' => 'system-config.index',
        ],
        'public_catalogue' => [
            'label' => 'Public Catalogue',
            'icon' => 'library',
            'description' => 'Published syllabus versions, official current and previous history.',
            'phase' => 'Phase 10',
            'keys' => ['public_catalogue.withdraw'],
            'status' => 'ACTIVE',
            'route' => 'public-catalogue.index',
        ],
    ];

    /**
     * @return list<string>
     */
    public static function keysFor(string $module): array
    {
        return self::MODULES[$module]['keys'] ?? [];
    }

    /**
     * Modules the sidebar hides for a role. This is presentation only: access
     * control still runs through the permission keys, so a hidden module keeps
     * its routes and checks intact.
     *
     * @var array<string, list<string>>
     */
    public const NAV_HIDDEN = [
        'faculty' => ['academic_oversight', 'user_permission', 'maintenance'],
        'director' => ['syllabus_workspace', 'maintenance'],
        'admin' => ['maintenance', 'academic_oversight'],
        'superadmin' => ['syllabus_workspace', 'academic_oversight'],
    ];

    /**
     * Modules the sidebar may show for this actor, in registry order.
     *
     * @param  array{issuer?: string, subject?: string, role_key?: string}  $actor
     * @return array<string, array{label: string, icon: string, description: string, phase: string, keys: list<string>, status: string, route: string|null}>
     */
    public static function navModules(array $actor, PermissionEvaluator $permissions): array
    {
        $hidden = self::NAV_HIDDEN[(string) ($actor['role_key'] ?? '')] ?? [];

        return array_filter(
            self::MODULES,
            function (array $definition, string $module) use ($actor, $permissions, $hidden): bool {
                if (in_array($module, $hidden, true)) {
                    return false;
                }

                foreach ($definition['keys'] as $key) {
                    if ($permissions->allows($actor, $key)) {
                        return true;
                    }
                }

                return false;
            },
            ARRAY_FILTER_USE_BOTH
        );
    }

    /**
     * Resolve the page a module link should open for this actor. A module can be
     * visible through an oversight key without granting its main page, so the
     * link falls back to the module overview instead of a 403.
     *
     * @param  array{issuer?: string, subject?: string, role_key?: string}  $actor
     */
    public static function urlFor(string $module, array $actor, PermissionEvaluator $permissions): string
    {
        $definition = self::MODULES[$module] ?? null;

        if ($definition === null) {
            return route('modules.index');
        }

        $overview = route('modules.show', $module);

        return match ($module) {
            'syllabus_workspace' => ($permissions->allows($actor, 'syllabus_authoring.view')
                || $permissions->allows($actor, 'workspace.view'))
                    ? route('workspace.index')
                    : $overview,
            'academic_oversight' => $permissions->allows($actor, 'oversight.review.decide')
                ? route('oversight.index')
                : $overview,
            'user_permission' => match (true) {
                $permissions->allows($actor, 'rbac.overrides.view') => route('rbac.users'),
                $permissions->allows($actor, 'rbac.profiles.view') => route('rbac.checklists'),
                default => $overview,
            },
            default => $definition['route'] !== null ? route($definition['route']) : $overview,
        };
    }

    /**
     * The first module page this actor can actually open. Used as the landing
     * destination after the FRRS handoff, so there is no "signed in" stop page.
     *
     * @param  array{issuer?: string, subject?: string, role_key?: string}  $actor
     */
    public static function landingFor(array $actor, PermissionEvaluator $permissions): string
    {
        foreach (self::navModules($actor, $permissions) as $module => $definition) {
            $url = self::urlFor($module, $actor, $permissions);

            if ($url !== route('modules.show', $module)) {
                return $url;
            }
        }

        return route('modules.index');
    }

    public static function has(string $module): bool
    {
        return array_key_exists($module, self::MODULES);
    }

    public static function moduleFor(string $permissionKey): ?string
    {
        foreach (self::MODULES as $module => $definition) {
            if (in_array($permissionKey, $definition['keys'], true)) {
                return $module;
            }
        }

        return null;
    }
}
