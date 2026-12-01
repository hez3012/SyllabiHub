<?php

namespace App\Support\Rbac;

final class PermissionRegistry
{
    public const ALLOW = 'allow';

    public const DENY = 'deny';

    /** @var list<string> */
    public const PROFILES = ['faculty', 'admin', 'director', 'superadmin'];

    /** @var list<string> */
    public const SCOPES = ['self', 'own', 'assigned', 'delegated', 'oversight', 'global'];

    /** @var array<string, string> */
    public const CATEGORY_LABELS = [
        'workspace' => 'Syllabus workspace',
        'template_document' => 'Templates and documents',
        'submission_handoff' => 'Submission handoffs',
        'academic_oversight' => 'Academic oversight',
        'user_permission' => 'Users and permissions',
        'maintenance' => 'Maintenance',
        'audit' => 'Audit trail',
        'system_configuration' => 'System settings',
        'public_catalogue' => 'Public catalogue',
    ];

    /** @var list<string> */
    public const PROTECTED_KEYS = [
        'rbac.profiles.view',
        'rbac.profiles.manage',
        'rbac.overrides.delegate',
        'rbac.delegations.view',
        'maintenance.bypass',
        'system_config.manage',
    ];

    /** Modules an Admin may manage individual overrides for (DEC-137). */
    public const ADMIN_OVERRIDE_MODULES = [
        'template_document',
        'submission_handoff',
        'academic_oversight',
        'audit',
        'public_catalogue',
    ];

    /** Keys an Admin may never grant even inside its modules. */
    public const ADMIN_DENIED_KEYS = [
        'oversight.review.decide',
        'public_catalogue.withdraw',
        'public_catalogue.maintenance.manage',
        'handoff.troubleshoot',
        'template.package.validate',
        'template.package.publish',
        'template.package.retire',
        'template.package.delete',
        'syllabus_authoring.push',
        'syllabus_authoring.presets',
    ];

    /**
     * @return array<string, array{category: string, scope: string, label: string, description: string, protected: bool, defaults: array<string, string>}>
     */
    public static function keys(): array
    {
        $allow = self::ALLOW;
        $deny = self::DENY;

        return [
            'launch.access' => self::key('workspace', 'self', 'Enter SyllabiHub', 'Launch the authenticated workspace.', ['faculty' => $allow, 'admin' => $allow, 'director' => $allow, 'superadmin' => $allow]),
            'workspace.view' => self::key('workspace', 'own', 'View own workspaces', 'See workspaces the actor owns or is assigned to.', ['faculty' => $allow]),
            'workspace.create' => self::key('workspace', 'own', 'Create workspace', 'Create a course/term workspace from an approved template.', ['faculty' => $allow]),
            'workspace.update.own' => self::key('workspace', 'own', 'Edit own workspace', 'Update a workspace the actor owns.', ['faculty' => $allow]),
            'workspace.archive.own' => self::key('workspace', 'own', 'Archive own workspace', 'Archive or delete an owned draft (archive-first).', ['faculty' => $allow]),
            'workspace.recover.own' => self::key('workspace', 'own', 'Recover own workspace', 'Recover an archived workspace the actor owns.', ['faculty' => $allow]),
            'workspace.export.own' => self::key('workspace', 'own', 'Export own workspace', 'Export owned workspace metadata.', ['faculty' => $allow]),
            'workspace.oversight.view' => self::key('workspace', 'oversight', 'Workspace oversight', 'Read-only workspace oversight without body content.', ['admin' => $allow, 'director' => $allow]),
            'workspace.metadata.view' => self::key('workspace', 'oversight', 'Workspace metadata', 'View workspace metadata only.', ['admin' => $allow]),
            'workspace.support.access' => self::key('workspace', 'oversight', 'Support access', 'Support metadata access; never body editing.', ['superadmin' => $allow]),

            'documents.view' => self::key('template_document', 'own', 'View documents', 'View owned syllabus documents.', ['faculty' => $allow]),
            'documents.create' => self::key('template_document', 'assigned', 'Create document', 'Create a document from an assigned template.', ['faculty' => $allow]),
            'documents.update' => self::key('template_document', 'own', 'Edit document', 'Edit an owned document.', ['faculty' => $allow]),
            'documents.archive' => self::key('template_document', 'own', 'Archive document', 'Archive a document record.', ['superadmin' => $allow]),
            'revisions.view' => self::key('template_document', 'own', 'View revisions', 'View owned revision history.', ['faculty' => $allow]),
            'revisions.compare' => self::key('template_document', 'own', 'Compare revisions', 'Compare two owned revisions.', ['faculty' => $allow]),
            'revisions.restore' => self::key('template_document', 'own', 'Restore revision', 'Restore a prior revision as a new revision.', ['faculty' => $allow]),
            'templates.source.view' => self::key('template_document', 'assigned', 'View source template', 'View the assigned FRRS source template.', ['faculty' => $allow, 'admin' => $allow]),
            'templates.mapping.view' => self::key('template_document', 'oversight', 'View template mapping', 'View the mapped template representation.', ['faculty' => $allow, 'admin' => $allow, 'director' => $allow, 'superadmin' => $allow]),
            'templates.mapping.manage' => self::key('template_document', 'global', 'Manage template mapping', 'Prepare and manage the mapped template.', ['admin' => $allow]),
            'templates.readiness.view' => self::key('template_document', 'oversight', 'View readiness', 'View the internal readiness lifecycle.', ['faculty' => $allow, 'admin' => $allow, 'director' => $allow, 'superadmin' => $allow]),
            'templates.readiness.manage' => self::key('template_document', 'global', 'Manage readiness', 'Move a template through the readiness lifecycle.', ['admin' => $allow, 'superadmin' => $allow]),
            'template.package.create' => self::key('template_document', 'global', 'Create template package', 'Create a versioned template package.', ['admin' => $allow, 'superadmin' => $allow]),
            'template.package.validate' => self::key('template_document', 'global', 'Validate template package', 'Validate a template package.', ['superadmin' => $allow]),
            'template.package.publish' => self::key('template_document', 'global', 'Publish template package', 'Mark a template package Ready for Faculty Use.', ['superadmin' => $allow]),
            'template.package.retire' => self::key('template_document', 'global', 'Retire template package', 'Retire a template package.', ['superadmin' => $allow]),
            'template.package.delete' => self::key('template_document', 'global', 'Delete archived template', 'Permanently delete an archived or removed template version and its stored file.', ['admin' => $allow, 'superadmin' => $allow]),
            'syllabus_authoring.view' => self::key('template_document', 'global', 'Open syllabus authoring', 'Open the template authoring workspace and its own records.', ['admin' => $allow, 'superadmin' => $allow]),
            'syllabus_authoring.manage' => self::key('template_document', 'global', 'Manage authored templates', 'Create, edit, archive and restore authored templates.', ['admin' => $allow, 'superadmin' => $allow]),
            'syllabus_authoring.import' => self::key('template_document', 'global', 'Import Word documents', 'Import a Word document into the authoring workspace.', ['admin' => $allow, 'superadmin' => $allow]),
            'syllabus_authoring.export' => self::key('template_document', 'global', 'Export authored templates', 'Download PDF and DOCX reference copies.', ['admin' => $allow, 'superadmin' => $allow]),
            'syllabus_authoring.push' => self::key('template_document', 'global', 'Send to FRRS as draft', 'Send a saved revision to FRRS as a draft.', ['admin' => $allow, 'superadmin' => $allow]),
            'syllabus_authoring.presets' => self::key('template_document', 'global', 'Manage structure presets', 'Create and change the editable structure presets.', ['admin' => $allow, 'superadmin' => $allow]),
            'documents.generate.pdf' => self::key('template_document', 'own', 'Generate PDF', 'Generate a PDF preview from a saved revision.', ['faculty' => $allow]),
            'documents.generate.docx' => self::key('template_document', 'own', 'Generate DOCX', 'Generate a DOCX from a saved revision.', ['faculty' => $allow]),
            'documents.download' => self::key('template_document', 'own', 'Download document', 'Download an owned generated artifact.', ['faculty' => $allow]),

            'handoff.initiate' => self::key('submission_handoff', 'own', 'Start a handoff', 'Send an approved syllabus to FRRS.', ['faculty' => $allow]),
            'handoff.view_own_status' => self::key('submission_handoff', 'own', 'See your handoff', 'Check the status of your own handoff.', ['faculty' => $allow]),
            'handoff.retry_own' => self::key('submission_handoff', 'own', 'Retry your handoff', 'Try your own handoff again after a failure.', ['faculty' => $allow]),
            'handoff.oversight.view' => self::key('submission_handoff', 'oversight', 'See all handoffs', 'See the status of every handoff.', ['admin' => $allow, 'director' => $allow, 'superadmin' => $allow]),
            'handoff.retry.manage' => self::key('submission_handoff', 'delegated', 'Retry handoffs', 'Retry any handoff that failed.', ['admin' => $allow, 'superadmin' => $allow]),
            'handoff.troubleshoot' => self::key('submission_handoff', 'global', 'Fix failed handoffs', 'Investigate and resolve failed handoffs.', ['superadmin' => $allow]),

            'oversight.progress.view_own' => self::key('academic_oversight', 'own', 'View own progress', 'View the actor\'s own progress.', ['faculty' => $allow]),
            'oversight.reports.view' => self::key('academic_oversight', 'oversight', 'View oversight reports', 'View aggregate oversight reports.', ['director' => $allow]),
            'oversight.reports.export' => self::key('academic_oversight', 'oversight', 'Export oversight reports', 'Export aggregate oversight reports.', ['director' => $allow]),
            'oversight.operational.view' => self::key('academic_oversight', 'oversight', 'Operational oversight', 'View operational oversight summaries.', ['admin' => $allow, 'superadmin' => $allow]),
            'oversight.review.decide' => self::key('academic_oversight', 'assigned', 'Review decision', 'Approve or reject a submitted syllabus.', ['director' => $allow]),

            'rbac.profile.self.view' => self::key('user_permission', 'self', 'See your own permissions', 'See what you are allowed to do.', ['faculty' => $allow]),
            'rbac.profiles.view' => self::key('user_permission', 'global', 'See role permissions', 'See what each role can do by default.', ['superadmin' => $allow], true),
            'rbac.profiles.manage' => self::key('user_permission', 'global', 'Change role permissions', 'Choose what each role can do by default.', ['superadmin' => $allow], true),
            'rbac.overrides.view' => self::key('user_permission', 'delegated', 'See one account\'s permissions', 'Open the checklist of a single account.', ['admin' => $allow, 'superadmin' => $allow]),
            'rbac.overrides.manage' => self::key('user_permission', 'delegated', 'Change one account\'s permissions', 'Adjust what a single account is allowed to do.', ['admin' => $allow, 'superadmin' => $allow]),
            'rbac.overrides.delegate' => self::key('user_permission', 'global', 'Let an Admin manage an account', 'Allow an Admin to adjust one account.', ['superadmin' => $allow], true),
            'rbac.delegations.view' => self::key('user_permission', 'global', 'See delegated Admin access', 'See which Admins may adjust accounts.', ['superadmin' => $allow], true),
            'rbac.permissions.audit.view' => self::key('user_permission', 'global', 'See permission changes', 'See the history of permission changes.', ['superadmin' => $allow]),

            'maintenance.view' => self::key('maintenance', 'global', 'View maintenance', 'View maintenance notices and state.', ['faculty' => $allow, 'admin' => $allow, 'director' => $allow, 'superadmin' => $allow]),
            'maintenance.manage' => self::key('maintenance', 'global', 'Manage maintenance', 'Manage SyllabiHub maintenance controls.', ['superadmin' => $allow]),
            'maintenance.bypass' => self::key('maintenance', 'global', 'Bypass read-only mode', 'Bypass read-only mode under audit.', ['superadmin' => $allow], true),

            'audit.view.own' => self::key('audit', 'own', 'View own audit', 'View the actor\'s own event history.', ['faculty' => $allow]),
            'audit.summary.view' => self::key('audit', 'oversight', 'View audit summaries', 'View summary audit events.', ['director' => $allow]),
            'audit.summary.export' => self::key('audit', 'oversight', 'Export audit summaries', 'Export summary audit events.', ['director' => $allow]),
            'audit.operational.view' => self::key('audit', 'delegated', 'Operational audit', 'View operational audit events.', ['admin' => $allow]),
            'audit.view' => self::key('audit', 'global', 'View full audit', 'View the full SyllabiHub audit trail.', ['superadmin' => $allow]),
            'audit.export' => self::key('audit', 'global', 'Export audit', 'Export audit records.', ['superadmin' => $allow]),

            'system_config.view' => self::key('system_configuration', 'global', 'View configuration', 'View allow-listed configuration.', ['superadmin' => $allow]),
            'system_config.manage' => self::key('system_configuration', 'global', 'Manage configuration', 'Change allow-listed configuration.', ['superadmin' => $allow], true),

            'public_catalogue.view' => self::key('public_catalogue', 'global', 'View catalogue', 'View the public catalogue administration surface.', ['faculty' => $allow, 'admin' => $allow, 'director' => $allow, 'superadmin' => $allow]),
            'public_catalogue.sync_status.view' => self::key('public_catalogue', 'oversight', 'View sync status', 'View catalogue synchronization status.', ['admin' => $allow, 'director' => $allow, 'superadmin' => $allow]),
            'public_catalogue.monitor' => self::key('public_catalogue', 'oversight', 'Monitor catalogue', 'Monitor catalogue operations.', ['admin' => $allow, 'superadmin' => $allow]),
            'public_catalogue.maintenance.manage' => self::key('public_catalogue', 'global', 'Manage catalogue presentation', 'Manage catalogue presentation and notices.', ['superadmin' => $allow]),
            'public_catalogue.withdraw' => self::key('public_catalogue', 'global', 'Withdraw published version', 'Withdraw a published syllabus from public view.', ['superadmin' => $allow]),
        ];
    }

    public static function has(string $key): bool
    {
        return array_key_exists($key, self::keys());
    }

    public static function isProtected(string $key): bool
    {
        return in_array($key, self::PROTECTED_KEYS, true);
    }

    public static function categoryFor(string $key): ?string
    {
        return self::keys()[$key]['category'] ?? null;
    }

    public static function moduleFor(string $key): ?string
    {
        return self::categoryFor($key);
    }

    public static function defaultFor(string $profile, string $key): string
    {
        return self::keys()[$key]['defaults'][$profile] ?? self::DENY;
    }

    /**
     * @return array<string, string>
     */
    public static function defaultsFor(string $profile): array
    {
        $defaults = [];

        foreach (self::keys() as $key => $definition) {
            $defaults[$key] = $definition['defaults'][$profile] ?? self::DENY;
        }

        return $defaults;
    }

    public static function isAdminOverrideable(string $key): bool
    {
        $definition = self::keys()[$key] ?? null;

        if ($definition === null || $definition['protected'] || in_array($key, self::ADMIN_DENIED_KEYS, true)) {
            return false;
        }

        return in_array($definition['category'], self::ADMIN_OVERRIDE_MODULES, true);
    }

    /**
     * @return array{category: string, scope: string, label: string, description: string, protected: bool, defaults: array<string, string>}
     */
    private static function key(string $category, string $scope, string $label, string $description, array $defaults, bool $protected = false): array
    {
        return [
            'category' => $category,
            'scope' => $scope,
            'label' => $label,
            'description' => $description,
            'protected' => $protected,
            'defaults' => $defaults,
        ];
    }
}
