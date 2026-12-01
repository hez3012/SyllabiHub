---
title: "Phase 05B.3 — Editor, Autosave and Revisions"
status: "TESTED_PASS"
phase: "FoR Stage 5B.3"
date: "2026-12-01"
related:
  - "09_DEVELOPMENT_OPERATIONS/33_PHASE_05B_AUTHORING_PLAN.md"
  - "09_DEVELOPMENT_OPERATIONS/36_PHASE_05B_2_WORKSPACE_LIST_REPORT.md"
---

# Phase 05B.3 — Editor, Autosave and Revisions

## Goal

Replace the workspace placeholder with the real editor and move saving from the
browser to the database.

## Strategy (`DEC-151`, Option A)

Two write paths, so a three-second autosave never floods the revision history:

| Path | Writes |
|---|---|
| **Autosave** (3 s, on change) | `syllabus_workspaces.draft_content` only |
| **Manual save** (Ctrl+S or the button) | a new immutable `syllabus_workspace_revisions` row + draft |
| **Restore** | a new revision created from the old content |

Checksums prevent empty or duplicate writes.

## Delivered

### Schema

`syllabus_workspaces` gained `draft_content` (longtext) and `draft_saved_at`.

### Endpoints

| Method | Path | Purpose |
|---|---|---|
| GET | `/workspace/{id}/editor` | Full-screen editor shell |
| GET | `/workspace/{id}/content` | Draft or current revision + header |
| POST | `/workspace/{id}/draft` | Autosave (throttled 120/min) |
| POST | `/workspace/{id}/revisions` | Manual snapshot |
| GET | `/workspace/{id}/revisions` | Revision list for the sidebar |
| POST | `/workspace/{id}/revisions/{revision}/restore` | Restore as a new revision |

All endpoints are permission-gated **and** owner-scoped (404 for another owner).

### Editor shell

`/workspace/{id}/editor` renders the full-screen shell with:

- a sidebar: back link, title, course and program, status, **Save revision**
  button, autosave state and the revision list with per-revision **Restore**;
- the editor iframe, which loads the draft from the content endpoint;
- a confirmation modal before restoring.

The iframe posts `workspace-saved` to the parent, which refreshes the sidebar
through the revisions endpoint.

### Editor behaviour in workspace mode

- Loads the draft on open, with the preset header text.
- Autosave every 3 seconds when the content changed; silent status update.
- **Ctrl+S** creates a revision and notifies the parent.
- The sidebar **Save revision** button posts a message into the frame.
- POC-only actions (new template, import, export, local drafts) are hidden in
  workspace mode.

## Fixes after owner review (`2026-12-01`)

| Issue | Fix |
|---|---|
| Restore posted to `/workspace/{id}/editor` and returned **405** | The confirmation form now uses the revision's own restore URL from the config; the modal no longer relies on an unset field. |
| No confirmation feedback | The full-screen layout now includes the toast component, so restore and delete show a top-right message. |
| Sidebar blended into the editor | The sidebar has a **2px** divider against the editor frame. |
| Sidebar took too much room | It can now be **collapsed** with a chevron; a small **Workspace** button re-opens it. |
| Duplicate save buttons | The sidebar button was removed; **Save revision** lives only in the editor header. |
| No way to remove revisions | **Delete revision** added with a confirmation modal. Rules: the workspace keeps at least one revision, and a revision already sent to FRRS cannot be deleted. Deleting the current revision promotes the newest remaining one and refreshes the draft. |
| Workspace page had a mid-page scrollbar | The scroll container is now full width with a centred inner column, so the scrollbar sits at the window edge. |
| Workspace page still said “Editor arrives in 5B.3” | Replaced with the editor card and an **Open editor** action. |

## Evidence

| Check | Command | Result |
|---|---|---|
| Migration | `php artisan migrate --force` | `draft_content` added |
| Workspace tests | `php artisan test --filter=WorkspaceTest` | **13 passed, 50 assertions** |
| Full suite | `php artisan test` | **109 passed, 731 assertions** |
| Code style | `vendor\bin\pint --test` | passed |
| Builds | `npm run build` and the editor bundle | passed |

## Tests added

1. The editor page renders the frame and the save action.
2. The content endpoint returns the draft and the revision number.
3. Autosave writes the draft and creates **no** revision.
4. Manual save creates the next revision and is audited.
5. Restoring a revision creates a third revision with the original content.
6. Faculty is denied on the editor and draft endpoints.

## Known limitations

- The editor bundle is the proof-of-concept app reused in workspace mode; it will
  be rebuilt as a dedicated bundle during the Phase 12 UI rebuild.
- No word import yet (5B.4) and no PDF/DOCX download from the workspace (5B.5).
- Revision restore is a full page reload; a soft swap can come later.
- Two tabs editing the same workspace use last-write-wins.

## Next

**5B.4 — Assisted Word import**, then **5B.5 — PDF/DOCX export**, then
**5B.6 — Send to FRRS as draft**.
