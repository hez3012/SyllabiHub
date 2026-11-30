---
title: "Authorization and RBAC Architecture"
status: "APPROVED_DIRECTION_WITH_PROPOSED_CHECKLIST_BASELINE"
phase: "FoR M1/M2"
reviewed: "2026-12-01"
revision: 11
sources:
  - "User-approved FRRS selected-role mapping and RBAC governance discussions, 2026-11-29 to 2026-11-30"
  - "FRRS(2).zip, reviewed local snapshot branch `syllabihub-integration`, commit `8fe46d7`"
  - "SyllabiHub - Chapter 1 [Draft v5].pdf, pp. 13-14 and 20-24"
  - "SyllabiHub - Chapter 2 [Draft v5].pdf, pp. 1-2, 5-6"
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.1-3.3"
related:
  - "../03_REQUIREMENTS_AND_WORKFLOWS/07_RBAC_AND_PERMISSION_MATRIX.md"
  - "05_AUTHENTICATION_HANDOFF_DESIGN.md"
  - "06_SESSION_LOGOUT_AND_REVOCATION.md"
  - "08_AUDIT_TRAIL_ARCHITECTURE.md"
  - "10_FRRS_ROLE_TO_SYLLABIHUB_ROLE_MAPPING.md"
---

# Authorization and RBAC Architecture

## 1. Two authorities, one current access context

**FRRS authority:** FRRS authenticates the person, owns institutional identity and role assignments, completes multi-role selection, and determines the active role in the current authenticated FRRS session.

**SyllabiHub authority:** SyllabiHub owns the application permission vocabulary, four mapped role checklists, individual context-scoped overrides, and server-side permission enforcement. It does not create institutional identities or independently assign a role/profile to a person.

## 2. Deterministic selected-role mapping

| Verified FRRS selected role | SyllabiHub profile |
|---|---|
| `faculty` | Faculty |
| `admin` | Admin |
| `director` | Director |
| `superadmin` | Super Admin |

The selected role—not the person's title—controls the profile. The HAP can enter as Admin or Super Admin depending on the role selected in FRRS; a Director who selects Faculty enters with Faculty permissions. A role switch requires a new handoff and invalidates the old SyllabiHub role context. See [`10_FRRS_ROLE_TO_SYLLABIHUB_ROLE_MAPPING.md`](10_FRRS_ROLE_TO_SYLLABIHUB_ROLE_MAPPING.md).

## 3. Effective permission evaluation

For each protected request, SyllabiHub must:

1. Validate the linked FRRS authentication context and ensure it is not expired/revoked.
2. Verify the explicit selected FRRS role remains assigned/current.
3. Resolve exactly one mapped SyllabiHub profile.
4. Verify the profile is enabled and `launch.access` permits entry.
5. Load the mapped profile's latest configured role-default checklist.
6. Load any account override only for `(issuer, stable_external_subject, selected_frrs_role_key)`.
7. Apply the finalized override/delegation policy.
8. Apply resource ownership/academic scope checks.
9. Deny if the request is not explicitly authorized or if any validation dependency is unavailable/ambiguous.

The selected role is included in the authenticated SyllabiHub context and must not be trusted from a browser request parameter or editable frontend state.

## 4. Profile checklist governance

Each of the four mapped profiles has a predefined checklist organized by module/action category. **Only the mapped SyllabiHub Super Admin profile may change global role-default checklists.** The same person's FRRS `admin` context cannot change checklists; selecting FRRS `superadmin` is required to obtain this authority.

An authorized Super Admin can configure checkbox values for Faculty, Admin, Director and Super Admin profiles. Checklist changes apply to all sessions evaluated against that profile after the approved effective-policy refresh/revalidation mechanism. A permission editor must show target profile, permission category, before/after state and confirmation; every change is audited.

Global checklist edit capability is a protected Super Admin permission. The ordinary editor cannot remove the required Super Admin governance capability or leave no usable governance path for an identity that can validly select FRRS `superadmin`.

## 5. Account-level override governance

Individual overrides are separate from role defaults and are scoped to the stable external identity plus the selected FRRS role key. They cannot change a role mapping or add a new SyllabiHub role assignment.

- Super Admin may manage overrides under the approved policy.
- Admin may manage overrides only when a Super Admin explicitly delegates a bounded target-role and permission-key scope.
- Admin delegation is disabled by default, revocable, auditable and cannot be self-granted or redelegated.
- Admin cannot edit global checklists, change their own authority context, target Super Admin, or grant protected permissions.
- Faculty and Director have no override-management authority by default.

The approved override precedence (`DEC-073`) is explicit `DENY` over profile `ALLOW`; explicit `ALLOW` may exceed a profile's default `DENY` only for an overrideable key within the target profile ceiling and delegated authority. Missing, ambiguous, expired, revoked, duplicated or unknown grants deny.

## 6. Delegation and privilege boundaries

An Admin delegation should specify at minimum:

- delegated actor context (external identity + FRRS selected `admin` role);
- allowed target SyllabiHub profile keys;
- allowed permission keys (explicit allow-list, never wildcard by default);
- prohibited/protected permission keys;
- grantor Super Admin identity/context;
- created/updated/revoked timestamps and reason;
- mandatory expiry;

The schema/expiry policy is resolved (`DEC-074`). A delegation is active only while unrevoked and unexpired; every requested change is compared against the exact delegation ceiling, and any extra target/action or overlapping ambiguous delegation denies. Admin cannot change profile defaults, redelegate, target Super Admin, grant protected keys, or use override administration to elevate itself beyond the mapped Admin profile's ceiling.

## 7. Launch and sidebar visibility

The FRRS `Enter to SyllabiHub` item is rendered when the currently selected FRRS role maps to an enabled SyllabiHub profile and effective `launch.access` is allowed. The initial proposed checklist enables `launch.access` on all four mapped profiles. SyllabiHub independently rechecks launch permission after secure handoff. A hidden button is not security; a visible button does not grant access.

## 8. Resource scope and protected actions

- Faculty document/revision actions are scoped to the faculty member's own or explicitly assigned course/term workspaces.
- Admin academic/template actions are limited to SyllabiHub mapping/readiness operations and approved academic scope; they never edit the FRRS master template or official approval state.
- Director's SyllabiHub profile is read-only oversight by default plus the review decision (`oversight.review.decide`) that gates publication, even though FRRS Admin and Director both have a status-update route in the inspected local FRRS snapshot.
- Super Admin governs SyllabiHub configuration and permissions, but receives no blanket access to private faculty draft content by default.
- SyllabiHub has no handoff-approval permission. The separate `oversight.review.decide` permission is a publication gate, not FRRS approval. FRRS remains the institutional receipt/review/approval authority.
- Maintenance bypass, audit export, global permissions and delegation are sensitive permissions; do not expose them via generic `admin` checks.

## 9. Implementation guidance

Use Laravel policies/gates/middleware or equivalent maintainable server-side conventions. Avoid giant role-specific conditionals distributed across controllers and Blade templates. Keep the permission vocabulary centralized, typed/validated, and auditable. Do not introduce a generic dynamic permission engine or excessive abstraction without a concrete requirement. Tests must cover UI and direct backend requests, including forged role keys, cross-context overrides, stale sessions and delegated escalation attempts.

## 10. Related requirements and status

- `FR-029`: global profile checklist management (Super Admin only).
- `FR-030`: individual account overrides (Super Admin or explicitly delegated Admin).
- `FR-036`: server-side enforcement.
- `FR-044`: sidebar launch.
- `FR-046`: selected-role mapping.
- `FR-048`: configurable checklists and context-scoped overrides.
- `FR-049`/`FR-050`: protected profile governance and bounded override delegation.

See [`07_RBAC_AND_PERMISSION_MATRIX.md`](../03_REQUIREMENTS_AND_WORKFLOWS/07_RBAC_AND_PERMISSION_MATRIX.md), tests `TEST-029`, `TEST-030`, `TEST-071`, `TEST-073`–`TEST-077`, and resolved items `OPEN-030`/`OPEN-031` (`DEC-073`, `DEC-074`).

## 11. Local implementation evidence (2026-11-30)

The architecture above is implemented and locally executed.

- `PermissionRegistry`, `PermissionEvaluator`, the governance migration and four governance models implement the nine categories, deny-over-allow and bounded delegation.
- `EnsurePermission` middleware guards `/workspace`, `/rbac/checklists` and `/rbac/audit`; UI visibility is not authorization.
- `LaunchAccessController` provides the signed `GET /api/syllabihub/launch-access`; FRRS sidebar visibility and issuance fail closed.
- FRRS `resolveActiveRole()` requires explicit `active_role_id`; four-role eligibility applies `DEC-072`; `launchAccessAllows()` calls the signed endpoint.
- The cross-application resume after Inertia login/role selection uses `Inertia::location()`.
- Evidence: SyllabiHub **60 passed / 265 assertions**; FRRS **38 passed / 320 assertions**; browser **18/18**. See
  `09_DEVELOPMENT_OPERATIONS/22_SEQUENCE_03_RBAC_AND_LAUNCH_ACCESS_REPORT.md`. Individual `PROPOSED_DEFAULT`
  grants and resource scope remain fail-closed.

## 12. Revision 10 implementation: catalogue, scopes, module gate and launch repair (2026-12-01)

> **Historical counts.** This section records revision 10 (62 keys / 248 defaults). Revision 11 (§14) adds `oversight.review.decide` and `public_catalogue.withdraw`, making **64 keys / 256 defaults**. The enforcement descriptions below remain current.

### 12.1 Components

| Component | Responsibility |
|---|---|
| `app/Support/Rbac/PermissionRegistry.php` | 62 canonical action keys, nine categories in approved order, six scope types, protected and governance key sets, per-profile defaults. |
| `app/Support/Rbac/PermissionEvaluator.php` | Single authoritative evaluator. Deny-over-allow, ambiguity deny, delegation-bound grants, protected-key refusal, `effectivePermissions()`, scope helpers (`allowsOwnedResource`, `allowsAssignedResource`, `allowsDelegatedResource`), `governancePathIsIntact()`. |
| `app/Support/Modules/ModuleRegistry.php` | The nine approved modules, their access keys and their honest implementation status. Delegation-aware access for the Users module. |
| `app/Support/Http/ActorContext.php` | Per-request actor/permission snapshot shared by middleware, controllers and views. No cross-request cache. |
| `app/Http/Middleware/EnsureFrrsContextIsValid.php` | Fresh FRRS introspection, then one actor/effective-set resolution stored on the request. |
| `app/Http/Middleware/EnsurePermission.php` | Route-level action gate reading the request snapshot. |
| `app/Http/Middleware/EnsureModuleAccess.php` | Module-level gate; unknown module = 404, unauthorized module = 403 with audit. |
| `app/Http/Controllers/RbacController.php` | Checklist, override, delegation and permission-history surfaces with controller-level re-authorization. |
| `app/Http/Controllers/AuditController.php` | Permission-scoped rows and CSV export; summary-only profiles never receive rows. |
| `app/Http/Controllers/ModuleController.php` | Read-only module surfaces for the nine modules. |

### 12.2 Freshness and revocation

`EnsureFrrsContextIsValid` performs the FRRS introspection on every protected request (no positive cache) and then resolves the effective permission set once. A checklist edit, override, delegation revocation/expiry or FRRS role switch is therefore reflected on the next protected request. The browser run confirms a checklist change produced a `403` on the very next Director request and a restore produced `200`.

### 12.3 Super Admin recovery protection

`GOVERNANCE_KEYS` (`rbac.profiles.view`, `rbac.profiles.manage`, `rbac.overrides.delegate`, `rbac.delegations.view`) are non-overrideable and skipped by the checklist editor. The checklist save runs in a transaction and asserts `governancePathIsIntact()` before commit; a crafted request that sets them to deny leaves the stored Super Admin values unchanged. Recovery remains through a valid FRRS `superadmin` context only; there is no local SyllabiHub account or hardcoded bypass.

### 12.4 Faculty launcher regression (root cause and repair)

The FRRS sidebar item is rendered only when `services.syllabihub.enabled` is true, the selected role is assigned and eligible, and the live SyllabiHub `launch-access` endpoint answers `active:true, allow:true`. In the local runtime the integration flags had been left at their safe repository defaults (`SYLLABIHUB_ENABLED=false`, `FRRS_INTEGRATION_ENABLED=false`) and `syllabihub_local` had never received the RBAC/handoff migrations, so the launcher was hidden for **all four** roles, not only Faculty.

Repair (local environment, no code weakening):

1. Set `SYLLABIHUB_ENABLED=true` in the local FRRS `.env` and `FRRS_INTEGRATION_ENABLED=true` in the local SyllabiHub `.env`; both already held matching client/revocation secrets.
2. Apply the three pending additive migrations to `syllabihub_local` (`frrs_auth` tables, RBAC governance tables, catalogue alignment). No user row existed or was changed; 8 runtime session rows were preserved.
3. Restart both development servers so the serving processes pick up the flags.

Verification used a read-only probe that logs in a real eligible Faculty subject in-process and calls `SyllabiHubHandoffService::canLaunchFromSidebar()`: subject 1 (Faculty) → visible; subject 10 (Director) → visible; subject 86 (`admin`) → visible; subject 86 (`superadmin`) → visible. The same identity is never given two profiles at once.

### 12.5 Evidence (2026-12-01)

| Evidence | Result |
|---|---|
| SyllabiHub full suite | **77 passed, 927 assertions** |
| FRRS full suite | **38 passed, 320 assertions** (14 pre-existing deprecations) |
| Browser verification | **43/43 checks** across four roles, module denial, checklist edit/restore, delegation lifecycle, admin scope, role-switch revocation |
| Live launcher probe | Faculty, Director, Admin and Super Admin all visible on the real local database |

See `09_DEVELOPMENT_OPERATIONS/23_SEQUENCE_03_RBAC_MODULE_ENFORCEMENT_REPORT.md` and `23_SEQUENCE_03_RBAC_MODULE_ENFORCEMENT_BROWSER_RESULTS.json`.
## 13. Domain module enforcement (2026-12-02)

The authorization model is unchanged; this section records how the new domain surfaces use it.

| Surface | Authorization |
|---|---|
| Workspace list | `workspace.view` + owner scope |
| Workspace create | `workspace.create`; optional template must be `Ready for Faculty Use` |
| Workspace detail | owner with `workspace.view`, or `workspace.oversight.view` / `workspace.metadata.view` / `workspace.support.access` for **metadata only** (body content is never rendered for oversight) |
| Workspace edit/save | owner + `workspace.update.own` (and each revision/artifact action rechecks ownership) |
| Archive/recover | owner + `workspace.archive.own` / `workspace.recover.own` |
| Revisions | owner + `revisions.view` / `compare` / `restore`; restore creates a new revision |
| Artifacts | owner + `documents.create` (upload) / `documents.generate.docx` / `documents.download` |
| Handoff | owner + `handoff.initiate`; retry owner + `handoff.retry_own`; oversight `handoff.oversight.view` |
| Templates | view: any of `templates.source.view` / `mapping.view` / `readiness.view` / `template.package.create`; transitions: `templates.mapping.manage`, `templates.readiness.manage`, `template.package.publish`, `template.package.retire` |
| Oversight | `oversight.reports.view` / `operational.view` / `progress.view_own`; export requires `oversight.reports.export` |
| Maintenance | view `maintenance.view`; manage `maintenance.manage`; bypass protected |
| Configuration | view `system_config.view`; manage `system_config.manage`; strict allow-list |
| Catalogue | view `public_catalogue.view`; presentation changes `public_catalogue.maintenance.manage`; withdrawal `public_catalogue.withdraw`; public routes are anonymous and read only published entries; review decisions `oversight.review.decide` |

Cross-cutting controls: `EnsureWritable` blocks non-GET writes in read-only mode unless the actor holds
`maintenance.bypass`; stored rich text is sanitized server-side; every download re-checks ownership;
no route returns another person's syllabus body through ID or query manipulation.

Evidence: `SyllabusWorkflowTest` (15 tests) and the 41-check browser run in
`09_DEVELOPMENT_OPERATIONS/24_FULL_APPLICATION_REPORT.md`.

## 14. Revision 11 — review decision and withdrawal (2026-12-01)

`DEC-082`–`DEC-084` add a Director review decision that gates publication. The catalogue grows from
62 to **64 action keys** (256 seeded defaults) with two additions:

| Key | Scope | Default allow | Enforcement |
|---|---|---|---|
| `oversight.review.decide` | `assigned` | Director only | Ownership/assignment check per submission; exactly one decision row per review; append-only history |
| `public_catalogue.withdraw` | `global` | Super Admin only | Removes a published version from public view; preserves decision, artifact and audit history |

Review decisions and publication are separate state transitions. Approval with "Approve but keep
private" records the approval without publishing. Neither key confers FRRS institutional approval.
Both actions require the approved modal (`DEC-084`) and an audit event. Existing defaults are not
changed by this revision; the alignment migration is additive.

**Revision 13 (`DEC-137`).** `rbac.overrides.view` and `rbac.overrides.manage` are seeded as
`allow` for Admin, with a module-scope check in `PermissionEvaluator::isAdminOverrideable()`.
An active delegation can expand the Admin's key set; revocation removes it immediately. Protected
keys remain non-overrideable and non-delegable.