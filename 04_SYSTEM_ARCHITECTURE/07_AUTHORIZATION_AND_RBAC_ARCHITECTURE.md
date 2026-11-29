---
title: "Authorization and RBAC Architecture"
status: "APPROVED_DIRECTION_WITH_PROPOSED_CHECKLIST_BASELINE"
phase: "FoR M1/M2"
reviewed: "2026-11-30"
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

The recommended override precedence is explicit `DENY` over profile `ALLOW`; explicit `ALLOW` may exceed a profile's default `DENY` only for an overrideable key within the target profile ceiling and delegated authority. This conflict rule is a proposed baseline and must be explicitly approved before implementation; until then, ambiguous cases deny.

## 6. Delegation and privilege boundaries

An Admin delegation should specify at minimum:

- delegated actor context (external identity + FRRS selected `admin` role);
- allowed target SyllabiHub profile keys;
- allowed permission keys (explicit allow-list, never wildcard by default);
- prohibited/protected permission keys;
- grantor Super Admin identity/context;
- created/updated/revoked timestamps and reason;
- optional expiry, if approved.

The exact schema/expiry remains `OPEN-031`. The evaluator must compare every requested change against the delegation ceiling and deny any extra target/action. Admin cannot change profile defaults or use override administration to elevate itself beyond the mapped Admin profile's ceiling.

## 7. Launch and sidebar visibility

The FRRS `Enter to SyllabiHub` item is rendered when the currently selected FRRS role maps to an enabled SyllabiHub profile and effective `launch.access` is allowed. The initial proposed checklist enables `launch.access` on all four mapped profiles. SyllabiHub independently rechecks launch permission after secure handoff. A hidden button is not security; a visible button does not grant access.

## 8. Resource scope and protected actions

- Faculty document/revision actions are scoped to the faculty member's own or explicitly assigned course/term workspaces.
- Admin academic/template actions are limited to SyllabiHub mapping/readiness operations and approved academic scope; they never edit the FRRS master template or official approval state.
- Director's SyllabiHub profile is read-only oversight by default, even though FRRS Admin and Director both have a status-update route in the inspected local FRRS snapshot.
- Super Admin governs SyllabiHub configuration and permissions, but receives no blanket access to private faculty draft content by default.
- SyllabiHub has no `handoff.approve` permission. FRRS remains the official receipt/review/approval authority.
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

See [`07_RBAC_AND_PERMISSION_MATRIX.md`](../03_REQUIREMENTS_AND_WORKFLOWS/07_RBAC_AND_PERMISSION_MATRIX.md), tests `TEST-029`, `TEST-030`, `TEST-071`, `TEST-073`–`TEST-077`, and open items `OPEN-030`/`OPEN-031`.
