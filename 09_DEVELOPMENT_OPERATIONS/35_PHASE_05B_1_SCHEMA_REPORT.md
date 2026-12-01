---
title: "Phase 05B.1 — Workspace Schema and Preset Engine"
status: "TESTED_PASS"
phase: "FoR Stage 5B.1"
date: "2026-12-01"
related:
  - "09_DEVELOPMENT_OPERATIONS/33_PHASE_05B_AUTHORING_PLAN.md"
  - "02_GOVERNANCE_AND_DECISIONS/02_APPROVED_DECISION_BASELINE.md"
---

# Phase 05B.1 — Workspace Schema and Preset Engine

## Goal

Give the authoring module a real home: structured workspace tables, immutable
revisions and the PUP preset as data rather than hard-coded HTML.

## Delivered

### Tables

| Table | Purpose |
|---|---|
| `syllabus_section_presets` | Versioned structure presets, optionally scoped to a course and program |
| `syllabus_workspaces` | One authoring workspace per template, with owner and current revision |
| `syllabus_workspace_revisions` | Immutable snapshots, numbered per workspace, checksummed |
| `syllabus_pushes` | Every send-to-FRRS attempt with the exact revision and the FRRS result |

Constraints: unique `(workspace_id, revision_no)`, indexed owners, statuses and
checksums, and cascade deletes from workspace to revisions and pushes.

### Models

`SyllabusPreset`, `SyllabusWorkspace`, `SyllabusWorkspaceRevision`, `SyllabusPush`
with the relations the module needs (`preset`, `revisions`, `currentRevision`,
`pushes`, `workspace`, `revision`).

### Preset engine

`App\Support\Documents\PupSyllabusTemplate` holds the PUP structure as ordered
sections: course information, institutional content, PLO, CLO, OBTL plan,
references, classroom policy, grading, requirements and signatories.

- Institutional sections carry their content (Vision, Mission, Quality Policy,
  ILO, College Goals).
- Every other section keeps its outline with blank content.
- The structure also stores the page specification and the approved fonts, so the
  DOCX and PDF renderers read the same source.

`SyllabusPresetSeeder` seeds the default preset (`pup-default`).

### Workspace service

`App\Support\Syllabus\SyllabusWorkspaceService`:

- `create()` builds a workspace and its first revision from the preset, and writes
  an audit event.
- `saveRevision()` appends the next immutable revision **only when the checksum
  changed**, updating `current_revision_id` and `last_saved_at`.

## Evidence

| Check | Command | Result |
|---|---|---|
| Migration | `php artisan migrate --force` | 4 tables created |
| Seeder | `php artisan db:seed --class=SyllabusPresetSeeder` | Default preset stored |
| Schema tests | `php artisan test --filter=SyllabusWorkspaceSchemaTest` | **7 passed, 36 assertions** |
| Full suite | `php artisan test` | **96 passed, 645 assertions** |
| Code style | `vendor\bin\pint --test` | passed |

## Tests added

1. The default preset seeds every section.
2. The preset carries the institutional content.
3. The preset keeps the page and font specification.
4. Creating a workspace creates its first revision.
5. Saving identical content creates no revision.
6. Changed content creates the next revision.
7. A push records the exact revision.

## Known limitations

- No routes or UI yet; the workspace list arrives in 5B.2.
- Preset editing (add/remove sections in the database) arrives with the editor in
  5B.3.
- Permission keys for the module are added in 5B.2, when the routes appear.

## Next

**5B.2 — Workspace list**: create, search, filter, archive, and the full-screen
workspace shell (`layouts.fullscreen`).
