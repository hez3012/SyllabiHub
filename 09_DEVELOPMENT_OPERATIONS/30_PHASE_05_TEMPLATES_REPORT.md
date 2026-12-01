---
title: "Phase 05 Templates Report"
status: "TESTED_PASS"
phase: "FoR M2"
date: "2026-12-01"
related:
  - "REBUILD_PLAN.md"
  - "02_GOVERNANCE_AND_DECISIONS/02_APPROVED_DECISION_BASELINE.md"
  - "04_SYSTEM_ARCHITECTURE/04_FRRS_INTEGRATION_BOUNDARY.md"
  - "05_TECHNICAL_DESIGN/07_DOCUMENT_PROCESSING_AND_VERSIONING.md"
  - "08_TESTING_AND_QUALITY/06_TEST_DATA_DEFECTS_AND_RELEASE_READINESS.md"
---

# Phase 05 — Templates Report

## Goal

Turn the FRRS HAP course template into a versioned SyllabiHub template package
with its own readiness lifecycle, without changing any FRRS upload behaviour or
status semantics.

## What FRRS already did (confirmed by re-reading the checkout)

| Layer | Behaviour |
|---|---|
| `courses` row | Holds the HAP master template: `syllabus_file_path`, `syllabus_file_name`, `syllabus_updated_at`, `syllabus_status` (default `template`) |
| `course_syllabi` rows | Per-faculty/per-section files; status is only `draft` or `finalized` |
| `finalized` | Triggers `CourseSyllabusService::syncCourse()` / `syncFacultySyllabus()` (FLSS sync) and appears in the table |
| `draft` | Stays in the archive/contemplation list |
| Uploads | `pdf`, `doc`, `docx` |

`finalized` versus `draft` is intentional (`DEC-139`). Nothing in this phase
changes it.

## Stage 5.1 — FRRS read-only retrieval (`DEC-141`)

Additive only, no schema change.

| File | Change |
|---|---|
| `routes/api.php` | `GET /api/syllabihub/course-templates` and `GET /api/syllabihub/course-templates/{course}/file`, both `throttle:60,1` |
| `app/Http/Controllers/Api/SyllabiHubCourseTemplateController.php` | **New.** Lists courses with a stored template plus their `section_courses` program mappings; streams the stored file |
| `app/Services/SyllabiHub/SyllabiHubHandoffService.php` | `clientIsAuthenticated()` visibility `private` → `public` (single word) |

Guards: 503 when `SYLLABIHUB_ENABLED=false`, 401 on bad HTTP Basic
(`hash_equals`), 404 for a missing course or file, `str_contains('..')` path
defence, `X-Content-Type-Options: nosniff`, `Cache-Control: no-store`. GET only,
no caller-supplied paths, no writes, no FRRS audit noise.

## Stage 5.2 — SyllabiHub template packages

| Piece | Detail |
|---|---|
| `template_packages` | Source identity, program, file name/extension, `checksum_sha256`, byte size, private `stored_path`, readiness status, blocked reason, official marker |
| `template_package_transitions` | Append-only lifecycle history with actor and note |
| `official_slot` | Nullable unique key on `(course_code, program_key, official_slot)` — MySQL allows many `NULL` rows but only one `official` |
| `TemplateRetrievalService` | Lists FRRS templates, downloads bytes, dedupes by checksum, writes private snapshots, records transitions + audit |
| `TemplateController` | Index, sync, readiness transition, set official, download snapshot |
| Views | `templates/index` and `templates/_table` using the existing design system |

### Readiness lifecycle

```
Retrieved → Under Preparation → Under Validation → Ready for Faculty Use → Retired
                                        ↑______________|
```

- `unsupported_format` is terminal except for `Retired`.
- Only a `.docx` snapshot with a resolved program can move forward.
- Publishing to **Ready for Faculty Use** requires `template.package.publish`
  (Super Admin by default); Admin can prepare and validate.
- Retiring an official template clears the official marker.

### Official and archived rules (BR-067)

- One official version per `(course_code, program)`.
- Marking a new version official archives the previous one in a single
  transaction, backed by the database unique key.
- Archived versions remain visible and selectable in later phases.
- A retired template can never be marked official.

### Program resolution

- One FRRS program → one package.
- Multiple programs → one package per program, sharing the same stored file by
  checksum.
- No program mapping → `program_key = unresolved`, blocked, cannot advance.

### Non-DOCX handling (`DEC-139`)

A `pdf`/`doc` source is stored, recorded as `unsupported_format`, labelled
**DOCX required** in the UI, and blocked from readiness. Nothing is deleted and
FRRS is untouched.

## Evidence

| Check | Command | Result |
|---|---|---|
| Migration (dev) | `php artisan migrate --force` | `create_template_tables` DONE |
| Phase 5 tests | `php artisan test --filter=TemplateRetrievalTest` | **15 passed, 66 assertions** |
| Full suite | `php artisan test` | **68 passed, 523 assertions** |
| Code style | `vendor\bin\pint --test` | passed |
| Frontend build | `npm run build` | passed |
| FRRS routes | `php artisan route:list --path=syllabihub` | 2 new GET routes registered |
| Live listing (Basic auth) | `GET /api/syllabihub/course-templates` | 200, 2 courses, both with program mappings |
| Live listing (no auth) | same without credentials | 401 |
| Live listing (bad auth) | same with wrong credentials | 401 |
| Live file (probe) | `GET .../course-templates/77/file` | 200, correct MIME, correct filename, `nosniff`, `no-store` |
| Live file (missing) | same for a course whose file is absent | 404 `template_file_missing` |
| Live sync against real FRRS | `TemplateRetrievalService::sync()` | 2 failures reported, **0 packages created** |

## Live data finding (`DEF-003`)

The copied `frrs_staging_copy` rows for `INTE 202` and `FIMA 011` reference
`storage/app/public/syllabi/...` files that do not exist in this FRRS checkout,
so the real FRRS correctly returns 404. SyllabiHub reports the failure and
creates nothing — no partial or fabricated packages.

**To demo the full flow:** upload a `.docx` template in FRRS for a course (or
copy the real files into `storage/app/public/syllabi/`), then use
**Retrieve from FRRS**.

## Tests added (`TemplateRetrievalTest`, 15)

Snapshot storage + transition + audit · PDF unsupported · unsupported cannot
advance · checksum dedupe · two programs → two packages sharing one file ·
unresolved program blocked · failed download reported · Admin prepares but
cannot publish · Super Admin publishes · new official archives previous ·
database refuses a second official · retiring clears official · Faculty denied ·
page renders · module shell links to the page.

## Known limitations

- Template mapping (placeholders/regions), PDF preview and DOCX generation are
  Phase 8. The package currently stores the source snapshot only.
- Official selection is allowed for any non-retired package; the readiness gate
  applies to workspace defaulting in Phase 6.
- The FRRS changes are implemented and verified live but **not committed** in the
  FRRS repository.
- FRRS has no disposable test database, so no FRRS automated suite was executed.

## Next gate

Phase 6 — Syllabus workspace. Requires owner review of the template page and the
official/archived behaviour.
