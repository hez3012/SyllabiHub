---
title: "RBAC and Permission Matrix"
status: "APPROVED_WITH_FAIL_CLOSED_BASELINE"
phase: "FoR M1/M2"
reviewed: "2026-12-01"
revision: 11
sources:
  - "User-approved FRRS active-role mapping and RBAC governance discussions, 2026-11-29 to 2026-11-30"
  - "Owner resolution of D-25, OPEN-030 and OPEN-031, 2026-11-30 (`DEC-072`–`DEC-074`)"
  - "FRRS(2).zip, reviewed local snapshot branch `syllabihub-integration`, commit `8fe46d7`"
  - "SyllabiHub - Chapter 1 [Draft v5].pdf, pp. 13-14, 20-24"
  - "SyllabiHub - Chapter 2 [Draft v5].pdf, pp. 1-2, 5-6"
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.1-3.3"
related:
  - "../04_SYSTEM_ARCHITECTURE/07_AUTHORIZATION_AND_RBAC_ARCHITECTURE.md"
  - "../04_SYSTEM_ARCHITECTURE/10_FRRS_ROLE_TO_SYLLABIHUB_ROLE_MAPPING.md"
  - "../04_SYSTEM_ARCHITECTURE/05_AUTHENTICATION_HANDOFF_DESIGN.md"
  - "../07_SECURITY_AND_PRIVACY/01_SECURITY_BASELINE_AND_THREAT_MODEL.md"
  - "08_MAINTENANCE_OWNERSHIP_MATRIX.md"
  - "09_AUDIT_EVENT_CATALOG.md"
  - "../08_TESTING_AND_QUALITY/02_TEST_CASES_AND_ACCEPTANCE_MATRIX.md"
---

# RBAC and Permission Matrix

## 1. Purpose and non-negotiable authority model

SyllabiHub has application-level RBAC, but it does **not** have an independent institutional login or a separately assigned SyllabiHub role. FRRS authenticates the person, owns institutional role assignments and determines the active role selected for the current session. SyllabiHub maps that verified selected FRRS role directly to the matching SyllabiHub profile.

| Explicitly selected FRRS role | Mapped SyllabiHub profile | Display label |
|---|---|---|
| `faculty` | `faculty` | Faculty |
| `admin` | `admin` | Admin |
| `director` | `director` | Director |
| `superadmin` | `superadmin` | Super Admin |

The person's institutional title does not override the selected role. Examples:

- HAP identity selects FRRS `admin` → SyllabiHub Admin.
- The same HAP identity selects FRRS `superadmin` → SyllabiHub Super Admin.
- Director identity selects FRRS `faculty` → SyllabiHub Faculty.
- The same Director identity selects FRRS `director` → SyllabiHub Director.

There is no second SyllabiHub role-selection screen, no manual per-person SyllabiHub role/profile assignment, and no email/title/first-database-role inference. A new FRRS role selection requires a new handoff and invalidates the prior SyllabiHub role context. See [`10_FRRS_ROLE_TO_SYLLABIHUB_ROLE_MAPPING.md`](../04_SYSTEM_ARCHITECTURE/10_FRRS_ROLE_TO_SYLLABIHUB_ROLE_MAPPING.md).

## 2. Permission checklist categories

Each mapped role profile has a predefined checklist, grouped into the following categories. The checklist can be manually configured only by the authority described in Section 5.

1. **Syllabus Workspace Management** — launch, workspace view/create, document access within permitted ownership/academic scope, revision view/compare/restore.
2. **Template and Document Management** — source-template viewing, SyllabiHub template mapping/readiness management, PDF/DOCX generation and download.
3. **Submission Handoff Monitoring** — faculty handoff initiation, own handoff status/retry, authorized oversight viewing of handoff status. Official receipt/review/approval remains FRRS-owned.
4. **Academic Oversight and Review** — read-only oversight views where approved, plus the Director's review decision that gates publication of a SyllabiHub-authored syllabus. The review decision is a SyllabiHub publication gate; it never impersonates or substitutes for FRRS's official review/approval authority (`DEC-082`).
5. **User and Permission Management** — view permission profiles, manage global role checklists, manage individual context-scoped overrides subject to authority/delegation.
6. **Maintenance Management** — SyllabiHub workspace maintenance, read-only mode, public catalogue maintenance, schedule/message settings and bypass.
7. **Audit Trail Access** — view permitted SyllabiHub audit metadata and, if separately enabled, export permitted audit records.
8. **System Configuration** — view/change approved SyllabiHub-owned configuration; never FRRS settings, accounts or institutional roles.
9. **Public Catalogue Administration** — view SyllabiHub catalogue synchronization/publication state and operate SyllabiHub-owned public-catalogue maintenance; does not confer authority to approve a syllabus or decide FRRS public eligibility.

## 3. Permission vocabulary and identifiers

> **Revision 10 supersedes this key list.** The implemented catalogue has 62 granular action keys with explicit scopes; see Section 11.3. The vocabulary below is retained as the original approved naming direction.

Use explicit module/action keys. Names below are the recommended canonical vocabulary; OpenCode may refine naming only through a documented decision before implementation.

| Category | Permission keys | Meaning / scope |
|---|---|---|
| Workspace | `launch.access`, `workspace.view`, `workspace.create`, `workspace.oversight.view` | Enter the authenticated shell; own/assigned workspace access; separate read-only oversight scope. |
| Working documents | `documents.view`, `documents.create`, `documents.update`, `documents.archive` | Work on own/assigned documents; no cross-faculty access by default. |
| Revisions | `revisions.view`, `revisions.compare`, `revisions.restore` | View/compare own or explicitly scoped history; restore creates a new revision. |
| Templates | `templates.source.view`, `templates.mapping.view`, `templates.mapping.manage`, `templates.readiness.view`, `templates.readiness.manage` | Source is read-only FRRS data; mapping/readiness changes apply only to SyllabiHub's representation/lifecycle. |
| Document outputs | `documents.generate.pdf`, `documents.generate.docx`, `documents.download` | Generate/access output tied to an authorized revision; public document access is separately governed. |
| Handoff | `handoff.initiate`, `handoff.view_own_status`, `handoff.retry_own`, `handoff.oversight.view` | Faculty-confirmed handoff; own status/retry; authorized read-only oversight. Handoff has no approval permission; the separate Director review decision (`oversight.review.decide`) is a publication gate, not FRRS approval. |
| RBAC | `rbac.profiles.view`, `rbac.profiles.manage`, `rbac.overrides.view`, `rbac.overrides.manage`, `rbac.overrides.delegate` | Global profile checklist governance and bounded individual override management. |
| Maintenance | `maintenance.view`, `maintenance.manage`, `maintenance.bypass` | SyllabiHub-only controls. Integration revocation/health endpoints remain operational. |
| Audit | `audit.view`, `audit.export` | Restricted SyllabiHub audit access; export is separately privileged. |
| Configuration | `system_config.view`, `system_config.manage` | SyllabiHub-owned settings only. |
| Public catalogue | `public_catalogue.sync_status.view`, `public_catalogue.maintenance.manage`, `public_catalogue.withdraw` | SyllabiHub publication state, maintenance and withdrawal. Publication itself follows a recorded review decision; the catalogue keys do not decide approval. |

Every permission is evaluated server-side and combined with an independent data-scope check. Permission to `documents.view` does not automatically grant access to every faculty member's documents.

## 4. Proposed initial role checklists

> **Revision 10 supersedes this default table.** The seeded defaults now follow the module/action catalogue in Section 11.3; notably `documents.archive` and `workspace.archive.own` are deny for Faculty because the approved matrix does not grant `A` there, and `maintenance.view` is allow for all four profiles.

The following is the **fail-closed starting configuration** for the four mapped profiles (`DEC-073`). It preserves the approved nine categories and the documented matrix without inventing new grants. Values remain classified `PROPOSED_DEFAULT` where exact resource scope or a specific grant has not received separate checkbox-by-checkbox sign-off; those values seed the configurable checklist but are never a substitute for operation-level data-scope checks.

Legend: `ALLOW` = recommended default; `DENY` = not granted by default; `DELEGATED` = only if a Super Admin creates a bounded delegation; `SCOPED` = allowed only for the stated resource scope.

| Permission / action | Faculty | Admin (HAP context) | Director | Super Admin |
|---|---|---|---|---|
| `launch.access` | ALLOW | ALLOW | ALLOW | ALLOW |
| `workspace.view` | SCOPED: own/assigned | SCOPED: authorized academic workspaces only | DENY by default | DENY by default |
| `workspace.create` | SCOPED: own/assigned | DENY by default | DENY | DENY |
| `workspace.oversight.view` | DENY | SCOPED: authorized academic oversight | SCOPED: read-only oversight | DENY by default |
| `documents.view` | SCOPED: own/assigned | DENY by default; grant only if an approved HAP workflow requires it | DENY by default; no draft access by assumption | DENY by default; no blanket content access |
| `documents.create` / `documents.update` / `documents.archive` | SCOPED: own/assigned | DENY | DENY | DENY |
| `revisions.view` / `revisions.compare` / `revisions.restore` | SCOPED: own/assigned | DENY by default | DENY | DENY |
| `templates.source.view` | SCOPED: authorized applicable template | ALLOW (read-only FRRS source) | DENY by default | DENY by default |
| `templates.mapping.view` | SCOPED: applicable mapping | ALLOW | SCOPED: oversight only if explicitly required | DENY by default |
| `templates.mapping.manage` | DENY | ALLOW | DENY | DENY by default (unless separately delegated for operational continuity) |
| `templates.readiness.view` | SCOPED: own applicable template status | ALLOW | SCOPED: oversight only | DENY by default |
| `templates.readiness.manage` | DENY | ALLOW | DENY | DENY by default (unless separately delegated) |
| `documents.generate.pdf` / `documents.generate.docx` / `documents.download` | SCOPED: own/assigned | DENY by default | DENY by default | DENY by default |
| `handoff.initiate` | SCOPED: own document + explicit confirmation | DENY | DENY | DENY |
| `handoff.view_own_status` / `handoff.retry_own` | SCOPED: own attempts | DENY | DENY | DENY |
| `handoff.oversight.view` | DENY | SCOPED: authorized academic scope | SCOPED: read-only institutional oversight | DENY by default |
| `rbac.profiles.view` | DENY | DENY by default | DENY | ALLOW |
| `rbac.profiles.manage` | DENY | DENY | DENY | ALLOW — sole global checklist authority |
| `rbac.overrides.view` | DENY | DENY unless delegated | DENY | ALLOW |
| `rbac.overrides.manage` | DENY | DELEGATED only | DENY | ALLOW |
| `rbac.overrides.delegate` | DENY | DENY | DENY | ALLOW |
| `maintenance.view` | DENY | DELEGATED/read-only only if required | DENY | ALLOW |
| `maintenance.manage` | DENY | DELEGATED only | DENY | ALLOW |
| `maintenance.bypass` | DENY | DENY by default | DENY | ALLOW, protected and audited |
| `audit.view` / `audit.export` | DENY | DENY unless a narrow audit-view delegation is approved | DENY | ALLOW (export separately controlled) |
| `system_config.view` / `system_config.manage` | DENY | DENY by default | DENY | ALLOW |
| `public_catalogue.sync_status.view` | DENY | ALLOW for authorized HAP/admin workflow | SCOPED: read-only oversight | ALLOW |
| `public_catalogue.maintenance.manage` | DENY | DELEGATED only if separately approved | DENY | ALLOW |

### Important constraints on the proposed checklist

- The Faculty profile is the only profile with default authoring, revision and faculty handoff privileges.
- Admin (HAP context) may manage SyllabiHub template mappings and its internal readiness state, but never the official FRRS master template or official approval status.
- Director defaults are read-only oversight; the fact that FRRS Admin and Director can both update FRRS submission statuses does **not** automatically create an equivalent SyllabiHub approval action. SyllabiHub has no official approval permission.
- Super Admin governs SyllabiHub application configuration and permission profiles. Super Admin does not receive blanket access to faculty draft content, nor FRRS institutional account/role/template authority, by virtue of the profile.
- The `launch.access` default is enabled for each of the four mapped profiles as the initial FoR configuration; a Super Admin may disable a profile's launch access through the role checklist. The backend always rechecks it, regardless of sidebar visibility.
- All role defaults are subject to the exact resource/data scope. `ALLOW` never means unrestricted access to another person's data.

## 5. Who may configure permissions

### Global role-default checklists

**Only the mapped SyllabiHub Super Admin profile may modify the global permission checklist for any of the four mapped profiles.** This is an approved governance decision. FRRS `superadmin` must be the explicitly selected role to obtain the SyllabiHub Super Admin profile. An FRRS `admin` selection by the same HAP identity remains SyllabiHub Admin and cannot edit global checklists.

The checklist editor must show categories and individual action checkboxes, identify the target mapped profile, show a before/after summary, require confirmation for sensitive changes, and write an Audit Trail event.

### Individual account-level overrides

- SyllabiHub Super Admin may manage overrides within the approved policy.
- SyllabiHub Admin may manage overrides **only if** a Super Admin explicitly delegates `rbac.overrides.manage` with a defined target-role scope and allowed permission-key scope.
- Delegation is off by default. It must be explicit, revocable, auditable and constrained by a maximum permission ceiling.
- Admin cannot grant itself permissions, modify its own effective override context, change global role defaults, delegate further authority, target the Super Admin profile, or grant protected governance/maintenance-bypass permissions.
- Director and Faculty have no override-management authority by default.
- A delegated Admin may manage only the exact target profiles and action keys in the delegation record; anything outside the set is denied.

## 6. Individual account override identity and evaluation

An override is scoped to:

`(issuer, stable_external_subject, selected_frrs_role_key, permission_key)`

The same person's Faculty-context override cannot leak into their Director, Admin or Super Admin context. An override cannot change the role mapping, create a SyllabiHub role assignment, or simulate a different FRRS-selected role.

### Recommended evaluation order

1. Validate the current FRRS authentication context and explicit selected role.
2. Map the role key to exactly one SyllabiHub profile.
3. Verify that profile is enabled and `launch.access` is effective.
4. Load the profile's configured default for the requested permission.
5. Load only an active override scoped to the exact external identity + selected FRRS role context.
6. Apply the approved override policy and delegation ceiling.
7. Apply resource/data-scope checks.
8. Deny if any required information is missing, stale, contradictory or unverifiable.

**Approved conflict rule (`DEC-073`):** an explicit `DENY` overrides a profile-level `ALLOW`. An explicit `ALLOW` may override a profile-level `DENY` only where the permission is overrideable, the target profile's ceiling permits it, and the manager has authority for that exact target/key. Protected permissions are never overrideable. Missing, ambiguous, expired, revoked, duplicated or unknown grants deny. Two active decisions for one exact scope are ambiguous and deny.

## 7. Protected governance and recovery

- Global checklist editing remains available only to the mapped Super Admin profile.
- The Super Admin profile must retain its mandatory `rbac.profiles.manage` and `rbac.overrides.delegate` governance capabilities; they cannot be removed through the ordinary checklist editor.
- Prevent a change that would leave no usable Super Admin governance path for identities that can validly select FRRS `superadmin`.
- SyllabiHub must not create a secret local backdoor or an independent manually assigned Super Admin account. Recovery relies on restoring/authorizing the FRRS Super Admin institutional context through the approved institutional process, then entering SyllabiHub through FRRS.
- Critical permission changes require confirmation and audit evidence. Consider a second confirmation for changes to protected or broad scopes.

## 8. Default-deny and enforcement requirements

- Missing identity, unknown role, disabled profile, missing permission, absent/expired override, failed FRRS validation or invalid resource scope means deny.
- Server-side Laravel policies/gates/middleware enforce every permission. Hiding buttons is only a UI convenience.
- Recheck permissions on direct requests, file downloads, editor persistence, revision restore, document generation, handoff, maintenance, RBAC and audit actions.
- `Go back to FRRS` is navigation only. FRRS logout revokes the linked context; a revoked context cannot continue using protected SyllabiHub features.
- SyllabiHub Admin/Super Admin permissions never grant FRRS user/role management, official master-template editing, official receipt or approval authority.
- Permission changes, delegation creation/revocation and failed privilege attempts are audited with actor, target context, permission keys, before/after diff, timestamp, result and correlation reference. Never store passwords, tokens, codes or full document contents in audit metadata.

## 9. Status and remaining RBAC work

**Approved:** direct FRRS selected-role mapping; no separate SyllabiHub role assignment; predefined configurable checklists; context-scoped individual overrides; Super Admin-only global checklist management; Admin override management only under explicit bounded delegation; default launch access for the four mapped profiles; backend enforcement; protection of the Super Admin governance path.

**Resolved for implementation:** the allow/deny conflict rule in Section 6 (`DEC-073`) and the bounded delegation policy in Section 5 (`DEC-074`). The Section 4 matrix is the seeded engineering baseline; individual `PROPOSED_DEFAULT` grants and `SCOPED` annotations still require concrete operation-level authorization and are not new institutional approvals.

See `OPEN-030`, `OPEN-031`, `OPEN-033`, `DEC-072`–`DEC-074`, and planned/executed tests `TEST-074`–`TEST-077`.

## 10. Local implementation evidence (2026-11-30)

The above fail-closed baseline is implemented and locally executed.

| Evidence | Result |
|---|---|
| `PermissionRegistry` | Canonical keys, nine categories, four-profile defaults and protected keys; `launch.access` enabled for all four profiles. |
| Governance migration | `2026_11_30_000100_create_rbac_governance_tables.php`; 148 seeded default rows (37 keys × 4 profiles). |
| `PermissionEvaluator` | Deny-over-allow; missing/ambiguous/expired/revoked/unknown grants deny; Admin authority requires a live exact delegation. |
| Protected routes | `/workspace`, `/rbac/checklists`, `/rbac/audit` enforce permissions through middleware. |
| `launch.access` | Signed `GET /api/syllabihub/launch-access`; FRRS sidebar and issuance fail closed. |
| SyllabiHub full suite | **60 passed, 265 assertions** |
| SyllabiHub focused RBAC/handoff | **25 passed, 156 assertions** |
| FRRS full suite | **38 passed, 320 assertions** |
| FRRS focused handoff | **15 passed, 210 assertions** |
| Browser verification | **18/18** checks, including four-role profiles, `/rbac/checklists` `403`/`200`, role-switch revocation and `launch.access` deny/restore. |

Scope still not approved: individual `PROPOSED_DEFAULT` grants, resource/data-scope enforcement in concrete operations,
retention, production identity and unapproved operational values. These remain fail-closed.

## 11. Catalogue revision 10, scope model and enforcement evidence (2026-12-01)

Revision 10 replaces the broad key list in Section 3 with a 62-action granular catalogue and aligns the seeded defaults of Section 4 with the approved matrix. Sections 1–10 remain the design authority; where Section 3 or 4 conflicts with this section, this section governs.

### 11.1 Resource scope vocabulary

| Scope | Meaning | Example |
|---|---|---|
| `self` | The authenticated FRRS subject only | `launch.access`, `rbac.profile.self.view` |
| `own` | Records owned by the authenticated FRRS subject; ownership is rechecked per record | `workspace.update.own`, `documents.download` |
| `assigned` | Records explicitly assigned by an upstream process | `documents.create` from an assigned approved template |
| `delegated` | Only within a live, bounded Super Admin delegation | `handoff.retry.manage`, `audit.operational.view` |
| `oversight` | Authorised read-only summaries; never body editing | `workspace.oversight.view`, `audit.summary.view` |
| `global` | SyllabiHub-owned global configuration or governance | `system_config.manage`, `rbac.profiles.manage` |

A permission key never widens its scope. `workspace.update.own` held by Faculty does not authorise another Faculty member's workspace, and a Director or Admin `oversight` key never exposes syllabus body content. `PermissionEvaluator::allowsOwnedResource()`, `allowsAssignedResource()` and `allowsDelegatedResource()` implement the scope checks next to the permission check.

### 11.2 Authoritative evaluation algorithm

Implemented in `app/Support/Rbac/PermissionEvaluator.php`. One request resolves the actor and the effective set once (`EnsureFrrsContextIsValid`); every middleware, controller and view in that request reads the same snapshot, and nothing is cached across requests.

1. Resolve the active `AuthContext` from the session and require `status = active`; pending, failed, revoked or unknown contexts deny.
2. Read the mapped `(issuer, external_subject, selected role key)` from the context. No email, name, title or first-role inference.
3. Reject an unknown role key or an unknown permission key.
4. Load the role default for `(profile, permission)`. The row must exist exactly once and its effect must be `allow` or `deny`; otherwise deny.
5. Load active overrides for the exact `(issuer, subject, role, permission)` scope. Revoked and expired rows are excluded.
6. Two active override rows for one scope are ambiguous → deny.
7. An explicit override `deny` always wins → deny.
8. An override `allow` is honoured only when the key is overrideable (not protected), the grantor is not the target, and either the grant is bound to a live delegation whose target/profile/key bounds all match, or it is a Super Admin grant in the same issuer.
9. Otherwise the role default decides.
10. The concrete operation then applies its resource-scope check. Missing, contradictory or unverifiable data at any step denies.

Freshness policy (`D-05`): no positive authorization result is cached. A role-default change, override, revocation, delegation expiry or role switch is reflected on the next protected request.

### 11.3 Complete action catalogue (62 keys)

| Key | Category | Scope | Faculty | Admin | Director | Super Admin | Protected |
|---|---|---|---|---|---|---|---|
| `launch.access` | Syllabus Workspace Management | self | allow | allow | allow | allow | no |
| `workspace.view` | Syllabus Workspace Management | own | allow | deny | deny | deny | no |
| `workspace.create` | Syllabus Workspace Management | own | allow | deny | deny | deny | no |
| `workspace.update.own` | Syllabus Workspace Management | own | allow | deny | deny | deny | no |
| `workspace.archive.own` | Syllabus Workspace Management | own | deny | deny | deny | deny | no |
| `workspace.recover.own` | Syllabus Workspace Management | own | allow | deny | deny | deny | no |
| `workspace.export.own` | Syllabus Workspace Management | own | allow | deny | deny | deny | no |
| `workspace.oversight.view` | Syllabus Workspace Management | oversight | deny | allow | allow | deny | no |
| `workspace.metadata.view` | Syllabus Workspace Management | oversight | deny | allow | deny | deny | no |
| `workspace.support.access` | Syllabus Workspace Management | oversight | deny | deny | deny | allow | no |
| `documents.view` | Template and Document Management | own | allow | deny | deny | deny | no |
| `documents.create` | Template and Document Management | assigned | allow | deny | deny | deny | no |
| `documents.update` | Template and Document Management | own | allow | deny | deny | deny | no |
| `documents.archive` | Template and Document Management | own | deny | deny | deny | allow | no |
| `revisions.view` | Template and Document Management | own | allow | deny | deny | deny | no |
| `revisions.compare` | Template and Document Management | own | allow | deny | deny | deny | no |
| `revisions.restore` | Template and Document Management | own | allow | deny | deny | deny | no |
| `templates.source.view` | Template and Document Management | assigned | allow | allow | deny | deny | no |
| `templates.mapping.view` | Template and Document Management | oversight | allow | allow | allow | allow | no |
| `templates.mapping.manage` | Template and Document Management | global | deny | allow | deny | deny | no |
| `templates.readiness.view` | Template and Document Management | oversight | allow | allow | allow | allow | no |
| `templates.readiness.manage` | Template and Document Management | global | deny | allow | deny | allow | no |
| `template.package.create` | Template and Document Management | global | deny | allow | deny | allow | no |
| `template.package.validate` | Template and Document Management | global | deny | deny | deny | allow | no |
| `template.package.publish` | Template and Document Management | global | deny | deny | deny | allow | no |
| `template.package.retire` | Template and Document Management | global | deny | deny | deny | allow | no |
| `documents.generate.pdf` | Template and Document Management | own | allow | deny | deny | deny | no |
| `documents.generate.docx` | Template and Document Management | own | allow | deny | deny | deny | no |
| `documents.download` | Template and Document Management | own | allow | deny | deny | deny | no |
| `handoff.initiate` | Submission Handoff Monitoring | own | allow | deny | deny | deny | no |
| `handoff.view_own_status` | Submission Handoff Monitoring | own | allow | deny | deny | deny | no |
| `handoff.retry_own` | Submission Handoff Monitoring | own | allow | deny | deny | deny | no |
| `handoff.oversight.view` | Submission Handoff Monitoring | oversight | deny | allow | allow | allow | no |
| `handoff.retry.manage` | Submission Handoff Monitoring | delegated | deny | allow | deny | allow | no |
| `handoff.troubleshoot` | Submission Handoff Monitoring | global | deny | deny | deny | allow | no |
| `oversight.progress.view_own` | Academic Oversight and Review | own | allow | deny | deny | deny | no |
| `oversight.reports.view` | Academic Oversight and Review | oversight | deny | deny | allow | deny | no |
| `oversight.reports.export` | Academic Oversight and Review | oversight | deny | deny | allow | deny | no |
| `oversight.operational.view` | Academic Oversight and Review | oversight | deny | allow | deny | allow | no |
| `rbac.profile.self.view` | User and Permission Management | self | allow | deny | deny | deny | no |
| `rbac.profiles.view` | User and Permission Management | global | deny | deny | deny | allow | yes |
| `rbac.profiles.manage` | User and Permission Management | global | deny | deny | deny | allow | yes |
| `rbac.overrides.view` | User and Permission Management | delegated | deny | deny | deny | allow | no |
| `rbac.overrides.manage` | User and Permission Management | delegated | deny | deny | deny | allow | no |
| `rbac.overrides.delegate` | User and Permission Management | global | deny | deny | deny | allow | yes |
| `rbac.delegations.view` | User and Permission Management | global | deny | deny | deny | allow | yes |
| `rbac.permissions.audit.view` | User and Permission Management | global | deny | deny | deny | allow | no |
| `maintenance.view` | Maintenance Management | global | allow | allow | allow | allow | no |
| `maintenance.manage` | Maintenance Management | global | deny | deny | deny | allow | no |
| `maintenance.bypass` | Maintenance Management | global | deny | deny | deny | allow | yes |
| `audit.view.own` | Audit Trail Access | own | allow | deny | deny | deny | no |
| `audit.summary.view` | Audit Trail Access | oversight | deny | deny | allow | deny | no |
| `audit.summary.export` | Audit Trail Access | oversight | deny | deny | allow | deny | no |
| `audit.operational.view` | Audit Trail Access | delegated | deny | allow | deny | deny | no |
| `audit.view` | Audit Trail Access | global | deny | deny | deny | allow | no |
| `audit.export` | Audit Trail Access | global | deny | deny | deny | allow | no |
| `system_config.view` | System Configuration | global | deny | deny | deny | allow | no |
| `system_config.manage` | System Configuration | global | deny | deny | deny | allow | yes |
| `public_catalogue.view` | Public Catalogue Administration | global | allow | allow | allow | allow | no |
| `public_catalogue.sync_status.view` | Public Catalogue Administration | oversight | deny | allow | allow | allow | no |
| `public_catalogue.monitor` | Public Catalogue Administration | oversight | deny | allow | deny | allow | no |
| `public_catalogue.maintenance.manage` | Public Catalogue Administration | global | deny | deny | deny | allow | no |
| `oversight.review.decide` | Academic Oversight and Review | assigned | deny | deny | allow | deny | no |
| `public_catalogue.withdraw` | Public Catalogue Administration | global | deny | deny | deny | allow | no |

### 11.4 Default allowance count per profile

| Profile | Allowed by default | Notes |
|---|---:|---|
| Faculty | 26 | Own workspace/document/revision/output actions, own handoff, own progress, own audit history, maintenance notices, public catalogue. No archive (matrix `A` not granted), no permission management. |
| Director | 13 | Read-only oversight plus the review decision: workspace oversight, template mapping/readiness view, handoff oversight, oversight reports + export, summary audit + export, maintenance view, public catalogue, `oversight.review.decide`. |
| Admin | 17 | Operational: workspace metadata/oversight, template source/mapping/readiness management, handoff oversight + retry, operational oversight/audit, maintenance view, catalogue monitoring. No global permission authority without a delegation. |
| Super Admin | 33 | Governance: checklists, overrides, delegations, permission history, configuration, maintenance management/bypass, audit view/export, broader template packages, catalogue presentation + withdrawal. |

Revision 11 adds `oversight.review.decide` (Director only) and `public_catalogue.withdraw` (Super Admin only):
**64 keys × 4 profiles = 256 seeded defaults**.

Counts come from the rendered workspace in the browser run recorded in `09_DEVELOPMENT_OPERATIONS/23_SEQUENCE_03_RBAC_MODULE_ENFORCEMENT_BROWSER_RESULTS.json`.

### 11.5 Enforcement points (implementation)

| Surface | Enforcement |
|---|---|
| `/workspace` | `frrs.context` + `frrs.permission:launch.access` |
| `/modules`, `/modules/{module}` | `frrs.context` + `frrs.module` (module access keys, delegation-aware for the Users module) |
| `/rbac/checklists` GET/POST | `rbac.profiles.view` / `rbac.profiles.manage` |
| `/rbac/overrides` GET/POST/revoke | Explicit controller authorization (`rbac.overrides.view`/`manage` or a live exact delegation); Faculty/Director receive `403` and an audit event |
| `/rbac/delegations` | `rbac.overrides.delegate` (Super Admin only) |
| `/rbac/history` | `rbac.permissions.audit.view` |
| `/audit`, `/audit/export` | Permission-driven row scope and export scope; summary-only profiles never receive rows |

Hiding a link is never the boundary. Every route above also re-checks the permission in its controller before returning or mutating data.

### 11.6 Still unresolved

- `OPEN-012` public-catalogue eligibility: **resolved** by `DEC-082`/`DEC-083`. Publication is gated by the Director review decision (auto-publish) or an authorized Super Admin withdrawal; FRRS institutional approval remains a separate, unclaimed fact until a verified receipt exists. Verified evidence: the inspected FRRS schema has no public-eligibility column.
- `OPEN-013` retention/deletion periods: unresolved. Archive is not permanent deletion and no retention period is invented.
- Individual `PROPOSED_DEFAULT` values remain engineering baseline values that a Super Admin can change through the governed checklist.

## 12. Review-decision revision 11 (2026-12-01)

`DEC-082`–`DEC-084` add the Director review decision that gates publication. Revision 11 adds two keys to the catalogue:

| Key | Category | Scope | Faculty | Admin | Director | Super Admin | Protected | Purpose |
|---|---|---|---|---|---|---|---|---|
| `oversight.review.decide` | Academic Oversight and Review | `assigned` | deny | deny | **allow** | deny | no | Record exactly one approve/reject decision on a submitted syllabus, with a bounded comment. |
| `public_catalogue.withdraw` | Public Catalogue Administration | `global` | deny | deny | deny | **allow** | no | Withdraw an already published version from public view while preserving its record and history. |

**Enforcement rules.**

- `oversight.review.decide` is evaluated with an ownership/assignment scope check: a Director may decide only submissions assigned to that Director's review context, never arbitrary drafts.
- The decision is append-only. A new decision supersedes the previous one; rows are never updated in place or deleted.
- Approval with "Approve but keep private" records the approval but sets publication to private; it does not appear in the public catalogue.
- Approval without that option automatically publishes the version.
- `public_catalogue.withdraw` removes the version from public view but preserves the decision, artifact and audit history.
- Neither key grants FRRS receipt/approval authority. The public interface must not describe a SyllabiHub review as FRRS institutional approval.
- Both actions require a modal confirmation (`DEC-084`) and an audit event.

**Audit events.** `SYLLABUS_REVIEW_DECIDED`, `SYLLABUS_PUBLISHED`, `SYLLABUS_WITHDRAWN`.

**Migration note.** The existing 62-key alignment migration remains valid; revision 11 adds an additive alignment migration for the two keys and their four-profile defaults (256 total). No existing default is changed.

## 13. Revision 12 — Admin module-scoped override authority (2026-12-01)

`DEC-137` replaces the "delegation required for every Admin override" wording with a **standing, module-scoped authority**.

| Admin may adjust individual overrides for | Admin may not |
|---|---|
| Template and Document Management | Edit global role-default checklists |
| Submission Handoff Monitoring | Target the Super Admin profile |
| Academic Oversight (operational) | Grant protected governance keys |
| Audit (operational) | Self-escalate or edit its own account |
| Public Catalogue monitoring | Act outside the listed module scope |

Rules:
- The same checklist UI is used: predefined defaults are shown and can be changed manually.
- `DENY` beats `ALLOW`; ambiguity denies; protected keys are non-overrideable.
- Super Admin may delegate additional scopes; no delegation is required for the standing scope.
- Every change is audited with actor, target identity + selected role context, permission keys and before/after values.
- Global role defaults remain Super Admin-only (`DEC-066`).

### Seeded defaults and delegation expansion

Under `DEC-137`, the seeded defaults for `rbac.overrides.view` and `rbac.overrides.manage` are **allow for Admin**, with the module-scope check enforced by `PermissionEvaluator::isAdminOverrideable()`. An active `RbacDelegation` can expand the Admin's overrideable key set beyond the standing modules; revoking the delegation removes that authority immediately. The delegation's `modules` value is recorded for audit and UI context; the explicit `permission_keys` list is the authority boundary. Protected keys remain non-overrideable and non-delegable.
