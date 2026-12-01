---
title: "Phase 10 Closure — Public Catalogue Administration (Withdraw)"
status: "TESTED_PASS"
phase: "FoR Phase 10 remaining"
date: "2026-12-02"
related:
  - "09_DEVELOPMENT_OPERATIONS/42_PHASE_10_OVERSIGHT_AND_CATALOGUE_REPORT.md"
  - "02_GOVERNANCE_AND_DECISIONS/02_APPROVED_DECISION_BASELINE.md"
---

# Public Catalogue Administration (Withdraw)

## Goal

Close the last publication gap: a Super Admin can withdraw a published syllabus
from the public catalogue and publish it again, without deleting anything.

## Delivered

| Change | Detail |
|---|---|
| `GET /public-catalogue` | Every version that reached the catalogue, with its state |
| `POST /public-catalogue/{id}/withdraw` | Sets `withdrawn_at`; the version and its files stay |
| `POST /public-catalogue/{id}/restore` | Clears `withdrawn_at`; the version is visible again |
| Visibility | The existing rule already hides `withdrawn_at` versions from `/public` and its file routes |
| Audit | `SYLLABUS_WITHDRAWN`, `SYLLABUS_REPUBLISHED` |
| Module | `public_catalogue` is `ACTIVE` and links to the page |

Access is `public_catalogue.withdraw` (Super Admin only). The module navigation
uses that key, so no other profile sees the link.

## Evidence

| Check | Result |
|---|---|
| Catalogue admin tests | `php artisan test --filter=PublicCatalogueAdminTest` **2 passed** |
| Full suite | **166 passed, 932 assertions** |
| Withdraw | hidden from `/public`; detail returns 404 |
| Republish | visible again; both audit events recorded |
| Admin | 403 on the page and both actions |

## Known limitations

- No confirmation modal component; the withdraw action uses the browser confirm
  prompt.
- Withdrawing does not change the official marker; the version stays official but
  hidden until republished.
- No reason field is captured for the withdrawal.
