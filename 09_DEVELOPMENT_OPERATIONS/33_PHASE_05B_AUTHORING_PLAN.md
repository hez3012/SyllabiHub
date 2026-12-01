---
title: "Phase 05B — Course Syllabus Template Authoring Plan"
status: "APPROVED_DIRECTION"
phase: "FoR"
date: "2026-12-01"
related:
  - "REBUILD_PLAN.md"
  - "09_DEVELOPMENT_OPERATIONS/32_FOR_SCOPE_CHANGES_FOR_MANUSCRIPT.md"
  - "02_GOVERNANCE_AND_DECISIONS/02_APPROVED_DECISION_BASELINE.md"
---

# Phase 05B — Course Syllabus Template Authoring Plan

## Goal

Let the HAP Administrator author a course syllabus template inside SyllabiHub and
send it to FRRS as a draft, without manual file uploads.

## Dependencies

| Dependency | Why |
|---|---|
| Phase 7 — Umo proof of concept | The editor must prove import/edit/export before the module is built on it (`DEC-156`) |
| `DEC-155`, `DEC-158`, `DEC-159` | FRRS push target, append behaviour and who may push |
| FRRS write endpoint approval | New server-to-server capability outside the read-only boundary |

**Nothing in this plan starts before the proof of concept returns GO.**

## Stages

| Stage | Deliverable | Gate |
|---|---|---|
| 5B.0 | Editor proof of concept (3 criteria) | GO / NO-GO |
| 5B.1 | Schema, presets and the PUP structure | Preset loads correctly |
| 5B.2 | Workspace list and creation | Owner review |
| 5B.3 | Editor, autosave and immutable revisions | Save/reload/revision demo |
| 5B.4 | Assisted Word import | Fidelity report |
| 5B.5 | DOCX and PDF export with fixed header/footer | File review |
| 5B.6 | Send to FRRS as draft | Draft lands in FRRS |
| 5B.7 | Hardening: tests, a11y, responsive, docs | Phase gate |

---

## Stage 5B.0 — Editor proof of concept (GO / NO-GO)

Scope is deliberately limited (`DEC-156`):

1. Import a real course syllabus `.docx` (the `INTE 403` sample).
2. Edit it in the isolated editor shell.
3. Export DOCX and PDF.

Evidence required:

- A fidelity report listing what survived and what did not, per section type.
- Timing for import, open and export.
- A clear recommendation: integrate, constrain, or replace.

Runs in the existing isolated shell; no production routes, no database tables.

---

## Stage 5B.1 — Schema, presets and the PUP structure

**New tables (SyllabiHub, additive):**

| Table | Purpose |
|---|---|
| `syllabus_section_presets` | Reusable structures: `key`, `name`, `course_code` (nullable), `program_key` (nullable), `structure` (JSON), `version`, `is_default` |
| `syllabus_workspaces` | `title`, `course_code`, `program_key`, `status`, `owner_issuer`, `owner_subject`, `owner_role`, `current_revision_id`, timestamps |
| `syllabus_workspace_revisions` | `workspace_id`, `revision_no`, `content` (JSON), `checksum_sha256`, `note`, `created_by_*`, immutable |
| `syllabus_pushes` | `workspace_id`, `revision_id`, `course_code`, `program_id`, `status`, `frrs_syllabus_id`, `response`, `error`, actor, timestamps |

**Preset content (`DEC-154`, `DEC-157`):**

- Institutional sections pre-filled: Vision, Mission, Quality Policy Statement,
  Institutional Learning Outcomes, College Goals and Objectives.
- Every other section ships as an outline with blank content.
- Header and footer are stored on the preset as fixed elements, applied only at
  generation.

The structure JSON supports: sections, ordering, headings, paragraphs, lists,
tables with `rowSpan`/`colSpan`, nested tables and image references.

**Tests**

- Preset loads with all twelve sections in order.
- Every institutional section contains placeholder content.
- Every other section has its outline and blank content.
- The structure round-trips through JSON without losing spans.

---

## Stage 5B.2 — Workspace list

- List authored templates with search, filter by status and course, sort by
  updated date (same interaction patterns as the template table).
- Create a template: choose course code and program, pick a preset, name it.
- Empty, loading and error states.

**Tests**: create, list, search, filter, authorization.

---

## Stage 5B.3 — Editor, autosave and revisions

- Embedded editor bound to the workspace.
- Autosave creates a **new revision** only when content changed (checksum
  comparison); no empty revisions.
- Revisions are immutable and listed with timestamp and author.
- Restore a previous revision by creating a new revision from it.
- Structure panel: add, remove, rename, reorder sections; add/remove rows and
  columns; merged cells preserved.

**Tests**: autosave dedupe, revision ordering, immutability, restore, span
preservation, concurrent edit guard (last write wins with a warning).

---

## Stage 5B.4 — Assisted Word import

- Upload `.docx` (max 100 MB, validated extension/MIME/signature).
- Convert to content and map onto the workspace structure.
- Preview dialog lists: sections matched, content imported, content requiring
  attention.
- Import creates a new revision and never overwrites silently.

**Tests**: import creates a revision, preview lists gaps, oversized and wrong
type rejected, merged-cell loss reported, no partial state on failure.

---

## Stage 5B.5 — DOCX and PDF export

- DOCX generated **from the structured model** using the PHPWord table API, so
  spans survive (`DEC-153`).
- PDF generated with mPDF from the same structured model.
- **One header/footer definition, three renderers (`DEC-160`):**
  1. Editor chrome: a locked, non-editable band above and below the content so
     the author always sees the institutional frame.
  2. Print preview: a print stylesheet with `@page` margins and a repeating fixed
     header/footer, opened from a Preview action — fast and page-accurate.
  3. Generators: PHPWord section header/footer with image and page fields;
     mPDF `SetHTMLHeader`/`SetHTMLFooter` with `{PAGENO}`/`{nbpg}`.
- The fixed frame is **never editable** and comes from the preset.
- Both downloads are marked **reference copy** in the UI.

**Tests**: table spans intact, header/footer present on every page, page numbers
correct, PDF and DOCX contain the same revision, no public URL exposure.

---

## Stage 5B.6 — Send to FRRS as draft

### FRRS contract (proposed, needs written approval)

`POST /api/syllabihub/course-templates`

- Auth: HTTP Basic with the existing client credentials; 401 otherwise.
- 503 when `SYLLABIHUB_ENABLED=false`; `throttle:30,1`.
- `multipart/form-data`:

| Field | Type | Rules |
|---|---|---|
| `course_code` | string | required, must exist in `courses` |
| `program_id` | integer | required, must exist in `programs` |
| `file` | file | required, `.docx`, max 100 MB |
| `checksum_sha256` | string | optional; verified server-side when present |
| `source_revision` | string | optional; stored in the FRRS audit metadata |

- Behaviour: stores the file under `syllabi/` on the public disk and creates a
  **new** `course_syllabi` row with `course_id`, `faculty_id = null`,
  `program_id`, `syllabus_status = 'draft'`. It never touches `courses` and never
  requests `finalized`.
- Response `201`:

```json
{
  "data": {
    "syllabus_id": 123,
    "course_id": 57,
    "course_code": "ACCO 013",
    "program_id": 2,
    "syllabus_status": "draft",
    "file_name": "ACCO013_Syllabus_v1.docx"
  }
}
```

- Errors: `422` validation, `404` unknown course or program, `503` disabled.

### SyllabiHub behaviour

1. Dialog: choose the course and program. The picker is populated from the
   existing FRRS template listing, so the course's programs are already known.
2. Generate the DOCX from the **selected revision**.
3. `POST` to FRRS with the checksum.
4. Record `syllabus_pushes` (pending → succeeded/failed) with the response.
5. On success: modal showing the FRRS row id, with a **link to the FRRS Course
   Syllabus Template screen** and an **OK** action (`DEC-155`).
6. On failure: the error is shown with a retry action; nothing is marked sent.

**Guard rules**

- Only Admin and Super Admin (`DEC-159`).
- A course without a program mapping cannot be pushed.
- Double submission of the same revision is blocked for 60 seconds.
- Every attempt is audited, successful or not.

**Tests**: draft-only payload, append behaviour, idempotency guard, permission
denial for Faculty and Director, failure handling, audit rows.

---

## Stage 5B.7 — Hardening

- Full test suite, Pint, build.
- WCAG 2.2 AA pass on the workspace and dialogs.
- Responsive check at 360 / 768 / 1024 / 1440.
- Performance: editor open, autosave and export timings recorded.
- Documentation: report, decision log, test log, manuscript brief refreshed.

---

## Permissions (new keys, names final at implementation)

| Key | Admin | Super Admin | Faculty | Director |
|---|---|---|---|---|
| `syllabus_authoring.view` | allow | allow | deny | deny |
| `syllabus_authoring.manage` | allow | allow | deny | deny |
| `syllabus_authoring.import` | allow | allow | deny | deny |
| `syllabus_authoring.export` | allow | allow | deny | deny |
| `syllabus_authoring.push` | allow | allow | deny | deny |
| `syllabus_authoring.presets` | allow | allow | deny | deny |

Adding six keys moves the catalogue from 65 to 71 keys and the seeded defaults
from 260 to 284. The governance tests must be updated with the new counts.

Faculty authoring is a Phase 6 concern and will reuse the same engine.

---

## Security

- Private storage only; no public URLs for drafts, revisions or exports.
- Upload validation: extension, MIME, signature, size, and a server-generated
  file name.
- Authorization on every action, not only in the UI.
- CSRF on every mutation; the editor's autosave endpoint is rate limited.
- Audit: workspace created, revision saved, import completed, export downloaded,
  push attempted, push result.
- No document content in audit metadata.
- FRRS write endpoint validates and never trusts caller paths.

---

## Risks

| Risk | Impact | Mitigation |
|---|---|---|
| Merged cells and nested tables in export | Broken layout | Generate DOCX from the structured model, not HTML (`DEC-153`) |
| Import loses spans | Manual rework | Preset-first is the primary path; import is optional and previewed |
| Editor proof of concept fails | Module blocked | Stop at 5B.0; fall back to a structured form editor |
| Large documents (sample is 4.8 MB) | Slow editor | Size cap, image compression, timing gate |
| FRRS write surface | Security | Basic auth, validation, throttling, audit, no path input |
| FoR timeline | Scope pressure | Priority order: authoring → push → import (`I7`) |

---

## Rollback

- Feature flag `SYLLABUS_AUTHORING_ENABLED` hides the module.
- All migrations are additive; no existing table is altered destructively.
- The FRRS endpoint sits behind `SYLLABIHUB_ENABLED` and can be disabled without
  touching the read-only endpoints.
- Reverting the phase commit leaves the template retrieval module untouched.

---

## Out of scope

- Faculty authoring parity (Phase 6).
- Director review automation.
- AI assistance.
- Public publication of authored templates.
- Editing a FRRS row after it was pushed.

---

## Acceptance

1. An Admin can create a template from the preset, edit it, and see revisions.
2. Institutional content is pre-filled; all other sections are blank outlines.
3. Header and footer appear identically on exported DOCX and PDF.
4. Import is available, with a preview of what needs attention.
5. **Send to FRRS as draft** appends a draft row in FRRS for the chosen program.
6. A link back to the FRRS Course Syllabus Template screen is shown.
7. Faculty and Director cannot push.
8. Every action is audited and every test passes.
