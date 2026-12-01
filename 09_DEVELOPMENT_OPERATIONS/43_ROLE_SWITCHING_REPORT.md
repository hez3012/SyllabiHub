---
title: "Role Switching Inside SyllabiHub"
status: "TESTED_PASS"
phase: "FoR Stage 10.5"
date: "2026-12-01"
related:
  - "04_SYSTEM_ARCHITECTURE/05_AUTHENTICATION_HANDOFF_DESIGN.md"
  - "04_SYSTEM_ARCHITECTURE/06_SESSION_LOGOUT_AND_REVOCATION.md"
  - "02_GOVERNANCE_AND_DECISIONS/02_APPROVED_DECISION_BASELINE.md"
---

# Role Switching Inside SyllabiHub

## Goal

HAP and Director accounts also hold a faculty role. Switching between those roles
used to require logging out of FRRS and signing in again. The switch is now
available from the SyllabiHub top bar, and FRRS stays the only owner of roles
(`DEC-178`).

## Contract

```
SyllabiHub top bar  →  GET  /session/roles
                              └─ FRRS GET /api/syllabihub/roles?context_id=…
                                 → roles assigned to the account AND permitted for SyllabiHub

SyllabiHub modal    →  POST /session/switch-role   { role_id }
                              └─ FRRS POST /api/syllabihub/switch-role { context_id, role_id }
                                 1. client credentials required
                                 2. context must exist and be unrevoked
                                 3. role must be assigned and eligible
                                 4. active_role_id rewritten in the FRRS session payload
                                 5. the context row moves to the new role
                                 6. audit SYLLABIHUB_ROLE_SWITCHED
                                 → { role_id, role_key }
```

The context is **not revoked** on this path, unlike the browser `/switch-role`.
That is the point: the same authenticated context continues under the new role,
so the user is not thrown back to the FRRS login.

## Delivered — FRRS

| Change | Detail |
|---|---|
| `GET /api/syllabihub/roles` | Basic auth, `throttle:60,1`. Returns only roles that pass `roleDenialReason()` and the live SyllabiHub `launch.access` check, with the active one flagged |
| `POST /api/syllabihub/switch-role` | Basic auth, `throttle:30,1`. Validates the context, the session row and the role, then rewrites the session payload |
| Session write | `writeSessionRole()` decodes the stored payload, sets `active_role_id`, re-encodes and updates `sessions`, so introspect immediately agrees |
| Refusals | `401 invalid_client`, `403 context_unavailable / context_revoked / account_unavailable / access_denied`, `500 session_write_failed` |

## Delivered — SyllabiHub

| Change | Detail |
|---|---|
| `FrrsClient::roles()` / `switchRole()` | Server-to-server calls |
| `GET /session/roles` | Proxies the FRRS list for the modal; a failure returns `502` with a readable message |
| `POST /session/switch-role` | Calls FRRS, rejects a role without a SyllabiHub profile, updates `auth_contexts.role_key`, audits `FRRS_ROLE_SWITCHED`, then lands on the module shell |
| Top bar | **Switch role** next to the role chip; the modal marks the current role and disables it |
| Permissions | Nothing is granted here: FRRS only lists roles, and the profile mapping plus the RBAC checklist still decide what the role can do |

## Fixes after owner review (`2026-12-01`)

| Issue | Fix |
|---|---|
| The dialog stayed on **Loading your roles…** | The dialog fetched the roles on click; SyllabiHub called FRRS, and FRRS called **back** into SyllabiHub `/api/syllabihub/launch-access` for every role. With one local worker the two requests waited on each other. FRRS no longer calls back: SyllabiHub evaluates `launch.access` itself with its own permission evaluator. |
| Roles were fetched on every open | The list is resolved **once** while rendering a page, cached in the session for five minutes, and rendered into the dialog. Opening it is instant and performs no request. |
| The control appeared on every faculty session | Initially gated by the current profile. **Corrected in `DEC-183`:** the gate is the **account**. A Director/Admin account keeps the control in Faculty mode; a faculty-only account never sees it, and both endpoints refuse it. |

## Evidence

| Check | Result |
|---|---|
| Live FRRS diagnostic (user 10, faculty + director) | roles list returned `director` and `faculty` with `faculty` active, **0.49 s** |
| Switch to director | `sessions.payload.active_role_id = 3`, context `role_id = 3` |
| Introspection after switch | `{active: true, role: "director"}` |
| Foreign role (`admin`, not assigned) | `403 access_denied` |
| SyllabiHub suite | **175 passed, 958 assertions** |
| Role switch tests | `php artisan test --filter=RoleSwitchTest` **8 passed, 23 assertions** |
| Code style / build | Pint passed, `npm run build` built |

## Tests written

SyllabiHub (`RoleSwitchTest`): the list is proxied from FRRS; a switch updates the
local profile and audits; a refused switch keeps the profile; a role without a
profile is refused; the top bar renders the control.

FRRS (`SyllabiHubHandoffTest`): the list returns only permitted roles; a switch
writes the session and context and introspection then reports the new role; a role
the user does not hold is refused; the endpoints require client credentials.

> FRRS test execution is still blocked locally: PHP has no `pdo_sqlite` and no
> disposable test database exists, so `RefreshDatabase` cannot be run safely.
> The FRRS behaviour above was verified with a live diagnostic against the
> development database, using a temporary session and context that were removed
> afterwards.

## Known limitations

- The switch control appears for every signed-in profile, because the available
  roles are only known after asking FRRS. A single-role account sees a short
  explanation instead of a list.
- The editor's full-screen shell does not show the control; switching is done from
  the module shell.
- If FRRS is unreachable, the list is empty and the current role is kept.
