---
title: "Authentication, Session, Role Mapping and RBAC Decisions — 2026-11-30"
status: "APPROVED_DIRECTION_WITH_OPEN_IMPLEMENTATION_CONTRACTS"
phase: "FoR M1/M2"
reviewed: "2026-11-30"
sources:
  - "User confirmations in the SyllabiHub discussion on 2026-11-30"
  - "DEC-054 through DEC-071 in 02_APPROVED_DECISION_BASELINE.md"
  - "FRRS(2).zip, inspected local source snapshot at commit `8fe46d7`"
  - "2026-11-24 FRRS staging database backup, structural/aggregate inspection only"
related:
  - "02_APPROVED_DECISION_BASELINE.md"
  - "03_DECISION_LOG.md"
  - "04_OPEN_QUESTIONS_RISKS_AND_UNVERIFIED_ITEMS.md"
  - "../04_SYSTEM_ARCHITECTURE/05_AUTHENTICATION_HANDOFF_DESIGN.md"
  - "../04_SYSTEM_ARCHITECTURE/06_SESSION_LOGOUT_AND_REVOCATION.md"
  - "../04_SYSTEM_ARCHITECTURE/07_AUTHORIZATION_AND_RBAC_ARCHITECTURE.md"
  - "../04_SYSTEM_ARCHITECTURE/10_FRRS_ROLE_TO_SYLLABIHUB_ROLE_MAPPING.md"
  - "../03_REQUIREMENTS_AND_WORKFLOWS/07_RBAC_AND_PERMISSION_MATRIX.md"
  - "../09_DEVELOPMENT_OPERATIONS/07_PROJECT_BOOTSTRAP_AND_REPOSITORY_SETUP.md"
---

# Authentication, Session, Role Mapping and RBAC Decisions — 2026-11-30

## 1. Status and purpose

This is the consolidated record of the user-approved clarifications discussed after the initial updated Handoff v2 package. It records what OpenCode must follow and distinguishes approved user experience from proposed backend mechanisms that still require source verification and a reviewed integration contract. It supplements—not replaces—the detailed architecture, RBAC matrix, requirements and decision baseline. The source ZIP and SQL backup are not redistributed.

## 2. Separate projects and first OpenCode sequence

- FRRS and SyllabiHub are separate Laravel project folders and separate Git repositories. SyllabiHub is a new project and must not be nested inside FRRS.
- Existing FRRS remains at the user's existing project location (previously `C:\Laravel-Projects\FRRS`; OpenCode must verify the live path read-only). Proposed SyllabiHub sibling folder is `C:\Laravel-Projects\SyllabiHub`.
- Local run target: FRRS `http://localhost:8000`; SyllabiHub `http://localhost:8001`, using separate `php artisan serve` processes and the same browser tab. Verify actual port/APP_URL/cookie behavior before integration tests.
- The first OpenCode sequence is only the separate SyllabiHub folder, Handoff v2 extraction, safe `.gitignore`, local Git `main` initialization and documentation-only initial commit after user review. No Laravel scaffold/dependencies/`.env`/APP_KEY/database/migrations/features, and no FRRS modifications, in Sequence 01.
- A Private GitHub remote named `SyllabiHub` is recommended. Owner, exact name and Private visibility must be confirmed before remote creation, setting `origin` or pushing.

## 3. Three SyllabiHub homepage entries

The SyllabiHub homepage presents exactly:

1. `Login Locally via FRRS` — active for FoR. It starts Entry A in the same tab: SyllabiHub records a pending, protected launch intent, redirects to local FRRS, waits for successful FRRS authentication and explicit role selection when required, then FRRS returns the user to SyllabiHub through the secure handoff. A normal FRRS login not initiated by Entry A stays on the FRRS dashboard.
2. `Login SyllabiHub via FRRS (IDP)` — visible but static/inactive in FoR; it performs no navigation or network request from SyllabiHub and must not call the FRRS IDP or live institutional provider. The user intentionally omitted IDP API/environment configuration from the local FRRS `.env`; restore and activate the IDP path only in Capstone after institutional authorization.
3. `Public View Access` — independent anonymous access to the public syllabus catalogue. Only versions whose official approval and separate public eligibility have both been verified may be exposed. Drafts, working revisions, internal AI reports and restricted metadata remain private.

The local FRRS welcome page also has its own IDP control/code path. The user clarified that it is static/nonfunctional in the supplied local test setup because the required IDP API/environment configuration was deliberately omitted. This must not be confused with a verified working IDP integration. Do not restore those values or test a live IDP during FoR. The SyllabiHub IDP homepage button is separately required to remain visible but inert during FoR.

The authenticated FRRS sidebar also has `Enter to SyllabiHub` (Entry B). It is shown when the currently selected FRRS role maps to an enabled SyllabiHub profile and effective `launch.access` is true. Clicking it starts the same secure handoff in the same tab and lands directly in the SyllabiHub workspace, bypassing the public homepage. Sidebar visibility is a convenience, not authorization; SyllabiHub rechecks the permission server-side.

## 4. Local login, selected-role mapping and authority

FRRS remains the sole institutional identity/authentication and role-selection authority. SyllabiHub has no independent login and no second role selector.

| Explicitly selected FRRS role | SyllabiHub profile and authority context |
|---|---|
| `faculty` | Faculty |
| `admin` | Admin (HAP / academic-administration context where applicable) |
| `director` | Director |
| `superadmin` | Super Admin |

The selected FRRS role—not a person's job title, email or first database assignment—determines the SyllabiHub profile and its authority model. Examples confirmed by the user:

- HAP account selects FRRS Admin → SyllabiHub Admin; it cannot edit global SyllabiHub role checklists by virtue of the person's HAP title.
- The same HAP account selects FRRS Super Admin → SyllabiHub Super Admin and receives that profile's governance authority.
- Director account selects FRRS Faculty → SyllabiHub Faculty; selecting FRRS Director yields SyllabiHub Director.
- A role change in FRRS invalidates the previous SyllabiHub role context and requires a fresh handoff. Old privileges must not survive a switch.

FRRS source contains a `User::getActiveRoleAttribute()` first-role fallback. The handoff issuer must instead verify an explicitly selected role that is currently assigned to the authenticated FRRS user. SyllabiHub must validate the explicit role proof from the trusted handoff, not a browser-supplied value.

## 5. Proposed secure local handoff

The user approved the one-time authorization-code handoff direction with OAuth-style `state` validation and PKCE. The detailed contract is proposed as follows and must be implemented only after OpenCode rechecks the current local FRRS checkout and presents exact route/schema/file changes for approval:

- exact callback allow-list and same-tab return;
- high-entropy, short-lived (60-second candidate), single-use authorization code;
- hash-at-rest code persistence, atomic one-time redemption and replay prevention;
- OAuth-style `state` bound to the pending launch transaction/session;
- PKCE S256 challenge/verifier binding;
- server-side code redemption; no reusable bearer token in browser URLs;
- issuer, client/audience, stable subject, explicit selected role, current role assignment, context reference and expiry validation;
- stable external identity mapping keyed by `(issuer, external_subject)`; email is an attribute, not the identity key;
- no shared FRRS/SyllabiHub password, APP_KEY, Laravel cookie, session table, database credential or mutable institutional role table.

Exact endpoint names, payload schema, client authentication/signature, PKCE storage, token lifetimes and integration implementation are not yet finalized. OpenCode must not invent production/IDP behavior.

## 6. Separate sessions and FRRS-dependent validity

FRRS and SyllabiHub keep separate `.env` files, `APP_KEY`s, databases, session stores and cookie names. Proposed session cookies are `FRRS_SESSION` and `SYLLABIHUB_SESSION`; these are proposed values requiring runtime verification. Cookie scope is host/path/domain, not port, so the two apps on `localhost` may collide. Inspect all session and CSRF/XSRF cookies, including FRRS logout's observed expiration of `XSRF-TOKEN`. Do not disable CSRF or blindly change FRRS cookie behavior.

After handoff, SyllabiHub creates its own session bound to a verified FRRS authentication-context reference, stable subject and selected role. It must verify that linked FRRS context on every protected request and fail closed when FRRS validity cannot be established. It may not trust stale cached claims during an outage.

SyllabiHub does not show a normal Logout control. The authenticated interface provides `Go back to FRRS`; this is navigation only and does not end either session or revoke the context. FRRS is the sole normal login/logout authority. On FRRS logout, FRRS sends an authenticated, integrity-protected, replay-resistant and idempotent back-channel revocation notification. SyllabiHub records durable revocation and invalidates linked sessions. FRRS must retry delivery through a durable mechanism; authoritative per-request validity checks prevent a missed notification from leaving access enabled. FRRS unavailability causes protected workspace denial; public catalogue access remains independent unless its own Maintenance mode is active.

## 7. Cookie and browser compatibility tests

Test with the user already signed in to FRRS in the same browser. Verify same-tab Entry B, Entry A return, Go Back navigation, FRRS logout, role switching, refresh, browser Back, multiple tabs, session expiry and both application cookies. Include CSRF/XSRF isolation; the fact that ports differ does not isolate cookies. If cookie separation on `localhost` is not robust, OpenCode must propose a local hostname alternative for approval without merging projects or sessions.

## 8. Permission checklist model and authority

The mapped SyllabiHub profile has a predefined categorized action checklist. The user approved these categories:

1. Syllabus Workspace Management.
2. Template and Document Management.
3. Submission Handoff Monitoring.
4. Academic Oversight and Review.
5. User and Permission Management.
6. Maintenance Management.
7. Audit Trail Access.
8. System Configuration.
9. Public Catalogue Administration.

Super Admin (only when FRRS `superadmin` is the explicitly selected role) is the sole authority for changing global role-default checklists. The same HAP identity selecting FRRS `admin` is only SyllabiHub Admin for that context.

SyllabiHub Admin may manage individual account overrides only when a Super Admin explicitly delegates a bounded target-profile and permission-key scope. Delegation is off by default, revocable and auditable; Admin cannot self-escalate, redelegate, edit global defaults, target the Super Admin profile or grant protected governance keys. Director and Faculty do not manage permission overrides by default.

Individual overrides are scoped to `(issuer, stable_external_subject, selected_frrs_role_key, permission_key)`. They never alter role mapping and cannot leak across the same person's different FRRS role contexts. Initial `launch.access` is enabled for all four mapped profiles, subject to Super Admin's global checklist and server-side recheck.

The documented per-action matrix in `03_REQUIREMENTS_AND_WORKFLOWS/07_RBAC_AND_PERMISSION_MATRIX.md` is the fail-closed implementation baseline (`DEC-073`). It preserves the nine approved categories and does not invent grants: individual values not separately signed off remain `PROPOSED_DEFAULT`, and every concrete operation must still apply its resource/data-scope check. An explicit `DENY` overrides an explicit `ALLOW`; missing, ambiguous, expired, revoked or unknown values deny. Delegation is explicit, target-account/profile bounded, permission-key bounded, expiring, revocable and audited (`DEC-074`); Admin cannot self-escalate, redelegate, edit global defaults, target Super Admin or grant protected keys.

For handoff eligibility (`D-25`, `DEC-072`), `admin`, `director` and `superadmin` are eligible when the FRRS user exists, is not soft-deleted, the explicitly selected role is assigned, and the FRRS session is valid. Faculty additionally requires exactly one active term with an explicit `Active` row. No global account-status field is invented. The same HAP identity selecting `admin` and `superadmin` receives different, non-unioned contexts, and a role switch requires a fresh handoff (`DEC-075`).

## 9. Super Admin governance protection

- Protect the mandatory global-checklist governance capability from removal through the ordinary checklist editor.
- Prevent changes that leave no usable SyllabiHub Super Admin governance path for identities that can legitimately select FRRS `superadmin`.
- Do not create a hidden SyllabiHub local-login account or manually assign a person Super Admin outside FRRS role mapping.
- Recover governance through an institutionally authorized FRRS Super Admin context.
- Show before/after changes, require confirmation for sensitive changes and write audit events.

## 10. Maintenance and Audit Trail boundary

SyllabiHub Maintenance is independent from FRRS Maintenance. Approved directions include Workspace Maintenance, Workspace Read-only Mode, Public Catalogue Maintenance, scheduled maintenance, configurable maintenance messages and permission-controlled bypass. SyllabiHub integration revocation/health endpoints must remain operational during maintenance; exact mode precedence, timezone and bypass behavior remain open (`OPEN-034`).

SyllabiHub Audit Trail is separate from FRRS audit. It records security, authorization, role-checklist, override/delegation, maintenance, template-readiness, document generation, submission-handoff, synchronization and publication events. Keep metadata rather than full document contents; never log codes, tokens, passwords, cookies or secrets. Working-document revision history remains separate from the activity audit trail.

## 11. Local source/backup privacy and limits

The supplied local FRRS source snapshot was inspected read-only at branch `syllabihub-integration`, commit `8fe46d7`. It contains an `.env`; the archive is not included in this package. The supplied 2026-11-24 SQL backup was inspected structurally and in aggregate only; it is not included. The user confirms the HAP test identity can select Admin or Super Admin; the Director test identity can select Director or Faculty; the Faculty test identity selects Faculty. Do not write account names, emails, passwords, hashes, session values or personal rows into docs, fixtures or prompts.

The database backup aggregate of 85 user rows and 89 role assignments is test-environment evidence only. It must never be confused with the Chapter 3 academic population of 65 individuals (64 faculty + 1 HAP) and 39 target faculty respondents. The latest user-supplied Chapter 1 passage clarifies faculty are primary questionnaire respondents and students are excluded; the older v5 PDF remains unchanged as a frozen source copy.

## 13. Local implementation evidence (2026-11-30)

The RBAC and `launch.access` decisions in sections 8–9 are implemented and locally executed.

| Evidence | Result |
|---|---|
| FRRS handoff suite | **15 passed / 210 assertions** |
| FRRS full suite | **38 passed / 320 assertions** (14 pre-existing deprecations) |
| SyllabiHub RBAC/handoff suite | **25 passed / 156 assertions** |
| SyllabiHub full suite | **60 passed / 265 assertions** |
| Browser checks | **18/18**, including four-role profiles, `/rbac/checklists` server results, role-switch revocation and `launch.access` deny/restore. |

The non-Faculty denial was removed from FRRS issuance/introspection and the SyllabiHub callback. `resumePendingAuthorize()` now uses `Inertia::location()` so Inertia XHR login/role selection cannot swallow the cross-application redirect. The signed `launch.access` endpoint gates both sidebar visibility and backend entry. Evidence files:
`09_DEVELOPMENT_OPERATIONS/22_SEQUENCE_03_RBAC_AND_LAUNCH_ACCESS_REPORT.md` and
`22_SEQUENCE_03_RBAC_LAUNCH_ACCESS_BROWSER_RESULTS.json`.

## 12. Sequence 01 and exit gate

The next OpenCode task is to create the separate local SyllabiHub sibling folder, place the Handoff v2 tree at its root, establish a safe `.gitignore`, initialize local Git on `main` only if no repository exists, review staged files and make a documentation-only initial commit after user review. Do not scaffold Laravel, create `.env`/APP_KEY/database, install dependencies, run migrations or modify FRRS during this first sequence. A private GitHub remote remains gated by explicit owner/name/visibility confirmation. Use `FIRST_OPENCODE_SEQUENCE_01.md` and `09_DEVELOPMENT_OPERATIONS/07_PROJECT_BOOTSTRAP_AND_REPOSITORY_SETUP.md`.

## 14. Revision 10 catalogue, module enforcement and launcher repair (2026-12-01)

The decisions in sections 8–9 are now implemented at action level across the nine modules.

| Evidence | Result |
|---|---|
| Permission catalogue | 62 granular keys across the nine categories in approved order; six explicit resource scopes; 248 seeded default rows (62 × 4). |
| Evaluation | Deny-over-allow, ambiguity deny, protected-key refusal, delegation-bound grants, per-record ownership/assignment checks, one effective set per request. |
| Governance protection | Four protected governance keys cannot be disabled or overridden; a crafted checklist post leaves Super Admin values unchanged; the save transaction asserts `governancePathIsIntact()`. |
| Module enforcement | `/modules/{module}` is server-gated; Faculty/Director/Admin/Super Admin receive different `200`/`403` results; unknown module `404`. |
| Delegation lifecycle | Super Admin creates a bounded delegation in the UI; Admin sees only the delegated target/keys and creates an in-scope override; revocation removes Admin authority immediately (`403`). |
| Faculty launcher | Root cause: local integration flags were off and the local SyllabiHub schema was unmigrated, so the fail-closed sidebar gate hid the launcher for all roles. Repaired in local `.env` + additive migrations; verified for real Faculty (1), Director (10), Admin and Super Admin (86). |
| SyllabiHub suite | **77 passed / 927 assertions** |
| FRRS suite | **38 passed / 320 assertions** (14 pre-existing deprecations) |
| Browser checks | **43/43**, four roles, module denial, checklist save/restore, delegation lifecycle, revoke enforcement, role-switch revocation. |

The same HAP identity (subject 86) resolves Admin when FRRS `admin` is selected and Super Admin when
FRRS `superadmin` is selected; permissions are never combined. Evidence:
`09_DEVELOPMENT_OPERATIONS/23_SEQUENCE_03_RBAC_MODULE_ENFORCEMENT_REPORT.md` and
`23_SEQUENCE_03_RBAC_MODULE_ENFORCEMENT_BROWSER_RESULTS.json`.