---
title: "Decision Log"
status: "CONFIRMED"
phase: "FoR + Capstone"
reviewed: "2026-11-30"
sources:
  - "Approved discussion PDFs B/C/D/E/F/H/I in `11_REFERENCE_MATERIALS/approved_discussion_records/`"
  - "SyllabiHub New Conversation Pack, 01_PROJECT_CONTEXT_AND_APPROVED_DECISION_BASELINE.md"
  - "Documentation Blueprint Addendum UPDATED, 04_APPROVED_TECHNICAL_DECISIONS_AND_DEFERRED_ITEMS.md"
related:
  - "02_APPROVED_DECISION_BASELINE.md"
  - "04_OPEN_QUESTIONS_RISKS_AND_UNVERIFIED_ITEMS.md"
  - "07_AUTHENTICATION_AND_RBAC_DECISIONS_2026-11-30.md"
  - "05_CHANGE_CONTROL_AND_APPROVAL_RULES.md"
---

# Decision Log

## Baseline entries

This log captures the current approved baseline as at 2026-11-30. Where an original approval date is not visible in the supplied source, the date is deliberately recorded as **not available in the inspected record** rather than guessed.

| Log entry | Decision IDs | Recorded date | Change / provenance |
|---|---|---|---|
| LOG-001 | DEC-001–DEC-010 | Individual dates not recorded; reaffirmed in current context | FRRS boundary, auth start path, HAP master template authority, internal template mapping/readiness |
| LOG-002 | DEC-011–DEC-019 | Individual dates not recorded; reaffirmed in discussions and current workflow v5/v5.1 | Three version lineages, autosave/revisions, independent outputs, DOCX prerequisite, explicit handoff and retries |
| LOG-003 | DEC-020–DEC-025 | Individual dates not recorded; present in final Chapters 1–3/current context | Public view restriction, separate app RBAC, Maintenance ownership, separate audit trail |
| LOG-004 | DEC-026–DEC-033 | Updated by latest project context; original approval dates not recorded | Laravel/Blade stack, Umo candidate, PHPWord, rejected mock adapter, Tiptap/Tailwind superseded |
| LOG-005 | DEC-034–DEC-036 | Latest academic phase decision; exact date not recorded in source pack | SyllabiHub AI and full Dashboard deferred to Capstone; preserve FRRS OpenAI |
| LOG-006 | DEC-037–DEC-044 | Reaffirmed in current context/blueprint; original dates vary or are not recorded | Local environment separation, repository/database safety, frozen chapters, visual direction and privacy |
| LOG-007 | DEC-045–DEC-053 | 2026-11-29 | Local FRRS source discovery, IDP staging boundary, same-tab local run mode, cookie/session considerations, FRRS behavior, current homepage labels, corrected participant excerpt, supervised test-account contexts, and required FRRS-to-SyllabiHub launcher task |
| LOG-008 | DEC-054–DEC-063 | 2026-11-29 | Direct deterministic FRRS-selected-role mapping (no second SyllabiHub role assignment), configurable per-profile permission checklists and context-scoped overrides, role-based `launch.access`, state/PKCE handoff, stable external identity mapping, FRRS-driven session validity/revocation, FRRS sidebar direct launch, conditional homepage login return, separate project folders, SyllabiHub-only Maintenance, and `Go back to FRRS` navigation |
| LOG-009 | DEC-064–DEC-071 | 2026-11-30 | FRRS-selected role controls SyllabiHub authority context; categorized per-role checklist; Super Admin-only global checklist management; bounded delegated Admin override management; protected Super Admin governance; initial launch access defaults; proposed per-action checklist baseline and review gate. See `07_AUTHENTICATION_AND_RBAC_DECISIONS_2026-11-30.md` for the consolidated user-facing flow and engineering consequences. |

## Conflict resolution record

- Older roadmap ordering placed SyllabiHub AI before parts of the system process. The later explicit academic phase decision puts all SyllabiHub AI implementation in Capstone (`DEC-034`, `DEC-035`).
- Older frontend/editor directions mentioning Tailwind or Tiptap are superseded (`DEC-032`, `DEC-033`).
- Older mock integration approach is rejected (`DEC-031`).
- Older V1 statements that exclude public access are superseded by final Chapters 1–3 and approved v5/v5.1 workflow (`DEC-020`).

## Change process

Future decisions must receive a unique `DEC-###`, an explicit status, date/source, owner/approver where known, rationale, impact analysis, affected requirements/docs/tests, and supersession pointer if applicable. See [`05_CHANGE_CONTROL_AND_APPROVAL_RULES.md`](05_CHANGE_CONTROL_AND_APPROVAL_RULES.md).


## Additions from local FRRS follow-up (2026-11-29)

| ID | Status | Decision / finding | Rationale / implementation consequence | Evidence |
|---|---|---|---|---|
| DEC-045 | CONFIRMED | Local FRRS source snapshot reviewed at branch `syllabihub-integration`, commit `8fe46d7`; no SyllabiHub launch/handoff route exists. | OpenCode must recheck the current checkout and implement the new same-tab launch/handoff after the contract is agreed. | `FRRS(2).zip`; source inspection report |
| DEC-046 | CONFIRMED | IDP configuration is intentionally absent from the supplied local `.env`; the SyllabiHub IDP homepage button remains static during FoR. | No live provider calls or IDP config restoration during FoR; activation deferred to Capstone authorization. | User clarification 2026-11-29; source key-presence inspection |
| DEC-047 | CONFIRMED | The inspected FRRS local `.env` has `APP_URL=http://localhost` without an explicit port. | Before implementing absolute redirects/callbacks, verify and configure each app URL to match its actual local port; do not assume the archive `.env` is the current runtime configuration. | `FRRS(2).zip` safe configuration inspection; user-confirmed run arrangement |
| DEC-048 | APPROVED_DIRECTION | Use unique explicit session-cookie names, proposed `FRRS_SESSION` and `SYLLABIHUB_SESSION`. | Cookies share host/path across ports; separate names/stores/keys/DBs are required. Also verify XSRF/CSRF cookie isolation. | User clarification; local FRRS config/source inspection |
| DEC-049 | CONFIRMED | Both FRRS Admin and Director can update submission statuses in the inspected local source. | Do not describe FRRS Director as read-only; SyllabiHub permissions remain separate. | `routes/web.php`, `role:admin,director` |
| DEC-050 | CONFIRMED | The SyllabiHub homepage/local return and public-view navigation must remain in the same browser tab; no popup or new tab is intended. Current labels are `Login Locally via FRRS`, `Login SyllabiHub via FRRS (IDP)`, and `Public View Access`. | Preserve one continuous browser experience; the local button redirects to FRRS and returns after successful auth/role selection; public access opens in the same tab; the IDP control remains inactive during FoR. | User clarification 2026-11-29 |
| DEC-051 | CONFIRMED | Updated Chapter 1 Study Context and Participants excerpt states 64 faculty + 1 HAP, faculty are primary respondents, students are excluded from questionnaire evaluation, and public viewing is assessed technically. | Treat screenshot as updated passage-level evidence; leave frozen Chapter 1 v5 PDF unchanged until a complete revised PDF is supplied. | User-provided screenshot 2026-11-29; Chapter 3 §§3.2.2–3.2.3 |
| DEC-052 | CONFIRMED | Local test identity role choices are user-confirmed: HAP can select FRRS `admin` or `superadmin`; Director can select `director` or `faculty`; Faculty selects `faculty`. | Use the explicitly selected FRRS role as the SyllabiHub authority context; credentials remain excluded from docs, fixtures, logs and prompts. | User clarification 2026-11-29 and explicit confirmation 2026-11-30 |
| DEC-053 | CONFIRMED | Implementing the local FRRS-to-SyllabiHub launcher and secure same-tab handoff is a required OpenCode FoR development task; minimal local FRRS source changes are in scope where needed. | Recheck the user's current checkout, propose the precise route/contract/plan and obtain approval for that technical contract before editing. No live IDP/FLSS/production calls or unrelated FRRS changes. | User clarification 2026-11-29; inspected local source snapshot |

## Additions from RBAC and handoff resolution (2026-11-30)

| Log entry | Decision IDs | Recorded date | Change / provenance |
|---|---|---|---|
| LOG-010 | DEC-060–DEC-071 | 2026-11-30 | Separate project/session boundary, SyllabiHub Maintenance, `Go back to FRRS`, sidebar launch and role mapping decisions were consolidated into the approved decision baseline before this follow-up. |
| LOG-011 | DEC-072–DEC-075 | 2026-11-30 | Owner resolved `D-25`, `OPEN-030` and `OPEN-031`: non-Faculty roles are eligible under explicit-role/session rules; deny overrides allow with fail-closed ambiguity; bounded expiring revocable audited Admin delegations; the same HAP identity's Admin and Super Admin contexts remain distinct. `DEC-071` is superseded by `DEC-073`. |
| LOG-012 | DEC-072–DEC-075 | 2026-11-30 | Implementation completed and locally executed. FRRS issuer/introspection and the SyllabiHub callback apply four-role eligibility; SyllabiHub permission governance enforces deny-over-allow, bounded delegation and protected Super Admin paths; the signed `launch.access` check gates launcher visibility and backend entry; `Inertia::location()` is used for the cross-application resume after Inertia login/role selection. Evidence: full suites **60/265** (SyllabiHub) and **38/320** (FRRS); browser **18/18**; see `09_DEVELOPMENT_OPERATIONS/22_SEQUENCE_03_RBAC_AND_LAUNCH_ACCESS_REPORT.md`. |

| ID | Status | Decision / finding | Rationale / implementation consequence | Evidence |
|---|---|---|---|---|
| DEC-072 | APPROVED | D-25 is resolved for `admin`, `director` and `superadmin` using user existence, non-soft-deleted status, assigned selected role and valid FRRS session; Faculty still requires the active-term rule. | Remove the non-Faculty denial while retaining explicit selected-role validation and server-side SyllabiHub permission checks. | Owner resolution 2026-11-30 |
| DEC-073 | APPROVED | OPEN-030 conflict rule: explicit deny wins; missing, ambiguous, expired, revoked or unknown grants deny; preserve the nine categories and documented matrix without inventing grants. | Seed the documented fail-closed baseline and document every still-unapproved per-action scope as `PROPOSED_DEFAULT`; enforce resource scope separately in concrete operations. | Owner resolution 2026-11-30 |
| DEC-074 | APPROVED | OPEN-031 delegation: explicit, target-account/profile bounded, permission-key bounded, expiring, revocable and audited; no self-escalation, redelegation, global checklist edit, Super Admin target or protected-key grant. | Admin authority requires a live exact delegation; ambiguous delegations deny. | Owner resolution 2026-11-30 |
| DEC-075 | APPROVED | HAP Admin and HAP Super Admin are the same identity but different role contexts; only the currently verified selected FRRS role maps to a SyllabiHub profile. | No union of roles, no persistent elevation after role switch, and old contexts are revoked. | Owner resolution 2026-11-30 |

### Implementation status of DEC-072-DEC-075 (2026-11-30)

| Decision | Local implementation status | Executed evidence |
|---|---|---|
| DEC-072 | `TESTED_PASS` | Four-role issuance, introspection and callback; FRRS full 38/320; focused FRRS 15/210; SyllabiHub full 60/265; four browser handoffs passed. |
| DEC-073 | `TESTED_PASS` | Deny precedence, ambiguity/expiry/revocation denial, 148 seeded defaults, server-enforced `/rbac/checklists` `403`/`200` outcomes. |
| DEC-074 | `TESTED_PASS` | Bounded delegation tests, self-escalation and Super Admin target denial, audit rows for governance actions. |
| DEC-075 | `TESTED_PASS` | Browser role switch revoked the old Faculty context (`role_changed`), denied the old workspace and accepted a fresh Director handoff. |

The browser matrix is 18/18 in
`09_DEVELOPMENT_OPERATIONS/22_SEQUENCE_03_RBAC_LAUNCH_ACCESS_BROWSER_RESULTS.json`. These are local
results against the inspected source and disposable schemas; they do not approve production
identity, retention or unapproved individual grants.

## Additions from the RBAC catalogue and module enforcement execution (2026-12-01)

| Log entry | Decision IDs | Recorded date | Change / provenance |
|---|---|---|---|
| LOG-013 | DEC-076–DEC-078 | 2026-12-01 | Revision 10 implements the action-level catalogue (62 keys, six scopes, 248 defaults), the nine-module enforcement surface and the local launcher repair. `OPEN-030`, `OPEN-031`, `OPEN-033` and `S03-OPEN-01` remain locally `TESTED_PASS`; `OPEN-012` and `OPEN-013` remain unresolved. |

| Decision | Local implementation status | Executed evidence |
|---|---|---|
| DEC-076 | `TESTED_PASS` (local) | `PermissionCatalogueTest` 7 tests; 62 keys / 248 rows; scope helpers; crafted protected-key post rejected. SyllabiHub full suite 77 passed / 927 assertions. |
| DEC-077 | `TESTED_PASS` (local) | `ModuleEnforcementTest` 10 tests plus 43-check browser run: Faculty/Director/Admin/Super Admin module results, `403` on forbidden modules, `404` on unknown module. |
| DEC-078 | `TESTED_PASS` (local) | Live probe: Faculty (1), Director (10), Admin (86) and Super Admin (86) all `launcher_visible=true`; three additive migrations applied to `syllabihub_local` with 0 users and 8 session rows preserved. |

Detail: `09_DEVELOPMENT_OPERATIONS/23_SEQUENCE_03_RBAC_MODULE_ENFORCEMENT_REPORT.md`. These results are
local and do not establish production identity, institutional approval or retention policy.
## Additions from the full application implementation (2026-12-02)

| Log entry | Decision IDs | Recorded date | Change / provenance |
|---|---|---|---|
| LOG-014 | DEC-079–DEC-081 | 2026-12-02 | Workspace/document/template/handoff/oversight/maintenance/configuration/catalogue domain implemented with additive migrations; sanitized interim editor and OOXML DOCX writer documented; FRRS submission receipt remains blocked and unclaimed because no authorized endpoint exists. Evidence: SyllabiHub 92/1018, FRRS 38/320, browser 41/41. |
| LOG-015 | DEC-082–DEC-089 | 2026-12-01 | Owner resolved the catalogue-authority, retention, document-output, upload, storage and timing items: Director approves/rejects course syllabi in SyllabiHub with auto-publication; indefinite retention with archive-only deletion; mPDF selected and installed; 100 MB DOCX/PDF with ClamAV; local private disk; 180s code / 120min idle / 8h absolute. |
| LOG-016 | DEC-090–DEC-093 | 2026-12-01 | Owner authorized the local FRRS submission-receipt endpoint, accepted the brand direction, confirmed the GitHub repository identity, and directed that the handoff implementation be redeveloped (not frozen) after folders 03–11 are reviewed. |
| LOG-017 | DEC-094–DEC-096 | 2026-12-01 | Owner set FoR frontend sequencing: Livewire deferred in favor of Blade + Alpine, the Umo POC required before integration, and a custom high-fidelity Bootstrap-based design system with explicit tokens and WCAG AA targeting. |
| LOG-018 | DEC-097–DEC-098 | 2026-12-01 | Owner selected PHPWord-only template-first DOCX generation and configuration-based synchronization of FRRS `document_templates`, with versioned snapshots, new-versus-continued workspace binding and no silent rebase. |
| LOG-019 | DEC-099 | 2026-12-01 | Owner corrected the template source: the PHPWord template derives from the HAP **course syllabus template** (`courses.syllabus_file_path`, status `template`), not `document_templates`. Snapshot/versioning/no-rebase rules remain; `document_templates` is FRRS-only styling. |
| LOG-020 | DEC-100–DEC-102 | 2026-12-01 | Owner restricted template uploads to `.docx`, assigned template versioning/archiving to SyllabiHub (FRRS has no template revision history), defined one official/current version per course+term with archived-but-selectable older versions, and confirmed local private copies of template files. |
| LOG-021 | DEC-103–DEC-107 | 2026-12-01 | Owner confirmed PDF remains required for preview/public view, set the template module's official-first/archived-collapsed presentation, extended official/archived versioning to completed syllabi per subject, required a workspace storage locator, and approved the small FRRS template-upload/retrieval change set. |
| LOG-022 | DEC-108–DEC-110 | 2026-12-01 | Owner allowed faculty draft deletion (archive-first), scoped the editor to Umo's realistic Word-like capabilities with layout owned by the PHPWord template, and fixed official-syllabus uniqueness to course code + program. |
| LOG-023 | DEC-111–DEC-112 | 2026-12-01 | Owner set a Google Docs-like workspace shell and confirmed that FRRS course records are seeded/fixed, so SyllabiHub only maps course code + program read-only. |
| LOG-024 | DEC-113 | 2026-12-01 | Official template uniqueness corrected from (course, term) to (course_code, program), superseding the DEC-101 wording. |
| LOG-025 | DEC-114 | 2026-12-01 | Program resolution confirmed from FRRS `section_courses.program_id` (via schedules); unresolved or ambiguous offerings require Admin confirmation and keep the package not-ready. |
| LOG-026 | DEC-115–DEC-120 | 2026-12-01 | Owner accepted the remaining security recommendations: security-gated Umo POC, pragmatic browser matrix, deferred production hosting, tombstone/unpublish handling with polished UI, lightweight security review, and deferred DOCX import. |
| LOG-027 | DEC-121–DEC-123 | 2026-12-01 | Owner disregarded the formal penetration test (budget), retained free dependency audits, made performance an engineering requirement with internal budgets, and made responsive/UI quality a release gate. |
| LOG-028 | DEC-124–DEC-126 | 2026-12-01 | Rebuild strategy set: preserve `syllabihub_local` and the AI implementation on `reference/ai-baseline`, rebuild on `main` with a new `syllabihub_fresh` database, and classify 09/01–06 as binding standards versus 09/07+ as historical AI records. |
| LOG-029 | DEC-127 | 2026-12-01 | Rebuild testing database set to `syllabihub_fresh_test` with MySQL-only, fail-closed isolation. |
| LOG-030 | DEC-128–DEC-130 | 2026-12-01 | Approved the FRRS logout logging security patch, corrected FRRS `APP_URL` to include port 8000, and cleared leaked local log references before the rebuild. |
| LOG-031 | DEC-131 | 2026-12-01 | Chapters 1–3 in reference materials are outdated; updated versions will be supplied, and folder 11 is reference-only until then. |
| LOG-032 | DEC-132–DEC-135 | 2026-12-01 | Updated manuscripts received; decision-transmission items were initially recorded, then **superseded** after the owner identified the proposed process flow as incorrect. |
| LOG-033 | DEC-134–DEC-136 | 2026-12-01 | Plan confirmed unchanged: Director review gates publication in SyllabiHub; FRRS remains the institutional record; no decision-transmission requirement. New manuscripts retained as reference pending owner correction. |
| LOG-034 | DEC-137 | 2026-12-01 | Admin granted standing, module-scoped authority over individual account overrides; global defaults remain Super Admin-only and self-escalation remains forbidden. |
| LOG-035 | DEC-138 | 2026-12-01 | The final UI phase was defined as a full high-fidelity design-system and UI-skeleton rebuild, not a cosmetic polish, with behaviour and tests preserved. |
| LOG-036 | DEC-139 | 2026-12-01 | FRRS template upload semantics and accepted file types remain unchanged; SyllabiHub handles non-DOCX templates with an explicit unsupported-format state. |
| LOG-037 | DEC-140 | 2026-12-01 | Phase 12 visual direction set: dark public landing, light institutional authenticated app, WCAG 2.2 AA for both. |
| LOG-038 | DEC-141 | 2026-12-01 | Exact Phase 5 FRRS contract approved: two read-only GET routes, new template controller and one visibility change; no schema or upload behavior change. |
| LOG-039 | DEC-142 | 2026-12-01 | Template source defined as course-level first with a finalized per-program fallback; draft files are never exposed and unavailable sources are skipped, not failed. |
| LOG-040 | DEC-143 | 2026-12-01 | Sources deleted in FRRS are marked removed at source, lose the official marker and leave the active lists; restoration is by checksum, never duplication. |
| LOG-041 | DEC-144 | 2026-12-01 | Retrieval results are reported per course with explicit outcomes, and FRRS reports a draft count so skipped drafts are explained. |
| LOG-042 | DEC-145 | 2026-12-01 | Go back to FRRS targets the FRRS workspace and preserves the FRRS session; the switch-role link was removed from SyllabiHub. |
| LOG-043 | DEC-146 | 2026-12-01 | Template surface moved to a table with expandable version history, retrieval results in a dismissible modal, status help behind a link, and a 15-second toast countdown. |
| LOG-044 | DEC-147 | 2026-12-01 | Archived versions gained restore and permanent delete (archive-only, file-aware, audited); search became live and row actions became visible buttons. |
| LOG-045 | DEC-148 | 2026-12-01 | The template authoring module was moved into FoR delivery, expanding the FoR scope beyond Modules 1 and 2. |
| LOG-046 | DEC-149 | 2026-12-01 | DOCX import was re-enabled as assisted import for template authoring; fidelity is normalised, not pixel-perfect. |
| LOG-047 | DEC-150 | 2026-12-01 | The PUP syllabus structure is a preset that admins and faculty may restructure per course and program. |
| LOG-048 | DEC-151 | 2026-12-01 | Authored templates use dedicated workspace tables with revisions and PDF/DOCX reference downloads. |
| LOG-049 | DEC-152 | 2026-12-01 | Every SyllabiHub push to FRRS creates a draft only; the action is named “Send to FRRS as draft”. |
| LOG-050 | DEC-153 | 2026-12-01 | Authoring is preset-first; DOCX is generated from the structured model so merged cells survive, and import is content-level assisted import. |
| LOG-051 | DEC-154 | 2026-12-01 | Institutional sections carry placeholder content; all other sections ship as blank outlines for faculty. |
| LOG-052 | DEC-155 | 2026-12-01 | Push writes a `course_syllabi` row with a null faculty id and the chosen program as a draft; the UI links back to FRRS afterwards. |
| LOG-053 | DEC-156 | 2026-12-01 | The editor proof of concept is limited to import, edit and DOCX/PDF export fidelity. |
| LOG-054 | DEC-157 | 2026-12-01 | The document header and footer are fixed institutional elements applied at generation and locked in the editor. |
| LOG-055 | DEC-158 | 2026-12-01 | A push appends a new `course_syllabi` row in FRRS, preserving every pushed version. |
| LOG-056 | DEC-159 | 2026-12-01 | Admin and Super Admin may send a template to FRRS as a draft; Faculty and Director cannot. |
| LOG-057 | DEC-160 | 2026-12-01 | Header and footer are defined once and rendered by the editor chrome, the print preview and the DOCX/PDF generators. |
| LOG-058 | DEC-161 | 2026-12-01 | Official typography recorded: Verdana 11 body, Tahoma 11 outlines, Tahoma 16 title, Calibri 14 header, Arial 8 footer. |
| LOG-059 | DEC-162 | 2026-12-01 | DOCX is generated from a Word master template, not from the PDF or arbitrary editor HTML; PDF→DOCX conversion is rejected. |
| LOG-060 | DEC-163 | 2026-12-01 | Umo accepted as the FoR experimental editor presentation; the editor strategy may be revisited in Capstone and no further POC polish is required. |
| LOG-061 | DEC-164 | 2026-12-01 | Faculty workspaces start from the finalized FRRS template retrieved through the existing read path. |
| LOG-062 | DEC-165 | 2026-12-01 | Faculty save a draft or send the syllabus to the Director; approval makes it official and publishes it; the previous official stays archived and visible. |
| LOG-063 | DEC-166 | 2026-12-01 | Course template official marking remains a manual HAP Administrator decision. |
| LOG-064 | DEC-167 | 2026-12-01 | Authored templates must be mapped to an FRRS course and program through a picker. |
| LOG-065 | DEC-168 | 2026-12-01 | Push to FRRS is optional; draft-only; manual download and upload remains valid. |
| LOG-066 | DEC-169 | 2026-12-01 | Finalized FRRS templates are linked into the Templates module by the manual Retrieve action; no scheduled sync. |
| LOG-067 | DEC-170 | 2026-12-01 | The application timezone was set to Asia/Manila so timestamps match the browser. |