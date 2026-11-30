---
title: "Sequence 03 — RBAC Governance and launch.access Verification Report"
status: "TESTED_PASS"
phase: "FoR / Sequence 03 Stage 2 and M1 RBAC"
reviewed: "2026-11-30"
sources:
  - "Owner resolution of D-25, OPEN-030 and OPEN-031, 2026-11-30 (`DEC-072`-`DEC-075`)"
  - "Local FRRS checkout branch `syllabihub-integration`; authorized local changes under `DEC-053`"
related:
  - "12_SEQUENCE_03_STAGE_2_HANDOFF_CONTRACT.md"
  - "21_SEQUENCE_03_FINAL_INTEGRATED_REGRESSION_REPORT.md"
  - "22_SEQUENCE_03_RBAC_LAUNCH_ACCESS_BROWSER_RESULTS.json"
  - "../02_GOVERNANCE_AND_DECISIONS/07_AUTHENTICATION_AND_RBAC_DECISIONS_2026-11-30.md"
  - "../03_REQUIREMENTS_AND_WORKFLOWS/07_RBAC_AND_PERMISSION_MATRIX.md"
  - "../04_SYSTEM_ARCHITECTURE/07_AUTHORIZATION_AND_RBAC_ARCHITECTURE.md"
  - "../10_ROADMAP_AND_HANDOVER/05_RELEASE_AND_MILESTONE_LOG.md"
---

# RBAC governance and launch.access verification

## 1. Result

The owner-resolved RBAC decisions `DEC-072`-`DEC-075` were implemented and executed against
real FRRS and SyllabiHub instances using isolated disposable databases.

| Evidence | Result |
|---|---|
| SyllabiHub full suite | **60 passed, 265 assertions** |
| SyllabiHub focused RBAC + handoff suite | **25 passed, 156 assertions** |
| FRRS full suite | **38 passed, 320 assertions, 14 pre-existing deprecations** |
| FRRS focused handoff suite | **15 passed, 210 assertions** |
| Browser regression | **18/18 checks passed, 0 failed** |

Automated suites were re-executed on 2026-11-30 after the final code state. Browser evidence was
regenerated with the same script and is stored in
`22_SEQUENCE_03_RBAC_LAUNCH_ACCESS_BROWSER_RESULTS.json`.

## 2. Scope implemented

| Area | Change |
|---|---|
| Role eligibility (`D-25`/`DEC-072`) | FRRS issuance and introspection accept `faculty`, `admin`, `director` and `superadmin` when the user exists, is not soft-deleted, the explicitly selected role is assigned and the FRRS session is valid. Faculty retains the exactly-one-active-`Active`-term rule. The non-Faculty denial was removed from the FRRS issuer and the SyllabiHub callback. |
| Permission registry (`OPEN-030`/`DEC-073`) | `app/Support/Rbac/PermissionRegistry.php` defines canonical keys, the nine approved categories and per-profile defaults. `launch.access` is enabled for all four mapped profiles. Values without separate approval remain `PROPOSED_DEFAULT`. |
| Evaluator (`OPEN-030`/`DEC-074`) | `PermissionEvaluator` applies explicit `DENY` over explicit `ALLOW`; missing, ambiguous, expired, revoked, unknown or non-matching grants deny. Admin override authority requires a live exact delegation. |
| Governance schema | Migration `2026_11_30_000100_create_rbac_governance_tables.php` creates role defaults, profile checklists, account overrides, delegations and settings tables; 148 seeded default rows (37 keys × 4 profiles). |
| Delegation safety (`OPEN-031`) | Delegations are explicit, target-account/profile bounded, permission-key bounded, expiring, revocable and audited. Self-target, `superadmin` target, redelegation, global checklist edits and protected-key grants are denied. |
| Backend enforcement | `EnsurePermission` middleware guards workspace, RBAC and audit routes; hidden UI is never the authorization boundary. |
| `launch.access` contract (`DEC-069`) | SyllabiHub exposes a signed `GET /api/syllabihub/launch-access`. FRRS sidebar visibility and issuance call it and fail closed on transport failure, bad signature, inactive response or `allow !== true`. SyllabiHub re-enforces the effective permission during callback. |
| Audit | RBAC changes and governance attempts write `syllabihub_audit_events` entries without codes, tokens, secrets or document content. |
| Resume fix | FRRS `resumePendingAuthorize()` now returns `Inertia::location('/syllabihub/authorize?...')`. Login and role selection are Inertia XHR posts, so the cross-application resume must be a full-page navigation; a normal redirect was returned as HTML content to the Inertia client. |

## 3. Browser scenario matrix

| # | Scenario | Expected | Observed | Result |
|---:|---|---|---|---|
| 1 | Faculty handoff via FRRS `Login Locally` and role selection | Profile `Faculty (faculty)`, 19 effective permissions, `/rbac/checklists` denied, launcher visible | Exactly that | PASS |
| 2 | Director handoff | `Director (director)`, 6 permissions, `/rbac/checklists` denied, launcher visible | Exactly that | PASS |
| 3 | Admin handoff | `Admin (admin)`, 11 permissions, `/rbac/checklists` denied, launcher visible | Exactly that | PASS |
| 4 | Super Admin handoff | `Super Admin (superadmin)`, 15 permissions, `/rbac/checklists` allowed, launcher visible | Exactly that | PASS |
| 5 | Role switch while a Faculty SyllabiHub context is active | Old context revoked with `role_changed`; old workspace denied; fresh Director handoff works | Context 16 revoked `role_changed`; `/workspace` returned the safe denial page; new Director context and launcher handoff succeeded | PASS |
| 6 | Director `launch.access` disabled | Sidebar launcher absent; direct `/syllabihub/authorize` refused | Launcher absent; request redirected to FRRS home with `SyllabiHub is not available for this role.` | PASS |
| 7 | `launch.access` restored | Launcher returns; Director can enter SyllabiHub | Launcher visible and Director workspace reachable | PASS |

Detailed role permission counts come from the rendered workspace `Effective permissions` list, not
from client-side assumptions. `/rbac/checklists` was requested directly with the browser session,
so the `403`/`200` results are server-enforced.

## 4. Environment and isolation

| Side | URL | Database | Isolation |
|---|---|---|---|
| FRRS | `http://localhost:8000` | `frrs_rbac_browser` on `127.0.0.1:3307` | `SYLLABIHUB_ENABLED=true` only in the serving process |
| SyllabiHub | `http://localhost:8001` | `syllabihub_rbac_browser` on `127.0.0.1:3307` | `FRRS_INTEGRATION_ENABLED=true` only in the serving process |

- Both schemas are disposable. The synthetic account is a single generated FRRS user with all four
  roles and one active academic term; no personal or production row was used.
- Tests use the isolated MySQL instance on port 3307. FRRS suites used `frrs_rbac_tests`; the
  SyllabiHub suite used the dedicated `syllabihub_test` schema from `.env.testing`.
- Browser automation used installed Chrome through the DevTools Protocol with Node built-ins. No
  dependency, mock adapter or alternate login path was added.
- No password, cookie value, CSRF token, authorization code, raw session ID or unredacted `state`
  value is written to the evidence JSON.
- The repository `SYLLABIHUB_ENABLED` and `FRRS_INTEGRATION_ENABLED` values remain `false`; only
  process-scoped server environments enabled them.

## 5. Data and cleanup verification

Protected working databases were queried read-only after the run:

| Database | Observed |
|---|---|
| `frrs_staging_copy` | 85 users, 0 authorization codes, 0 auth contexts, 0 revocation-outbox rows. Session rows are runtime state (10 at final check) and are not domain data. |
| `frrs_local` | 3 users, 7 session rows. |
| `syllabihub_local` | 0 users, 6 session rows; RBAC/handoff tables are absent, so no RBAC migration was applied there. |

- No SyllabiHub domain table was created in either FRRS database. The three
  `frrs_syllabihub_*` tables remain the only integration tables, and all are empty in
  `frrs_staging_copy`.
- No FRRS or SyllabiHub domain or integration row outside the disposable schemas was created,
  updated or deleted by this task. Session-table rows are written by Laravel runtime traffic and
  can change without any domain action; they are reported separately for honesty.
- Disposable schemas remain in place only to keep this evidence reproducible; they are isolated
  from both working databases.
- No staging, commit, push, reset, stash, clean, credential change or key change was performed.
  `git status` in both repositories shows only working-tree changes and untracked new files.

## 6. Limitations and remaining open items

| Item | Status |
|---|---|
| `OPEN-004` production-grade handoff contract | `PARTIALLY_RESOLVED`; the local contract is implemented and tested, not an institutional production API. |
| `S03-OPEN-05` account-level invalidation | `UNRESOLVED`; role assignment, soft-delete and session validity are checked, but a global account-status source is not invented. |
| `S03-OPEN-06` | `UNRESOLVED` as recorded in the contract. |
| `OPEN-026`, `OPEN-027`, `OPEN-032` | `PARTIALLY_RESOLVED`; local logout/revocation behavior is verified, production retry/reconciliation semantics remain open. |
| Individual RBAC defaults | `PROPOSED_DEFAULT` unless separately approved; `DEC-073` authorizes only the documented fail-closed baseline. |
| Resource/data-scope checks | Each concrete operation must still enforce its own scope; `launch.access` alone is not authorization for workspace data. |
| Homepage three-button UI | Not part of this task; verification used the FRRS launcher and `/auth/frrs/redirect`. |
| AI and full Dashboard | Remains `DEFERRED_CAPSTONE`. |

This report proves local behavior only against the inspected local source and disposable schemas.
It does not establish production identity, IDP, retention or institutional approval.
