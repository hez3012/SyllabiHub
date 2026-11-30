---
title: "Test Cases and Acceptance Matrix"
status: "APPROVED_DIRECTION"
phase: "FoR + Capstone"
reviewed: "2026-11-30"
sources:
  - "Functional requirements FR-001–FR-043 and FR-C01–FR-C05"
  - "Non-functional requirements NFR-001–NFR-014"
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.1-3.5"
  - "Documentation Blueprint Addendum UPDATED, 03_REQUIREMENTS_TRACEABILITY_AND_PHASE_GATES.md"
related:
  - "01_TEST_STRATEGY.md"
  - "03_AUTHENTICATION_AND_FRRS_INTEGRATION_TESTS.md"
  - "04_DOCUMENT_PROCESSING_TEST_MATRIX.md"
  - "05_UI_RESPONSIVENESS_AND_ACCESSIBILITY_TESTS.md"
  - "06_TEST_DATA_DEFECTS_AND_RELEASE_READINESS.md"
---

# Test Cases and Acceptance Matrix

All tests are specifications only. **Execution status for every entry: `NOT_EXECUTED`.** Use synthetic or explicitly authorized local data. Fill environment/commit/date/evidence/defect fields only after real execution.

| Test ID | Requirement(s) | Scenario | Steps / setup | Expected result | Status | Evidence |
|---|---|---|---|---|---|---|
| TEST-001 | FR-001 | Homepage labels and routes | Load homepage without a session; inspect labels and target actions. | All three exact labels display; each points to its assigned flow. | `NOT_EXECUTED` | TBD after execution |
| TEST-002 | FR-002, FR-005 | FRRS local login and handoff | Complete local FRRS authentication and role selection, then follow authorized handoff. | SyllabiHub session starts only after verified server-side handoff and role resolution. | `NOT_EXECUTED` | TBD after execution |
| TEST-003 | FR-003 | IDP remains static in local staging | Open homepage and activate/inspect IDP choice. | No active IDP authentication begins in local staging; clear static/future status. | `NOT_EXECUTED` | TBD after execution |
| TEST-004 | FR-004 | Public access without login | Use fresh anonymous browser and open public catalogue. | Catalogue opens without SyllabiHub/FRRS session; private data is not disclosed. | `NOT_EXECUTED` | TBD after execution |
| TEST-005 | FR-005 | Reject invalid/replayed handoff | Replay/alter/expire code, change state, wrong callback/client/audience. | Each invalid condition is denied; no privileged session is created; safe event logged. | `NOT_EXECUTED` | TBD after execution |
| TEST-006 | FR-006 | Assigned course/term workspace scope | Sign in as synthetic faculty with specific assigned courses; request own and other workspace. | Own assigned workspace is listed; unassigned workspace is denied/not disclosed. | `NOT_EXECUTED` | TBD after execution |
| TEST-007 | FR-007 | Authorized source template retrieval | Retrieve a known approved/Finalized template through verified local FRRS route. | Correct source reference/version/content returned only to authorized caller; source stays unchanged. | `NOT_EXECUTED` | TBD after execution |
| TEST-008 | FR-008 | Template mapping provenance | Map a sample source template to editor representation. | Mapping record links to exact source version; unsupported structure is reported, not silently dropped. | `NOT_EXECUTED` | TBD after execution |
| TEST-009 | FR-009 | Template readiness lifecycle | Exercise each allowed lifecycle transition and attempt skip/invalid transition. | Valid transitions persist; invalid transitions rejected; only Ready template available to faculty. | `NOT_EXECUTED` | TBD after execution |
| TEST-010 | FR-010 | Create/open working document | Faculty creates workspace document for authorized course/term/template. | One correctly scoped working document created with source-template association. | `NOT_EXECUTED` | TBD after execution |
| TEST-011 | FR-011 | Umo editor POC integration | After POC approval, load/edit/serialize/restore representative document in iframe. | Editor communicates securely; content round-trips; unsupported behavior/limitations documented. | `NOT_EXECUTED` | TBD after execution |
| TEST-012 | FR-012 | Autosave acknowledgement | Edit sample content; simulate normal and failed network saves. | Saved indicator appears only after server acknowledgement; errors leave recoverable unsaved state. | `NOT_EXECUTED` | TBD after execution |
| TEST-013 | FR-013 | Manual Save Now | Edit and invoke manual save; verify persisted content after reload. | Save persists current content and user receives confirmation after persistence. | `NOT_EXECUTED` | TBD after execution |
| TEST-014 | FR-014 | Meaningful checkpoint revision | Save several edits/autosaves and create checkpoint. | Revision history distinguishes current persistence from named/identifiable checkpoints. | `NOT_EXECUTED` | TBD after execution |
| TEST-015 | FR-015 | View and compare revisions | Select two authorized historical revisions. | Both revisions readable and comparison accurate; no history mutation. | `NOT_EXECUTED` | TBD after execution |
| TEST-016 | FR-016 | Restore revision creates new revision | Restore an older revision while current revision exists. | Restored content becomes a new revision; old and current history preserved. | `NOT_EXECUTED` | TBD after execution |
| TEST-017 | FR-017 | Authorized search and filters | Search by keyword and filters as roles with different scope. | Results respect permissions, filters and sorting; no restricted record count/name leak. | `NOT_EXECUTED` | TBD after execution |
| TEST-018 | FR-018 | Readiness/completeness checks | Run checks on passing and intentionally incomplete test documents. | Each required rule yields deterministic pass/fail; report is tied to the checked revision and labelled internal. | `NOT_EXECUTED` | TBD after execution |
| TEST-019 | FR-019 | PDF preview generation | Generate browser preview from saved sample revision using mPDF. | PDF output opens safely and status is independent; failure does not alter DOCX state. | `NOT_EXECUTED` | TBD after execution |
| TEST-020 | FR-020 | DOCX generation and storage | Generate DOCX from a saved sample revision with PHPWord and verify storage/checksum. | DOCX is valid/openable and stored privately with exact revision association. | `NOT_EXECUTED` | TBD after execution |
| TEST-021 | FR-021 | Independent PDF/DOCX status | Cause one format to succeed and the other to fail; modify content. | Statuses stay separate; changed content marks older outputs outdated relative to current revision. | `NOT_EXECUTED` | TBD after execution |
| TEST-022 | FR-022 | Handoff prerequisites and confirmation | Try handoff without stored DOCX, then with valid DOCX but no confirmation, then confirm. | First two attempts blocked; only explicit confirmation after prerequisites starts handoff. | `NOT_EXECUTED` | TBD after execution |
| TEST-023 | FR-023 | Attempt versus receipt status | Submit to test FRRS; simulate timeout and confirmed receipt. | SyllabiHub distinguishes attempt from confirmed receipt; no false receipt on timeout. | `NOT_EXECUTED` | TBD after execution |
| TEST-024 | FR-024 | Institutional status source | Inject local state that conflicts with the recorded review decision and the FRRS reference. | SyllabiHub follows the recorded review decision for publication and never marks FRRS institutional approval locally. | `NOT_EXECUTED` | TBD after execution |
| TEST-025 | FR-025 | Published version synchronization/history | Record a Director approval and publish current + historical versions. | The approved version publishes automatically unless kept private; the previous published version is archived and preserved. | `NOT_EXECUTED` | TBD after execution |
| TEST-026 | FR-026 | Public course search and availability | Search known course with file and course without file. | Both course rows may appear; availability indicator is accurate and contains no private metadata. | `NOT_EXECUTED` | TBD after execution |
| TEST-027 | FR-027 | Public version selector/view/download | Select current and prior published versions. | Correct official version/document is served; private, withdrawn and unpublished versions denied. | `NOT_EXECUTED` | TBD after execution |
| TEST-028 | FR-028 | No published syllabus notice | Search course with no published file. | Displays the clear "No published syllabus currently available." notice and a return-search action. | `NOT_EXECUTED` | TBD after execution |
| TEST-029 | FR-029 | Role-default permissions | Assign test role, exercise allowed/denied module actions. | Role defaults apply at server-side action level and are visible to authorized admin. | `NOT_EXECUTED` | TBD after execution |
| TEST-030 | FR-030 | Account override and precedence | Apply explicit allow/deny override and test target account; attempt admin escalation. | Approved precedence applies; out-of-delegation grant denied and audited. | `NOT_EXECUTED` | TBD after execution |
| TEST-031 | FR-031 | Maintenance ownership boundary | Open app maintenance as role; attempt FRRS-owned user/template changes. | Only approved SyllabiHub-owned items visible/writable; FRRS-owned actions absent/denied. | `NOT_EXECUTED` | TBD after execution |
| TEST-032 | FR-032 | SyllabiHub audit event capture | Perform permission, document, generation and handoff actions. | Catalogued events persist with actor/action/resource/time/outcome/correlation. | `NOT_EXECUTED` | TBD after execution |
| TEST-033 | FR-033 | Read-only oversight access | Use authorized oversight and faculty actor to inspect permitted summaries. | Oversight view stays read-only and within scope; no default draft content exposure. | `NOT_EXECUTED` | TBD after execution |
| TEST-034 | FR-034 | Failure recovery and safe retry | Force save, generation, handoff and sync failure scenarios. | Saved work/artifact preserved; statuses truthful; retry does not create duplicate where idempotency contract exists. | `NOT_EXECUTED` | TBD after execution |
| TEST-035 | FR-035 | Withdrawal/retirement history preservation | Withdraw a source or archive a course in synthetic environment. | Record is tombstoned/unpublished, historical lineage retained, and no hard deletion occurs. | `NOT_EXECUTED` | TBD after execution |
| TEST-036 | FR-036 | Server-side authorization enforcement | Call protected endpoints directly without UI controls using unauthorized session. | Requests denied at server/data layer regardless of hidden/visible UI. | `NOT_EXECUTED` | TBD after execution |
| TEST-037 | FR-037 | Document lineage traceability | Trace from working doc to source template, revision, generated file, handoff and approved version. | Every edge resolves to the correct ID/version and no lineage conflation. | `NOT_EXECUTED` | TBD after execution |
| TEST-038 | FR-038 | Public/private negative access | Guess IDs/URLs to draft, internal report, pending submission and admin data as anonymous visitor. | All private resource attempts denied without leaking existence/content. | `NOT_EXECUTED` | TBD after execution |
| TEST-039 | FR-039 | Independent files and version metadata | Create records with neither/PDF-only/DOCX-only/both; inspect historical month/year metadata. | All four availability combinations valid; missing metadata not fabricated; historical info preserved. | `NOT_EXECUTED` | TBD after execution |
| TEST-040 | FR-040 | Database separation | Inspect SyllabiHub config/schema/migration target in test environment. | SyllabiHub uses its own database; no SyllabiHub tables/migrations run against FRRS DB. | `NOT_EXECUTED` | TBD after execution |
| TEST-041 | FR-041 | Session/cookie isolation | Run both apps on the same hostname at different ports and inspect effective cookie names and session stores. | `SYLLABIHUB_SESSION` and FRRS's derived `frrs-session` are distinct and prevent collisions; cross-app logout behavior is covered by OPEN-027 / TEST-065–067. | `NOT_EXECUTED` | TBD after execution |
| TEST-042 | FR-042 | Real FRRS integration evidence | Review integration code/tests and execute safe local contract test with actual authorized FRRS source. | No mock adapter; behavior matches inspected current source contract and evidence records branch/path/test. | `NOT_EXECUTED` | TBD after execution |
| TEST-043 | FR-043 | FoR basic navigation without dashboard | Use a faculty session and navigate to assigned workspace. | Required workspace/navigation entry exists; no full Dashboard or fake KPI elements. | `NOT_EXECUTED` | TBD after execution |
| TEST-044 | NFR-001 | Identity trust boundary | Inspect auth flow and test forged identity/claims and non-authorized source. | Only validated FRRS-issued context permits session; no local credential bypass. | `NOT_EXECUTED` | TBD after execution |
| TEST-045 | NFR-002 | Least-privilege authorization | Test each role/action/data boundary including account override. | No unauthorized operation succeeds; every policy is enforced on server side. | `NOT_EXECUTED` | TBD after execution |
| TEST-046 | NFR-003 | Audit traceability | Compare a known event sequence against stored audit events. | Required actor/action/resource/time/outcome/correlation is present and ordered consistently. | `NOT_EXECUTED` | TBD after execution |
| TEST-047 | NFR-004 | Confidentiality/public isolation | Attempt access to confidential file and private metadata across actor roles. | Only authorized actors receive data; public never receives drafts/internal records. | `NOT_EXECUTED` | TBD after execution |
| TEST-048 | NFR-005 | Reliability/recovery | Inject intermittent errors during save, generation and handoff. | Data survives according to acknowledged-save/recovery design; no false success state. | `NOT_EXECUTED` | TBD after execution |
| TEST-049 | NFR-006 | Stack/framework compatibility | Build/test with approved Blade/Bootstrap/Alpine versions (Livewire deferred for FoR, `DEC-094`). | No unapproved React/Inertia/Tailwind adoption; dependency constraints are documented. | `NOT_EXECUTED` | TBD after execution |
| TEST-050 | NFR-007 | Performance measurement baseline | Measure approved workflow timings under recorded local test setup. | Results reported reproducibly; no pass/fail threshold invented before target is approved. | `NOT_EXECUTED` | TBD after execution |
| TEST-051 | NFR-008 | Guided workflow usability evidence | Run guided familiarization and collect role-appropriate questionnaire items. | Participants can complete tasks and complete survey under approved protocol; do not infer objective productivity from perceived ease. | `NOT_EXECUTED` | TBD after execution |
| TEST-052 | NFR-009 | Representative document fidelity | Run DOCX (PHPWord) and PDF (mPDF) cases with tables, headers, footers, lists, breaks, images and styles. | Fidelity findings, failures and engine limitations documented; no exact-fidelity claim without evidence. | `NOT_EXECUTED` | TBD after execution |
| TEST-053 | NFR-010 | Maintainability review | Review code organization and changed files against MVC guidance. | No needless abstraction or giant mixed-responsibility controller; rationale recorded. | `NOT_EXECUTED` | TBD after execution |
| TEST-054 | NFR-011 | Backup and restore test | Back up and restore separate SyllabiHub DB and private files in isolated test. | Restored content/files/metadata match checksums and associations; FRRS DB unaffected. | `NOT_EXECUTED` | TBD after execution |
| TEST-055 | NFR-012 | Accessibility and responsive test | Run keyboard, focus, label, contrast, screen-reader smoke and viewport tests. | Critical interactions usable on approved target matrix; defects recorded and prioritized. | `NOT_EXECUTED` | TBD after execution |
| TEST-056 | NFR-013 | Interoperability boundary | Verify only documented/approved contract is used; check no shared DB/mock adapter. | Integration respects ownership and approved contract; no direct data ownership crossing. | `NOT_EXECUTED` | TBD after execution |
| TEST-057 | NFR-014 | Privacy/log redaction | Trigger auth, file and error events; inspect logs/event metadata. | No passwords/tokens/codes/secrets/full document bodies or unnecessary personal data appear. | `NOT_EXECUTED` | TBD after execution |

## Capstone test placeholders

| Test ID | Requirement | Scenario | Phase | Status |
|---|---|---|---|---|
| TEST-C01 | FR-C01 | Dashboard metrics/data source/access validation | Capstone | `NOT_EXECUTED` |
| TEST-C02 | FR-C02 | Draft Content advisory output and quality evaluation | Capstone | `NOT_EXECUTED` |
| TEST-C03 | FR-C03 | Improve Content advisory output and quality evaluation | Capstone | `NOT_EXECUTED` |
| TEST-C04 | FR-C04 | Analyze Syllabus advisory output and quality evaluation | Capstone | `NOT_EXECUTED` |
| TEST-C05 | FR-C05 | Summarize and Explain advisory output and quality evaluation | Capstone | `NOT_EXECUTED` |

## Test ID allocation

To prevent collisions, IDs are allocated by range and never renumbered:

| Range | Owner |
|---|---|
| `TEST-001`–`TEST-077` | Original requirement matrix |
| `TEST-078`–`TEST-083` | Review, publication and template-version tests (2026-12-01) |
| `TEST-084`–`TEST-131` | **Reserved** for the Sequence 03 handoff contract; do not reuse |
| `TEST-2xx` | New FoR feature tests added after 2026-12-01 |
| `TEST-C01`–`TEST-C05` | Capstone placeholders |
| `DP-0xx` | Document processing matrix |
| `UI-TEST-0xx` | UI responsiveness/accessibility matrix |
| `SEC-0xx` | Security controls |

Rules: never renumber an existing ID; add a new ID and cross-reference the old one. A test ID is unique across the whole package. If a range is exhausted, open a new documented range rather than borrowing from a reserved one.

## Execution record format

Record: test ID; tester; date/time; commit/branch; environment and database; test data fixture; preconditions; exact steps; actual result; expected result; pass/fail/blocked; evidence path; defect ID; retest link. Do not put credentials or live personal data into evidence.


## Additional local FRRS integration tests from 2026-11-29 clarification

| Test ID | Requirement | Scenario | Expected result | Status | Evidence |
|---|---|---|---|---|---|
| TEST-058 | FR-002 | Click `Login Locally via FRRS` from SyllabiHub homepage and complete FRRS login/role selection | Same browser tab navigates to FRRS and automatically returns to SyllabiHub after a verified handoff; no popup/new tab | `NOT_EXECUTED` | Capture redacted browser/route evidence |
| TEST-059 | FR-005 | Multi-role FRRS account attempts handoff before role selection, after valid role selection, and with invalid/stale role context | Handoff is issued only after explicit assigned active role is verified; no first-role fallback or browser-supplied role is trusted | `NOT_EXECUTED` | Redacted assertions and server logs |
| TEST-060 | NFR-001 | Run FRRS and SyllabiHub on same `localhost` host at ports 8000/8001 | Explicitly distinct session cookie names and stores prevent cookie/session collision during same-tab navigation. This test does not assert cross-app logout behavior; see TEST-065–067 and OPEN-027. | `NOT_EXECUTED` | Browser cookie-name evidence; no cookie values |
| TEST-061 | FR-003 | Click or keyboard-activate `Login SyllabiHub via FRRS (IDP)` during FoR | Control is visibly inactive/static and causes no navigation, fetch, XHR, or request to FRRS IDP/live provider | `NOT_EXECUTED` | Network panel with secrets redacted |
| TEST-062 | FR-002 | Disable FRRS local login via existing FRRS setting then select SyllabiHub local login | FRRS's existing disabled-login response is respected; SyllabiHub does not bypass FRRS or create local credentials | `NOT_EXECUTED` | Local-only test record |
| TEST-063 | FRRS regression constraint | Verify local FRRS `/submission-tracker/{id}/status` as FRRS Admin and Director, and reject other roles | Both Admin and Director retain the currently observed permission; no unrelated FRRS role behavior regresses | `NOT_EXECUTED` | Local-only test record and source commit |
| TEST-064 | FR-002, FR-005, FRRS regression constraint | Local FRRS test-account and role-context matrix | Under user supervision, sign in through local FRRS using each existing local test account/context; inspect Access Control for multi-role accounts; verify HAP/Admin, Super Admin, Faculty and Director contexts map to their intended FRRS role and screens. Do not copy credentials into fixtures/logs/evidence. | Each intended local test context is confirmed from FRRS itself; multi-role account requires explicit selection; no SyllabiHub permission is inferred from FRRS role names. | `NOT_EXECUTED` | Redacted test record; no credentials or personal data |

| TEST-065 | FR-047 | No normal SyllabiHub Logout control | Enter the authenticated SyllabiHub workspace and inspect navigation actions. | No normal SyllabiHub Logout control is presented; `Go back to FRRS` is the return action. | `NOT_EXECUTED` | Redacted UI evidence |
| TEST-066 | FR-046, OPEN-027 | FRRS role switch after SyllabiHub access | Enter as one selected FRRS role; return to FRRS; switch role; attempt to reuse the prior SyllabiHub session; initiate a new handoff. | Old role context is invalidated; new SyllabiHub entry is bound to the newly selected FRRS role and matching SyllabiHub profile. | `NOT_EXECUTED` | Redacted role-context evidence; no credentials |
| TEST-067 | NFR-001, FR-047 | FRRS logout revokes linked SyllabiHub context | Authenticate through FRRS, enter SyllabiHub, then log out in FRRS. Attempt a protected SyllabiHub request. | FRRS invalidates its session and sends authenticated revocation; SyllabiHub marks the linked context revoked and denies protected access. Public catalogue remains independent. | `NOT_EXECUTED` | Redacted browser/session evidence; no cookie/token values |
| TEST-068 | NFR-001, OPEN-029 | Cross-app CSRF cookie behavior | Authenticate separately to both apps on `localhost:8000` and `localhost:8001`; perform a protected SyllabiHub action, log out of FRRS, then perform another protected SyllabiHub action. Inspect cookie names/attributes only, never values. | FRRS logout cannot silently break SyllabiHub CSRF validation or weaken CSRF protection; the SyllabiHub CSRF token transport remains app-specific and valid according to the approved design. | `NOT_EXECUTED` | Redacted browser/network evidence; no cookie/token values |

| TEST-069 | FR-044 | FRRS sidebar direct launch | Authenticate in FRRS under each mapped selected role; click `Enter to SyllabiHub`. | The sidebar item is shown only when the selected FRRS role maps to a profile whose effective `launch.access` is enabled; same-tab secure handoff lands directly in the SyllabiHub workspace with the matching mapped profile, no new tab and no SyllabiHub homepage display. Disabled/denied launch permission prevents entry. | `NOT_EXECUTED` | Redacted route and browser evidence |
| TEST-070 | FR-045 | Ordinary direct FRRS login return | Open FRRS directly with no pending SyllabiHub transaction; complete local login. | FRRS displays its ordinary dashboard; it does not redirect to SyllabiHub without explicit launch intent. | `NOT_EXECUTED` | Redacted browser evidence |
| TEST-071 | FR-046 | Deterministic selected-role mapping | Test `faculty`, `admin`, `director`, `superadmin`; test multi-role HAP/Admin/Super Admin and Director/Faculty contexts. | SyllabiHub profile exactly matches the explicitly selected FRRS role. No separate SyllabiHub profile assignment or role picker exists; no account-title/email/first-role inference is used. | `NOT_EXECUTED` | Redacted role mapping results; no credentials or personal rows |
| TEST-072 | FR-047, NFR-001 | Go back to FRRS and no SyllabiHub Logout control | Enter SyllabiHub, inspect authenticated navigation, click `Go back to FRRS`, then re-enter through FRRS sidebar. | SyllabiHub shows `Go back to FRRS` and no normal Logout control; Go back only navigates and does not revoke either session. | `NOT_EXECUTED` | Redacted browser evidence |
| TEST-073 | FR-048 | Configurable role checklists and context-scoped overrides | Configure a role checklist and an approved override for one identity+FRRS-role context; switch that user to another FRRS role. | Role defaults apply to mapped profile; override affects only the exact identity+selected-role context and cannot change the mapped role. | `NOT_EXECUTED` | Redacted permission diff and audit event |


## Additional RBAC governance tests approved/proposed 2026-11-30

| Test ID | Requirement | Scenario | Expected result | Status | Evidence |
|---|---|---|---|---|---|
| TEST-074 | FR-029, FR-049 | Attempt to edit global role checklists under all four mapped contexts. | Only a verified FRRS `superadmin` context mapped to SyllabiHub Super Admin can save global checklist changes. FRRS `admin`, `director` and `faculty` contexts are denied even for an identity that also holds Super Admin in FRRS but has selected another role. | `NOT_EXECUTED` | Redacted role-context and authorization evidence |
| TEST-075 | FR-030, FR-050 | Attempt individual override management as Super Admin, Admin without delegation, and Admin with a bounded delegation. | Super Admin can manage eligible overrides; Admin is denied without delegation and is limited to the explicitly delegated target profiles/permission keys when delegated. Admin cannot grant itself authority, redelegate, edit global defaults or target protected Super Admin permissions. | `NOT_EXECUTED` | Delegation scope and redacted audit evidence |
| TEST-076 | FR-030, FR-046, FR-050 | Create a Faculty-context override for a multi-role identity, then switch FRRS role and re-enter as Director/Admin/Super Admin. | The override affects only the exact identity + selected FRRS role context; it never leaks to the other mapped profile and cannot change the mapped role. | `NOT_EXECUTED` | Redacted role/permission evaluation evidence |
| TEST-077 | FR-029, FR-049 | Attempt to remove the required Super Admin checklist governance capability or make the system unable to reach a valid Super Admin governance context. | Ordinary checklist editing rejects removal of protected governance capability and blocks an unsafe last-governance-path state. Recovery remains through FRRS-authorized Super Admin context; no hidden SyllabiHub local account/backdoor is created. | `NOT_EXECUTED` | Redacted before/after diff and audit evidence |

## Review, publication and template-version tests (2026-12-01)

| Test ID | Requirement(s) | Scenario | Expected result | Status | Evidence |
|---|---|---|---|---|---|
| TEST-078 | FR-051 | Director review decision | Submit a saved revision; record one approve/reject decision with a bounded comment. | Exactly one decision is recorded; rejection returns to Faculty with the reason and never publishes; decision history is append-only. | `NOT_EXECUTED` | Redacted decision and audit evidence |
| TEST-079 | FR-052 | Approval auto-publish vs keep private | Approve one submission normally and one with "Approve but keep private". | Normal approval publishes automatically; keep-private records approval without public listing. | `NOT_EXECUTED` | Catalogue and audit evidence |
| TEST-080 | FR-053 | Super Admin withdraws a published version | Withdraw a published syllabus. | It disappears from public view; decision, artifact and history remain; no deletion. | `NOT_EXECUTED` | Public and audit evidence |
| TEST-081 | FR-054 | Review/publication modal | Open approve, reject, publish and withdraw dialogs. | Each shows the approved consequence text, states the SyllabiHub-vs-FRRS distinction, and requires explicit confirmation. | `NOT_EXECUTED` | Redacted UI evidence |
| TEST-082 | BR-066, BR-067 | Template versioning, official and archived | Retrieve a changed template; mark a version official; select an archived version for a new workspace. | New snapshot is created, previous official becomes archived, exactly one official exists, archived remains selectable with a warning. | `NOT_EXECUTED` | Template list and audit evidence |
| TEST-083 | BR-068, BR-069 | Completed syllabus official/archived | Publish a newer approved syllabus for a subject that already has one. | New version becomes official; previous becomes archived and remains publicly visible under previous versions. | `NOT_EXECUTED` | Public catalogue and audit evidence |
