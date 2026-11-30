<?php

namespace App\Support\Rbac;

/**
 * Canonical SyllabiHub permission vocabulary, the nine approved checklist
 * categories and the initial role defaults.
 *
 * Every key is a single meaningful action with an explicit resource scope. A
 * key such as `workspace.update.own` never authorizes a different faculty
 * member's workspace; the scope is enforced by the evaluator helpers and by
 * the concrete operation, not by the checkbox alone.
 *
 * Defaults are the approved baseline from
 * 03_REQUIREMENTS_AND_WORKFLOWS/07_RBAC_AND_PERMISSION_MATRIX.md. Only
 * `launch.access` is CONFIRMED for all four profiles (DEC-069); the rest are
 * approved-direction defaults that a mapped Super Admin can change through the
 * governed checklist editor.
 */
final class PermissionRegistry
{
    public const EFFECT_ALLOW = 'allow';

    public const EFFECT_DENY = 'deny';

    /**
     * Resource scopes. A scope describes whose data the action may touch.
     */
    public const SCOPE_SELF = 'self';

    public const SCOPE_OWN = 'own';

    public const SCOPE_ASSIGNED = 'assigned';

    public const SCOPE_DELEGATED = 'delegated';

    public const SCOPE_OVERSIGHT = 'oversight';

    public const SCOPE_GLOBAL = 'global';

    public const SCOPE_LABELS = [
        self::SCOPE_SELF => 'Own identity only',
        self::SCOPE_OWN => 'Own records only',
        self::SCOPE_ASSIGNED => 'Explicitly assigned records only',
        self::SCOPE_DELEGATED => 'Only within an active bounded delegation',
        self::SCOPE_OVERSIGHT => 'Authorised oversight summaries only',
        self::SCOPE_GLOBAL => 'Global SyllabiHub configuration',
    ];

    /** @var array<string, string> */
    public const PROFILES = [
        'faculty' => 'Faculty',
        'admin' => 'Admin',
        'director' => 'Director',
        'superadmin' => 'Super Admin',
    ];

    /** @var array<string, string> */
    public const CATEGORIES = [
        'syllabus_workspace' => 'Syllabus Workspace Management',
        'template_document' => 'Template and Document Management',
        'submission_handoff' => 'Submission Handoff Monitoring',
        'academic_oversight' => 'Academic Oversight and Review',
        'user_permission' => 'User and Permission Management',
        'maintenance' => 'Maintenance Management',
        'audit' => 'Audit Trail Access',
        'system_configuration' => 'System Configuration',
        'public_catalogue' => 'Public Catalogue Administration',
    ];

    /**
     * Governance keys that keep the permission system recoverable. They can
     * never be disabled through the checklist, granted to another profile by a
     * checklist edit, or handed out as an account override.
     *
     * @var array<int, string>
     */
    public const GOVERNANCE_KEYS = [
        'rbac.profiles.view',
        'rbac.profiles.manage',
        'rbac.overrides.delegate',
        'rbac.delegations.view',
    ];

    /**
     * A permission that must never be edited or overridden.
     *
     * @var array<int, string>
     */
    public const PROTECTED_KEYS = [
        ...self::GOVERNANCE_KEYS,
        'maintenance.bypass',
        'system_config.manage',
    ];

    /**
     * Module 1 — Syllabus Workspace Management.
     *
     * @var array<string, array<string, mixed>>
     */
    private const SYLLABUS_WORKSPACE = [
        'launch.access' => [
            'label' => 'Enter the SyllabiHub shell',
            'description' => 'Open the authenticated SyllabiHub shell. The FRRS sidebar follows this permission and SyllabiHub rechecks it on callback.',
            'scope' => self::SCOPE_SELF,
            'defaults' => ['faculty' => self::EFFECT_ALLOW, 'admin' => self::EFFECT_ALLOW, 'director' => self::EFFECT_ALLOW, 'superadmin' => self::EFFECT_ALLOW],
            'status' => 'CONFIRMED',
        ],
        'workspace.view' => [
            'label' => 'View own workspace metadata',
            'description' => 'View the faculty member\'s own syllabus workspace list and metadata. Never grants access to another faculty member\'s workspace.',
            'scope' => self::SCOPE_OWN,
            'defaults' => ['faculty' => self::EFFECT_ALLOW, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_DENY],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'workspace.create' => [
            'label' => 'Create own workspace',
            'description' => 'Create a syllabus working draft owned by the authenticated faculty member.',
            'scope' => self::SCOPE_OWN,
            'defaults' => ['faculty' => self::EFFECT_ALLOW, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_DENY],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'workspace.update.own' => [
            'label' => 'Update own workspace',
            'description' => 'Edit the faculty member\'s own working draft. Ownership is rechecked per record.',
            'scope' => self::SCOPE_OWN,
            'defaults' => ['faculty' => self::EFFECT_ALLOW, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_DENY],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'workspace.archive.own' => [
            'label' => 'Archive own workspace draft',
            'description' => 'Archive the faculty member\'s own draft without permanent deletion. The approved matrix does not grant archive to Faculty, so the default is deny.',
            'scope' => self::SCOPE_OWN,
            'defaults' => ['faculty' => self::EFFECT_DENY, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_DENY],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'workspace.recover.own' => [
            'label' => 'Recover own archived draft',
            'description' => 'Recover the faculty member\'s own archived draft. No historical record is deleted.',
            'scope' => self::SCOPE_OWN,
            'defaults' => ['faculty' => self::EFFECT_ALLOW, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_DENY],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'workspace.export.own' => [
            'label' => 'Export own workspace',
            'description' => 'Export or download the faculty member\'s own workspace data. Export obeys the same ownership scope as viewing.',
            'scope' => self::SCOPE_OWN,
            'defaults' => ['faculty' => self::EFFECT_ALLOW, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_DENY],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'workspace.oversight.view' => [
            'label' => 'View workspace oversight information',
            'description' => 'View authorised read-only oversight information. Does not include syllabus body editing.',
            'scope' => self::SCOPE_OVERSIGHT,
            'defaults' => ['faculty' => self::EFFECT_DENY, 'admin' => self::EFFECT_ALLOW, 'director' => self::EFFECT_ALLOW, 'superadmin' => self::EFFECT_DENY],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'workspace.metadata.view' => [
            'label' => 'View operational workspace metadata',
            'description' => 'View limited workspace metadata for operational support. Does not grant unrestricted syllabus body access.',
            'scope' => self::SCOPE_OVERSIGHT,
            'defaults' => ['faculty' => self::EFFECT_DENY, 'admin' => self::EFFECT_ALLOW, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_DENY],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'workspace.support.access' => [
            'label' => 'Scoped technical workspace support',
            'description' => 'Scoped technical support access to workspace metadata. Never blanket access to all faculty content.',
            'scope' => self::SCOPE_OVERSIGHT,
            'defaults' => ['faculty' => self::EFFECT_DENY, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_ALLOW],
            'status' => 'PROPOSED_DEFAULT',
        ],
    ];

    /**
     * Module 2 — Template and Document Management.
     *
     * @var array<string, array<string, mixed>>
     */
    private const TEMPLATE_DOCUMENT = [
        'documents.view' => [
            'label' => 'View own syllabus document',
            'description' => 'View the faculty member\'s own syllabus document content.',
            'scope' => self::SCOPE_OWN,
            'defaults' => ['faculty' => self::EFFECT_ALLOW, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_DENY],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'documents.create' => [
            'label' => 'Create own syllabus document',
            'description' => 'Create a syllabus document from an assigned approved template.',
            'scope' => self::SCOPE_ASSIGNED,
            'defaults' => ['faculty' => self::EFFECT_ALLOW, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_DENY],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'documents.update' => [
            'label' => 'Update own syllabus document',
            'description' => 'Edit the faculty member\'s own syllabus document.',
            'scope' => self::SCOPE_OWN,
            'defaults' => ['faculty' => self::EFFECT_ALLOW, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_DENY],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'documents.archive' => [
            'label' => 'Archive own syllabus document',
            'description' => 'Archive an own document without permanent deletion. The approved matrix reserves archive for Super Admin in this module.',
            'scope' => self::SCOPE_OWN,
            'defaults' => ['faculty' => self::EFFECT_DENY, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_ALLOW],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'revisions.view' => [
            'label' => 'View authorised revision history',
            'description' => 'View the revision history of an authorised document.',
            'scope' => self::SCOPE_OWN,
            'defaults' => ['faculty' => self::EFFECT_ALLOW, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_DENY],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'revisions.compare' => [
            'label' => 'Compare authorised revisions',
            'description' => 'Compare two revisions of an authorised document.',
            'scope' => self::SCOPE_OWN,
            'defaults' => ['faculty' => self::EFFECT_ALLOW, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_DENY],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'revisions.restore' => [
            'label' => 'Restore an authorised revision',
            'description' => 'Restore an earlier revision as a new revision. No historical revision is overwritten.',
            'scope' => self::SCOPE_OWN,
            'defaults' => ['faculty' => self::EFFECT_ALLOW, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_DENY],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'templates.source.view' => [
            'label' => 'View applicable FRRS source template',
            'description' => 'View the mapped representation of the applicable FRRS-approved HAP template.',
            'scope' => self::SCOPE_ASSIGNED,
            'defaults' => ['faculty' => self::EFFECT_ALLOW, 'admin' => self::EFFECT_ALLOW, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_DENY],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'templates.mapping.view' => [
            'label' => 'View SyllabiHub template mapping',
            'description' => 'View the SyllabiHub working mapping of a template. FRRS remains authoritative for the official master template.',
            'scope' => self::SCOPE_OVERSIGHT,
            'defaults' => ['faculty' => self::EFFECT_ALLOW, 'admin' => self::EFFECT_ALLOW, 'director' => self::EFFECT_ALLOW, 'superadmin' => self::EFFECT_ALLOW],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'templates.mapping.manage' => [
            'label' => 'Manage SyllabiHub template mapping',
            'description' => 'Prepare technical template onboarding packages and update SyllabiHub mappings. Never changes official FRRS HAP status.',
            'scope' => self::SCOPE_GLOBAL,
            'defaults' => ['faculty' => self::EFFECT_DENY, 'admin' => self::EFFECT_ALLOW, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_DENY],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'templates.readiness.view' => [
            'label' => 'View SyllabiHub template readiness',
            'description' => 'View the SyllabiHub technical readiness lifecycle, which is separate from official FRRS HAP status.',
            'scope' => self::SCOPE_OVERSIGHT,
            'defaults' => ['faculty' => self::EFFECT_ALLOW, 'admin' => self::EFFECT_ALLOW, 'director' => self::EFFECT_ALLOW, 'superadmin' => self::EFFECT_ALLOW],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'templates.readiness.manage' => [
            'label' => 'Manage SyllabiHub template readiness',
            'description' => 'Move a technical template package through validation. Final readiness publication is separately protected.',
            'scope' => self::SCOPE_GLOBAL,
            'defaults' => ['faculty' => self::EFFECT_DENY, 'admin' => self::EFFECT_ALLOW, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_ALLOW],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'template.package.create' => [
            'label' => 'Create technical template package',
            'description' => 'Create a SyllabiHub technical template package for onboarding.',
            'scope' => self::SCOPE_GLOBAL,
            'defaults' => ['faculty' => self::EFFECT_DENY, 'admin' => self::EFFECT_ALLOW, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_ALLOW],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'template.package.validate' => [
            'label' => 'Validate technical template package',
            'description' => 'Validate a technical template package against the mapped representation.',
            'scope' => self::SCOPE_GLOBAL,
            'defaults' => ['faculty' => self::EFFECT_DENY, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_ALLOW],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'template.package.publish' => [
            'label' => 'Mark package Ready for Faculty Use',
            'description' => 'Publish a validated technical package as Ready for Faculty Use. This is SyllabiHub readiness only.',
            'scope' => self::SCOPE_GLOBAL,
            'defaults' => ['faculty' => self::EFFECT_DENY, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_ALLOW],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'template.package.retire' => [
            'label' => 'Retire technical template package',
            'description' => 'Retire a SyllabiHub technical package without deleting its history.',
            'scope' => self::SCOPE_GLOBAL,
            'defaults' => ['faculty' => self::EFFECT_DENY, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_ALLOW],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'documents.generate.pdf' => [
            'label' => 'Generate PDF output',
            'description' => 'Generate PDF output for an authorised document. PDF and DOCX statuses are independent.',
            'scope' => self::SCOPE_OWN,
            'defaults' => ['faculty' => self::EFFECT_ALLOW, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_DENY],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'documents.generate.docx' => [
            'label' => 'Generate DOCX output',
            'description' => 'Generate DOCX output for an authorised document.',
            'scope' => self::SCOPE_OWN,
            'defaults' => ['faculty' => self::EFFECT_ALLOW, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_DENY],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'documents.download' => [
            'label' => 'Download authorised output',
            'description' => 'Download an authorised generated file. The same ownership scope as viewing is rechecked.',
            'scope' => self::SCOPE_OWN,
            'defaults' => ['faculty' => self::EFFECT_ALLOW, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_DENY],
            'status' => 'PROPOSED_DEFAULT',
        ],
    ];

    /**
     * Module 3 — Submission Handoff Monitoring.
     *
     * @var array<string, array<string, mixed>>
     */
    private const SUBMISSION_HANDOFF = [
        'handoff.initiate' => [
            'label' => 'Initiate own submission handoff',
            'description' => 'Initiate the faculty member\'s own submission handoff to FRRS. A handoff attempt is not an FRRS receipt or approval.',
            'scope' => self::SCOPE_OWN,
            'defaults' => ['faculty' => self::EFFECT_ALLOW, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_DENY],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'handoff.view_own_status' => [
            'label' => 'View own handoff status',
            'description' => 'View the status of the faculty member\'s own submission handoffs.',
            'scope' => self::SCOPE_OWN,
            'defaults' => ['faculty' => self::EFFECT_ALLOW, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_DENY],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'handoff.retry_own' => [
            'label' => 'Retry own handoff',
            'description' => 'Retry the faculty member\'s own failed handoff. Retries never alter an official FRRS decision.',
            'scope' => self::SCOPE_OWN,
            'defaults' => ['faculty' => self::EFFECT_ALLOW, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_DENY],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'handoff.oversight.view' => [
            'label' => 'View handoff oversight summaries',
            'description' => 'View authorised read-only handoff oversight summaries. Duplicate submissions remain blocked.',
            'scope' => self::SCOPE_OVERSIGHT,
            'defaults' => ['faculty' => self::EFFECT_DENY, 'admin' => self::EFFECT_ALLOW, 'director' => self::EFFECT_ALLOW, 'superadmin' => self::EFFECT_ALLOW],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'handoff.retry.manage' => [
            'label' => 'Authorised handoff retry',
            'description' => 'Perform a scoped operational retry for an authorised handoff.',
            'scope' => self::SCOPE_DELEGATED,
            'defaults' => ['faculty' => self::EFFECT_DENY, 'admin' => self::EFFECT_ALLOW, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_ALLOW],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'handoff.troubleshoot' => [
            'label' => 'Technical handoff troubleshooting',
            'description' => 'Broader technical troubleshooting and authorised retry actions for handoff failures.',
            'scope' => self::SCOPE_GLOBAL,
            'defaults' => ['faculty' => self::EFFECT_DENY, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_ALLOW],
            'status' => 'PROPOSED_DEFAULT',
        ],
    ];

    /**
     * Module 4 — Academic Oversight and Review.
     *
     * @var array<string, array<string, mixed>>
     */
    private const ACADEMIC_OVERSIGHT = [
        'oversight.progress.view_own' => [
            'label' => 'View own academic progress',
            'description' => 'View the faculty member\'s own academic and workspace progress.',
            'scope' => self::SCOPE_OWN,
            'defaults' => ['faculty' => self::EFFECT_ALLOW, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_DENY],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'oversight.reports.view' => [
            'label' => 'View oversight reports',
            'description' => 'View authorised read-only oversight reports.',
            'scope' => self::SCOPE_OVERSIGHT,
            'defaults' => ['faculty' => self::EFFECT_DENY, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_ALLOW, 'superadmin' => self::EFFECT_DENY],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'oversight.reports.export' => [
            'label' => 'Export oversight reports',
            'description' => 'Export authorised read-only oversight reports.',
            'scope' => self::SCOPE_OVERSIGHT,
            'defaults' => ['faculty' => self::EFFECT_DENY, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_ALLOW, 'superadmin' => self::EFFECT_DENY],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'oversight.operational.view' => [
            'label' => 'View operational oversight metadata',
            'description' => 'View relevant operational metadata and monitoring information.',
            'scope' => self::SCOPE_OVERSIGHT,
            'defaults' => ['faculty' => self::EFFECT_DENY, 'admin' => self::EFFECT_ALLOW, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_ALLOW],
            'status' => 'PROPOSED_DEFAULT',
        ],
    ];

    /**
     * Module 5 — User and Permission Management.
     *
     * @var array<string, array<string, mixed>>
     */
    private const USER_PERMISSION = [
        'rbac.profile.self.view' => [
            'label' => 'View own mapped profile',
            'description' => 'View the authenticated user\'s own mapped profile and effective permissions. No self-escalation.',
            'scope' => self::SCOPE_SELF,
            'defaults' => ['faculty' => self::EFFECT_ALLOW, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_DENY],
            'status' => 'APPROVED',
        ],
        'rbac.profiles.view' => [
            'label' => 'View mapped profiles',
            'description' => 'View the mapped profiles and their role-default checklists. Protected governance capability.',
            'scope' => self::SCOPE_GLOBAL,
            'defaults' => ['faculty' => self::EFFECT_DENY, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_ALLOW],
            'status' => 'APPROVED',
            'protected' => true,
        ],
        'rbac.profiles.manage' => [
            'label' => 'Manage global role defaults',
            'description' => 'Edit the global role-default checklists. Super Admin only; never editable by Admin, Director or Faculty.',
            'scope' => self::SCOPE_GLOBAL,
            'defaults' => ['faculty' => self::EFFECT_DENY, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_ALLOW],
            'status' => 'APPROVED',
            'protected' => true,
        ],
        'rbac.overrides.view' => [
            'label' => 'View account overrides',
            'description' => 'View account overrides. Admin sees only overrides granted within a live delegation.',
            'scope' => self::SCOPE_DELEGATED,
            'defaults' => ['faculty' => self::EFFECT_DENY, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_ALLOW],
            'status' => 'APPROVED',
        ],
        'rbac.overrides.manage' => [
            'label' => 'Manage account overrides',
            'description' => 'Create or revoke individual account overrides. Admin authority requires a live bounded delegation.',
            'scope' => self::SCOPE_DELEGATED,
            'defaults' => ['faculty' => self::EFFECT_DENY, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_ALLOW],
            'status' => 'APPROVED',
        ],
        'rbac.overrides.delegate' => [
            'label' => 'Delegate bounded Admin overrides',
            'description' => 'Grant, scope, expire and revoke Admin override delegations. Super Admin only; protected.',
            'scope' => self::SCOPE_GLOBAL,
            'defaults' => ['faculty' => self::EFFECT_DENY, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_ALLOW],
            'status' => 'APPROVED',
            'protected' => true,
        ],
        'rbac.delegations.view' => [
            'label' => 'View Admin delegations',
            'description' => 'View bounded Admin delegations, their targets, permission keys and expiry. Protected governance capability.',
            'scope' => self::SCOPE_GLOBAL,
            'defaults' => ['faculty' => self::EFFECT_DENY, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_ALLOW],
            'status' => 'APPROVED',
            'protected' => true,
        ],
        'rbac.permissions.audit.view' => [
            'label' => 'View permission change history',
            'description' => 'Review the audit history of permission and delegation changes.',
            'scope' => self::SCOPE_GLOBAL,
            'defaults' => ['faculty' => self::EFFECT_DENY, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_ALLOW],
            'status' => 'APPROVED',
        ],
    ];

    /**
     * Module 6 — Maintenance Management.
     *
     * @var array<string, array<string, mixed>>
     */
    private const MAINTENANCE = [
        'maintenance.view' => [
            'label' => 'View maintenance status and notices',
            'description' => 'View SyllabiHub maintenance status and notices.',
            'scope' => self::SCOPE_GLOBAL,
            'defaults' => ['faculty' => self::EFFECT_ALLOW, 'admin' => self::EFFECT_ALLOW, 'director' => self::EFFECT_ALLOW, 'superadmin' => self::EFFECT_ALLOW],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'maintenance.manage' => [
            'label' => 'Manage maintenance operations',
            'description' => 'Manage SyllabiHub maintenance controls and notices.',
            'scope' => self::SCOPE_GLOBAL,
            'defaults' => ['faculty' => self::EFFECT_DENY, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_ALLOW],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'maintenance.bypass' => [
            'label' => 'Bypass maintenance controls',
            'description' => 'Bypass SyllabiHub maintenance controls. Protected; never granted through an override.',
            'scope' => self::SCOPE_GLOBAL,
            'defaults' => ['faculty' => self::EFFECT_DENY, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_ALLOW],
            'status' => 'PROPOSED_DEFAULT',
            'protected' => true,
        ],
    ];

    /**
     * Module 7 — Audit Trail Access.
     *
     * @var array<string, array<string, mixed>>
     */
    private const AUDIT = [
        'audit.view.own' => [
            'label' => 'View own activity history',
            'description' => 'View the authenticated user\'s own SyllabiHub activity history.',
            'scope' => self::SCOPE_OWN,
            'defaults' => ['faculty' => self::EFFECT_ALLOW, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_DENY],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'audit.summary.view' => [
            'label' => 'View summary audit reporting',
            'description' => 'View authorised summary-level audit reporting.',
            'scope' => self::SCOPE_OVERSIGHT,
            'defaults' => ['faculty' => self::EFFECT_DENY, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_ALLOW, 'superadmin' => self::EFFECT_DENY],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'audit.summary.export' => [
            'label' => 'Export summary audit reporting',
            'description' => 'Export authorised summary-level audit reporting.',
            'scope' => self::SCOPE_OVERSIGHT,
            'defaults' => ['faculty' => self::EFFECT_DENY, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_ALLOW, 'superadmin' => self::EFFECT_DENY],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'audit.operational.view' => [
            'label' => 'View operational audit records',
            'description' => 'View own and explicitly delegated operational audit records.',
            'scope' => self::SCOPE_DELEGATED,
            'defaults' => ['faculty' => self::EFFECT_DENY, 'admin' => self::EFFECT_ALLOW, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_DENY],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'audit.view' => [
            'label' => 'View broader SyllabiHub audit records',
            'description' => 'View broader authorised SyllabiHub audit records. Audit records can never be edited or deleted through a role.',
            'scope' => self::SCOPE_GLOBAL,
            'defaults' => ['faculty' => self::EFFECT_DENY, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_ALLOW],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'audit.export' => [
            'label' => 'Export broader audit records',
            'description' => 'Export broader authorised SyllabiHub audit records.',
            'scope' => self::SCOPE_GLOBAL,
            'defaults' => ['faculty' => self::EFFECT_DENY, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_ALLOW],
            'status' => 'PROPOSED_DEFAULT',
        ],
    ];

    /**
     * Module 8 — System Configuration.
     *
     * @var array<string, array<string, mixed>>
     */
    private const SYSTEM_CONFIGURATION = [
        'system_config.view' => [
            'label' => 'View SyllabiHub configuration',
            'description' => 'View SyllabiHub-owned configuration. Secrets, keys and credentials are never exposed.',
            'scope' => self::SCOPE_GLOBAL,
            'defaults' => ['faculty' => self::EFFECT_DENY, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_ALLOW],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'system_config.manage' => [
            'label' => 'Manage SyllabiHub configuration',
            'description' => 'Manage SyllabiHub-specific system configuration and governance controls. Protected.',
            'scope' => self::SCOPE_GLOBAL,
            'defaults' => ['faculty' => self::EFFECT_DENY, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_ALLOW],
            'status' => 'PROPOSED_DEFAULT',
            'protected' => true,
        ],
    ];

    /**
     * Module 9 — Public Catalogue Administration.
     *
     * @var array<string, array<string, mixed>>
     */
    private const PUBLIC_CATALOGUE = [
        'public_catalogue.view' => [
            'label' => 'View public catalogue information',
            'description' => 'View publicly available catalogue information. Official publication eligibility remains an FRRS decision.',
            'scope' => self::SCOPE_GLOBAL,
            'defaults' => ['faculty' => self::EFFECT_ALLOW, 'admin' => self::EFFECT_ALLOW, 'director' => self::EFFECT_ALLOW, 'superadmin' => self::EFFECT_ALLOW],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'public_catalogue.sync_status.view' => [
            'label' => 'View catalogue synchronization status',
            'description' => 'View SyllabiHub catalogue synchronization status for operational monitoring.',
            'scope' => self::SCOPE_OVERSIGHT,
            'defaults' => ['faculty' => self::EFFECT_DENY, 'admin' => self::EFFECT_ALLOW, 'director' => self::EFFECT_ALLOW, 'superadmin' => self::EFFECT_ALLOW],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'public_catalogue.monitor' => [
            'label' => 'Monitor public catalogue operations',
            'description' => 'Authorised catalogue monitoring and operational oversight.',
            'scope' => self::SCOPE_OVERSIGHT,
            'defaults' => ['faculty' => self::EFFECT_DENY, 'admin' => self::EFFECT_ALLOW, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_ALLOW],
            'status' => 'PROPOSED_DEFAULT',
        ],
        'public_catalogue.maintenance.manage' => [
            'label' => 'Manage catalogue presentation',
            'description' => 'Manage catalogue presentation, categories and notices within SyllabiHub authority.',
            'scope' => self::SCOPE_GLOBAL,
            'defaults' => ['faculty' => self::EFFECT_DENY, 'admin' => self::EFFECT_DENY, 'director' => self::EFFECT_DENY, 'superadmin' => self::EFFECT_ALLOW],
            'status' => 'PROPOSED_DEFAULT',
        ],
    ];

    /** @var array<string, array<string, array<string, mixed>>> */
    private const MODULE_MAP = [
        'syllabus_workspace' => self::SYLLABUS_WORKSPACE,
        'template_document' => self::TEMPLATE_DOCUMENT,
        'submission_handoff' => self::SUBMISSION_HANDOFF,
        'academic_oversight' => self::ACADEMIC_OVERSIGHT,
        'user_permission' => self::USER_PERMISSION,
        'maintenance' => self::MAINTENANCE,
        'audit' => self::AUDIT,
        'system_configuration' => self::SYSTEM_CONFIGURATION,
        'public_catalogue' => self::PUBLIC_CATALOGUE,
    ];

    /**
     * Normalised catalogue: key => definition.
     *
     * @return array<string, array{key:string,category:string,label:string,description:string,scope:string,protected:bool,overrideable:bool,defaults:array<string,string>,status:string}>
     */
    public static function all(): array
    {
        static $normalised = null;

        if ($normalised !== null) {
            return $normalised;
        }

        $items = [];

        foreach (self::MODULE_MAP as $category => $definitions) {
            foreach ($definitions as $key => $definition) {
                $isProtected = (bool) ($definition['protected'] ?? in_array($key, self::PROTECTED_KEYS, true));

                $items[$key] = [
                    'key' => $key,
                    'category' => $category,
                    'label' => (string) $definition['label'],
                    'description' => (string) $definition['description'],
                    'scope' => (string) $definition['scope'],
                    'protected' => $isProtected,
                    'overrideable' => (bool) ($definition['overrideable'] ?? ! $isProtected),
                    'defaults' => (array) $definition['defaults'],
                    'status' => (string) $definition['status'],
                ];
            }
        }

        return $normalised = $items;
    }

    /** @return array<string, array<string, array<string, mixed>>> */
    public static function byCategory(): array
    {
        $grouped = array_fill_keys(array_keys(self::CATEGORIES), []);

        foreach (self::all() as $key => $definition) {
            $grouped[$definition['category']][$key] = $definition;
        }

        return $grouped;
    }

    public static function has(string $permissionKey): bool
    {
        return array_key_exists($permissionKey, self::all());
    }

    public static function isProtected(string $permissionKey): bool
    {
        return self::has($permissionKey) && self::all()[$permissionKey]['protected'];
    }

    public static function isOverrideable(string $permissionKey): bool
    {
        return self::has($permissionKey) && self::all()[$permissionKey]['overrideable'];
    }

    public static function category(string $permissionKey): ?string
    {
        return self::has($permissionKey) ? self::all()[$permissionKey]['category'] : null;
    }

    public static function label(string $permissionKey): string
    {
        return self::has($permissionKey) ? self::all()[$permissionKey]['label'] : $permissionKey;
    }

    public static function description(string $permissionKey): string
    {
        return self::has($permissionKey) ? self::all()[$permissionKey]['description'] : '';
    }

    public static function scope(string $permissionKey): ?string
    {
        return self::has($permissionKey) ? self::all()[$permissionKey]['scope'] : null;
    }

    public static function scopeLabel(string $permissionKey): string
    {
        $scope = self::scope($permissionKey);

        return $scope === null ? '' : (self::SCOPE_LABELS[$scope] ?? $scope);
    }

    /** @return array<int, string> */
    public static function keysForCategory(string $category): array
    {
        return array_keys(self::byCategory()[$category] ?? []);
    }

    /** @return array<int, string> */
    public static function keysForScope(string $scope): array
    {
        return array_keys(array_filter(
            self::all(),
            static fn (array $definition): bool => $definition['scope'] === $scope
        ));
    }

    public static function defaultEffect(string $profileKey, string $permissionKey): string
    {
        if (! array_key_exists($profileKey, self::PROFILES) || ! self::has($permissionKey)) {
            return self::EFFECT_DENY;
        }

        return self::all()[$permissionKey]['defaults'][$profileKey] ?? self::EFFECT_DENY;
    }

    public static function isGovernanceKey(string $permissionKey): bool
    {
        return in_array($permissionKey, self::GOVERNANCE_KEYS, true);
    }

    /**
     * True when every governance key is still protected and still allowed for
     * the Super Admin profile. Used as a last-resort save guard.
     */
    public static function governancePathIntact(): bool
    {
        foreach (self::GOVERNANCE_KEYS as $key) {
            if (! self::isProtected($key) || self::defaultEffect('superadmin', $key) !== self::EFFECT_ALLOW) {
                return false;
            }
        }

        return true;
    }
}
