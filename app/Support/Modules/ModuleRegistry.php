<?php

namespace App\Support\Modules;

final class ModuleRegistry
{
    /** @var array<string, array{label: string, description: string, phase: string, keys: list<string>, status: string}> */
    public const MODULES = [
        'syllabus_workspace' => [
            'label' => 'Syllabus Workspace',
            'description' => 'Course and term workspaces, authoring, autosave and working revisions.',
            'phase' => 'Phase 5B',
            'keys' => ['workspace.view', 'workspace.oversight.view', 'workspace.metadata.view', 'workspace.support.access', 'syllabus_authoring.view'],
            'status' => 'ACTIVE',
        ],
        'template_document' => [
            'label' => 'Templates and Documents',
            'description' => 'Template readiness, mapped templates, PDF preview and DOCX output.',
            'phase' => 'Phase 5 · Phase 8',
            'keys' => ['templates.mapping.view', 'templates.readiness.view', 'templates.mapping.manage', 'template.package.create', 'documents.generate.pdf', 'documents.generate.docx'],
            'status' => 'ACTIVE',
        ],
        'submission_handoff' => [
            'label' => 'Submission Handoffs',
            'description' => 'Faculty-confirmed handoff attempts, receipts and retry monitoring.',
            'phase' => 'Phase 9',
            'keys' => ['handoff.initiate', 'handoff.oversight.view', 'handoff.retry.manage', 'handoff.troubleshoot'],
            'status' => 'PLANNED',
        ],
        'academic_oversight' => [
            'label' => 'Academic Oversight',
            'description' => 'Director review decisions, publication and aggregate oversight.',
            'phase' => 'Phase 10',
            'keys' => ['oversight.progress.view_own', 'oversight.reports.view', 'oversight.operational.view', 'oversight.review.decide'],
            'status' => 'PLANNED',
        ],
        'user_permission' => [
            'label' => 'Users and Permissions',
            'description' => 'Global role checklists, individual overrides and bounded delegations.',
            'phase' => 'Phase 3',
            'keys' => ['rbac.profile.self.view', 'rbac.profiles.view', 'rbac.overrides.view', 'rbac.delegations.view'],
            'status' => 'ACTIVE',
        ],
        'maintenance' => [
            'label' => 'Maintenance',
            'description' => 'SyllabiHub notices, read-only mode and controlled bypass.',
            'phase' => 'Phase 11',
            'keys' => ['maintenance.view', 'maintenance.manage', 'maintenance.bypass'],
            'status' => 'PLANNED',
        ],
        'audit' => [
            'label' => 'Audit Trail',
            'description' => 'Significant SyllabiHub events with restricted read access.',
            'phase' => 'Phase 11',
            'keys' => ['audit.view.own', 'audit.summary.view', 'audit.operational.view', 'audit.view'],
            'status' => 'PLANNED',
        ],
        'system_configuration' => [
            'label' => 'System Configuration',
            'description' => 'Allow-listed SyllabiHub configuration, with secrets never rendered.',
            'phase' => 'Phase 11',
            'keys' => ['system_config.view', 'system_config.manage'],
            'status' => 'PLANNED',
        ],
        'public_catalogue' => [
            'label' => 'Public Catalogue',
            'description' => 'Published syllabus versions, official current and previous history.',
            'phase' => 'Phase 10',
            'keys' => ['public_catalogue.view', 'public_catalogue.sync_status.view', 'public_catalogue.monitor', 'public_catalogue.maintenance.manage'],
            'status' => 'PLANNED',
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
