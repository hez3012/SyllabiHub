---
title: "Phase 06 — Faculty Workspace and Director Submission"
status: "TESTED_PASS"
phase: "FoR Stage 6A–6B"
date: "2026-12-01"
related:
  - "09_DEVELOPMENT_OPERATIONS/33_PHASE_05B_AUTHORING_PLAN.md"
  - "09_DEVELOPMENT_OPERATIONS/40_PHASE_05B_6_PUSH_REPORT.md"
  - "02_GOVERNANCE_AND_DECISIONS/02_APPROVED_DECISION_BASELINE.md"
---

# Phase 06 — Faculty Workspace and Director Submission

## Goal

Let a faculty member start a **private copy** of the official course-syllabus
template, edit it in the same workspace editor, and either keep it as a draft or
send a saved revision to the Director for approval (`DEC-164`, `DEC-165`).

## Delivered — 6A, start from the official template

| Change | Detail |
|---|---|
| Workspace kind | `syllabus_workspaces.kind` (`authoring` \| `faculty`) plus `source_template_package_id` |
| Official templates list | A faculty member opening `/workspace` sees every **official** template whose FRRS source has not been removed, with a **Start from this template** action |
| One-click start | `POST /workspace/from-template` converts the stored DOCX snapshot to editable HTML and opens the editor. No download step, no re-upload. |
| Independent copy | The content is copied into the workspace’s first revision, so later template changes never rebase an existing faculty draft (`DEC-112`) |
| Duplicate prevention | Starting from the same template while a non-archived workspace already exists reopens that workspace instead of creating a second one |
| Conversion | `App\Support\Documents\DocxToHtml` uses PHPWord’s HTML writer; text, headings, lists and table structure survive, colours and exact spacing do not |

## Delivered — 6B, send to the Director

| Change | Detail |
|---|---|
| Submission fields | `submitted_at`, `submitted_revision_id`, `submission_note`, `submitted_docx_path`, `submitted_pdf_path` |
| `POST /workspace/{id}/submit` | Faculty only, owner only, faculty workspaces only. Requires the chosen `revision_id` and accepts an optional note. |
| Frozen artefacts | The chosen revision is rendered to **DOCX and PDF** and stored under `syllabus-submissions/{workspace}/`, so what the Director reviews cannot change afterwards |
| Status | `submitted` — **Sent to Director** |
| Edit lock | Autosave and revision endpoints answer **423 Locked**; archive, delete and status changes are refused |
| Read-only editor | The Umo iframe opens with `readonly=1`: the toolbar keeps only the two export buttons, the header is locked and autosave is not started. A **Read-only · sent to the Director** chip replaces the save controls. |
| List state | The workspace card shows **With the Director** instead of Archive and Delete |
| Audit | `SYLLABUS_SENT_TO_DIRECTOR` with revision number, note and stored paths |

Authoring workspaces cannot be submitted to the Director, and faculty workspaces
cannot be pushed to FRRS — each flow has one destination.

## Fixes after owner review (`2026-12-01`)

| Issue | Fix |
|---|---|
| Clicking **Syllabus Workspace** in the sidebar opened the module information page instead of the workspace | `ModuleRegistry` entries now carry a real `route`; the sidebar links straight to `/workspace` (and `Templates and Documents` to `/templates`). Modules without a page still open their information page. |
| The workspace page still said **TEMPLATE AUTHORING** for faculty | The eyebrow, description and empty state are role-aware: faculty see the official-template and Director copy; administrators keep the authoring copy. |
| The empty state offered **New template** to faculty, which would be rejected | The create action now appears only for `syllabus_authoring.manage`; faculty are told to start from an official template, or that none is official yet. |
| The module page hid **Open workspace** from faculty | The button now also appears for `workspace.view`. |
| Only `v1` could be chosen when sending to the Director | The send-to-Director and send-to-FRRS revision pickers were **server-rendered when the page loaded**, so a revision saved inside the editor was missing. Both pickers now render from the live revision list (`x-for`), which refreshes after every save. |
| Official templates lived in a separate card section | They are now **rows in the workspace table** with `Official template` / `My workspace` badges, a readiness badge with its meaning, and **Start my syllabus** (or **Open my copy** when one already exists). |
| Bare `v1`/`v2` names were hard to tell apart | Revisions are named `v1 · Dec 01, 2026 · 6:42 PM` everywhere (`DEC-172`), including the Versions column, the sidebar, both pickers and the workspace summary. |
| “Officially” could not be undone | **Remove official** appears on an official version with its own confirmation (`DEC-171`) |
| “Under Preparation” / “Under Validation” were unclear | The meaning of each status is shown **under the badge** in the table and rewritten in plain language; the status guide modal keeps the full explanation. |

### Official marking dialogs

![explained in the UI] Both actions now ask first:

- **Make official** — explains that only one version per course and program can be
  official, that faculty start from it, that another official version keeps its
  file (only the marker moves), and that *official* is not the same as *ready*.
- **Remove official** — explains that faculty will have no official template
  until another version is marked, that existing workspaces are untouched, and
  that nothing is deleted.

## Evidence

| Check | Command | Result |
|---|---|---|
| Workspace tests | `php artisan test --filter=WorkspaceTest` | **42 passed, 158 assertions** |
| Template tests | `php artisan test --filter=TemplateRetrievalTest` | **34 passed, 135 assertions** |
| Full suite | `php artisan test` | **141 passed, 852 assertions** |
| Code style | `vendor\bin\pint` | passed |
| Editor bundle | `npm run build:editor` | built |
| Asset build | `npm run build` | built |
| Conversion probe | real 5-page DOCX template | 12 tables, 487 paragraphs, text preserved |

## Tests added

1. Faculty can start a workspace from an official template; the list shows the official card.
2. Faculty see the faculty copy, not the authoring copy, on the workspace page.
3. The sidebar links the workspace module to the workspace page.
4. Faculty can edit and save revisions in their own faculty workspace.
5. Faculty can send a revision to the Director and the DOCX/PDF are stored.
6. A submitted workspace is read-only: 423 on autosave and revision save, refused archive and delete, `readonly=1` in the editor URL.
7. An authoring workspace cannot be sent to the Director.

## Known limitations

- The Director decision (approve, return, publish) belongs to **Phase 10 — Academic Oversight**. A submitted workspace currently stays submitted until that module exists.
- The DOCX→HTML conversion is best effort (`DEC-163`): colours, images inside tables and exact spacing are not preserved; the generated DOCX/PDF remain the authoritative outputs.
- The submitted DOCX/PDF are stored but not yet served to the Director; their paths are ready for Phase 10.
- No notification is sent; Phase 10 will surface the queue.

## Next

**Phase 10 — Academic Oversight:** the Director queue, approve and return, official
publishing to the public catalogue, and archiving the previous official version
(`DEC-165`).
