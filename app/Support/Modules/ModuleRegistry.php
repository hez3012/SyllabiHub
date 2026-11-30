<?php

namespace App\Support\Modules;

final class ModuleRegistry
{
    /** @var array<string, array{label: string, keys: list<string>, status: string}> */
    public const MODULES = [
        'syllabus_workspace' => [
            'label' => 'Syllabus Workspace',
            'keys' => ['launch.access', 'workspace.view', 'workspace.oversight.view', 'workspace.metadata.view', 'workspace.support.access'],
            'status' => 'ACTIVE',
        ],
        'template_document' => [
            'label' => 'Templates and Documents',
            'keys' => ['templates.mapping.view', 'templates.readiness.view', 'templates.mapping.manage', 'template.package.create', 'documents.generate.pdf', 'documents.generate.docx'],
            'status' => 'ACTIVE',
        ],
        'submission_handoff' => [
            'label' => 'Submission Handoffs',
            'keys' => ['handoff.initiate', 'handoff.oversight.view', 'handoff.retry.manage', 'handoff.troubleshoot'],
            'status' => 'ACTIVE',
        ],
        'academic_oversight' => [
            'label' => 'Academic Oversight',
            'keys' => ['oversight.progress.view_own', 'oversight.reports.view', 'oversight.operational.view', 'oversight.review.decide'],
            'status' => 'ACTIVE',
        ],
        'user_permission' => [
            'label' => 'Users and Permissions',
            'keys' => ['rbac.profile.self.view', 'rbac.profiles.view', 'rbac.overrides.view', 'rbac.delegations.view'],
            'status' => 'ACTIVE',
        ],
        'maintenance' => [
            'label' => 'Maintenance',
            'keys' => ['maintenance.view', 'maintenance.manage', 'maintenance.bypass'],
            'status' => 'ACTIVE',
        ],
        'audit' => [
            'label' => 'Audit Trail',
            'keys' => ['audit.view.own', 'audit.summary.view', 'audit.operational.view', 'audit.view'],
            'status' => 'ACTIVE',
        ],
        'system_configuration' => [
            'label' => 'System Configuration',
            'keys' => ['system_config.view', 'system_config.manage'],
            'status' => 'ACTIVE',
        ],
        'public_catalogue' => [
            'label' => 'Public Catalogue',
            'keys' => ['public_catalogue.view', 'public_catalogue.sync_status.view', 'public_catalogue.monitor', 'public_catalogue.maintenance.manage'],
            'status' => 'ACTIVE',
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
