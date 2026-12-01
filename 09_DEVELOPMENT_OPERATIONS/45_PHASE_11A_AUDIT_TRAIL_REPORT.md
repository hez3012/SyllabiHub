---
title: "Phase 11A — Audit Trail Viewer"
status: "TESTED_PASS"
phase: "FoR Stage 11A"
date: "2026-12-01"
related:
  - "07_SECURITY_AND_PRIVACY/01_SECURITY_BASELINE_AND_THREAT_MODEL.md"
  - "02_GOVERNANCE_AND_DECISIONS/02_APPROVED_DECISION_BASELINE.md"
---

# Phase 11A — Audit Trail Viewer

## Goal

Give the Audit Trail module (FoR Module 1) a read-only surface over the
`audit_events` table that already records every significant SyllabiHub action.

## Access model

| Scope | Permission | Sees |
|---|---|---|
| Full | `audit.view` (Super Admin) | Every event, including metadata |
| Operational | `audit.operational.view` (Admin) | The operational stream, metadata included |
| Summary | `audit.summary.view` (Director) | Event totals for the last 30 days, **no rows and no metadata** |
| Own | `audit.view.own` (Faculty) | Only events where the actor is that faculty member |

A profile with none of the four keys is refused. There is no write route: the
trail is append-only and read-only from the UI.

## Delivered

| Change | Detail |
|---|---|
| `GET /audit` | One view that switches behaviour by scope |
| Filters | Event key (from a distinct list), result (`success`/`failure`), free-text search over event, action, resource and actor, and a from/to date range |
| Paging | 50 rows per page with previous/next and the current page indicator |
| Detail | A read-only modal showing the event key, action, result, reason code, correlation id, resource and pretty-printed metadata |
| Summary | Directors get grouped totals (`event_key`, count, last seen) for the last 30 days |
| Module | `audit` is now `ACTIVE` and links straight to `/audit` |

## Evidence

| Check | Result |
|---|---|
| Audit tests | `php artisan test --filter=AuditTrailTest` **6 passed, 20 assertions** |
| Full suite | **147 passed, 861 assertions** |
| Module pages | `ModulesTest` still renders every module page, including the new route |
| Code style / build | Pint passed, `npm run build` built |

## Tests added

1. A Super Admin sees every event and the detail affordance.
2. An Admin sees the operational stream.
3. A Director sees totals only, with no row detail.
4. Faculty see only their own events, never another actor's.
5. Filtering by event key narrows the list.
6. Filtering by `failure` shows failed decisions.

## Known limitations

- No export yet. `audit.export` (Super Admin) and `audit.summary.export`
  (Director) exist in the permission registry; the buttons are not built.
- No retention or purge policy; the table grows. Retention is still unresolved in
  the requirements.
- The summary window is fixed at 30 days.
