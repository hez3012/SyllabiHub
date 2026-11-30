<?php

namespace App\Support\Modules;

use App\Support\Rbac\PermissionRegistry;

/**
 * The nine approved SyllabiHub modules, their permission categories and the
 * honest FoR implementation status of each module.
 *
 * A module page is only a read-only operational surface. It never replaces the
 * domain feature and it never grants a permission: `access_keys` are evaluated
 * by the authoritative PermissionEvaluator on every request.
 */
final class ModuleRegistry
{
    public const STATUS_IMPLEMENTED = 'IMPLEMENTED';

    public const STATUS_PARTIAL = 'PARTIAL';

    public const STATUS_PLANNED = 'PLANNED';

    public const STATUS_LABELS = [
        self::STATUS_IMPLEMENTED => 'Implemented and enforced',
        self::STATUS_PARTIAL => 'Partially implemented',
        self::STATUS_PLANNED => 'Permission surface only (feature planned)',
    ];

    /**
     * @var array<string, array{
     *     category:string,
     *     label:string,
     *     purpose:string,
     *     access_keys:array<int,string>,
     *     status:string,
     *     boundary:string
     * }>
     */
    public const MODULES = [
        'workspace' => [
            'category' => 'syllabus_workspace',
            'label' => 'Syllabus Workspace Management',
            'purpose' => 'Faculty working spaces, drafts, autosave recovery and scoped oversight metadata.',
            'access_keys' => [
                'workspace.view',
                'workspace.oversight.view',
                'workspace.metadata.view',
                'workspace.support.access',
            ],
            'status' => self::STATUS_PARTIAL,
            'boundary' => 'Draft CRUD, autosave and revision editing arrive with the FoR Module 2 document feature. This release enforces the module and action permissions that already exist.',
        ],
        'templates' => [
            'category' => 'template_document',
            'label' => 'Template and Document Management',
            'purpose' => 'Mapped representations of FRRS-approved HAP templates plus the separate SyllabiHub technical readiness lifecycle.',
            'access_keys' => [
                'templates.source.view',
                'templates.mapping.view',
                'templates.readiness.view',
                'templates.mapping.manage',
                'templates.readiness.manage',
                'template.package.create',
                'template.package.validate',
                'template.package.publish',
                'template.package.retire',
            ],
            'status' => self::STATUS_PLANNED,
            'boundary' => 'FRRS remains authoritative for official HAP master templates and institutional approval. SyllabiHub readiness is technical only.',
        ],
        'handoffs' => [
            'category' => 'submission_handoff',
            'label' => 'Submission Handoff Monitoring',
            'purpose' => 'Faculty submission handoffs, duplicate-submission prevention and authorised operational retries.',
            'access_keys' => [
                'handoff.initiate',
                'handoff.view_own_status',
                'handoff.retry_own',
                'handoff.oversight.view',
                'handoff.retry.manage',
                'handoff.troubleshoot',
            ],
            'status' => self::STATUS_PLANNED,
            'boundary' => 'A SyllabiHub handoff attempt is not an FRRS receipt or approval. Retries never change an official FRRS decision.',
        ],
        'oversight' => [
            'category' => 'academic_oversight',
            'label' => 'Academic Oversight and Review',
            'purpose' => 'Read-only academic progress and operational oversight reporting.',
            'access_keys' => [
                'oversight.progress.view_own',
                'oversight.reports.view',
                'oversight.reports.export',
                'oversight.operational.view',
            ],
            'status' => self::STATUS_PLANNED,
            'boundary' => 'Official institutional approval, rejection and finalisation remain FRRS responsibilities.',
        ],
        'users' => [
            'category' => 'user_permission',
            'label' => 'User and Permission Management',
            'purpose' => 'Global role-default checklists, bounded account overrides and explicit Admin delegations.',
            'access_keys' => [
                'rbac.profile.self.view',
                'rbac.profiles.view',
                'rbac.overrides.view',
                'rbac.overrides.manage',
                'rbac.overrides.delegate',
                'rbac.delegations.view',
                'rbac.permissions.audit.view',
            ],
            'status' => self::STATUS_IMPLEMENTED,
            'boundary' => 'SyllabiHub never creates or edits institutional FRRS identities or roles. The mapped profile follows the currently selected FRRS role.',
        ],
        'maintenance' => [
            'category' => 'maintenance',
            'label' => 'Maintenance Management',
            'purpose' => 'SyllabiHub service status and maintenance notices.',
            'access_keys' => [
                'maintenance.view',
                'maintenance.manage',
                'maintenance.bypass',
            ],
            'status' => self::STATUS_PARTIAL,
            'boundary' => 'SyllabiHub maintenance never alters FRRS maintenance state. Maintenance bypass is protected and cannot be overridden.',
        ],
        'audit' => [
            'category' => 'audit',
            'label' => 'Audit Trail Access',
            'purpose' => 'SyllabiHub audit events: actor, action, resource, result and correlation reference.',
            'access_keys' => [
                'audit.view.own',
                'audit.summary.view',
                'audit.operational.view',
                'audit.view',
            ],
            'status' => self::STATUS_IMPLEMENTED,
            'boundary' => 'Audit records are append-only through the application; no role can edit or permanently delete them. No secrets or document text are stored.',
        ],
        'configuration' => [
            'category' => 'system_configuration',
            'label' => 'System Configuration',
            'purpose' => 'SyllabiHub-owned configuration and governance controls.',
            'access_keys' => [
                'system_config.view',
                'system_config.manage',
            ],
            'status' => self::STATUS_PARTIAL,
            'boundary' => 'Credentials, application keys, integration secrets and infrastructure values are never rendered. FRRS configuration stays in FRRS.',
        ],
        'catalogue' => [
            'category' => 'public_catalogue',
            'label' => 'Public Catalogue Administration',
            'purpose' => 'Presentation of officially approved and publicly eligible syllabi.',
            'access_keys' => [
                'public_catalogue.view',
                'public_catalogue.sync_status.view',
                'public_catalogue.monitor',
                'public_catalogue.maintenance.manage',
            ],
            'status' => self::STATUS_PLANNED,
            'boundary' => 'SyllabiHub cannot override FRRS publication or eligibility decisions. OPEN-012 eligibility policy remains unresolved.',
        ],
    ];

    public static function has(string $moduleKey): bool
    {
        return array_key_exists($moduleKey, self::MODULES);
    }

    /** @return array<string, array<string, mixed>> */
    public static function all(): array
    {
        return self::MODULES;
    }

    /**
     * A module is accessible when the actor holds at least one of its
     * access keys. Individual actions inside the module are checked again.
     *
     * @param  array<int, string>  $effectivePermissions
     */
    public static function allows(array $effectivePermissions, string $moduleKey): bool
    {
        if (! self::has($moduleKey)) {
            return false;
        }

        return array_intersect(self::MODULES[$moduleKey]['access_keys'], $effectivePermissions) !== [];
    }

    /** @param array<int, string> $effectivePermissions */
    public static function accessibleFor(array $effectivePermissions): array
    {
        $accessible = [];

        foreach (self::MODULES as $moduleKey => $module) {
            if (self::allows($effectivePermissions, $moduleKey)) {
                $accessible[$moduleKey] = $module;
            }
        }

        return $accessible;
    }

    /**
     * Delegation-aware module access. A delegated Admin holds no global
     * `rbac.*` default (the approved matrix grants none), but must still reach
     * the User and Permission Management surface for the accounts and keys in
     * its delegation. Every action inside remains delegated-scope checked.
     *
     * @param array<int, string> $effectivePermissions
     */
    public static function allowsForActor(
        array $effectivePermissions,
        string $moduleKey,
        bool $hasActiveDelegation
    ): bool {
        if (self::allows($effectivePermissions, $moduleKey)) {
            return true;
        }

        return $hasActiveDelegation && $moduleKey === 'users';
    }

    /**
     * @param array<int, string> $effectivePermissions
     * @return array<string, array<string, mixed>>
     */
    public static function accessibleForActor(array $effectivePermissions, bool $hasActiveDelegation): array
    {
        $accessible = [];

        foreach (self::MODULES as $moduleKey => $module) {
            if (self::allowsForActor($effectivePermissions, $moduleKey, $hasActiveDelegation)) {
                $accessible[$moduleKey] = $module;
            }
        }

        return $accessible;
    }

    /** @return array<int, string> */
    public static function permissionKeys(string $moduleKey): array
    {
        return self::has($moduleKey)
            ? PermissionRegistry::keysForCategory(self::MODULES[$moduleKey]['category'])
            : [];
    }
}
