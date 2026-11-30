---
title: "Phase 04 UI Shell Report"
status: "TESTED_PASS"
phase: "FoR M1/M2"
date: "2026-12-01"
related:
  - "REBUILD_PLAN.md"
  - "06_UI_UX_AND_BRAND/03_INFORMATION_ARCHITECTURE_AND_NAVIGATION.md"
  - "06_UI_UX_AND_BRAND/04_SCREEN_SPECIFICATIONS.md"
---

# Phase 04 — UI Shell Report

## Goal

Build the public homepage, the authenticated shell, role-aware navigation and the
honest module surfaces.

## Public homepage

Exactly three entries, using the approved labels:

1. `Login Locally via FRRS` — same-tab link to `/auth/frrs/redirect`.
2. `Login SyllabiHub via FRRS (IDP)` — visible but disabled and static during FoR.
3. `Public View Access` — link to the public catalogue shell.

The page uses the design system (Bootstrap 5.3 + tokens), a clear hierarchy, no
fake metrics and no dashboard elements.

## Authenticated shell

- Current role badge: `Role (via FRRS)`.
- `Switch role in FRRS` link (same tab, navigation only).
- `Go back to FRRS` navigation.
- Sidebar navigation for the modules the actor can access.
- Session page with the mapped role and FRRS context.
- Existing RBAC governance pages remain available.

## Module surfaces

- `/modules` lists the modules the actor can access.
- `/modules/{module}` shows the module description, status and permission keys.
- Planned modules are labelled with their phase and contain no fake controls.
- `Users and Permissions` is active and links to the RBAC pages when authorized.

## Public catalogue shell

- `/public` provides a search field and an honest "catalogue is being prepared"
  notice.
- No private data, drafts or fake results are shown.

## Commands and results

| Check | Command | Result |
|---|---|---|
| Test suite | `php artisan test` | **52 passed, 455 assertions** |
| Code style | `vendor\bin\pint --test` | passed |
| Frontend build | `npm run build` | passed |
| Homepage | `GET /` | 200; three labels present; IDP disabled |
| Public catalogue | `GET /public` | 200 |
| Modules without session | `GET /modules` | 302 to homepage |
| Health | `GET /up` | 200 |

## Tests added

- `PublicShellTest` (4): three entries, IDP disabled, public shell, modules require
  an authenticated context.

## Known limitations

- Only the Users and Permissions module has real functionality; the others are
  honest planned surfaces for their phases.
- Poppins and Manrope are still not self-hosted; the system font stack is the
  fallback.
- The public catalogue is a shell until Phase 10.
- Full browser visual QA at the agreed viewports remains to be recorded.

## Next gate

Phase 5 — Templates. Requires the owner to review the homepage and shell.
