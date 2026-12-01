---
title: "Phase 10 Revision — FRRS-Only Templates, Auto-Publish, Editable Approved"
status: "TESTED_PASS"
phase: "FoR Stage 10 revision"
date: "2026-12-01"
related:
  - "09_DEVELOPMENT_OPERATIONS/42_PHASE_10_OVERSIGHT_AND_CATALOGUE_REPORT.md"
  - "02_GOVERNANCE_AND_DECISIONS/02_APPROVED_DECISION_BASELINE.md"
---

# Phase 10 Revision

## What changed and why

The owner simplified the model: FRRS is the only template catalogue, approval is
publishing, and faculty keep improving their own syllabus after approval.

| Area | Before | After |
|---|---|---|
| Templates | SyllabiHub had its own “Templates and Documents” module with retrieve, readiness and an “official” marker | **Removed.** Faculty start from the **finalized FRRS syllabus**; a draft is invisible |
| Faculty start | Download a `template_packages` snapshot | The finalized FRRS file is downloaded and copied on start |
| Director approval | Optional “publish” checkbox, later a publish toggle | **Always publishes** (`DEC-182`) |
| Approved syllabus | Read-only | **Editable**, saves revisions, can be sent to the Director again |
| Public copy | Served `submitted_*`, which a resubmission overwrote | **Frozen** `published_*` copy made at approval |
| Public history | A count of older versions | Collapsible **“See archived versions”**, readable and downloadable |

## Delivered

### Templates and Documents removed (`DEC-181`)

- `/templates` routes, `TemplateController`, its views and its tests are gone.
- The `template_document` entry is gone from the module registry and the module page.
- `template_packages` and its transitions remain as internal records; nothing in the
  UI manages them.
- The faculty list is built from the FRRS catalogue: entries with
  `file_available` and `status = finalized`, expanded per offering, so one row
  appears per course and program. Course-level files win; the FRRS listing already
  falls back to the latest finalized file per program.

### Starting a workspace

`POST /workspace/from-template` now accepts the FRRS identity
(`course_id`, `course_code`, `program_id`, `program_key`, `section_id`,
`syllabus_id`), downloads the file, converts it, and creates an independent copy.
The duplicate rule is now per course and program rather than per template package.

### Director

Approve always publishes. `published_pdf_path` / `published_docx_path` are copied
into `syllabus-published/{id}/` at approval, and the public catalogue serves only
those copies. The previous official is archived, keeps `published_at` and its files,
and stays in the history.

### Faculty

An approved workspace is no longer read-only: it can be edited, saved and
submitted again. While the new submission waits, the catalogue keeps serving the
frozen approved copy. The old “Approved and official — read-only” notice is gone;
only `submitted` and `archived` remain locked.

### Public catalogue

Each course and program is one row. When older versions exist, a blue
**“See archived versions”** link expands them, each with **Read** and **PDF**.
Archived versions stay reachable from their own detail page.

## Evidence

| Check | Result |
|---|---|
| Full suite | **139 passed, 825 assertions** |
| Workspace tests | `php artisan test --filter=WorkspaceTest` **46 passed, 176 assertions** |
| Public catalogue tests | `php artisan test --filter=PublicCatalogueTest` **7 passed** |
| Routes | `php artisan route:list --path=templates` → **no routes** |
| Code style / build | Pint passed, `npm run build` built |

## Tests updated

- Starting a workspace now fakes the FRRS download and posts the FRRS identity.
- A faculty copy and its finalized source share one row.
- Approval freezes the published copy; the published path does not change after an
  edit and resubmission.
- Archived public versions collapse behind “See archived versions”.
- The removed template surface test and the retrieval test were deleted with the
  module.

## Known limitations

- `template_packages` still holds historical rows with no UI; they are kept as
  records only and can be retired in a later cleanup.
- The faculty list depends on the live FRRS catalogue; when FRRS is unreachable the
  list is empty and the page says so.
- Starting a copy validates the FRRS identity but not a per-faculty assignment; any
  permitted faculty profile may start from any finalized syllabus, as before.
