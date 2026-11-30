---
title: "Database and Migration Strategy"
status: "PROPOSED"
phase: "FoR M1/M2"
reviewed: "2026-11-30"
sources:
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §3.7"
  - "SyllabiHub - Chapter 1 [Draft v5].pdf, pp. 4-6, 13-14"
  - "SyllabiHub New Conversation Pack, 01_PROJECT_CONTEXT_AND_APPROVED_DECISION_BASELINE.md"
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md"
related:
  - "02_LARAVEL_MVC_AND_CODE_ORGANIZATION.md"
  - "06_FILE_STORAGE_AND_UPLOAD_HANDLING.md"
  - "07_DOCUMENT_PROCESSING_AND_VERSIONING.md"
  - "../07_SECURITY_AND_PRIVACY/02_DATA_CLASSIFICATION_PRIVACY_AND_RETENTION.md"
---

# Database and Migration Strategy

## Ownership and isolation

SyllabiHub uses a dedicated MySQL database. Never create SyllabiHub tables in FRRS or connect to FRRS DB as the normal SyllabiHub persistence layer. The local FRRS working database is recorded as `frrs_staging_copy`; `frrs_local` is preserved as a baseline. These are not SyllabiHub database names. Before any migration, verify the active connection and database name.

## Candidate logical entities (proposal; not migration-ready)

| Concept | Purpose | Important relation/history |
|---|---|---|
| External identity mapping | Stable FRRS issuer + subject mapped to an internal SyllabiHub identity/account reference | Do not use email as the stable key; do not duplicate institutional profile/role truth |
| Verified FRRS role context | Current selected FRRS role key plus opaque FRRS authentication-context reference associated with a SyllabiHub session | Context only; FRRS remains authoritative; do not create parallel institutional role assignments |
| Role mapping catalogue/config | Fixed deterministic mapping from supported FRRS selected role keys to SyllabiHub role profile keys | Derived from verified FRRS active role; not user-editable and not a per-account assignment table. No second SyllabiHub role assignment is stored. |
| Mapped app role profile | SyllabiHub profile/checklist keyed by the deterministic FRRS role key (`faculty`, `admin`, `director`, `superadmin`) | It is a global profile configuration, not a user-role assignment; only mapped Super Admin edits global checklists |
| Permission | Module/action capability | Server-side policy lookup |
| Role-default permission checklist | Configurable module/action defaults per mapped SyllabiHub role profile | SyllabiHub-owned and audited |
| Account permission override | Account-specific exception scoped to external identity + selected FRRS role key + permission key | Audited; Admin may manage only under explicit bounded Super Admin delegation; final conflict precedence still requires approval |
| Course reference (read-only) | FRRS `courses` (`course_code`, `course_subject`); program resolved from `section_courses.program_id` via schedules | `CourseSeeder` is a fixed list; `courses` has no program column; SyllabiHub never creates authoritative course records |
| Template source reference | FRRS HAP course syllabus template (`courses.syllabus_file_path`, status `template`) plus a copied file snapshot | Reference plus versioned snapshot; never the source-of-truth record |
| Template version snapshot | SyllabiHub-owned history of retrieved course templates | `source_course_id`, `source_file_name`, `content_hash`, stored file, `is_official`, `archived_at`, `supersedes_id`; one official per (course_code, program) |
| Completed syllabus version | Published syllabus per subject with official/archived lineage | `is_official`, `superseded_by_id`, `archived_at`, `withdrawn_at`, decision reference; one official per (course_code, program) |
| Template mapping version | Mapped editor-compatible representation | Trace source version and mapping version |
| Template readiness record | Internal readiness state and validation outcomes | Separate from FRRS official status |
| Workspace | Course/term and faculty-authorized context | FRRS context reference and SyllabiHub owner |
| Working document | Faculty content container and lifecycle | Tied to source mapping and course/term |
| Working revision | Immutable content checkpoint | Prior revision remains preserved |
| Generated artifact | PDF or DOCX file metadata | Linked to exact working revision and format |
| Handoff attempt | Faculty confirmation + request correlation | Independent of receipt/approval |
| FRRS receipt/status reference | Authoritative returned state | No locally invented approval |
| Approved public version reference | Director review decision (publication gate) plus optional FRRS institutional reference | Public serving only from the recorded review approval; FRRS approval is a separate, unclaimed fact (`DEC-082`, `DEC-083`) |
| Audit event | SyllabiHub significant event metadata | Protected; no full document or credentials |

These are conceptual data responsibilities, not a final schema. Do not build tables from this list without inspecting existing SyllabiHub source and approving an ERD/data dictionary.

## Integrity principles

- Preserve three version lineages independently.
- Keep working revisions immutable once checkpointed; a restore creates a new revision.
- Associate generated files with a source revision and output format.
- Keep official status and approval data as references/verified synchronization, not editable copies that can diverge.
- Use foreign keys and constraints for SyllabiHub-owned relations where compatible with lifecycle/retention.
- Avoid destructive cascades for history/audit/approved version references.
- Use transactions for local atomic updates; cross-system work needs a durable status/idempotency strategy.

## Migration safety

- Never use FRRS DB for SyllabiHub migrations.
- Before any schema change, state exact DB name/connection and expected impact.
- Obtain approval for destructive or irreversible operations.
- Back up first where data exists; verify restore path.
- Prefer additive, reversible migrations; avoid dropping columns/tables while historical artifacts depend on them.
- Use synthetic data for automated tests; isolate test DB.
- Record migration ID, checksum, date, test result and rollback/forward-repair note.

## Unresolved

Entity schema, soft delete/tombstone policy, exact external identity fields, revocation context persistence, unique identifiers, concurrency control, expected data volume and database version are still to be confirmed against the rebuilt application (`OPEN-023`, `OPEN-024`, `OPEN-032`). `OPEN-011` (versions) is resolved for the current local machine. `OPEN-013` (retention) is resolved as indefinite retention with archive-only deletion (`DEC-085`).

### Identity and role-context data safety

A proposed external identity mapping is keyed by `(issuer, external_subject)`. A verified role context references that identity and the selected FRRS role key and opaque FRRS authentication-context reference. Role-default permission checklists are keyed by the deterministic SyllabiHub mapped profile (the mapping itself is not user-editable); individual overrides are keyed by `(issuer, external_subject, selected_frrs_role_key, permission_key)`. Do not create a manually maintained `user_syllabihub_role` or equivalent table that can disagree with the selected FRRS role. Do not persist FRRS passwords, browser session cookies, raw authorization codes, PKCE verifiers, IDP tokens or full profile claims. Do not replicate the authoritative FRRS `role_user` relation as an editable SyllabiHub user-role table.


## RBAC data constraints (approved design direction)

- Do not create `user_roles`, `user_syllabihub_roles`, `user_profile_assignments` or an equivalent editable SyllabiHub role assignment table for institutional users. The mapped profile is derived from the verified FRRS selected role.
- Store global role checklists by the four fixed mapped profile keys. Global checklist edits are authorized only when the current verified FRRS selected role maps to SyllabiHub Super Admin.
- Store individual overrides with stable external issuer + subject + selected FRRS role key + permission key. Do not key overrides by email alone.
- Store delegated override-management grants separately from the target account overrides. A delegation must identify the granting Super Admin context, delegated Admin context, permitted target profiles, explicit permission-key allow-list, active/revoked state and audit history. No wildcard grant by default.
- Keep the deterministic FRRS-role-to-SyllabiHub-profile map in code or a protected immutable configuration catalogue, not in an administrator-editable per-user assignment table.
- Protect required Super Admin governance permissions from removal by the ordinary checklist editor. Recovery uses a valid FRRS `superadmin` context, not a hidden local login.
- Apply data/resource scopes independently from permission keys; a profile-level `documents.view` does not imply access to all users' drafts.

These are logical data constraints, not a migration-ready schema. OpenCode must propose an ERD/data dictionary and obtain approval before migrations.

## Implemented schema (2026-12-02)

Migration `2026_12_02_000000_create_syllabus_domain_tables.php` (additive) creates:

| Table | Purpose | Key relations/constraints |
|---|---|---|
| `template_packages` | SyllabiHub technical readiness lifecycle | status index; source reference/version |
| `workspaces` | Course/term faculty workspace | unique `(issuer, subject, course_code, term)`; FK template |
| `syllabus_documents` | Current draft content + save state | unique workspace FK |
| `syllabus_revisions` | Immutable checkpoints | unique `(document, revision_number)`; restrict delete |
| `document_artifacts` | PDF/DOCX uploads and generated output | FK document/revision; status index |
| `handoff_attempts` | Handoff attempt evidence | unique correlation; FK revision; restrict delete |
| `maintenance_notices` | SyllabiHub notices | active/start index |
| `system_settings` | Allow-listed configuration | unique key |
| `catalogue_entries` | Presentation listing | unique `(course_code, term, program)` |

No FRRS database received SyllabiHub tables. No hard-delete cascade exists for history. Retention
(`OPEN-013`) is now resolved as indefinite retention with archive-only deletion (`DEC-085`).

### Revision 11 catalogue and review columns (planned, additive)

`DEC-082`–`DEC-084` require catalogue review/publication columns that the current 2026-12-02 schema
does not yet have: `approval_reference`, `approved_at`, `approved_by_subject`, `review_comment`,
`published_at`, `published_by_subject`, `withdrawn_at`, `withdrawn_by_subject`, and a review-decision
relation that is append-only. They are added by a new additive migration in the rebuild; no existing
column is changed or dropped.