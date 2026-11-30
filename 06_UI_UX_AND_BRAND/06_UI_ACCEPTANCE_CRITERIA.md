---
title: "UI Acceptance Criteria"
status: "APPROVED_DIRECTION"
phase: "FoR + Capstone"
reviewed: "2026-11-30"
sources:
  - "Functional requirements FR-001–FR-048 and FR-C01–FR-C05"
  - "Chapter 3 v7 §§3.1, 3.3-3.4"
  - "Documentation Blueprint Addendum UPDATED, 01_HANDOFF_V2_FILE_TREE_AND_DOCUMENT_SPECIFICATION.md"
related:
  - "04_SCREEN_SPECIFICATIONS.md"
  - "05_RESPONSIVE_ACCESSIBILITY_AND_UI_STATES.md"
  - "../08_TESTING_AND_QUALITY/05_UI_RESPONSIVENESS_AND_ACCESSIBILITY_TESTS.md"
---

# UI Acceptance Criteria

The IDs below align with `UI-*` references in the functional requirement catalogue and screen specifications. These are design/acceptance requirements; no visual QA has been run.

| UI ID | Acceptance criterion | Linked FR | Planned UI test |
|---|---|---|---|
| UI-001 | Display exactly three homepage buttons: `Login Locally via FRRS`, `Login SyllabiHub via FRRS (IDP)`, and `Public View Access`; local FRRS entry stays in the same tab, IDP is static in FoR, and public access requires no login. | FR-001 | TEST-001 |
| UI-002 | Initiate local sign-in through FRRS and return the user to SyllabiHub only after FRRS authentication and any multi-role selection are complete. | FR-002 | TEST-002 |
| UI-003 | Keep `Login SyllabiHub via FRRS (IDP)` visible but static/inactive during FoR, with no request to an FRRS IDP route or live provider. | FR-003 | TEST-003 |
| UI-004 | Provide a no-login public syllabus browsing route. | FR-004 | TEST-004 |
| UI-005 | Accept only a verified FRRS identity, role-selection result and academic context through a secure handoff; do not accept client-supplied identity claims alone. | FR-005 | TEST-005 |
| UI-006 | Provide authorized course/term-specific faculty workspaces based on FRRS academic context and assigned courses. | FR-006 | TEST-006 |
| UI-007 | Retrieve the applicable HAP-approved/Finalized FRRS source template using authorized FRRS behavior. | FR-007 | TEST-007 |
| UI-008 | Prepare a SyllabiHub-compatible mapped representation of the FRRS source template, with traceable source version/reference. | FR-008 | TEST-008 |
| UI-009 | Track internal readiness through Retrieved, Under Preparation, Under Validation, Ready for Faculty Use, Retired. | FR-009 | TEST-009 |
| UI-010 | Allow faculty to explicitly create/open a working document for an authorized course/term and selected applicable template. | FR-010 | TEST-010 |
| UI-011 | Provide in-system syllabus editing using Umo Editor after the isolated POC passes and receives approval. | FR-011 | TEST-011 |
| UI-012 | Autosave working content and expose an accurate save state. | FR-012 | TEST-012 |
| UI-013 | Provide explicit manual Save Now action in addition to autosave. | FR-013 | TEST-013 |
| UI-014 | Maintain identifiable content checkpoints as working revisions, separate from per-keystroke/autosave persistence. | FR-014 | TEST-014 |
| UI-015 | Allow viewing and comparing historical working revisions. | FR-015 | TEST-015 |
| UI-016 | Allow restoration of a prior working revision only by creating a new current revision; preserve the original historical revision. | FR-016 | TEST-016 |
| UI-017 | Provide keyword-based and filter-based search over records authorized for the current actor. | FR-017 | TEST-017 |
| UI-018 | Run internal completeness/readiness checks on a saved working revision before submission handoff; distinguish them from FRRS official validation. | FR-018 | TEST-018 |
| UI-019 | Generate an in-browser PDF preview for a saved working revision using mPDF. | FR-019 | TEST-019 |
| UI-020 | Generate and store a DOCX file from a saved working revision using PHPWord as the primary approach, subject to fidelity tests. | FR-020 | TEST-020 |
| UI-021 | Track PDF and DOCX output statuses independently, including absent, generating, available, failed and outdated states; exact status vocabulary is governed by document processing spec. | FR-021 | TEST-021 |
| UI-022 | Require a successfully generated and stored DOCX plus explicit faculty confirmation before initiating FRRS handoff. | FR-022 | TEST-022 |
| UI-023 | Record a handoff attempt and distinguish it from FRRS-confirmed receipt. | FR-023 | TEST-023 |
| UI-024 | Reflect only authoritative FRRS receipt/review/approval/decline status once verified; never infer official outcome from local handoff success. | FR-024 | TEST-024 |
| UI-025 | Publish a syllabus version after a recorded Director review approval and preserve previous published versions, showing decision references. | FR-025 | TEST-025 |
| UI-026 | Allow public search for course subject/title and display course records plus published-syllabus availability. | FR-026 | TEST-026 |
| UI-027 | Allow selection, viewing and downloading of current or previous published versions only when a recorded review approval permits publication and the version is not private or withdrawn. | FR-027 | TEST-027 |
| UI-028 | Display a clear no-published-syllabus notice where a course exists but no currently published syllabus is available; provide an option to return to search. | FR-028 | TEST-028 |
| UI-029 | Only mapped SyllabiHub Super Admin edits global role-default module/action checklists. | FR-029, FR-049 | TEST-029, TEST-074, TEST-077 |
| UI-030 | Super Admin manages eligible account overrides; Admin only when explicitly delegated bounded scope. | FR-030, FR-050 | TEST-030, TEST-075, TEST-076 |
| UI-031 | Provide Maintenance for SyllabiHub-owned configuration and permission settings only; do not duplicate FRRS institutional account, role, academic context or master-template maintenance. | FR-031 | TEST-031 |
| UI-032 | Record significant SyllabiHub events in its own audit trail, separate from FRRS audit. | FR-032 | TEST-032 |
| UI-033 | Provide permission-controlled read-only inspection of applicable SyllabiHub information for oversight actors where approved; do not imply broad access to faculty drafts. | FR-033 | TEST-033 |
| UI-034 | On generation, validation or handoff failure, preserve the working revision and generated file where valid, report the state, and provide safe retry/recovery. | FR-034 | TEST-034 |
| UI-035 | Preserve historical references/metadata when source files or course records are withdrawn or removed; apply archive/unpublish behavior only after policy confirmation. | FR-035 | TEST-035 |
| UI-036 | Enforce role-level defaults and account overrides on server-side requests; UI hiding alone is insufficient. | FR-036 | TEST-036 |
| UI-037 | Maintain traceability between each working document, source template version, working revision, generated file and handoff/approved-version reference. | FR-037 | TEST-037 |
| UI-038 | Prevent public access to faculty drafts, unapproved revisions, internal AI reports, restricted admin records and private submission metadata. | FR-038 | TEST-038 |
| UI-039 | Preserve historical syllabus metadata including month/year at minimum where required; allow PDF and DOCX independently or neither. | FR-039 | TEST-039 |
| UI-040 | Keep SyllabiHub persistence and configuration in its own application database; do not create SyllabiHub tables in FRRS DB. | FR-040 | TEST-040 |
| UI-041 | Keep local FRRS and SyllabiHub apps, APP_KEY values, session stores and cookie names isolated. | FR-041 | TEST-041 |
| UI-042 | Do not use a Mock Integration Adapter; validate approved workflows against actual authorized local FRRS behavior. | FR-042 | TEST-042 |
| UI-043 | Provide a basic homepage/navigation and workspace entry sufficient for FoR modules without implementing the full Dashboard. | FR-043 | TEST-043 |
| UI-044 | FRRS authenticated sidebar shows `Enter to SyllabiHub` only for a mapped/eligible selected role; same-tab handoff enters workspace directly. | FR-044 | TEST-069 |
| UI-045 | Direct FRRS login stays on FRRS dashboard; only a valid pending SyllabiHub login intent returns to SyllabiHub. | FR-045 | TEST-070 |
| UI-046 | SyllabiHub displays the profile matching the verified selected FRRS role and provides no independent role selector. | FR-046 | TEST-071 |
| UI-047 | Authenticated SyllabiHub navigation provides `Go back to FRRS`, not a normal Logout control. | FR-047 | TEST-072 |
| UI-048 | Authorized RBAC interface presents predefined configurable checklists per mapped role and context-scoped overrides. | FR-048 | TEST-073 |
| UI-C01 | Capstone-only interface implements approved capability with no FoR placeholder. | FR-C01 | TEST-C01 |
| UI-C02 | Capstone-only interface implements approved capability with no FoR placeholder. | FR-C02 | TEST-C02 |
| UI-C03 | Capstone-only interface implements approved capability with no FoR placeholder. | FR-C03 | TEST-C03 |
| UI-C04 | Capstone-only interface implements approved capability with no FoR placeholder. | FR-C04 | TEST-C04 |
| UI-C05 | Capstone-only interface implements approved capability with no FoR placeholder. | FR-C05 | TEST-C05 |

## Global acceptance

- Screen purpose and actor are clear; labels match approved terminology.
- Public pages reveal only published, non-private, non-withdrawn data.
- Permission-dependent controls are not presented as available to unauthorized actors, and server-side checks are present.
- Save/generation/handoff/receipt/approval messages reflect confirmed source state.
- Keyboard, focus, responsive, contrast and accessible naming checks pass against approved test matrix.
- Each screen has reviewed loading, empty, error, disabled and access-denied states.
- No full Dashboard or SyllabiHub AI UI is built during FoR.


## RBAC governance acceptance criteria

| UI ID | Acceptance criterion | Requirement | Planned test |
|---|---|---|---|
| UI-049 | Only the mapped SyllabiHub Super Admin context can edit global role-default checklists; required governance permissions remain protected; changes show a before/after confirmation and are audited. | FR-049 | TEST-077 |
| UI-050 | Individual overrides show the exact identity and selected FRRS role context; Admin override UI is available only when a bounded Super Admin delegation exists; self-escalation and out-of-scope targets are unavailable/denied. | FR-050 | TEST-075, TEST-076 |
| UI-051 | The Director sees only submissions assigned to that review context and can record exactly one decision per submission. | FR-051 | TEST-078 |
| UI-052 | The decision dialog states what the decision does and does not mean, including the SyllabiHub-versus-FRRS distinction, and requires explicit confirmation. | FR-051, FR-054 | TEST-078, TEST-081 |
| UI-053 | An approval publishes automatically unless "Approve but keep private" is selected; the publication state and decision reference are visible. | FR-052 | TEST-079 |
| UI-054 | Super Admin can withdraw a published version through a modal; the version disappears from public view while its decision and history remain. | FR-053 | TEST-080 |
| UI-055 | The template version list shows exactly one official version per course+program and marks older versions archived; archived versions are not deleted. | FR-008, FR-009 | TEST-008, TEST-009 |
| UI-056 | Workspace creation preselects the official template; selecting an archived version requires an explicit, warned choice, and a continued draft keeps its bound version. | FR-010, FR-011 | TEST-010, TEST-011 |
| UI-057 | The public catalogue shows the official completed syllabus for the subject plus a collapsible previous-versions list; archived versions remain downloadable and withdrawn versions are not official. | FR-025, FR-027 | TEST-025, TEST-027 |
| UI-058 | The workspace module lists every draft, revision and artifact with its mapped location; a draft can be deleted archive-first with confirmation and remains recoverable. | FR-006, FR-013, FR-037 | TEST-006, TEST-013, TEST-037 |
| UI-059 | The workspace document list shows the faculty member's documents with title, last edited, status and owner, and never shows another faculty member's drafts. | FR-006, FR-017 | TEST-006, TEST-017 |
| UI-060 | A withdrawn or unavailable public syllabus shows a designed empty state with no content or file, a back-to-search action and no private metadata. | FR-028, FR-035 | TEST-028, TEST-035 |
| UI-061 | If import is later implemented, an import caveat notice appears and the import creates a new draft without overwriting existing content. | FR-010 | TEST-010 |
