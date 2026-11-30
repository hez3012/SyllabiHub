---
title: "Sequence 03 — RBAC Catalogue, Module Enforcement and Faculty Launcher Repair Report"
status: "TESTED_PASS (local)"
phase: "FoR M1 (RBAC governance sub-scope)"
reviewed: "2026-12-01"
revision: 10
sources:
  - "Owner consolidated second execution task, 2026-12-01"
  - "Owner decisions DEC-069, DEC-072-DEC-077 (2026-11-30 to 2026-12-01)"
  - "Local FRRS checkout branch `syllabihub-integration`; local SyllabiHub branch `main`"
related:
  - "12_SEQUENCE_03_STAGE_2_HANDOFF_CONTRACT.md"
  - "22_SEQUENCE_03_RBAC_AND_LAUNCH_ACCESS_REPORT.md"
  - "23_SEQUENCE_03_RBAC_MODULE_ENFORCEMENT_BROWSER_RESULTS.json"
  - "../02_GOVERNANCE_AND_DECISIONS/02_APPROVED_DECISION_BASELINE.md"
  - "../03_REQUIREMENTS_AND_WORKFLOWS/07_RBAC_AND_PERMISSION_MATRIX.md"
  - "../04_SYSTEM_ARCHITECTURE/07_AUTHORIZATION_AND_RBAC_ARCHITECTURE.md"
  - "../08_TESTING_AND_QUALITY/03_AUTHENTICATION_AND_FRRS_INTEGRATION_TESTS.md"
  - "../10_ROADMAP_AND_HANDOVER/05_RELEASE_AND_MILESTONE_LOG.md"
---

# RBAC catalogue, module enforcement and Faculty launcher repair

## 1. Result

| Evidence | Result |
|---|---|
| SyllabiHub full suite | **77 passed, 927 assertions, 0 failed** |
| FRRS full suite (disposable MySQL) | **38 passed, 320 assertions, 14 pre-existing deprecations** |
| Real Chrome browser verification | **43/43 checks passed, 0 failed** |
| Live launcher probe (real local DB) | Faculty, Director, Admin/Super Admin all `launcher_visible = true` |

The previous execution's documentation and handoff work was retained. This execution added the
action-level permission catalogue, the nine-module enforcement surface, the permission-management UI
and the repair of the missing Faculty launcher.

## 2. Previous work reused

Retained without rework: the Sequence 03 handoff contract (approved revision 8 security content), the
FRRS issuer/token/introspection/revocation implementation, SyllabiHub identity/context/session code,
the original 37-key RBAC evaluator, the existing governance migration and models, and the prior 60-test
SyllabiHub / 38-test FRRS suites. All 60 pre-existing SyllabiHub tests still pass unchanged after the
catalogue expansion.

## 3. Faculty launcher regression

### 3.1 Root cause

The FRRS sidebar item is rendered only when all of the following are true:

1. `services.syllabihub.enabled` is true in the FRRS serving process;
2. `Auth::check()` and an explicit `active_role_id` resolve to an assigned role;
3. the role is eligible (Faculty also needs the single-active-term rule);
4. the live SyllabiHub `GET /api/syllabihub/launch-access` answers `active: true, allow: true`.

In the user's running environment, (1) and (4) were false:

- FRRS `.env` had `SYLLABIHUB_ENABLED=false`;
- SyllabiHub `.env` had `FRRS_INTEGRATION_ENABLED=false`, so the endpoint returned `404 active:false`;
- `syllabihub_local` had never received the RBAC/handoff migrations, so `role_permission_defaults`
  did not exist and the evaluator could not answer even with the flags enabled.

This was an environment/configuration fault, not an intended RBAC effect, and it hid the launcher for
**all four** roles. The previous 18/18 browser run had used process-scoped env overrides and disposable
databases, so it never exercised the user's default runtime.

### 3.2 Corrective change

| Change | Detail |
|---|---|
| FRRS local `.env` | `SYLLABIHUB_ENABLED=true` (local only; `.env.example` remains `false`). |
| SyllabiHub local `.env` | `FRRS_INTEGRATION_ENABLED=true` (local only; `.env.example` remains `false`). |
| Secret check | Client id, client secret and revocation secret already matched (SHA-256 prefixes compared, values never printed). |
| Schema | Three additive migrations applied to `syllabihub_local`: `create_frrs_auth_tables`, `create_rbac_governance_tables`, `align_rbac_permission_catalogue`. |
| Servers | Both development servers restarted so the serving processes picked up the flags. |

No authorization check was weakened, no credential or password was changed, and no test/fixture row
was written to a protected database. The launcher gate still fails closed.

### 3.3 Verification

A read-only CLI probe boots the live FRRS application, logs in a real subject in-process (no password
change, no HTTP login), sets `active_role_id`, and calls `SyllabiHubHandoffService::canLaunchFromSidebar()`:

| Real subject | Selected FRRS role | Result |
|---|---|---|
| 1 | `faculty` | `launcher_visible = true` |
| 10 | `director` | `launcher_visible = true` |
| 86 | `admin` | `launcher_visible = true` |
| 86 | `superadmin` | `launcher_visible = true` |
| 86 | `faculty` (not assigned) | `launcher_visible = false` (correct: selected role not assigned) |

The same HAP identity receives Admin and Super Admin as separate contexts; its permissions are never
combined.

## 4. Permission catalogue

- **62 granular action keys** across the nine approved categories, in the approved order.
- **Six resource scopes**: `self`, `own`, `assigned`, `delegated`, `oversight`, `global`.
- **248 seeded role-default rows** (62 × 4 profiles).
- Every key carries: stable key, category, human label, description, scope, per-profile default,
  overrideable flag, protected flag and status.
- **Protected keys** (never editable or overrideable): `rbac.profiles.view`, `rbac.profiles.manage`,
  `rbac.overrides.delegate`, `rbac.delegations.view`, `maintenance.bypass`, `system_config.manage`.

Category counts: Workspace 11, Template/Document 18, Submission Handoff 6, Academic Oversight 4,
User/Permission 8, Maintenance 3, Audit 6, System Configuration 2, Public Catalogue 4.

## 5. Final role defaults

| Profile | Allowed by default | Character |
|---|---:|---|
| Faculty | 26 | Own workspace/documents/revisions/output, own handoff, own progress, own audit history, maintenance notices, public catalogue. Archive is deny because the matrix does not grant `A`. |
| Director | 12 | Read-only oversight: workspace oversight, template view, handoff oversight, oversight reports + export, summary audit + export, maintenance view, public catalogue. |
| Admin | 17 | Operational: workspace metadata/oversight, template source/mapping/readiness management, handoff oversight + scoped retry, operational oversight/audit, maintenance view, catalogue monitoring. No global permission authority without a delegation. |
| Super Admin | 32 | Governance: checklists, overrides, delegations, permission history, configuration, maintenance management/bypass, audit view/export, broader template packages, catalogue presentation. |

`launch.access` is allow for all four profiles (`DEC-069`).

## 6. Permission management UI

- **Super Admin** can open `/rbac/checklists` (nine categories, per-action rows, scope, description,
  protected badge, confirmation), check/uncheck non-protected defaults, save, and review recent
  changes and `/rbac/history`. Protected rows cannot be unchecked, and a crafted POST cannot change
  them. `/rbac/overrides` allows account grants/denials with mandatory reason and expiry, plus an
  effective-permission inspector. `/rbac/delegations` allows creating a bounded delegation (delegatee,
  target subjects, target profiles, permission keys, reason, ≤1 year expiry) and revoking it.
- **Delegated Admin** sees only the scope banner (targets, profiles, key count, expiry), can create an
  override only for a delegated target/profile/key, can inspect effective permissions inside the
  scope, and cannot open checklists, delegations or another subject's overrides.
- **Faculty/Director** get no permission-management controls; `/rbac/overrides`, `/rbac/delegations`
  and `/rbac/checklists` return `403` with an audit event.

## 7. Module enforcement and honest implementation status

| # | Module | Status | Enforced now |
|---:|---|---|---|
| 1 | Syllabus Workspace Management | PARTIAL | Module gate + `workspace.*` keys with ownership helpers; draft CRUD/autosave still later work. |
| 2 | Template and Document Management | PLANNED | Full permission surface (`templates.*`, `template.package.*`, `documents.*`); no domain feature yet. |
| 3 | Submission Handoff Monitoring | PLANNED | Permission surface (`handoff.*`); no SyllabiHub submission feature yet. |
| 4 | Academic Oversight and Review | PLANNED | Permission surface (`oversight.*`). |
| 5 | User and Permission Management | IMPLEMENTED | Checklists, overrides, delegations, permission history, scoped effective inspection. |
| 6 | Maintenance Management | PARTIAL | Module gate, maintenance state fact, protected bypass; no maintenance controls yet. |
| 7 | Audit Trail Access | IMPLEMENTED | Permission-scoped rows, own/summary/operational/broader scopes, scope-respecting CSV export. |
| 8 | System Configuration | PARTIAL | Read-only safe configuration view; secrets never rendered. |
| 9 | Public Catalogue Administration | PLANNED | Permission surface only; `OPEN-012` eligibility policy remains unresolved. |

An unauthorized module returns `403` with an audit event; an unknown module returns `404`. Individual
actions inside a module are re-authorized by their own controller/middleware.

## 8. Changed files

### SyllabiHub (`main`, HEAD `ce0c5f4`, uncommitted)

New: `app/Support/Modules/ModuleRegistry.php`, `app/Support/Http/ActorContext.php`,
`app/Http/Middleware/EnsureModuleAccess.php`, `app/Http/Controllers/ModuleController.php`,
`database/migrations/2026_12_01_000000_align_rbac_permission_catalogue.php`,
`resources/views/layouts/app.blade.php`, `resources/views/modules/index.blade.php`,
`resources/views/modules/show.blade.php`, `resources/views/rbac/history.blade.php`,
`public/css/syllabihub.css`, `tests/Feature/PermissionCatalogueTest.php`,
`tests/Feature/ModuleEnforcementTest.php`, `tests/Feature/Concerns/BuildsRbacActors.php`.

Modified: `app/Support/Rbac/PermissionRegistry.php`, `app/Support/Rbac/PermissionEvaluator.php`,
`app/Http/Middleware/EnsureFrrsContextIsValid.php`, `app/Http/Middleware/EnsurePermission.php`,
`app/Http/Controllers/WorkspaceController.php`, `app/Http/Controllers/RbacController.php`,
`app/Http/Controllers/AuditController.php`, `app/Providers/AppServiceProvider.php`,
`routes/web.php`, `bootstrap/app.php`, the five RBAC/audit/workspace Blade views, and the local
(git-ignored) `.env`.

### FRRS (`syllabihub-integration`, HEAD `8fe46d7`, uncommitted)

No application code changed in this execution. Only the local (git-ignored) `.env` was switched to
`SYLLABIHUB_ENABLED=true` for local use.

## 9. Database

| Database | Action | Result |
|---|---|---|
| `syllabihub_local` (protected) | Three additive migrations | users 0 → 0; sessions 8 → 8; migrations 3 → 6; 248 role-default rows; 0 overrides/delegations/audit/contexts. |
| `frrs_staging_copy` (protected) | None | 85 users, 0 codes, 0 contexts, 0 outbox; sessions 8 (runtime). |
| `frrs_local` (protected) | None | 3 users, 7 sessions. |
| `frrs_rbac_browser` (disposable, 3307) | Recreated, migrated, synthetic users | 2 synthetic users for browser roles. |
| `syllabihub_rbac_browser` (disposable, 3307) | Recreated, migrated | 248 defaults; browser state cleaned at end. |
| `syllabihub_test` (3306) | Automated suite only | RefreshDatabase per run. |
| `frrs_rbac_tests` (3307) | Automated suite only | RefreshDatabase per run. |

No hard deletion feature and no retention period was introduced.

## 10. Automated tests

```text
# SyllabiHub
php artisan test --compact
=> 77 passed, 927 assertions

# FRRS (disposable MySQL)
$env:DB_CONNECTION=mysql; DB_HOST=127.0.0.1; DB_PORT=3307; DB_DATABASE=frrs_rbac_tests
php artisan test --compact
=> 38 passed, 320 assertions, 14 pre-existing deprecations
```

New coverage: catalogue invariants, matrix defaults, protected governance, crafted checklist post,
ownership and assignment scopes, delegation expiry/revocation, effective-set freshness, module
allow/deny matrix, direct-URL denial, audit row/export scoping, next-request enforcement.

## 11. Browser verification

Installed Chrome via DevTools Protocol against `http://localhost:8000` and `http://localhost:8001`,
using disposable schemas on `127.0.0.1:3307` — **43/43 checks**:

- Four role handoffs with correct profile and permission counts; launcher visible in each.
- Faculty module results: workspace/templates/handoffs/oversight/maintenance/audit/catalogue `200`,
  users `200` (own profile only), configuration `403`, overrides/delegations `403`, unknown `404`.
- Super Admin checklist renders; Director `workspace.oversight.view` unchecked → persisted `deny` →
  Director module `403` on the next handoff → restored → `200`.
- Admin without delegation: overrides/users/delegations/checklists all `403`.
- Super Admin creates a bounded delegation; Admin sees the scope and creates an in-scope override;
  Super Admin revokes it; Admin is immediately `403`.
- Role switch from Admin to Super Admin revokes the old context, then a fresh handoff yields the
  Super Admin profile with checklist access.

Evidence: `23_SEQUENCE_03_RBAC_MODULE_ENFORCEMENT_BROWSER_RESULTS.json` (no credentials, cookies,
tokens, codes or session ids stored).

## 12. Protected data

- `frrs_staging_copy` and `frrs_local` received no domain writes; counts match the previous report.
- `syllabihub_local` received only additive schema/seed migrations; its 0 user rows and 8 runtime
  session rows were preserved.
- Browser and integration scenarios ran only on the disposable `*_rbac_browser` schemas.
- No credential, password hash, cookie, CSRF token, authorization code, raw session id or unredacted
  `state` was written to evidence.

## 13. Documentation changed

| Document | Revision | Purpose |
|---|---|---|
| `02_GOVERNANCE_AND_DECISIONS/02_APPROVED_DECISION_BASELINE.md` | DEC-076–DEC-078 added | Records the action-level catalogue, module enforcement and local launcher repair. |
| `02_GOVERNANCE_AND_DECISIONS/03_DECISION_LOG.md` | LOG-013 | Implementation log and executed evidence. |
| `02_GOVERNANCE_AND_DECISIONS/04_OPEN_QUESTIONS_RISKS_AND_UNVERIFIED_ITEMS.md` | revision 10 | `OPEN-030/031/033`, `S03-OPEN-01` evidence; `RISK-013/014`; open items preserved. |
| `02_GOVERNANCE_AND_DECISIONS/07_AUTHENTICATION_AND_RBAC_DECISIONS_2026-11-30.md` | section 14 | RBAC/launcher evidence in narrative form. |
| `03_REQUIREMENTS_AND_WORKFLOWS/05_REQUIREMENTS_TRACEABILITY_MATRIX.md` | 2026-12-01 | FR-029/030/036/044/046/048/049/050 and nine-module traceability. |
| `03_REQUIREMENTS_AND_WORKFLOWS/07_RBAC_AND_PERMISSION_MATRIX.md` | revision 10, section 11 | Catalogue, scope model, evaluation algorithm, full 62-row table, enforcement points. |
| `04_SYSTEM_ARCHITECTURE/07_AUTHORIZATION_AND_RBAC_ARCHITECTURE.md` | revision 10, section 12 | Components, freshness, governance protection, launcher root cause/repair. |
| `08_TESTING_AND_QUALITY/03_AUTHENTICATION_AND_FRRS_INTEGRATION_TESTS.md` | 2026-12-01 | Executed commands, groups, browser matrix, disposable counts. |
| `09_DEVELOPMENT_OPERATIONS/12_SEQUENCE_03_STAGE_2_HANDOFF_CONTRACT.md` | revision 10 note | Records the launch-gate runtime dependency without changing approved security. |
| `10_ROADMAP_AND_HANDOVER/05_RELEASE_AND_MILESTONE_LOG.md` | 2026-12-01 update | MILESTONE-003 unchanged, MILESTONE-004 moved to `IN_PROGRESS`; no milestone marked complete. |
| `09_DEVELOPMENT_OPERATIONS/23_..._REPORT.md` + `..._BROWSER_RESULTS.json` | new | This report and evidence. |

## 14. Documentation-to-code consistency

| Requirement | Documentation | Implementation | Test evidence | Remaining issue |
|---|---|---|---|---|
| Nine categories, in order | Yes | Yes | Catalogue test | — |
| Granular action keys (62) | Yes | Yes | Catalogue test | — |
| Resource scopes | Yes | Yes (helpers + per-record checks where records exist) | Scope tests | Later modules must call helpers for their records |
| Deny overrides allow | Yes | Yes | Existing + catalogue tests | — |
| Unchecked default is not a permanent ban | Yes | Yes (override allow works on deny default) | Existing RBAC test | — |
| Super Admin-only checklists | Yes | Yes | Crafted-post test, browser | — |
| Bounded, expiring, revocable delegation | Yes | Yes | Unit + browser | Production review policy open |
| No self-escalation / redelegation | Yes | Yes | RBAC tests | — |
| Protected governance path | Yes | Yes | Crafted-post test | Recovery only via FRRS Super Admin |
| Module list/detail access | Yes | Yes | Module tests | Modules 2/3/4/6/9 lack domain features |
| Direct URL cannot bypass | Yes | Yes | `403`/`404` tests + browser | — |
| Audit row/export scoping | Yes | Yes | Audit tests | Retention (`OPEN-013`) unresolved |
| D-25 four-role eligibility | Yes | Yes (FRRS) | FRRS suite 38/320, browser | — |
| `launch.access` all four | Yes | Yes | Live probe + browser | `RISK-013` runtime dependency |
| Faculty launcher repaired | Yes | Yes (local configuration) | Live probe + browser | Documented pre-demo checklist |
| Public catalogue eligibility | Documented as unresolved | No eligibility rule invented | — | `OPEN-012` |

## 15. Presentation readiness

Can honestly be demonstrated now:

- Same-tab Faculty/Director/Admin/Super Admin handoff with the correct profile each time.
- The same HAP identity switching FRRS roles and receiving separate profiles (never combined).
- Super Admin checklist editing with immediate backend enforcement on the next request.
- Delegated Admin scope, in-scope override creation and immediate revocation.
- Denial of unauthorized modules and direct URLs (`403`/`404`).
- Audit trail scoping and summary-only behaviour.

Not yet demonstrable as complete features: workspace draft editing, template packages, submission
handoff, oversight reporting, maintenance controls and public catalogue operations. Their permission
surfaces exist and are enforced; the domain features belong to later FoR/Capstone work. Production
identity/IDP, retention (`OPEN-013`) and public eligibility (`OPEN-012`) remain unresolved.

## 16. Working-tree status

No staging, commit, push, reset, stash, clean or file discard was performed. Both repositories remain
at their original HEADs (`ce0c5f4` SyllabiHub, `8fe46d7` FRRS). `bootstrap/cache` configuration files
were not added. The only non-Markdown runtime changes are the two git-ignored local `.env` flags.
