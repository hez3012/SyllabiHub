---
title: "Functional Requirements"
status: "APPROVED"
phase: "FoR + Capstone"
reviewed: "2026-11-30"
sources:
  - "SyllabiHub - Chapter 1 [Draft v5].pdf, pp. 1-24"
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, pp. 1-17"
  - "Approved Discussions B/C/D/E/F/H/I"
  - "Documentation Blueprint Addendum UPDATED, 03_REQUIREMENTS_TRACEABILITY_AND_PHASE_GATES.md"
related:
  - "02_NON_FUNCTIONAL_REQUIREMENTS.md"
  - "03_BUSINESS_RULES_AND_VALIDATION.md"
  - "04_USE_CASES_AND_END_TO_END_WORKFLOWS.md"
  - "05_REQUIREMENTS_TRACEABILITY_MATRIX.md"
  - "06_PHASE_ACCEPTANCE_CRITERIA.md"
---

# Functional Requirements

Each requirement has a stable ID, status, phase, actor, expected behavior, UI reference, planned verification ID and source basis. Acceptance statements are intended outcomes, not evidence of implementation. No test in this package has been executed.

| ID | Status | Phase | Actor | Requirement | UI | Planned Test | Source |
|---|---|---|---|---|---|---|---|
| FR-001 | APPROVED | FoR M1 | Faculty/Public | Display exactly three homepage access buttons with latest user-confirmed labels `Login Locally via FRRS`, `Login SyllabiHub via FRRS (IDP)`, and `Public View Access`. The first uses same-tab local FRRS navigation and secure return after auth/role selection; the second is static during FoR; the third opens anonymous public browsing. | UI-001 | TEST-001 | Chapter 1 v5 pp. 1-2; Blueprint Addendum 02. |
| FR-002 | APPROVED_DIRECTION | FoR M1 | Faculty | Navigate in the same browser tab from SyllabiHub to local FRRS authentication; after successful local authentication and completion of FRRS role selection when applicable, automatically return to SyllabiHub through a verified one-time handoff. Do not open another tab or popup. | UI-002 | TEST-002 | Blueprint Addendum 02; context pack; FRRS discovery records. |
| FR-003 | APPROVED | FoR M1 | Faculty | Keep `Login SyllabiHub via FRRS (IDP)` visible but static/non-operational during FoR local staging; it must not call FRRS IDP routes or the live institutional provider. | UI-003 | TEST-003 | Blueprint Addendum 02; context pack. |
| FR-004 | APPROVED | FoR M1 + M2 | Public Viewer | Provide a no-login public syllabus browsing route. | UI-004 | TEST-004 | Chapter 1 v5 pp. 1-2, 4-6, 20-24; Chapter 3 v7 §§3.1, 3.2.4. |
| FR-005 | APPROVED_DIRECTION | FoR M1 | System | Accept only a verified FRRS identity, role-selection result and academic context through a secure handoff; do not accept client-supplied identity claims alone. | UI-005 | TEST-005 | Blueprint Addendum 02; proposed design pending source inspection. |
| FR-006 | APPROVED | FoR M2 | Faculty | Provide authorized course/term-specific faculty workspaces based on FRRS academic context and assigned courses. | UI-006 | TEST-006 | Chapter 1 v5 pp. 4-6, 20-24; Chapter 3 v7 §§3.3, 3.4. |
| FR-007 | APPROVED | FoR M2 | System/HAP | Retrieve the applicable HAP-approved/Finalized FRRS source template using authorized FRRS behavior. | UI-007 | TEST-007 | Chapter 1 v5 pp. 4-6; Discussion B; proposed workflow Part 1. |
| FR-008 | APPROVED_DIRECTION | FoR M2 | System/Admin | Prepare a SyllabiHub-compatible mapped representation of the FRRS source template, with traceable source version/reference. | UI-008 | TEST-008 | Chapter 1 v5 pp. 4-6; Discussion B; context pack. |
| FR-009 | APPROVED | FoR M2 | Authorized SyllabiHub Admin | Track internal readiness through Retrieved, Under Preparation, Under Validation, Ready for Faculty Use, Retired. | UI-009 | TEST-009 | Chapter 1 v5 pp. 4-6; context pack; proposed workflow Part 1. |
| FR-010 | APPROVED | FoR M2 | Faculty | Allow faculty to explicitly create/open a working document for an authorized course/term and selected applicable template. | UI-010 | TEST-010 | Chapter 1 v5 pp. 4-6, 20-24; Discussion C. |
| FR-011 | APPROVED_DIRECTION | FoR M2 | Faculty | Provide in-system syllabus editing using Umo Editor after the isolated POC passes and receives approval. | UI-011 | TEST-011 | Chapter 1 v5 pp. 4-6, 20-24; context pack. |
| FR-012 | APPROVED | FoR M2 | Faculty/System | Autosave working content and expose an accurate save state. | UI-012 | TEST-012 | Chapter 1 v5 pp. 4-6; Discussion D. |
| FR-013 | APPROVED | FoR M2 | Faculty | Provide explicit manual Save Now action in addition to autosave. | UI-013 | TEST-013 | Discussion D; context pack. |
| FR-014 | APPROVED | FoR M2 | Faculty/System | Maintain identifiable content checkpoints as working revisions, separate from per-keystroke/autosave persistence. | UI-014 | TEST-014 | Chapter 1 v5 pp. 4-6; Discussion D. |
| FR-015 | APPROVED | FoR M2 | Faculty | Allow viewing and comparing historical working revisions. | UI-015 | TEST-015 | Chapter 1 v5 pp. 4-6; Discussion D. |
| FR-016 | APPROVED | FoR M2 | Faculty | Allow restoration of a prior working revision only by creating a new current revision; preserve the original historical revision. | UI-016 | TEST-016 | Discussion D; context pack. |
| FR-017 | APPROVED | FoR M2 | Authorized users | Provide keyword-based and filter-based search over records authorized for the current actor. | UI-017 | TEST-017 | Chapter 1 v5 pp. 4-6; Discussion F. |
| FR-018 | APPROVED | FoR M2 | Faculty/System | Run internal completeness/readiness checks on a saved working revision before submission handoff; distinguish them from FRRS official validation. | UI-018 | TEST-018 | Chapter 1 v5 pp. 3-6, 20-24; proposed workflow Part 2. |
| FR-019 | APPROVED_DIRECTION | FoR M2 | Faculty | Generate/serve an in-browser PDF preview for a saved working revision; exact PDF engine is unresolved. | UI-019 | TEST-019 | Chapter 1 v5 pp. 4-6, 20-24; Discussion H. |
| FR-020 | APPROVED_DIRECTION | FoR M2 | Faculty | Generate and store a DOCX file from a saved working revision using PHPWord as the primary approach, subject to fidelity tests. | UI-020 | TEST-020 | Chapter 1 v5 pp. 4-6, 20-24; Discussion H; context pack. |
| FR-021 | APPROVED | FoR M2 | System/Faculty | Track PDF and DOCX output statuses independently, including absent, generating, available, failed and outdated states; exact status vocabulary is governed by document processing spec. | UI-021 | TEST-021 | Discussion H; context pack. |
| FR-022 | APPROVED | FoR M2 | Faculty | Require a successfully generated and stored DOCX plus explicit faculty confirmation before initiating FRRS handoff. | UI-022 | TEST-022 | Chapter 1 v5 p. 17 proposed flow Part 2; Discussion H. |
| FR-023 | APPROVED | FoR M2 | System/FRRS | Record a handoff attempt and distinguish it from FRRS-confirmed receipt. | UI-023 | TEST-023 | Chapter 1 v5 pp. 4-6 and p. 17; Chapter 3 v7 §§3.2.4, 3.3. |
| FR-024 | APPROVED | FoR M2 | System/FRRS | Reflect only authoritative FRRS receipt/review/approval/decline status once verified; never infer official outcome from local handoff success. | UI-024 | TEST-024 | Chapter 1 v5 pp. 1-2, 4-6, 17; Chapter 3 v7 §3.1. |
| FR-025 | APPROVED | FoR M2 | System | Publish a syllabus version automatically after a recorded Director review approval, and preserve previous published versions in the SyllabiHub public catalogue. Institutional FRRS approval is recorded separately only when a verified receipt exists. | UI-025 | TEST-025 | `DEC-082`, `DEC-083`; Chapter 1 v5 pp. 4-6, 20-24; Chapter 3 v7 §3.1. |
| FR-026 | APPROVED | FoR M2 | Public Viewer | Allow public search for course subject/title and display course records plus approved-syllabus availability. | UI-026 | TEST-026 | Chapter 1 v5 pp. 20-24; proposed workflow Part 2; Chapter 3 v7 §3.1. |
| FR-027 | APPROVED | FoR M2 | Public Viewer | Allow selection, viewing and downloading of current or previous approved syllabus versions only when publicly eligible. | UI-027 | TEST-027 | Chapter 1 v5 pp. 4-6, 20-24; Chapter 3 v7 §§3.1, 3.2.4. |
| FR-028 | APPROVED | FoR M2 | Public Viewer | Display a clear no-approved-syllabus notice where a course exists but no currently approved syllabus is available; provide an option to return to search. | UI-028 | TEST-028 | Proposed flowchart v5.1 Part 2; Chapter 3 v7 §3.1. |
| FR-029 | APPROVED | FoR M1 | Mapped SyllabiHub Super Admin | Manage the global module/action permission checklists for the four FRRS-mapped SyllabiHub profiles. Only the mapped SyllabiHub Super Admin profile may change global role-default checklists; Admin/Director/Faculty cannot. The profile itself is derived from selected FRRS `superadmin`, not separately assigned. | UI-029 | TEST-029, TEST-074 | Chapter 1 v5 pp. 13-14, 20-24; Chapter 2 v5 pp. 1-2, 5-6; user-approved RBAC governance discussion 2026-11-30. |
| FR-030 | APPROVED_DIRECTION | FoR M1 | Mapped SyllabiHub Super Admin; explicitly delegated Admin | Manage individual permission overrides only within an approved context-scoped authority. Super Admin may manage eligible overrides; Admin may do so only when explicitly delegated target-profile and permission-key scope by Super Admin. No self-escalation, global-checklist edit, protected-key grant or profile remapping. | UI-030 | TEST-030, TEST-075, TEST-076 | Chapter 1 v5 pp. 13-14; Chapter 3 v7 §§3.1, 3.2.4; user-approved RBAC governance discussion 2026-11-30. |
| FR-031 | APPROVED_DIRECTION | FoR M1 | SyllabiHub Admin | Provide Maintenance for SyllabiHub-owned configuration and permission settings only; do not duplicate FRRS institutional account, role, academic context or master-template maintenance. | UI-031 | TEST-031 | Context pack; meeting notes/transcript Part 2; Blueprint Addendum 02. |
| FR-032 | APPROVED | FoR M1 | System | Record significant SyllabiHub events in its own audit trail, separate from FRRS audit. | UI-032 | TEST-032 | Chapter 3 v7 §§3.2.4-3.2.5; meeting transcript Part 2; context pack. |
| FR-033 | APPROVED_DIRECTION | FoR M1 | Authorized oversight/admin | Provide permission-controlled read-only inspection of applicable SyllabiHub information for oversight actors where approved; do not imply broad access to faculty drafts. | UI-033 | TEST-033 | Chapter 3 v7 §§3.2.2-3.3.2; proposed workflow Part 1. |
| FR-034 | APPROVED | FoR M2 | Faculty/System | On generation, validation or handoff failure, preserve the working revision and generated file where valid, report the state, and provide safe retry/recovery. | UI-034 | TEST-034 | Proposed flowchart Part 2; Discussion D/H. |
| FR-035 | APPROVED_DIRECTION | FoR M2 | System/Admin | Preserve historical references/metadata when source files or course records are withdrawn or removed; apply archive/unpublish behavior only after policy confirmation. | UI-035 | TEST-035 | Chapter 1 v5 pp. 3-6, 13-14; context pack; OPEN-013/024. |
| FR-036 | APPROVED | FoR M1/M2 | System/Admin | Enforce role-level defaults and account overrides on server-side requests; UI hiding alone is insufficient. | UI-036 | TEST-036 | Chapter 2 v5 pp. 5-6; Chapter 3 v7 §3.1; security requirements. |
| FR-037 | APPROVED | FoR M2 | System | Maintain traceability between each working document, source template version, working revision, generated file and handoff/approved-version reference. | UI-037 | TEST-037 | Chapter 1 v5 pp. 4-6, 13-14; Chapter 3 v7 §§3.2.4, 3.3. |
| FR-038 | APPROVED | FoR M2 | System/Public | Prevent public access to faculty drafts, unapproved revisions, internal AI reports, restricted admin records and private submission metadata. | UI-038 | TEST-038 | Chapter 3 v7 §3.2.4; Chapter 1 v5 pp. 20-24. |
| FR-039 | APPROVED_DIRECTION | FoR M2 | System | Preserve historical syllabus metadata including month/year at minimum where required; allow PDF and DOCX independently or neither. | UI-039 | TEST-039 | Chapter 1 v5 pp. 3-6, 20-24; Discussion H. |
| FR-040 | APPROVED | FoR M1/M2 | System | Keep SyllabiHub persistence and configuration in its own application database; do not create SyllabiHub tables in FRRS DB. | UI-040 | TEST-040 | Blueprint Addendum 02; context pack. |
| FR-041 | APPROVED_DIRECTION | FoR M1/M2 | System | Keep local FRRS and SyllabiHub apps, APP_KEY values, session stores and cookie names isolated. | UI-041 | TEST-041 | Blueprint Addendum 02; context pack. |
| FR-042 | APPROVED | FoR M2 | System | Do not use a Mock Integration Adapter; validate approved workflows against actual authorized local FRRS behavior. | UI-042 | TEST-042 | Latest approved project context; Blueprint Addendum 04. |
| FR-043 | APPROVED | FoR M1/M2 | System/Admin | Provide a basic homepage/navigation and workspace entry sufficient for FoR modules without implementing the full Dashboard. | UI-043 | TEST-043 | Blueprint Addendum 02/03; latest phase decision. |
| FR-044 | APPROVED | FoR M1 | Authorized FRRS roles | Provide an `Enter to SyllabiHub` item in the authenticated FRRS sidebar for users whose currently selected FRRS role maps to an enabled SyllabiHub role and is permitted to launch. The item starts the secure same-tab handoff and enters the SyllabiHub workspace directly, bypassing the public homepage. | UI-044 | TEST-069 | User clarification 2026-11-29; DEC-057/063. |
| FR-045 | APPROVED | FoR M1 | System/FRRS | Keep ordinary direct FRRS login on the FRRS dashboard unless a valid pending SyllabiHub-initiated login transaction exists; only Entry A or an explicit sidebar launch may return/redirect into SyllabiHub. | UI-045 | TEST-070 | User clarification 2026-11-29; DEC-057. |
| FR-046 | APPROVED_DIRECTION | FoR M1 | Authenticated institutional user | Display the SyllabiHub role/context corresponding exactly to the explicitly selected and verified FRRS role; do not provide an independent SyllabiHub role selector or infer role from title/email/first assignment. | UI-046 | TEST-071 | User role-mapping clarification 2026-11-29; DEC-054. |
| FR-047 | APPROVED | FoR M1 | Authenticated user/FRRS | Provide `Go back to FRRS` in SyllabiHub instead of a normal SyllabiHub Logout control; FRRS logout revokes the linked SyllabiHub authentication context. | UI-047 | TEST-072 | User-approved navigation/logout behavior 2026-11-29; DEC-056. |
| FR-048 | APPROVED_DIRECTION | FoR M1 | System/Admin | Provide predefined permission checklists per FRRS-mapped SyllabiHub role and allow authorized SyllabiHub administrators to configure those checklists and context-scoped individual overrides. | UI-048 | TEST-073 | User-approved RBAC direction 2026-11-29; DEC-055. |
| FR-049 | APPROVED | FoR M1 | Mapped SyllabiHub Super Admin | Protect global permission governance: only mapped Super Admin may change role-default checklists; required Super Admin governance capability must not be removed through the ordinary editor, and a change must not leave no usable Super Admin governance path. Recovery must rely on FRRS-authorized Super Admin context, not a SyllabiHub backdoor. | UI-049 | TEST-077 | User-approved Super Admin governance and lockout protection discussion, 2026-11-30. |
| FR-050 | APPROVED_DIRECTION | FoR M1 | Mapped SyllabiHub Super Admin / delegated Admin | Support auditable, bounded Admin delegation for individual account overrides. Delegation is off by default, explicit, scoped to target mapped profiles and permission keys, revocable, and cannot be used for self-escalation or global checklist modification. | UI-050 | TEST-075, TEST-076 | User-approved governance direction, 2026-11-30; exact delegation schema remains open. |
| FR-051 | APPROVED | FoR M2 | Director | Review a submitted syllabus and record exactly one decision, `approved` or `rejected`, with a bounded comment. Rejection returns the submission to Faculty with the reason and never publishes it. | UI-051 | TEST-078 | `DEC-082`; owner instruction 2026-12-01; BR-056. |
| FR-052 | APPROVED | FoR M2 | System | Automatically publish a syllabus version on a recorded Director approval, unless "Approve but keep private" was selected. Publication never claims FRRS receipt or institutional approval. | UI-052 | TEST-079 | `DEC-083`; BR-057, BR-061. |
| FR-053 | APPROVED | FoR M2 | Mapped SyllabiHub Super Admin | Withdraw an already published version from public view without deleting its record, history or original decision. | UI-053 | TEST-080 | `DEC-083`; BR-058. |
| FR-054 | APPROVED | FoR M1/M2 | System | Present review, rejection, publication and withdrawal consequences in a modal dialog stating what the action does and does not mean, including the SyllabiHub-versus-FRRS distinction. | UI-054 | TEST-081 | `DEC-084`; BR-059. |
| FR-C01 | DEFERRED_CAPSTONE | Capstone M3 | Authorized users | Implement the full Dashboard only after Capstone requirements, data sources, permissions and acceptance criteria are reconfirmed. | UI-C01 | TEST-C01 | Blueprint Addendum 02/03/07. |
| FR-C02 | DEFERRED_CAPSTONE | Capstone M3 | Faculty | Provide advisory AI Draft Content capability using authorized syllabus context. | UI-C02 | TEST-C02 | Chapter 1 v5 pp. 4-6; Chapter 2 v5 §§2.2; Blueprint Addendum 02. |
| FR-C03 | DEFERRED_CAPSTONE | Capstone M3 | Faculty | Provide advisory AI Improve Content capability. | UI-C03 | TEST-C03 | Chapter 1 v5 pp. 4-6; Chapter 2 v5 §2.2. |
| FR-C04 | DEFERRED_CAPSTONE | Capstone M3 | Faculty | Provide advisory AI Analyze Syllabus capability. | UI-C04 | TEST-C04 | Chapter 1 v5 pp. 4-6; Chapter 2 v5 §2.2. |
| FR-C05 | DEFERRED_CAPSTONE | Capstone M3 | Faculty | Provide advisory AI Summarize and Explain capability. | UI-C05 | TEST-C05 | Chapter 1 v5 pp. 4-6; Chapter 2 v5 §2.2. |

## Common acceptance rules

- A requirement is accepted only when the linked `TEST-*` is executed in an authorized local test environment and evidence is recorded.
- Authorization is enforced server-side and fails closed when FRRS context or SyllabiHub permission cannot be validated.
- Handoff success, FRRS receipt, FRRS approval and public synchronization are separate outcomes.
- Any requirement whose dependencies remain unresolved stays blocked rather than being simulated.

## Explicit Capstone boundary

`FR-C01` through `FR-C05` are not current FoR delivery requirements. They are retained so that the overall research scope is not lost. No implementation placeholder is to be created during FoR. See [`11_FUTURE_AI_DESIGN_CAPSTONE_ONLY.md`](../05_TECHNICAL_DESIGN/11_FUTURE_AI_DESIGN_CAPSTONE_ONLY.md) and [`10_FUTURE_DASHBOARD_DESIGN_CAPSTONE_ONLY.md`](../05_TECHNICAL_DESIGN/10_FUTURE_DASHBOARD_DESIGN_CAPSTONE_ONLY.md).
