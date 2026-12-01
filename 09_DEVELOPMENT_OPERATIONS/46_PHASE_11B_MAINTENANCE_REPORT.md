---
title: "Phase 11B — Maintenance Switches"
status: "TESTED_PASS"
phase: "FoR Stage 11B"
date: "2026-12-01"
related:
  - "09_DEVELOPMENT_OPERATIONS/45_PHASE_11A_AUDIT_TRAIL_REPORT.md"
  - "02_GOVERNANCE_AND_DECISIONS/02_APPROVED_DECISION_BASELINE.md"
---

# Phase 11B — Maintenance Switches

## Goal

Give the Maintenance module (FoR Module 1) three independent, reversible switches
and a controlled bypass, without touching FRRS.

## Delivered

| Switch | Effect |
|---|---|
| **Notice banner** | A message at the top of every authenticated page and the public catalogue |
| **Workspace read-only** | Blocks state-changing requests (save draft, save revision, submit, push, archive, delete, role switch, settings) while reads keep working |
| **Public catalogue pause** | `/public` and its file routes return a maintenance page with **503** |
| **Bypass** | `maintenance.bypass` (Super Admin) keeps working while read-only mode is on |

## Storage

`system_settings` — a tiny allow-listed key/value table (`key` primary, JSON
`value`, `updated_by_subject`, `updated_by_role`, timestamps). It is reused by the
next stage instead of inventing another store.

Keys:

```
maintenance.notice              { enabled, message }
maintenance.workspace_readonly  { enabled }
maintenance.public_paused       { enabled }
```

## Enforcement

`App\Http\Middleware\EnforceMaintenance` with two modes:

- `maintenance:writes` on the authenticated group: safe methods always pass; unsafe
  methods are refused when read-only is on, unless the actor holds
  `maintenance.bypass`. JSON callers get **423 Locked**; browser forms are sent back
  with an error flash.
- `maintenance:public` on the `/public` routes: renders `maintenance/paused` with
  **503** while paused.

Access: `maintenance.view` (all profiles) opens the page; `maintenance.manage`
(Super Admin) changes the switches; `maintenance.bypass` (Super Admin) is exempt.

## UI

- `/maintenance` shows the three current states as badges, a banner toggle with a
  200-character message, and one checkbox each for read-only and public pause.
- Non-managers see the state and a note that only a Super Admin can change it.
- The notice banner is a shared component included by both layouts.

## Evidence

| Check | Result |
|---|---|
| Maintenance tests | `php artisan test --filter=MaintenanceTest` **6 passed, 20 assertions** |
| Full suite | **153 passed, 881 assertions** |
| Migration | `2026_12_01_006000_create_system_settings_table` applied |
| Code style / build | Pint passed, `npm run build` built |

## Tests added

1. A Super Admin saves the switches and the change is audited.
2. An Admin can view but not change them (403).
3. The notice banner renders on authenticated pages.
4. A workspace write is refused with 423 in read-only mode and the draft is unchanged.
5. A bypass profile can still write while read-only is on.
6. The public catalogue returns 503 with the maintenance page when paused.

## UX adjustments (`2026-12-01`)

- The **notice** is shown as a **modal** on the public catalogue instead of an
  inline banner there. Authenticated pages keep the banner.
- Opening the **Umo editor** while read-only (status lock or maintenance) shows a
  modal explaining why, so the user is never surprised that saving is disabled.
- The public shell now has **“Go back to home page”**.
- Technical error text is no longer shown in toasts; the reason stays in the audit
  trail.

## Known limitations

- No scheduled window; the switches are manual and immediate.
- The bypass applies to the whole application, not per module.
- No countdown or automatic re-open.
- `system_settings` is intentionally tiny; Phase 11C will add allow-listed keys
  rather than a free-form editor.
