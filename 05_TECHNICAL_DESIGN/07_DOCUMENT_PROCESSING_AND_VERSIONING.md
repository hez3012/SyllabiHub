---
title: "Document Processing and Versioning"
status: "APPROVED_DIRECTION"
phase: "FoR M2"
reviewed: "2026-11-29"
sources:
  - "SyllabiHub - Chapter 1 [Draft v5].pdf, pp. 3-6, 13-14, 17, 20-24"
  - "Approved Discussion B, C, D and H"
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.1-3.3 and 3.7"
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md and 04_APPROVED_TECHNICAL_DECISIONS_AND_DEFERRED_ITEMS.md"
related:
  - "04_UMO_EDITOR_PROOF_OF_CONCEPT.md"
  - "05_DATABASE_AND_MIGRATION_STRATEGY.md"
  - "06_FILE_STORAGE_AND_UPLOAD_HANDLING.md"
  - "../03_REQUIREMENTS_AND_WORKFLOWS/03_BUSINESS_RULES_AND_VALIDATION.md"
  - "../08_TESTING_AND_QUALITY/04_DOCUMENT_PROCESSING_TEST_MATRIX.md"
---

# Document Processing and Versioning

## Three independent version lineages

1. **FRRS master-template lineage:** official HAP-owned source templates and official versions/statuses. FRRS remains the source of truth.
2. **SyllabiHub working-document lineage:** faculty-authored content with meaningful historical revisions, autosave/manual-save state and source-template reference.
3. **Submitted/officially approved syllabus lineage:** immutable submitted snapshot and official FRRS receipt/review/approval outcome. SyllabiHub keeps references/synchronized public copies only as authorized.

Never merge these lineages into a single generic file version field.

## Template preparation lifecycle

`Retrieved → Under Preparation → Under Validation → Ready for Faculty Use → Retired`

This lifecycle describes the SyllabiHub mapped representation only. It does not change or replace FRRS's official HAP template status. A mapped representation must reference the source template ID/version and mapping version. Only a Ready for Faculty Use template is eligible as the default workspace template. Existing faculty drafts are not silently rebased when the source changes.

### Course syllabus template synchronization with FRRS

The inspected FRRS course-syllabus module stores the HAP course template as a file on a course record: `courses.syllabus_file_path` / `courses.syllabus_file_name` with `courses.syllabus_status = 'template'` (Admin route `course-syllabus-template.store`). `course_syllabi` rows hold per-faculty/program/section syllabus files with `draft` or `finalized` status. Accepted upload types are `pdf`, `doc` and `docx`.

`document_templates` is a separate FRRS styling configuration used for FRRS's own generated documents. It is **not** the syllabus template and SyllabiHub does not use it as the DOCX source.

SyllabiHub therefore uses the **HAP course syllabus template**:

1. Retrieve the applicable HAP course template file for the authorized course/term.
2. Store a versioned snapshot in the SyllabiHub template package: source course reference, source file name, content hash and a copied file.
3. The Admin prepares the PHPWord template from that file (placeholders / marked regions), validates it, then marks it Ready for Faculty Use.
4. A `.docx` source is required for PHPWord. A `pdf` or `doc` source cannot be used directly and stays not-ready until a `.docx` is supplied.
5. A **new** syllabus binds to the latest Ready for Faculty Use snapshot.
6. A **continued** draft keeps the snapshot it was created with.
7. A newer source template never silently rebases an existing draft. Upgrading is an explicit, audited action that creates a new revision.

Open points: the placeholder convention HAP templates must follow, and the read-only FRRS retrieval mechanism for the source file.

### Template versioning, official marker and archive

FRRS stores the course template as a single file field with no revision history. SyllabiHub therefore owns template lineage:

- Every retrieval that detects a changed source (content hash or `syllabus_updated_at` change) creates a **new versioned snapshot**; the previous snapshot is never overwritten.
- Exactly **one version per `(course_code, program)`** is `official/current`, mirroring the FRRS course-syllabus template table. Marking a newer version official automatically moves the previous official version to `archived`.
- `archived` does **not** mean unavailable. Archived versions remain in the course-syllabus mapping table and can be selected by a faculty member when creating a new workspace, with an explicit warning that the template is not the current official version.
- New workspaces default to the official version. A continued draft keeps its bound version.
- The official/current designation is a SyllabiHub presentation and lineage marker. It does not change the FRRS master-template authority.
- Only a `.docx` snapshot can be prepared and marked Ready for Faculty Use. A `pdf`/`doc` source is recorded as `unsupported_format`, cannot become Ready, and shows a clear "DOCX required" message until a `.docx` is supplied.

**Program resolution.** `courses` has no program column; the program for a course comes from `section_courses.program_id`, reached through `schedules.section_course_id` for the active term. `section_courses.program_id` is `NOT NULL`. If a course has no active-term offering, or resolves to several programs without an explicit target, the Admin confirms the target program(s) during readiness and the package stays not-ready until resolved.

### Completed syllabus versioning and public archive

The same official/archived model applies to **completed** syllabi:

- When a Director-approved syllabus is published, the latest published version becomes the **official completed syllabus for that subject**.
- Previous published versions automatically move to `archived` and remain visible in the public catalogue under "Previous versions".
- Exactly one official version exists per `(course code, program)`, mirroring the FRRS course-syllabus template key, enforced transactionally.
- A withdrawn version is never official; it remains in history with its withdrawal record.
- An approved version marked "keep private" never becomes the official public syllabus.
- Archived completed syllabi are never deleted and remain downloadable through the public history list.
- PDF remains available for inline preview and download at every published version; DOCX remains the editable/generated artifact.

## Working document and revision behavior

- Faculty explicitly creates/opens a course/term working document.
- Autosave and manual Save Now persist current content state; they do not necessarily create a historical revision on every save.
- A meaningful checkpoint records a distinct revision identifier, timestamp, author/source, source-template reference and content payload/hash.
- Revision listing supports view/compare/restore where authorized.
- Restore creates a new revision from prior content. Never rewrite the selected historical revision.
- A generated artifact must reference the exact revision from which it was produced.
- Changes after generation can make a file Outdated relative to the new current revision; the old file remains associated with the earlier revision.

## Independent format model

A syllabus may have PDF, DOCX, both or neither. Track each separately. The agreed working states are:

`Not Generated` → `Generating` → `Available` / `Failed`; content changes can make an existing artifact `Outdated` relative to the current revision. Preserve the exact state names consistently if approved in the final implementation; this status vocabulary comes from the discussion baseline and should be recorded as the chosen display model.

- **PDF:** browser preview. Engine is **mPDF 8.3** (`DEC-086`); generation runs from the saved revision HTML with a dedicated print stylesheet. Test layout and fidelity against institution templates.
- **DOCX:** PHPWord is primary generation/export. Import is **deferred** (`DEC-120`) unless a concrete requirement demands it. If implemented later, PHPWord Word2007 Reader is the first candidate and Mammoth.js the second; an import always creates a new draft with an explicit "may need reformatting" notice and never overwrites existing content.

Successful re-generation of identical content need not create a new working revision. A failed generation must not delete the saved revision or valid previous artifact.

## Readiness before submission

Internal readiness checks operate on a specific saved revision and include required sections, template mapping/required placeholders, required metadata, stable save state and artifact association. These checks are distinct from FRRS official validation. Do not assume a universal syllabus schema; rules must follow the official template version and approved criteria.

**Handoff prerequisites:** current revision passes approved readiness checks; DOCX was generated successfully and stored; faculty has inspected the PDF preview and DOCX; faculty explicitly confirms submission. PDF generation status is tracked independently and is not a substitute for DOCX. (Chapter 1, p. 17, Part 2 flowchart.)

## Submission and approval status separation

Maintain at least distinct records/states for `handoff_attempt`, `FRRS_receipt`, `FRRS_review_decision` (Director publication decision), `FRRS_institutional_approval_reference` (optional) and `publication`. Handoff request does not mean receipt. Receipt does not mean institutional approval. The Director review decision gates publication but is not FRRS approval. A failure retains revision and DOCX and permits explicit retry subject to confirmed duplicate-prevention behavior.

## Document fidelity test corpus

Use representative institutional templates containing tables, merged cells, headers/footers, lists/numbering, page breaks, section/page settings, images, page numbers, styles/fonts, hyperlinks and long content. Validate both visual output and semantic structure. Do not claim exact fidelity until documented tests pass. DOCX import behavior remains `OPEN-009`.

## Local implementation note (2026-12-02)

Implemented: PDF and DOCX artifact records with independent states (`not_generated`, `available`,
`failed`, `outdated`); uploaded PDF/DOCX with signature/MIME validation; DOCX generation from the
saved revision; authorized download; artifact-to-revision association; outdated marking when content
changes; handoff requires an available DOCX.

PHPWord is **not installed** in this offline environment. A minimal OOXML writer produces a real
`.docx` package from sanitized HTML, and that fallback is labelled in the UI and the report. DOCX
import (Word2007 Reader / Mammoth) is not implemented because those libraries are absent. The PDF
engine gap is now closed: **mPDF 8.3 is installed and smoke-tested** (`DEC-086`); PDF generation from
the saved revision is part of the rebuild rather than a blocker.