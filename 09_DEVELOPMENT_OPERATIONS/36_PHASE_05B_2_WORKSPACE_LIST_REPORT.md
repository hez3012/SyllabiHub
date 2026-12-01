---
title: "Phase 05B.2 — Workspace List"
status: "TESTED_PASS"
phase: "FoR Stage 5B.2"
date: "2026-12-01"
related:
  - "09_DEVELOPMENT_OPERATIONS/33_PHASE_05B_AUTHORING_PLAN.md"
  - "09_DEVELOPMENT_OPERATIONS/35_PHASE_05B_1_SCHEMA_REPORT.md"
---

# Phase 05B.2 — Workspace List

## Goal

Give the authoring module a real surface: a workspace list, creation from the PUP
preset, status control and a full-screen workspace shell.

## Delivered

### Permissions

Six keys added under the Template and Document category (`DEC-148`–`DEC-152`):

| Key | Admin | Super Admin |
|---|---|---|
| `syllabus_authoring.view` | allow | allow |
| `syllabus_authoring.manage` | allow | allow |
| `syllabus_authoring.import` | allow | allow |
| `syllabus_authoring.export` | allow | allow |
| `syllabus_authoring.push` | allow | allow |
| `syllabus_authoring.presets` | allow | allow |

Catalogue is now **71 keys** and **284 seeded defaults**. `push` and `presets`
are blocked from Admin delegation.

### Routes

| Method | Path | Permission |
|---|---|---|
| GET | `/workspace` | `syllabus_authoring.view` |
| POST | `/workspace` | `syllabus_authoring.manage` |
| GET | `/workspace/{workspace}` | `syllabus_authoring.view` |
| POST | `/workspace/{workspace}/archive` | `syllabus_authoring.manage` |
| POST | `/workspace/{workspace}/restore` | `syllabus_authoring.manage` |

Every route is owner-scoped: a workspace is only visible to the FRRS identity
that created it. Another identity receives 404.

### List page

- Live search over title, course code and program.
- Status filter and three sort orders.
- Table with title, course and program, status, revision count, last saved and
  actions.
- Archive and restore from the row.
- "New template" opens a modal (title, course code, program) and redirects into
  the new workspace.

### Workspace shell

`/workspace/{id}` renders the **full-screen shell** (`layouts.fullscreen`) with a
compact bar: back to the list, title, course and program, status, revision count
and the archive action.

The body shows the preset, the current revision, the last save, the successful
pushes and the revision history. The editor itself lands in 5B.3.

### Module link

The Syllabus Workspace module is now `ACTIVE` and links to `/workspace` when the
actor may author.

## Evidence

| Check | Command | Result |
|---|---|---|
| Tests | `php artisan test --filter=WorkspaceTest` | **7 passed, 23 assertions** |
| Full suite | `php artisan test` | **103 passed, 704 assertions** |
| Code style | `vendor\bin\pint --test` | passed |
| Build | `npm run build` | passed |
| Route guard | `GET /workspace` without a session | 302 |
| Module page | `GET /modules/syllabus_workspace` without a session | 302 |

## Tests added

1. Admin opens the workspace list.
2. Faculty is denied.
3. Creating a workspace stores the first revision and writes an audit event.
4. A workspace only lists for its owner.
5. Archive and restore change the status and are audited.
6. The workspace page shows the revision history.
7. Another owner cannot open the workspace (404).

## Known limitations

- The editor is a placeholder; autosave and downloads arrive in 5B.3.
- Course and program are free-text fields until the FRRS picker is wired in.
- No pagination yet; the list is fine at the current volume.

## Next

**5B.3 — Editor, autosave and revisions**: embed the editor, save revisions to
the database, and replace the proof-of-concept storage.
