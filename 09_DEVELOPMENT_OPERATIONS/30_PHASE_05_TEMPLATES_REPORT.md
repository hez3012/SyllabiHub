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

*Superseded by Revision 2 below: the finalized per-program fallback now
retrieves the files the owner actually uploads.*

## Tests added (`TemplateRetrievalTest`, 15)

Snapshot storage + transition + audit · PDF unsupported · unsupported cannot
advance · checksum dedupe · two programs → two packages sharing one file ·
unresolved program blocked · failed download reported · Admin prepares but
cannot publish · Super Admin publishes · new official archives previous ·
database refuses a second official · retiring clears official · Faculty denied ·
page renders · module shell links to the page.

## Revision 2 — source fallback, toast and file cards (`2026-12-01`)

Owner review found that retrieval returned 404 for every course. Two causes were
confirmed against the live FRRS checkout:

1. The endpoint only read the course-level file; the owner's real uploads live in
   `course_syllabi` per faculty and program.
2. The copied staging rows for `INTE 202` and `FIMA 011` reference files that are
   absent from this checkout (`DEF-003`).

### Source fallback (`DEC-142`)

| Order | Source | Condition |
|---|---|---|
| 1 | `course_level` | `courses.syllabus_file_path` is present |
| 2 | `faculty_finalized` | latest `course_syllabi` row with status `finalized` for that course and program |

`draft` rows are never exposed. Courses with a course-level file do not emit
faculty rows. The listing reports `file_available`, so a missing source is
skipped and counted rather than failing the whole sync.

### UI

- **Toast notifications**: top-right, slide-in, dismissible with X, and a
  countdown bar for success messages (6s). Warnings and errors stay until
  dismissed so nothing important disappears.
- **File cards**: folder icon, the **full** file name (wrapped, never
  truncated), the upload date from FRRS, size, course, program and the source
  kind.
- **Responsive**: the card grid reflows automatically; the toast stack spans the
  viewport on small screens.
- **Retrieve button**: disables itself and shows "Retrieving…" while the request
  runs.

### Live evidence after the revision

| Check | Result |
|---|---|
| `GET /api/syllabihub/course-templates` | 200, 6 entries: 2 course-level, 4 finalized |
| Finalized file download | 200, correct MIME, 838,638 bytes |
| Draft file download (`syllabus_id=11`) | 404 (refused) |
| Live sync | **1 package created** (`ACCO 013`, BSBA-MM, 819 KB docx), 5 missing skipped, 0 failed |
| Full suite | **70 passed, 533 assertions** |
| `vendor\bin\pint --test` | passed |
| `npm run build` | passed |

## Revision 3 — visibility fix (`2026-12-01`)

The first live sync looked like it failed because the retrieved package was
hidden inside a collapsed "Archived and pending versions" `<details>` block and
the toast covered the retrieve button.

| Change | Detail |
|---|---|
| Sections | "Official templates" and "Pending and archived versions" are both always visible; the pending grid is no longer collapsed |
| Empty state | When an official template is missing but retrieved versions exist, the empty state says how many are waiting and points to **Set as official** |
| Toast placement | The stack now sits below the top bar instead of over the page's top-right action |
| Toast lifetime | Success 6s, warning 10s, error stays until dismissed — all dismissible with X |
| Summary wording | "already up to date" replaces the confusing "unchanged" |

Verified by rendering the page against the real development data: the
`ACCO 013` card renders with the full file name, `Uploaded Dec 01, 2026`,
`819.0 KB`, `BSBA-MM`, and a **Set as official** action.

## Revision 4 — deletion reconciliation, clearer reporting, navigation (`2026-12-01`)

Owner review of the working demo raised four issues.

### Source deletion (`DEC-143`)

Each sync now reconciles removals. A snapshot is marked `source_removed_at` and
loses the official marker when FRRS no longer holds an available source for its
course and program — whether the row was deleted or only the file was deleted.

| Before | After |
|---|---|
| Deleted in FRRS, still official here | Removed from the official and pending lists, official marker cleared, moved to a collapsed "Removed at source" section |
| Snapshot silently vanished | Kept as history (archive-first, `DEC-085`); restored automatically if the same checksum returns |

Live verification: deleting the FRRS docx removed both stored `ACCO 013` snapshots
and cleared the official slot (`active=0 removed=2 official=0`).

### Retrieval reporting (`DEC-144`)

The numeric summary was replaced with a per-course report rendered on the page:

| Outcome | Meaning |
|---|---|
| Created | New snapshot stored |
| Restored | The same checksum is available again |
| Up to date | Already stored |
| Draft | Skipped by design — only Finalized files are used |
| Needs DOCX | Stored, but not a `.docx` source |
| Missing | FRRS has a row, but the file is not on the FRRS disk |
| Removed | Source gone from FRRS |
| Failed | Download error |

FRRS now also returns `draft_count` so a skipped draft upload is explained
instead of looking like a silent failure.

### Status meaning

The page now explains every lifecycle state and states plainly that
**Ready for Faculty Use** (preparation) and **Official** (which version faculty
get by default) are two different things. Action labels became intent-based:
Start preparation, Send for validation, Mark Ready for Faculty Use, Retire this
version.

### Navigation (`DEC-145`)

- `Go back to FRRS` now targets the FRRS workspace (`/dashboard`) instead of the
  public landing page, so the FRRS session stays signed in.
- `Switch role in FRRS` was removed from the SyllabiHub shell.

### Verification

| Check | Result |
|---|---|
| `php artisan test` | **74 passed, 551 assertions** |
| `vendor\bin\pint --test` | passed |
| `npm run build` | passed |
| Live reconciliation | 2 snapshots removed, official cleared |
| Page render with real data | "Last retrieval", "Removed at source", "What the statuses mean" all present |

## Revision 5 — table layout and modal reporting (`2026-12-01`)

The owner asked for a table-first surface, a dismissible retrieval result and a
quieter status explanation (`DEC-146`).

| Before | After |
|---|---|
| Card grid | **Table**: course and program, template file, uploaded date, status, versions, actions |
| Every version in its own card | **One row per course and program**; older versions expand inline beneath the official row |
| "Where SyllabiHub gets the file" as a large notice | A single muted source line under the title |
| "Last retrieval" as a permanent page section | **Modal** that opens after every retrieve, dismissible with X, Escape, backdrop click or Close; a `Last retrieval` link reopens it |
| "Removed at source" as a permanent section | Listed **inside the retrieval modal** |
| "What the statuses mean" as a permanent block | **Help link** at the bottom opening a status guide modal |
| 6-second toast | **15-second** countdown for success and warning toasts |

Actions per row are a download button, `Set as official` when relevant, and an
`Actions` menu for readiness transitions, so the table stays compact.

Verified by rendering real rows: official template, two older versions behind a
`2 older versions` toggle, the retrieval modal, and the status guide link.

Verification: `php artisan test` **75 passed, 554 assertions**;
`pint --test` passed; `npm run build` passed.

## Revision 6 — table filters, bordered table and action clarity (`2026-12-01`)

| Change | Detail |
|---|---|
| Search | Course code, course title, program and any version's file name |
| Program filter | Dropdown built from the stored programs |
| Status filter | Every readiness status |
| Sort | Course A–Z (default), Course Z–A, Uploaded newest first, Uploaded oldest first |
| Result count | "Showing X of Y course templates" plus the official count |
| Uploaded column | Full date and time, e.g. `Dec 01, 2026 · 8:13 AM` |
| Table borders | Vertical and horizontal cell borders, header separators, hover row and a bordered container |
| Action clarity | A version with nothing but download available now says **Read-only** instead of showing an empty cell |

Filters are server-side query parameters, so they survive refresh and work with
pagination later. The search matches any version of a course and program, while
the program and status filters apply to the visible row.

Verification: `php artisan test` **78 passed, 562 assertions**;
`pint --test` passed; `npm run build` passed.

## Revision 7 — live search, restore and permanent delete (`2026-12-01`)

| Change | Detail |
|---|---|
| Search | Typing filters the table **instantly**; the Apply button is gone |
| Count | "Showing X of Y" updates live from the client while server filters stay in the URL |
| Row actions | Bordered buttons with icons: Download, Make official, Restore, Delete, Actions ▾ |
| Restore | A retired version returns to the status it came from; restoring to Ready still needs publish permission |
| Permanent delete | Only for retired or removed versions, behind a confirmation modal; the stored file is removed when no other version shares it; the lifecycle history goes; the action is audited |
| Empty search | A "No template matches" hint appears when live search finds nothing |

`template.package.delete` is a new permission key (catalogue is now 65 keys and
260 seeded defaults), enabled for Admin and Super Admin by default and blocked
from Admin delegation.

Verification: `php artisan test` **84 passed, 585 assertions**;
`pint --test` passed; `npm run build` passed.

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
