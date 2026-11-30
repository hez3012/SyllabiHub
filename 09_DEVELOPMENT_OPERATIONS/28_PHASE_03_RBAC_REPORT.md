---
title: "Phase 03 RBAC Report"
status: "TESTED_PASS"
phase: "FoR M1"
date: "2026-12-01"
related:
  - "REBUILD_PLAN.md"
  - "03_REQUIREMENTS_AND_WORKFLOWS/07_RBAC_AND_PERMISSION_MATRIX.md"
  - "04_SYSTEM_ARCHITECTURE/07_AUTHORIZATION_AND_RBAC_ARCHITECTURE.md"
---

# Phase 03 — RBAC Report

## Goal

Implement the approved 64-key permission catalogue, evaluator, governance
surfaces and module gates.

## Catalogue

- **64 permission keys** across the **nine approved categories**.
- **Six scopes**: `self`, `own`, `assigned`, `delegated`, `oversight`, `global`.
- **256 seeded role defaults** (64 × 4 profiles).
- **Six protected keys**: `rbac.profiles.view`, `rbac.profiles.manage`,
  `rbac.overrides.delegate`, `rbac.delegations.view`, `maintenance.bypass`,
  `system_config.manage`.
- `workspace.archive.own` is enabled for Faculty (`DEC-108`).
- Admin override keys (`rbac.overrides.view`/`manage`) are enabled for Admin
  with a module-scope check (`DEC-137`).

## Evaluator

- Deny-over-allow; missing/ambiguous/expired/revoked/unknown grants deny.
- Protected keys ignore overrides, so governance cannot be disabled.
- Self-granted overrides are denied.
- Admin authority is limited to the modules it administers; an active
  delegation can expand the key set; revocation removes it.
- `governancePathIsIntact()` blocks a checklist save that would remove the
  Super Admin governance path.

## Governance surfaces

| Page | Access |
|---|---|
| `/rbac/checklists` | Super Admin only; protected keys locked |
| `/rbac/overrides` | Super Admin; Admin within its module scope |
| `/rbac/delegations` | Super Admin only |
| `/rbac/history` | Super Admin only; RBAC audit events |

Every change writes an `audit_events` row. Overrides are scoped to
issuer + subject + selected FRRS role. Delegations are bounded, expiring,
revocable and audited.

## Enforcement integration

- `LaunchAccessController` now evaluates the effective `launch.access`
  checklist instead of allowing all roles.
- `FrrsHandoffController` refuses a handoff when the profile's `launch.access`
  is disabled.
- `EnsureFrrsContextIsValid` rechecks `launch.access` on every protected
  request, in addition to FRRS introspection.
- `EnsurePermission` and `EnsureModuleAccess` provide route and module gates.

## Commands and results

| Check | Command | Result |
|---|---|---|
| Migrations | `php artisan migrate --force` | RBAC tables created |
| Seed | `php artisan db:seed --class=RbacPermissionSeeder --force` | 256 defaults |
| Test suite | `php artisan test` | **48 passed, 444 assertions** |
| Code style | `vendor\bin\pint --test` | passed |
| Frontend build | `npm run build` | passed |
| Homepage | `GET /` | 200 |
| RBAC without session | `GET /rbac/checklists` | 302 to homepage |
| Health | `GET /up` | 200 |

## Tests added

- `PermissionRegistryTest` (4): catalogue shape, 256 defaults, governance
  path, protected keys.
- `PermissionEvaluatorTest` (10): scoped defaults, Director review, Admin
  scope, deny-over-allow, Super Admin grant, self-grant denial, protected
  override ignored, ambiguity, broken governance path, delegation expansion
  and revocation.
- `RbacGovernanceTest` (9): checklist save, protected-key refusal, Faculty
  denial, Admin in-scope override, out-of-scope refusal, Super Admin target
  refusal, self-override refusal, delegation lifecycle, history visibility.

## Known limitations

- The RBAC pages are functional but visually basic; Phase 4 polishes the shell.
- Module pages themselves arrive in later phases; only the gates and registry
  exist now.
- The audit viewer is limited to RBAC events until Phase 11.
- Delegation `modules` is recorded for context; the explicit permission-key
  list is the enforced boundary.
- Real browser verification of the RBAC pages requires a live FRRS login.

## Next gate

Phase 4 — UI shell and public homepage. Requires the owner to review the
permission checklist and override demo.
