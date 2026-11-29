---
title: "RBAC and Permission Matrix"
status: "APPROVED_DIRECTION_WITH_PROPOSED_DEFAULT_CHECKLISTS"
phase: "FoR M1/M2"
reviewed: "2026-11-30"
sources:
  - "User-approved FRRS active-role mapping and RBAC governance discussions, 2026-11-29 to 2026-11-30"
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
4. **Academic Oversight and Review** — read-only oversight views where approved; no SyllabiHub action may impersonate FRRS's official review/approval authority.
5. **User and Permission Management** — view permission profiles, manage global role checklists, manage individual context-scoped overrides subject to authority/delegation.
6. **Maintenance Management** — SyllabiHub workspace maintenance, read-only mode, public catalogue maintenance, schedule/message settings and bypass.
7. **Audit Trail Access** — view permitted SyllabiHub audit metadata and, if separately enabled, export permitted audit records.
8. **System Configuration** — view/change approved SyllabiHub-owned configuration; never FRRS settings, accounts or institutional roles.
9. **Public Catalogue Administration** — view SyllabiHub catalogue synchronization/publication state and operate SyllabiHub-owned public-catalogue maintenance; does not confer authority to approve a syllabus or decide FRRS public eligibility.

## 3. Permission vocabulary and identifiers

Use explicit module/action keys. Names below are the recommended canonical vocabulary; OpenCode may refine naming only through a documented decision before implementation.

| Category | Permission keys | Meaning / scope |
|---|---|---|
| Workspace | `launch.access`, `workspace.view`, `workspace.create`, `workspace.oversight.view` | Enter the authenticated shell; own/assigned workspace access; separate read-only oversight scope. |
| Working documents | `documents.view`, `documents.create`, `documents.update`, `documents.archive` | Work on own/assigned documents; no cross-faculty access by default. |
| Revisions | `revisions.view`, `revisions.compare`, `revisions.restore` | View/compare own or explicitly scoped history; restore creates a new revision. |
| Templates | `templates.source.view`, `templates.mapping.view`, `templates.mapping.manage`, `templates.readiness.view`, `templates.readiness.manage` | Source is read-only FRRS data; mapping/readiness changes apply only to SyllabiHub's representation/lifecycle. |
| Document outputs | `documents.generate.pdf`, `documents.generate.docx`, `documents.download` | Generate/access output tied to an authorized revision; public document access is separately governed. |
| Handoff | `handoff.initiate`, `handoff.view_own_status`, `handoff.retry_own`, `handoff.oversight.view` | Faculty-confirmed handoff; own status/retry; authorized read-only oversight. No `handoff.approve` permission exists in SyllabiHub. |
| RBAC | `rbac.profiles.view`, `rbac.profiles.manage`, `rbac.overrides.view`, `rbac.overrides.manage`, `rbac.overrides.delegate` | Global profile checklist governance and bounded individual override management. |
| Maintenance | `maintenance.view`, `maintenance.manage`, `maintenance.bypass` | SyllabiHub-only controls. Integration revocation/health endpoints remain operational. |
| Audit | `audit.view`, `audit.export` | Restricted SyllabiHub audit access; export is separately privileged. |
| Configuration | `system_config.view`, `system_config.manage` | SyllabiHub-owned settings only. |
| Public catalogue | `public_catalogue.sync_status.view`, `public_catalogue.maintenance.manage` | SyllabiHub sync visibility and maintenance, not official approval or public eligibility authority. |

Every permission is evaluated server-side and combined with an independent data-scope check. Permission to `documents.view` does not automatically grant access to every faculty member's documents.

## 4. Proposed initial role checklists

The following is the **recommended starting configuration** for the four mapped profiles. It is intentionally classified `PROPOSED_DEFAULT` where exact module grants have not yet received a separate checkbox-by-checkbox sign-off. It gives OpenCode a coherent design target without silently presenting every suggested grant as an already-approved institutional policy.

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

**Proposed conflict rule for later final approval:** an explicit `DENY` should override a profile-level `ALLOW`. An explicit `ALLOW` should only override a profile-level `DENY` where the permission is marked overrideable, the target profile's ceiling permits it, and the manager has authority for that exact target/key. Protected permissions are never overrideable. Until this rule is approved, default deny and do not implement ambiguous conflict behavior.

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

**Proposed for checkbox-by-checkbox review before RBAC coding:** the exact per-action defaults in Section 4 and the allow/deny conflict rule in Section 6. They are a recommended baseline, not a claim that implementation or final academic/institutional approval exists.

See `OPEN-030`, `OPEN-031`, `OPEN-033`, and `OPEN-035` in the open-items register and planned tests `TEST-074`–`TEST-077`.
