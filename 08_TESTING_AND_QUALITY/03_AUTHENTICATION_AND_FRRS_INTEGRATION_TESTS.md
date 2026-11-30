---
title: "Authentication and FRRS Integration Tests"
status: "APPROVED_DIRECTION"
phase: "FoR M1/M2"
reviewed: "2026-11-29"
sources:
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md and 03_REQUIREMENTS_TRACEABILITY_AND_PHASE_GATES.md"
  - "SyllabiHub New Conversation Pack, 02_FRRS_LOCAL_INSPECTION_AND_SECURITY_NOTES.md"
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.1-3.2"
related:
  - "../../04_SYSTEM_ARCHITECTURE/04_FRRS_INTEGRATION_BOUNDARY.md"
  - "../../04_SYSTEM_ARCHITECTURE/05_AUTHENTICATION_HANDOFF_DESIGN.md"
  - "../../04_SYSTEM_ARCHITECTURE/06_SESSION_LOGOUT_AND_REVOCATION.md"
  - "02_TEST_CASES_AND_ACCEPTANCE_MATRIX.md"
---

# Authentication and FRRS Integration Tests

## Entry gate

Do not execute integration tests until the current authorized local FRRS source and exact contract are inspected and recorded. The user-supplied local source snapshot `FRRS(2).zip` was inspected read-only at branch `syllabihub-integration`, commit `8fe46d7`; it contains a raw `.env` and is not redistributed. Recheck the current local checkout before tests. The handoff contract was later approved as revision 8 and implemented locally (Sequence 03); the owner has directed its **redevelopment** (`DEC-093`). No mock adapter is permitted. Do not contact live FRRS/FLSS/IDP or production services during local tests.

## Local fixture preparation

- Separate FRRS and SyllabiHub app instances and databases.
- Confirm FRRS DB is the intended local `frrs_staging_copy`; preserve `frrs_local`.
- Use synthetic/test accounts and non-production credentials.
- Local mail log/fake; no external delivery.
- Confirm registered callback and local host/ports in test config.
- Use explicit branch/revision and route/middleware evidence from FRRS source.

## Test groups

1. **Local login:** FRRS credentials; invalid credentials; account disabled; session already active; return location validation.
2. **Multi-role selection:** multiple roles; role selection canceled; selection changed; missing role context; no shortcut that skips FRRS selection.
3. **One-time code:** valid, invalid, expired, replayed, wrong client, wrong audience/issuer, altered code, malformed request and code redemption timeout.
4. **Callback security:** allow-listed exact URI, open redirect attempt, state missing/mismatch/replay, CSRF/session fixation.
5. **Session boundary:** explicit unique cookie names/stores/keys on shared `localhost` host across ports 8000/8001; verify session and CSRF/XSRF cookies do not collide; SyllabiHub session regeneration; FRRS-initiated back-channel revocation; `Go back to FRRS` is navigation only; FRRS logout invalidates the linked SyllabiHub context. Cookies are not port-isolated.
6. **Selected-role mapping:** test `faculty` → Faculty, `admin` → Admin, `director` → Director, `superadmin` → Super Admin; test multi-role accounts and prove the same identity receives the profile for the explicitly selected role only. Reject missing, unassigned, stale or unknown roles; never use the first-role fallback.
7. **Permission refresh/revocation:** account disabled, role removed, academic assignment withdrawn, SyllabiHub override revoked; account overrides must be scoped to external subject + selected FRRS role context.
8. **Dual entry:** Entry A from SyllabiHub homepage completes FRRS login/role selection and returns to workspace; Entry B from FRRS sidebar enters workspace directly; ordinary direct FRRS login remains on FRRS dashboard; all same-tab.
9. **Logout and role-switch behavior:** no normal SyllabiHub Logout button; `Go back to FRRS` does not terminate either session; FRRS logout revokes linked SyllabiHub context; changing active FRRS role invalidates old context and requires new handoff.
7. **Integration availability:** FRRS unavailable, timeout, error response, unexpected schema, rate limiting; safe denial and recoverable state.
8. **Template retrieval:** authorized/un-authorized source; version change; missing template; stale mapping.
9. **Submission:** valid DOCX package; no DOCX; no user confirmation; timeout/no receipt; confirmed receipt; duplicate attempt; official decline/approval and public-sync retry.

## Evidence required

For each test group capture the inspected FRRS revision/branch, exact route/controller/middleware, request/response schema, test environment, synthetic actor/role, exact executed test, response/status, SyllabiHub event/correlation reference, result and safe evidence location. Do not store auth code/token contents in screenshots or logs.

## Pass criteria and limitations

A local pass proves only behavior against the inspected local fork/revision. It does not establish production identity/IDP contract. Production/IDP approval requires institutional coordination and a separate test plan. Unresolved blockers: OPEN-004 exact local handoff endpoint/schema and current-checkout contract, OPEN-005 Capstone IDP activation, OPEN-014 timeout and context-validity operational values, OPEN-015 submission contract, OPEN-025 approval/public sync, OPEN-026 cookie/APP_URL runtime verification, OPEN-029 CSRF/XSRF isolation, and OPEN-032 revocation delivery/retry/introspection details. The desired logout behavior and role mapping are approved; their exact implementation contracts remain to be verified.

## Executed results (2026-11-30)

The local handoff, RBAC and `launch.access` implementations were executed and passed:

- FRRS focused `SyllabiHubHandoffTest`: **15 passed / 210 assertions**, including the new
  `test_inertia_role_selection_resumes_handoff_as_a_full_page_navigation`.
- FRRS full suite: **38 passed / 320 assertions** (14 pre-existing deprecations).
- SyllabiHub focused `RbacGovernanceTest` + `FrrsHandoffFlowTest`: **25 passed / 156 assertions**.
- SyllabiHub full suite: **60 passed / 265 assertions**.
- Browser verification: **18/18** checks against `frrs_rbac_browser` and `syllabihub_rbac_browser`
  on isolated `127.0.0.1:3307`: four-role handoffs with permission counts, server-enforced
  `/rbac/checklists` denial/allowance, role-switch revocation and `launch.access` deny/restore.
- Protected working databases were not used for domain writes. Disposable schema counts after the
  run: `frrs_rbac_browser` 1 user, 18 codes, 18 contexts, 2 outbox rows;
  `syllabihub_rbac_browser` 18 transactions, 18 contexts, 16 active, 9 audit events.

## Executed results (2026-12-01, revision 10)

Command (SyllabiHub): `php artisan test --compact` — **77 passed, 927 assertions, 0 failed**.
Command (FRRS, disposable MySQL): `php artisan test --compact` with
`DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3307 DB_DATABASE=frrs_rbac_tests` —
**38 passed, 320 assertions, 14 pre-existing deprecations**.

New and extended automated groups:

| Group | Coverage |
|---|---|
| `PermissionCatalogueTest` (7 tests) | 62-key/9-category/6-scope invariants; approved matrix defaults; protected governance keys; crafted checklist post cannot remove governance; own-scope ownership match and denial; assigned-scope assignment requirement; delegation expiry/revocation; effective-set freshness. |
| `ModuleEnforcementTest` (10 tests) | Faculty/Director/Admin/Super Admin module `200`/`403` matrix; unknown module `404`; direct `/rbac/*` denial; Admin without delegation `403`; delegated Admin bounded scope; out-of-scope override `403`; audit row scoping; export scope; permission change enforced on the next request. |
| `RbacGovernanceTest` (unchanged plus revision-10 defaults) | Deny-over-allow, ambiguity, signed `launch.access`, checklist audit. |

Browser verification (installed Chrome via DevTools Protocol, `localhost:8000`/`localhost:8001`,
disposable `frrs_rbac_browser` / `syllabihub_rbac_browser` on `127.0.0.1:3307`): **43/43 checks**.

Covered: four role handoffs and launcher visibility; Faculty module allow/deny set; Super Admin
checklist render, uncheck/save, persisted `deny`, next-request `403`, restore, next-request `200`;
Admin without delegation `403`; Super Admin creates a bounded delegation; Admin sees the scope banner
and creates an in-scope override; Super Admin revokes the delegation; Admin immediately `403`; role
switch from Admin to Super Admin revokes the old context and yields the Super Admin profile.

Live launcher probe (real `frrs_staging_copy`, no credential change, read-only): Faculty subject 1,
Director subject 10, Admin subject 86 and Super Admin subject 86 all `launcher_visible=true`.

Disposable counts after cleanup: `frrs_rbac_browser` 2 users, 32 codes, 32 contexts, 1 outbox row;
`syllabihub_rbac_browser` 35 transactions, 32 contexts, 31 active, 35 audit events. Disposable state is
retained only to keep the evidence reproducible.
## Executed results (2026-12-02, full application)

| Evidence | Result |
|---|---|
| SyllabiHub full suite | **92 passed / 1018 assertions** |
| `SyllabusWorkflowTest` | 15 passed / 91 assertions |
| FRRS full suite (disposable MySQL 3307) | **38 passed / 320 assertions**, 14 pre-existing deprecations |
| Browser (Chrome/CDP, localhost:8000/8001) | **41/41 checks** |

New automated coverage: workspace creation/duplicate rejection, cross-faculty IDOR denial, oversight
metadata-only access, sanitization, autosave JSON, revision restore immutability, DOCX generation and
authorized download, handoff prerequisite blocking with no receipt claim, template lifecycle role
boundaries, maintenance read-only mode and bypass, configuration allow-list, catalogue listing/public
boundary, oversight aggregates/export scope, upload signature rejection.

Browser evidence: `09_DEVELOPMENT_OPERATIONS/24_FULL_APPLICATION_BROWSER_RESULTS.json`. All browser
runs used disposable schemas; protected databases received no synthetic rows.