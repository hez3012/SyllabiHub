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

## Evidence

| Check | Result |
|---|---|
| RBAC tests | `php artisan test --filter=RbacGovernanceTest` **8 passed, 18 assertions** |
| Full suite | **157 passed, 894 assertions** |
| Routes | `php artisan route:list --path=rbac` shows checklists, users, history only |

## Tests added

1. Admin opens the user permission list.
2. Admin saves an account checklist and the override plus audit are written.
3. Admin cannot target the Super Admin profile.
4. Admin cannot change its own checklist.
5. Super Admin still edits the global checklists; protected keys remain locked.
6. Permission history stays visible to the Super Admin.

## Known limitations

- The user list shows accounts that have signed in at least once; there is no
  user directory import.
- The per-account override is scoped to `(issuer, subject, role)`, so the same
  person can have a different checklist for each role.
- Delegations are dormant rather than removed from the schema.
