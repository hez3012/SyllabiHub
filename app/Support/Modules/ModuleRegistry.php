<?php

namespace App\Support\Modules;

final class ModuleRegistry
{
    /** @var array<string, array{label: string, description: string, phase: string, keys: list<string>, status: string, route: string|null}> */
    public const MODULES = [
        'syllabus_workspace' => [
            'label' => 'Syllabus Workspace',
            'description' => 'Course and term workspaces, authoring, autosave and working revisions.',
            'phase' => 'Phase 5B · Phase 6',
            'keys' => ['workspace.view', 'workspace.oversight.view', 'workspace.metadata.view', 'workspace.support.access', 'syllabus_authoring.view'],
            'status' => 'ACTIVE',
            'route' => 'workspace.index',
        ],
        'academic_oversight' => [
            'label' => 'Academic Oversight',
            'description' => 'Director review decisions, publication and aggregate oversight.',
            'phase' => 'Phase 10',
            'keys' => ['oversight.progress.view_own', 'oversight.reports.view', 'oversight.operational.view', 'oversight.review.decide'],
            'status' => 'ACTIVE',
            'route' => null,
        ],
        'user_permission' => [
            'label' => 'Users and Permissions',
            'description' => 'Global role checklists for the Super Admin and per-account checklists for the Admin.',
            'phase' => 'Phase 3',
            'keys' => ['rbac.profile.self.view', 'rbac.profiles.view', 'rbac.overrides.view', 'rbac.delegations.view'],
            'status' => 'ACTIVE',
            'route' => null,
        ],
        'maintenance' => [
            'label' => 'Maintenance',
            'description' => 'SyllabiHub notices, read-only mode and controlled bypass.',
            'phase' => 'Phase 11',
            'keys' => ['maintenance.view', 'maintenance.manage', 'maintenance.bypass'],
            'status' => 'ACTIVE',
            'route' => 'maintenance.index',
        ],
        'audit' => [
            'label' => 'Audit Trail',
            'description' => 'Significant SyllabiHub events with restricted read access.',
            'phase' => 'Phase 11',
            'keys' => ['audit.view.own', 'audit.summary.view', 'audit.operational.view', 'audit.view'],
            'status' => 'ACTIVE',
            'route' => 'audit.index',
        ],
        'system_configuration' => [
            'label' => 'System Configuration',
            'description' => 'Allow-listed SyllabiHub configuration, with secrets never rendered.',
            'phase' => 'Phase 11',
            'keys' => ['system_config.view', 'system_config.manage'],
            'status' => 'ACTIVE',
            'route' => 'system-config.index',
        ],
        'public_catalogue' => [
            'label' => 'Public Catalogue',
            'description' => 'Published syllabus versions, official current and previous history.',
            'phase' => 'Phase 10',
            'keys' => ['public_catalogue.view', 'public_catalogue.sync_status.view', 'public_catalogue.monitor', 'public_catalogue.maintenance.manage'],
            'status' => 'PLANNED',
            'route' => null,
        ],
    ];

    /**
     * @return list<string>
     */
    public static function keysFor(string $module): array
    {
        return self::MODULES[$module]['keys'] ?? [];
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
