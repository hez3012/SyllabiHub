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

## Fixes after owner review (`2026-12-01`)

| Issue | Fix |
|---|---|
| The course dropdown was clumsy | Replaced with a **searchable input**: type at least 3 characters and matching FRRS courses, programs and sections appear as suggestions. Choosing one fills the binding and the title. |
| The draft did not appear in the FRRS table | The FRRS table groups files by faculty, so a draft with `faculty_id = null` had no row. The push now resolves the **faculty scheduled** for that course, program and section and attaches the draft to them; the response echoes the faculty id. |
| No way to choose which revision is sent | The confirmation modal lists every revision; `revision_id` is required and the DOCX is generated from that revision, not the live draft. |
| After sending, the user stayed in SyllabiHub | A successful push now **redirects to the FRRS Course Syllabus Template screen**. |
| “The revision id field is required” when sending | The revision `<select>` sat outside the `<form>`, so it was never submitted. The form now wraps the modal body, and a test asserts the action URL comes before the field. |
| An already-pushed draft stayed invisible in FRRS | The one row created before faculty resolution was backfilled with the scheduled faculty, so the existing draft appears in the table. |
| A sent workspace could still be archived or deleted | Both actions are blocked with a clear message while the status is **Sent to FRRS**; the UI hides them and shows “Locked in FRRS”. |
| Deleting the draft in FRRS left the workspace stuck at Sent | The FRRS listing now returns every `course_syllabi` id **with `file_available`**. A workspace stays **locked** while its course and program still has at least one uploaded file; when **no file remains**, the push is marked **removed** and the workspace returns to **Draft**, so Archive and Delete come back. |

**Automatic check:** the reconciliation runs when the **workspace list is opened** (throttled to once per 30 seconds) and during **Retrieve from FRRS**, so a deletion in FRRS is reflected without pressing Retrieve.

Live verification on the development data: the two pushes for `ACCO 013` were deleted in FRRS, and after the check the workspace returned to **Draft** with both pushes marked **removed**.

| The pushed draft looked missing in the FRRS table | The draft **was** there: the table lists every course in the active term (165 this term) at 10 per page, so `COMP 001` sat on page 2. The push now redirects with `?search=<course code>` and the table seeds its search box from it, so the draft is on screen immediately. |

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
