---
title: "Phase 05B.6 — FRRS Picker and Draft Push"
status: "TESTED_PASS"
phase: "FoR Stage 5B.6"
date: "2026-12-01"
related:
  - "09_DEVELOPMENT_OPERATIONS/33_PHASE_05B_AUTHORING_PLAN.md"
  - "09_DEVELOPMENT_OPERATIONS/39_PHASE_05B_5_EXPORT_REPORT.md"
---

# Phase 05B.6 — FRRS Picker and Draft Push

## Goal

Bind an authored template to the real FRRS course catalogue and, when the
administrator chooses, send a saved revision to FRRS as a **draft** (`DEC-167`,
`DEC-168`).

## Delivered

### FRRS side

| Change | Detail |
|---|---|
| Listing extended | Each entry now carries **offerings**: program, year and section from `section_courses` |
| New top-level `courses` | Every course with its offerings, for the SyllabiHub picker |
| `POST /api/syllabihub/course-templates` | Accepts a `.docx`, validates course and program, stores it on a new `course_syllabi` row with `faculty_id = null`, the chosen `program_id` and **`syllabus_status = 'draft'`** |
| Guards | Basic auth, `throttle:30,1`, `.docx` only, 100 MB cap, optional checksum verification, audit event |

Live checks against the running FRRS: **401** without credentials, **422** with
credentials but no file.

### SyllabiHub side

| Change | Detail |
|---|---|
| Workspace binding | `frrs_course_id`, `frrs_program_id`, `frrs_section_id` stored at creation |
| New template modal | Replaced free text with a **single picker** of course, program and section offerings coming from FRRS; the title auto-fills |
| Offline handling | If FRRS is unreachable the modal explains it and creation is disabled |
| `FrrsClient` | `courseCatalogue()` and `pushCourseTemplate()` |
| Push endpoint | `POST /workspace/{id}/push` generates the DOCX from the current revision, sends it, records `syllabus_pushes`, sets the workspace to **Sent to FRRS**, and audits both outcomes |
| Push UI | **Send to FRRS** in the editor sidebar with a confirmation modal explaining that FRRS stores a draft |
| Failure handling | A failed push is recorded with its error and the workspace stays editable |

## Evidence

| Check | Command | Result |
|---|---|---|
| Workspace tests | `php artisan test --filter=WorkspaceTest` | **27 passed, 94 assertions** |
| Full suite | `php artisan test` | **123 passed, 775 assertions** |
| Code style | `vendor\bin\pint --test` | passed |
| FRRS routes | `php artisan route:list --path=syllabihub` | POST route registered |
| FRRS auth | `POST /api/syllabihub/course-templates` without credentials | 401 |
| FRRS validation | same with credentials but no file | 422 |

## Tests added

1. A bound workspace pushes a draft and records `syllabus_pushes` plus the audit event.
2. An unbound workspace cannot be pushed.
3. Faculty cannot push.

## Known limitations

- No live end-to-end push was recorded in the owner's FRRS database, to avoid
  creating stray draft rows; the endpoint was exercised for auth and validation.
- The push always appends a new `course_syllabi` row (`DEC-158`).
- The workspace is marked **Sent to FRRS** on success; finalizing stays in FRRS.
- A scheduled sync is intentionally absent (`DEC-169`).

## Next

**Phase 6 — Faculty workspace**: retrieve the official template, edit, save a
draft or send it to the Director (`DEC-165`).
