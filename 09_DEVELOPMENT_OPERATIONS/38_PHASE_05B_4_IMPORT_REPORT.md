---
title: "Phase 05B.4 — Assisted Word Import"
status: "TESTED_PASS"
phase: "FoR Stage 5B.4"
date: "2026-12-01"
related:
  - "09_DEVELOPMENT_OPERATIONS/33_PHASE_05B_AUTHORING_PLAN.md"
  - "09_DEVELOPMENT_OPERATIONS/37_PHASE_05B_3_EDITOR_REPORT.md"
---

# Phase 05B.4 — Assisted Word Import

## Goal

Let a HAP Administrator bring an existing Word syllabus into the workspace,
knowing exactly what did and did not survive the conversion (`DEC-149`).

## Flow

1. **Import Word** in the editor toolbar chooses a `.docx`.
2. A confirmation modal explains that the current content is replaced, colours,
   images and page breaks are dropped, and a new revision is created.
3. The file is converted in the browser with Mammoth.
4. The editor receives the converted content.
5. A **revision is saved automatically** with the note `Imported from <file>`.
6. An **import report** lists every conversion warning so the admin can fix it.

Guard: files larger than **25 MB** are refused with a clear message, because the
conversion runs in the browser.

## Why client-side

- No upload of private documents to the server for a transient conversion.
- No temporary files to clean up.
- The saved revision is the only durable copy.
- The approved 100 MB upload cap applies to server uploads; the browser path uses
  the stricter 25 MB guard.

## Delivered

| Piece | Detail |
|---|---|
| Toolbar action | **Import Word** visible in workspace mode |
| Confirmation modal | Explains replacement and known fidelity gaps |
| Conversion | Mammoth, in the editor bundle |
| Revision | Created with the source file name in the note |
| Report modal | Lists conversion warnings |
| Parent refresh | Sidebar revision list refreshes through the existing message |

No backend change was required: the existing revision endpoint stores the note.

## Evidence

| Check | Command | Result |
|---|---|---|
| Workspace tests | `php artisan test --filter=WorkspaceTest` | **21 passed, 72 assertions** |
| Full suite | `php artisan test` | **117 passed** |
| Code style | `vendor\bin\pint --test` | passed |
| Editor build | workspace bundle | passed |

## Tests added

- An imported revision records the source file name in its note.

## Known limitations

- Colours, images, page breaks and nested-table layout are lost — by design, and
  the confirmation says so.
- The conversion runs on the main thread; very large files would stall the tab,
  hence the 25 MB guard.
- No automatic mapping of imported headings onto preset sections yet.

## Next

**5B.5 — PDF and DOCX export from the workspace**, then **5B.6 — Send to FRRS as
draft**.
