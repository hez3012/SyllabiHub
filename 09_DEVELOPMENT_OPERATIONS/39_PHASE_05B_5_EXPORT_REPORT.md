---
title: "Phase 05B.5 — PDF and DOCX Export"
status: "TESTED_PASS"
phase: "FoR Stage 5B.5"
date: "2026-12-01"
related:
  - "09_DEVELOPMENT_OPERATIONS/33_PHASE_05B_AUTHORING_PLAN.md"
  - "09_DEVELOPMENT_OPERATIONS/37_PHASE_05B_3_EDITOR_REPORT.md"
---

# Phase 05B.5 — PDF and DOCX Export

## Goal

Give the HAP Administrator reference copies of the authored syllabus in both
formats, generated from the same content so they stay consistent.

## Delivered

| Route | Permission | Output |
|---|---|---|
| `GET /workspace/{id}/export/docx` | `syllabus_authoring.export` | `application/vnd.openxmlformats-officedocument.wordprocessingml.document` |
| `GET /workspace/{id}/export/pdf` | `syllabus_authoring.export` | `application/pdf` |

Both endpoints are owner-scoped, export the **current draft** (falling back to the
current revision), use the preset header, and download as
`<workspace-title>.<ext>`.

### DOCX

Reuses `App\Support\Documents\SyllabusDocxBuilder`:

- 13 × 8.5 in landscape, PUP margins
- Verdana 11 body, Tahoma headings
- Real Word tables with `gridSpan` / `vMerge`, borders and fixed widths
- Calibri 14 header, Arial 8 footer with `{PAGE}` / `{NUMPAGES}`
- Package normalised to the OOXML sequence so Word opens it

### PDF

New `App\Support\Documents\SyllabusPdfRenderer` (mPDF):

- 13 × 8.5 in landscape
- Calibri 14 header, Arial 8 footer with `{PAGENO}` / `{nbpg}`
- Same table borders and font stack as the DOCX

Extracting the renderer removes the duplicated mPDF setup that lived in the proof
of concept.

### Editor actions

The workspace editor toolbar now shows **Export DOCX** and **Export PDF** in
workspace mode, next to Save and Import. They open the download in a new tab and
log the action in the editor status line.

## Evidence

| Check | Command | Result |
|---|---|---|
| Workspace tests | `php artisan test --filter=WorkspaceTest` | **24 passed, 83 assertions** |
| Full suite | `php artisan test` | **120 passed** |
| Code style | `vendor\bin\pint --test` | passed |
| Editor build | workspace bundle | passed |

## Tests added

1. The workspace exports a DOCX with the right content type.
2. The workspace exports a PDF that starts with `%PDF`.
3. Faculty cannot export.

## Known limitations

- Exports follow the built-in renderer; complex nested tables may still differ
  slightly between Word and PDF, since they are different engines.
- The DOCX is generated from the editor HTML through the structured builder, not
  from a Word master template — `DEC-162` remains the long-term direction.
- No export history is recorded beyond the audit trail.

## Next

**5B.6 — Send to FRRS as draft**, including the FRRS course and program picker
(`DEC-167`).
