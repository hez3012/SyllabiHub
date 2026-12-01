---
title: "Phase 05B.0 — Umo Editor Proof of Concept"
status: "IMPLEMENTED_UNVERIFIED"
phase: "FoR Stage 5B.0"
date: "2026-12-01"
related:
  - "09_DEVELOPMENT_OPERATIONS/33_PHASE_05B_AUTHORING_PLAN.md"
  - "02_GOVERNANCE_AND_DECISIONS/02_APPROVED_DECISION_BASELINE.md"
---

# Phase 05B.0 — Umo Editor Proof of Concept

## Status

`IMPLEMENTED_UNVERIFIED` — the isolated proof of concept is built and its
endpoints are tested. **Visual import/edit/export fidelity has not been observed
in a browser yet**; that is the owner's next step and the GO/NO-GO evidence.

## What was built

| Piece | Detail |
|---|---|
| Isolated app | `poc/umo/` — its own `package.json`, Vite config and build |
| Build output | `public/poc/umo/` (generated, git-ignored) |
| Host page | `/poc/umo` inside the authenticated SyllabiHub shell, renders an iframe |
| DOCX export | `POST /poc/umo/docx` — PHPWord renders the editor HTML into a `.docx` |
| Guard | Local/testing environment only, authenticated, CSRF protected |

The main application build is untouched: the POC has a separate Vite project, so
Bootstrap/Alpine and the Umo/Vue bundles never mix.

## Package facts (verified from npm and the bundle)

| Item | Value |
|---|---|
| Package | `@umoteam/editor` **11.1.1** |
| Stack | Vue 3 + Tiptap 3 |
| Embedding | Official docs recommend an **iframe** for non-Vue projects |
| Exposed API | `UmoEditor`, `useUmoEditor`, `setContent`, `getHTML`, `getJSON` |
| Bundle (POC) | **3.42 MB JS** (1.01 MB gzip) · **488 KB CSS** (64 KB gzip) |
| Build time | ~8 s |

## Findings that change the plan

### 1. Umo does not export DOCX

Built-in export is **PDF, HTML and images only**. This confirms the approved
approach:

- **PDF** can come from the editor (print pipeline) or from mPDF.
- **DOCX** must be generated **server-side with PHPWord** (`DEC-153`).

The POC includes a PHPWord endpoint so the two paths can be compared.

### 2. Paper size 13 × 8.5 in is not built in

The editor ships A4, A3, A5, B5, Letter, Legal and envelope sizes. The PUP
13 × 8.5 in landscape size must be supplied as a **custom page size** through the
`dicts.pageSizes` option, or set through the page-settings UI.

`OPEN` — confirm that a custom `pageSizes` entry renders and prints correctly
without breaking the other dictionaries (fonts, colours, symbols).

For this first run the POC uses **A4 landscape** so paper size is not a variable
while measuring fidelity.

### 3. HTML fidelity is the real constraint

`PHPWord\Shared\Html::addHtml()` supports a subset of HTML. The INTE 403 syllabus
uses merged cells (grid spans), nested tables and wide alignment matrices, which
are exactly the weak points. The POC exists to measure how much survives.

### 4. Pagination is a first-class feature

Umo has Word-like pagination, page breaks, margins, orientation, print preview
and print. That supports the "reference PDF" requirement without extra work.

## First run — observed results (`2026-12-01`)

The owner imported the real `INTE 403` syllabus (4.56 MB) into the isolated POC.

| Area | Observed |
|---|---|
| Import speed | **479 ms**, 1 Mammoth conversion message |
| Text and headings | Imported |
| Lists | Acceptable |
| Simple tables | Acceptable, not exact |
| **Merged cells** | **Many lost; some content dropped during conversion** |
| Nested tables | Tables created, but cell/divider computation is poor |
| **Images and logos** | **Not rendered**, including signature images |
| **Colours** | **Not carried across** |
| **Header and footer** | **Absent**, no repetition per page |
| Page-break indication | Absent |
| DOCX export | Failed with a 404 from the POC endpoint |
| PDF export | Not produced by the toolbar flow |

### Root cause of the 404

The built Vite output lived in `public/poc/umo/`, so the host page `/poc/umo`
collided with a real directory. PHP served the static `index.html` instead of the
Laravel page, which also meant no CSRF token reached the iframe.

Fixed by building to `public/poc/umo-app/` and loading the iframe from there.

### Changes made after the first run

- Asset output moved to `public/poc/umo-app/`, so `/poc/umo` is a real Laravel
  route again and carries the CSRF token.
- DOCX endpoint now applies the approved typography (`DEC-161`) and adds the
  fixed header (Calibri 14) and footer (`Page X of Y`, Arial 8).
- The editor canvas uses Verdana 11 and the print frame uses Calibri 14 / Arial 8.
- A **scroll indicator** was added: always-visible scrollbars plus floating
  top/bottom buttons.
- A **header and footer band** is now visible around the canvas, labelled as the
  institutional frame applied on export.
- `Print / PDF` opens the browser print dialog, which honours the
  13 × 8.5 in landscape `@page` rule and the repeating fixed frame.
- DOCX failures now report the actual server response instead of a bare status.

## Second run — fixes (`2026-12-01`)

| Issue | Fix |
|---|---|
| DOCX export returned **422 `tag mismatch`** | Editor HTML is now parsed leniently with `DOMDocument` and re-serialised as XML before PHPWord sees it. Unclosed `<br>`, inline styles and custom attributes no longer break the export. Covered by a test. |
| PDF export produced a broken browser print (wrong orientation, overlapping header, `Page of` blank) | Replaced browser printing with a **server-side mPDF** export: 13 × 8.5 in landscape, Calibri 14 header, Arial 8 footer with real `{PAGENO}` / `{nbpg}`. |
| Workspace felt mounted inside the shell | The POC now uses a **full-screen layout** (`layouts.fullscreen`), so the page fills the browser tab while the URL stays visible. |
| Log filled the bottom of the screen | Log entries now appear as **bottom-right toasts**, one per row, auto-dismissed after **5 seconds**, each with an × button. The full history opens in a **modal** from the Log button. |
| No Word-like shortcuts | Added **Ctrl+S** (save/export), **Ctrl+?** (shortcut list), **Ctrl+Shift+L** (log). The list documents the editor's built-in bindings too (bold, italic, undo/redo, copy/paste, find, page break, headings, lists). |

### Still not solved (and why)

| Limitation | Cause |
|---|---|
| **Colours not imported** | Mammoth converts to semantic HTML and drops inline colour and styling by design |
| **Page breaks not imported** | Mammoth has no page-break concept; the DOCX XML would have to be parsed separately |
| **Images and signatures not imported** | Mammoth emits data-URI images that the editor does not render reliably |
| **Header and footer per page in the canvas** | Umo's page mode does not expose Word-style page furniture; the frame is shown as a chrome band and applied on export |

These are the reasons the approved strategy is **preset-first** (`DEC-153`): the
structure, fonts and frame come from the PUP preset, and import is only a
content assist.

## 4. DOCX fidelity — why it differs from the PDF

The PDF is rendered by mPDF, which understands most CSS. The DOCX is rendered by
PHPWord's `Html::addHtml`, which supports only a small subset. Same source, two
very different renderers, so the DOCX can never match the PDF.

### PDF → DOCX is not the answer

Conversion tools exist (Acrobat, Smallpdf, LibreOffice Draw, online services),
but they work by **reverse-engineering the visual page**: text becomes absolutely
positioned boxes, tables lose their structure, and the result is nearly
uneditable. For a template that faculty must edit, that is the wrong direction.

### The approved answer

**A Word master template filled with structured data** — `DEC-162`.

```
PUP syllabus.docx  (designed once in Word: fonts, table shapes, header, footer)
        +
structured data    (course info, PLO rows, OBTL rows, references)
        ↓
PHPWord TemplateProcessor  (placeholders + cloneRow)
        ↓
DOCX with the exact institutional layout
```

The layout is guaranteed because Word produced it; we only fill it.

Variable-length parts (weeks, references, signatories) use `cloneRow`, which
PHPWord supports.

### Recorded alternatives

| Option | Verdict |
|---|---|
| DOCX master template + `TemplateProcessor` | **Approved** (`DEC-162`) — highest fidelity, editable output |
| LibreOffice headless `HTML → DOCX` | Optional experiment; needs approval to install (~350 MB) |
| Word COM automation | Local-only hack; not for delivery |
| PDF → DOCX | Rejected — lossy, box-based, uneditable |

## 5. Rollout order

1. Authoring + preset + save/revisions (5B.1–5B.3)
2. PDF export (5B.5) — already proven in the POC
3. **DOCX master template** (5B.5) — design the `.docx` once, then fill it
4. FRRS push (5B.6)
5. Assisted import (5B.4) — last, because it is the weakest link

---

## Third run — corrections (`2026-12-01`)

| Issue | Fix |
|---|---|
| DOCX opened in Word with “Word experienced an error” | PHPWord's HTML parser emits `w:tblPr` **after** `w:tblGrid`, which breaks the OOXML sequence. The generated package is now post-processed: every table is reordered to `w:tblPr` → `w:tblGrid`, verified by a test that unzips the file. |
| Footer showed the literal “Page X of Y” | The canvas now **estimates the page count** from the scrollable content height and shows the real current page, e.g. `Page 3 of 12`. Exports still use true Word/mPDF page fields. |
| Redundant ↑/↓ buttons | Removed; the always-visible scrollbar is enough. |
| Imported content ignored the approved fonts | The editor canvas now enforces **Verdana 11** on all content and **Tahoma** on headings/title with `!important`, so imported documents adopt the institutional typography. |
| Header could not be edited | **Double-click the header band** to open a header editor (Word-like), and the text is passed to both DOCX and PDF exports. |
| New workspace started empty | **“New from PUP template”** loads the full skeleton: course information, description, institutional placeholders (Vision, Mission, Quality Policy, ILO, College Goals) and empty outlines for PLO, CLO, OBTL, references, classroom policy, grading, requirements and signatories. |

Still unsolved by design: colours, page breaks and embedded images are dropped by
the DOCX→HTML converter; the preset path removes the need for them.

## Fourth run — structured DOCX renderer (`2026-12-01`)

`Html::addHtml` was the reason the DOCX looked nothing like the PDF: it
understands a small subset of markup and flattens merged cells.

Replaced with **`App\Support\Documents\SyllabusDocxBuilder`**, which walks the
DOM and emits Word elements directly:

| Feature | Handling |
|---|---|
| Page | 13 × 8.5 in landscape, PUP margins |
| Header / footer | Calibri 14 header, Arial 8 footer with `{PAGE}` / `{NUMPAGES}` |
| Body | Verdana 11 |
| Headings | Tahoma, 16 for the title, 13 for section headings |
| Tables | Real Word tables, fixed width, borders on every cell, cell margins |
| `colspan` | `w:gridSpan` |
| `rowspan` | `w:vMerge` restart/continue |
| Nested tables | Rendered inside the parent cell |
| Lists | Indented bullets and numbering |
| Inline | Bold, italic, underline, colour, line breaks |
| Package | `w:tblPr` reordered before `w:tblGrid` so Word opens it |

Verified on a representative document: 2 `gridSpan`, 2 `vMerge`, 2 tables
(including a nested one), header and footer parts present, `document.xml` well
formed.

**Follow-up fix:** the first version only looked for `tr` directly under
`<table>`, so the editor's `<tbody>` tables vanished from the export. The
renderer now descends through `thead`/`tbody`/`tfoot`, and a paragraph that
contains a table renders its block children instead of swallowing them.

Verified again: table rows, cell text, spans and merged cells all survive a
`<tbody>`-wrapped table.

This removes the need for PDF → DOCX conversion, which stays rejected
(`DEC-162`).

## Fifth run — save vs export (`2026-12-01`)

`Ctrl+S` was wired to the DOCX export, which is wrong: saving must create a
workspace snapshot, not a file.

| Shortcut | Action |
|---|---|
| **Ctrl+S** | Save a snapshot into **workspace drafts** |
| **Ctrl+Shift+S** | Export DOCX |
| **Ctrl+Shift+P** | Export PDF |
| **Ctrl+Shift+D** | Open workspace drafts |
| **Ctrl+?** | Shortcut list |

Behaviour:

- **Autosave** every **3 seconds** when the content changed since the last
  snapshot. It updates a single rolling `Autosave` draft in place, so the drafts
  list stays clean; manual saves create a separate, permanent snapshot and remove
  the rolling one. Autosave updates the status line silently instead of raising a
  toast every three seconds.
- Every snapshot records the time, the reason (manual or autosave), the character
  count, the header text and the content.
- The **Drafts** button lists the snapshots with **Restore** and **Delete**.
- Both actions open a **confirmation modal** first: Delete warns that it cannot be
  undone, Restore warns that unsaved changes will be replaced. Escape or the
  backdrop closes only the confirmation, not the drafts list.
- Snapshots are capped at 20 and stored in browser storage for the proof of
  concept; Phase 5B.3 replaces this with the real `syllabus_workspace_revisions`
  table.

## Sixth run — OOXML ordering and header actions (`2026-12-01`)

### DOCX still refused by Word

Word enforces the **sequence** of property children. PHPWord writes them in the
order the styles were set, which produced:

```xml
<w:tcPr>
  <w:tcW/><w:vAlign/><w:tcBorders/><w:gridSpan/><w:vMerge/><w:noWrap/>
</w:tcPr>
```

`vAlign` and `tcBorders` sat before `gridSpan`/`vMerge`, and `w:tblGrid` came
before `w:tblPr`.

**Fix:** the generated package is normalised after saving — every table is
reordered to `tblPr → tblGrid → rows`, and `tcPr`, `tblPr`, `trPr`, `pPr` and
`rPr` children are sorted into their schema sequence.

**Verification:** seven generated variants (plain text, headings, lists,
colspan, rowspan, nested tables, mixed span) were opened with **Microsoft Word
via COM automation**; all seven reported `OPENED`. This is now the acceptance
check for DOCX output.

### Header actions

The POC header strip was redesigned:

- **Icon + label** on every action, using inline SVG icons.
- Shortcut chips removed from the buttons; they stay in the shortcut modal.
- Actions grouped and spaced with dividers instead of being packed together:
  `New template · Import Word` | `Export DOCX · Export PDF` |
  `Drafts · Log` | `Shortcuts`, with the status on the right.
- The primary action (Import Word) carries the institutional accent.

This is the SyllabiHub header strip above the editor, not Umo's own ribbon.

### Select-all visibility

Umo's stylesheet contains `.ProseMirror-noderangeselection *::selection { background: transparent }`,
which is why `Ctrl+A` looked like nothing happened. The proof of concept now:

- overrides `::selection` inside the editor with a visible blue highlight, and
- shows a temporary **“All content selected · Ctrl+C to copy”** badge when
  `Ctrl+A` is pressed.

## Status for FoR

**Closed (`DEC-163`).** Umo is presented to the panel as an **experimental**
authoring surface. It is not pixel-perfect and no further polish is scheduled.
The editor choice may be revisited in Capstone.

What the FoR deliverable keeps:

| Piece | Status |
|---|---|
| PUP preset with institutional content and blank outlines | Working |
| Snapshot save, 3-second autosave, restore and delete with confirmation | Working |
| DOCX export with merged cells, fonts, header and footer | Working, validated in Word |
| PDF export with true page numbers | Working |
| Send to FRRS as draft | Planned (5B.6) |
| Word import | Experimental only — colours, images and page breaks are lost |

## Verdict

**NO-GO for Word import as the primary path.** The import drops merged cells,
colours, images and nested-table layout, which is exactly the content this
syllabus depends on. This confirms the approved preset-first strategy
(`DEC-153`): authoring starts from the PUP structure, and import is only a
content-assist with manual repair.

**GO for the editor as an authoring surface**, subject to the header/footer and
pagination work already planned.

## How to run

1. `cd poc/umo && npm run build` (only when the POC source changes).
2. Ensure FRRS and SyllabiHub are running (`8000` and `8001`).
3. Sign in to SyllabiHub, then open `http://localhost:8001/poc/umo`.
4. Click **Import .docx** and choose
   `INTE 403 Systems Administration and Maintenance [Modesto, Lady Melinda Minette Lopez].docx`.
5. Wait for the import, then export **DOCX**, **HTML** and **PDF**.

The run log at the bottom records import/export timings and Mammoth conversion
messages.

## Fidelity checklist (to be filled by the owner)

| Area | Expected | Observed | Verdict |
|---|---|---|---|
| Text and headings | Complete | | |
| Lists | Complete | | |
| Simple tables | Rows, columns, text | | |
| Merged cells | Spans preserved | | |
| Nested tables | Structure preserved | | |
| Images and logos | Inline images kept | | |
| Fonts | Approximate | | |
| Page layout | Landscape, usable | | |
| DOCX export | Opens in Word, readable | | |
| PDF export | Page-accurate | | |

## Initial recommendation

**Conditional GO.** The editor is viable as an authoring surface, and the DOCX
path is already server-side as planned. The decision depends on how much of the
INTE 403 table structure survives import; if merged cells collapse badly, the
preset-first path (`DEC-153`) becomes mandatory rather than merely preferred.

## Known limitations

- Visual verification has not been performed; only endpoints and the build are
  tested.
- The POC uses A4 landscape, not the final 13 × 8.5 in paper.
- DOCX output is a fidelity probe, not the final generator.
- No persistence: nothing is saved between page reloads.
