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

- **PDF:** browser preview. PDF engine is unresolved. Test layout and fidelity against institution templates.
- **DOCX:** PHPWord is primary generation/export. Import: PHPWord Word2007 Reader first candidate; Mammoth.js second. Candidate import strategy requires PoC/testing.

Successful re-generation of identical content need not create a new working revision. A failed generation must not delete the saved revision or valid previous artifact.

## Readiness before submission

Internal readiness checks operate on a specific saved revision and include required sections, template mapping/required placeholders, required metadata, stable save state and artifact association. These checks are distinct from FRRS official validation. Do not assume a universal syllabus schema; rules must follow the official template version and approved criteria.

**Handoff prerequisites:** current revision passes approved readiness checks; DOCX was generated successfully and stored; faculty has inspected the PDF preview and DOCX; faculty explicitly confirms submission. PDF generation status is tracked independently and is not a substitute for DOCX. (Chapter 1, p. 17, Part 2 flowchart.)

## Submission and approval status separation

Maintain at least distinct records/states for `handoff_attempt`, `FRRS_receipt`, `FRRS_review_decision`, and `public_sync/public_eligibility`. Handoff request does not mean receipt. Receipt does not mean approval. Approval does not itself prove public eligibility. A failure retains revision and DOCX and permits explicit retry subject to confirmed duplicate-prevention behavior.

## Document fidelity test corpus

Use representative institutional templates containing tables, merged cells, headers/footers, lists/numbering, page breaks, section/page settings, images, page numbers, styles/fonts, hyperlinks and long content. Validate both visual output and semantic structure. Do not claim exact fidelity until documented tests pass. PDF engine and exact import behavior remain `OPEN-009`/`OPEN-017`.
