---
title: "RBAC Simplified — Role Checklist and User Checklist"
status: "TESTED_PASS"
phase: "FoR Module 1 revision"
date: "2026-12-02"
related:
  - "02_GOVERNANCE_AND_DECISIONS/02_APPROVED_DECISION_BASELINE.md"
  - "04_SYSTEM_ARCHITECTURE/07_AUTHORIZATION_AND_RBAC_ARCHITECTURE.md"
---

# RBAC Simplified — Role Checklist and User Checklist

## Goal

Two checklists, one concept, split by owner (`DEC-187`):

- **Super Admin** — the global **role** checklist: what each profile may do by
  default.
- **Admin** — the **user** checklist: the same checklist, but for one account.

The delegation flow and the separate “Account overrides” screen are gone.

## Delivered

| Change | Detail |
|---|---|
| `GET /rbac/users` | The accounts that have signed in, with their roles and last activity |
| `GET /rbac/users/{identity}` | The account's checklist, grouped by category, pre-filled with the role default and marked where the account differs |
| `POST /rbac/users/{identity}` | Saves the checklist. A value equal to the role default removes the override; a different value creates or updates it |
| Removed | `/rbac/overrides` and `/rbac/delegations` routes, their screens, and the delegation gate |
| Module page | **Role checklists** (Super Admin) and **User permissions** (Admin/Super Admin) |

## Rules kept

- You cannot change your own checklist.
- An Admin cannot manage the **Super Admin** profile.
- An Admin cannot change the `rbac.*` governance keys, so permission management
  cannot be widened by the same account.
- Protected keys stay locked in both checklists.
- Every save is audited as `RBAC_USER_CHECKLIST_UPDATED` with the account, role and
  number of changes.

## Storage

`permission_overrides` remains the store for per-account differences, now written
only when the account differs from its role default. Rows that return to the
default are revoked, not deleted, so the history stays.

`rbac_delegations` is left dormant (no route, no screen) so no destructive
migration is needed.

## Locked profiles (`DEC-188`)

- The **role** checklist can change **Faculty** and **Director** only. Admin and
  Super Admin show a locked notice, the selects are disabled, and the save route
  refuses those profiles.
- The **user** checklist also covers Faculty and Director accounts only. Accounts
  whose only roles are Admin/Super Admin appear as “Locked · role checklist only”
  and the route refuses them.

## Functional simulation (`DEC-189`)

A dedicated `RbacSimulationTest` drives the real endpoints and asserts that the
permission change actually changes access:

| Scenario | Result |
|---|---|
| Per-account deny of `workspace.view` | that faculty gets **403**, another faculty stays **200** |
| Faculty role default changed to deny | **every** faculty gets **403** |
| Per-account allow on top of a role deny | that account gets **200**, the other stays **403** |
| Returning a value to the default | the override is revoked and access returns to the default |
| Director review gate | Director **200**, Faculty **403** on `/oversight` |
| Admin/Super Admin locks | role and user routes refuse them; Faculty/Director still save |

The simulation exposed a **real defect**: the permission cache was an
instance-level array, so the same process could keep serving the old answer after a
change. It is now stored on the current request attributes
(`DEC-189`), resolved per call.

## Evidence

| Check | Result |
|---|---|
| RBAC tests | `php artisan test --filter=RbacGovernanceTest` **9 passed, 20 assertions** |
| Simulation | `php artisan test --filter=RbacSimulationTest` **6 passed, 23 assertions** |
| Full suite | **164 passed, 919 assertions** |
| Routes | `php artisan route:list --path=rbac` shows checklists, users, history only |

## Tests added

1. Admin opens the user permission list.
2. Admin saves an account checklist and the override plus audit are written.
3. Admin cannot target the Super Admin profile.
4. Admin cannot target an Admin profile.
5. Admin cannot change its own checklist.
6. Super Admin still edits the global checklists; protected keys remain locked.
7. Admin and Super Admin role checklists are refused by the save route.
8. Permission history stays visible to the Super Admin.

The functional simulation is described above and lives in `RbacSimulationTest`.

## Known limitations

- The user list shows accounts that have signed in at least once; there is no
  user directory import.
- The per-account override is scoped to `(issuer, subject, role)`, so the same
  person can have a different checklist for each role.
- Delegations are dormant rather than removed from the schema.
