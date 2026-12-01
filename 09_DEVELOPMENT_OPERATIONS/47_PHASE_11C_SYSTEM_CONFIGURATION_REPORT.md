---
title: "Phase 11C — System Configuration"
status: "TESTED_PASS"
phase: "FoR Stage 11C"
date: "2026-12-02"
related:
  - "09_DEVELOPMENT_OPERATIONS/46_PHASE_11B_MAINTENANCE_REPORT.md"
  - "02_GOVERNANCE_AND_DECISIONS/02_APPROVED_DECISION_BASELINE.md"
---

# Phase 11C — System Configuration

## Goal

Give the System Configuration module (FoR Module 1) a safe surface: a read-only
status panel and a very small, allow-listed set of editable text values. Secrets
are never read into the page.

## Delivered

### Read-only status

| Row | Example |
|---|---|
| Environment | `local` / `testing` / `production` |
| Timezone | `Asia/Manila` |
| Debug mode | `On` / `Off` |
| PHP, Laravel | runtime versions |
| Database | database name and connection name (no credentials) |
| Storage | `Writable` or `Check permissions` for the private workspace root |
| Mail transport | `log` locally |
| FRRS integration | `Enabled` / `Disabled` and the base URL |
| FRRS client secret | **`Configured` / `Missing` only** |
| SyllabiHub issuer, App URL | configuration values |

### Editable (allow-listed)

| Key | Where it appears |
|---|---|
| `general.public_intro` | Under “Published syllabi.” on `/public` |
| `general.workspace_intro` | The faculty description on `/workspace` |
| `general.support_contact` | The public footer (“Need help? …”) |

Stored in `system_settings` with `updated_by_subject` / `updated_by_role`.
Every save records `SYSTEM_CONFIG_UPDATED`.

## Access

- `system_config.view` and `system_config.manage` are **Super Admin only**.
- Admin, Director and Faculty get **403** on both routes.

## Evidence

| Check | Result |
|---|---|
| System config tests | `php artisan test --filter=SystemConfigTest` **2 passed, 10 assertions** |
| Full suite | **158 passed, 898 assertions** |
| Module page | `ModulesTest` renders `/modules/system_configuration` |
| Code style / build | Pint passed, `npm run build` built |

## Tests added

1. A Super Admin sees the status panel, no secret value is rendered, saving stores
   the three values, the audit event is written, and the public intro changes on
   `/public`.
2. An Admin is refused on both routes.

## Known limitations

- The editable set is intentionally tiny; adding a key needs a decision, not a new
  form field.
- Status is configuration only; there is no live health probe of FRRS.
- No cache or queue status row yet.
