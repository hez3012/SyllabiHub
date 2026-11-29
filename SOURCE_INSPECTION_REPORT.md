---
title: "Handoff v2 Source Inspection Report"
status: "CONFIRMED_WITH_LIMITATIONS"
phase: "FoR + Capstone"
reviewed: "2026-11-30"
sources:
  - "SyllabiHub - Chapter 1 [Draft v5].pdf"
  - "SyllabiHub - Chapter 2 [Draft v5].pdf"
  - "SyllabiHub - Chapter 3 [Draft v7].pdf"
  - "SyllabiHub Research Handoff v1 original ZIP"
  - "SyllabiHub New Conversation Pack original ZIP"
  - "Documentation Blueprint Addendum UPDATED original ZIP"
  - "User-supplied FRRS(2).zip, branch syllabihub-integration, commit 8fe46d7"
  - "User-supplied FRRS staging database backup, 2026-11-24"
  - "User-supplied updated Chapter 1 Study Context and Participants screenshot"
  - "User confirmations and RBAC/authentication decisions through 2026-11-30"
related:
  - "02_GOVERNANCE_AND_DECISIONS/01_SOURCE_AUTHORITY_AND_EVIDENCE_REGISTER.md"
  - "02_GOVERNANCE_AND_DECISIONS/04_OPEN_QUESTIONS_RISKS_AND_UNVERIFIED_ITEMS.md"
  - "02_GOVERNANCE_AND_DECISIONS/06_LOCAL_FRRS_DISCOVERY_AND_USER_CLARIFICATIONS_2026-11-29.md"
  - "QUALITY_GATE_REPORT.md"
---

# Source Inspection Report

## Executive summary

The final Chapters 1–3, Handoff v1, the updated conversation pack, the complete Documentation Blueprint Addendum and the four process/framework diagrams were inspected. In follow-up, the user supplied the actual local FRRS source archive `FRRS(2).zip`, a staging database backup and a corrected Chapter 1 participant excerpt. The local FRRS source was inspected read-only at branch `syllabihub-integration`, commit `8fe46d7`. All four FRRS role walkthrough videos were visually reviewed across their complete timelines using approximately two-second frame sampling (476 frames total); narration was not continuously transcribed. The user subsequently confirmed the direct FRRS-selected-role authority model, RBAC checklist governance, separate-project first sequence and the detailed local navigation/session behavior.

This report separates (a) verified local source behavior, (b) user-confirmed local workflow decisions, (c) proposed authentication design and (d) items that remain unverified. The FRRS archive contains `.env` and is not redistributed. No credentials or secret values are reproduced. No SyllabiHub or FRRS application code was changed and no test was executed.

## Research and project source inspection

| Source | Inspection performed | Use in Handoff v2 | Limitation |
|---|---|---|---|
| Chapter 1 v5 PDF (27 pages) | Full extracted text reviewed; conceptual framework and relevant workflow pages inspected visually. | Research problem, scope, framework, actors, intended functions and system boundaries. | The supplied v5 copy contains a contradictory sentence in §1.5: faculty are described as primary respondents, then faculty are also said to be excluded. User later supplied a corrected excerpt; original PDF remains unchanged. |
| Chapter 2 v5 PDF (11 pages) | Full text and page images reviewed. | Literature basis for digital document management, AI-output evaluation, selected ISO/IEC 25010:2023 characteristics and TAM. | Literature supports research framing; it does not establish implementation details or APIs. |
| Chapter 3 v7 PDF (17 pages) | Full text reviewed, including population, sample planning, instruments, system development, testing, analysis and ethics. | Methodology, 65-person population, 39-faculty target, HAP participation and evaluation measures. | Does not establish FRRS code behavior. Its respondent description aligns with the user's later corrected Chapter 1 excerpt. |
| Updated Chapter 1 Study Context and Participants screenshot | Text visually inspected. | Latest wording: 65-person population (64 faculty + 1 HAP); faculty primary respondents; students excluded from questionnaire evaluation; public access assessed technically. | Passage-level supplemental evidence, not a complete revised Chapter 1 PDF. |
| Handoff v1 original ZIP | Archive inventory, root instructions, context and supporting Markdown/PDF records reviewed; complete ZIP retained unchanged. | Historical project decisions, approved records, discovery evidence and original video assets. | Older conflicting statements remain historical where superseded by newer decisions. |
| New Conversation Pack ZIP | All four Markdown files reviewed. | Latest consolidated context, local environment history, FRRS boundary, approved technical direction and task sequence. | The pack contains prior source statements that must be checked against actual source. |
| Documentation Blueprint Addendum UPDATED ZIP | All nine Markdown files read, including complete file tree, root `AGENTS.md` specification, IDs and quality gate. | Required documentation architecture and OpenCode operating instructions. | Blueprint specifies documentation and workflow; it does not replace project approvals or source verification. |
| Conceptual Framework v6 PNG | Visually inspected. | IPO + feedback model. | Research framework, not the system architecture. |
| Current Process Flowchart v3.5 PNG | Visually inspected. | Existing Google Drive/Messenger workflow and pain points. | Historical business-process evidence. |
| Proposed Process Flowchart v5 Part 1 PNG | Visually inspected. | HAP template setup, faculty work, authoring/revisions, advisory AI placeholder, roles and readiness. | AI functionality is deferred to Capstone by later phase decision. |
| Proposed Process Flowchart v5.1 Part 2 PNG | Visually inspected. | Readiness checks, independent PDF/DOCX results, DOCX-required handoff, FRRS receipt/review/approval, retry and public browsing. | Flowchart does not prove the relevant FRRS routes or integrations already exist. |
| Approved Discussions B, C, D, E, F, H, I | All seven supplied PDFs read; workflow/decision sections compared. | Template sync, faculty workflow, revisions, AI direction, search, document output and evaluation. | Later FoR/Capstone boundary supersedes earlier AI sequencing. |
| Other Handoff v1 discovery records | Relevant interview guide, preliminary analysis, meeting notes, transcripts and read-only FRRS repository guidance inspected. | Stakeholder context, terminology and historical discovery decisions. | Preliminary/discovery material is not stronger than final chapters or later approvals. |

## Actual local FRRS source inspection

### Snapshot identity and safety

| Item | Finding | Qualification |
|---|---|---|
| Source archive | `FRRS(2).zip` | Supplied by user; includes `.env`; not included in Handoff v2. |
| Git branch | `syllabihub-integration` | Read from archive Git metadata. |
| Commit | `8fe46d7` — `Update frontend dependencies` | Snapshot baseline only; OpenCode must compare the current working checkout for drift. |
| Backend | Laravel 12; PHP constraint `^8.2` | `composer.json`; do not assume this is the SyllabiHub stack version. |
| Frontend | React + Inertia.js | FRRS frontend implementation; do not transplant to SyllabiHub without a new decision. |
| Routes | `routes/web.php`; no `routes/api.php` in this snapshot | Relevant local browser routes were inspected. |
| Safe local `.env` facts | `APP_ENV=local`; `APP_URL=http://localhost`; `DB_DATABASE=frrs_staging_copy`; `SESSION_DRIVER=database`; `MAIL_MAILER=log` | Secret values were not read or reproduced. `APP_URL` lacks the observed runtime port. |
| Cookie setting | `SESSION_COOKIE` is unset | Laravel derives the default cookie name from `APP_NAME`; explicit unique names are recommended for the two apps. |
| IDP environment | Expected `IDP_*` keys are absent by the user's deliberate decision | The user confirms the local FRRS IDP control is static/nonfunctional in this setup because API/environment configuration is omitted; controller/routes exist but no local end-to-end provider flow is configured. Do not restore values or call live IDP during FoR. SyllabiHub's IDP button is independently static. |
| FLSS environment | FLSS-related keys exist | Values were not inspected; no FLSS call was made. |

### Existing local authentication and role behavior

The following was found in the reviewed local source snapshot:

- `GET /login` is controlled by `SystemSetting::isLocalLoginEnabled()` and presents the local login path when enabled.
- `POST /login` routes to `AuthController::frrsLogin`.
- Successful local authentication regenerates the FRRS session and loads the account's assigned role records.
- A single-role account can have its role context established automatically; a multi-role account is sent to `/access-control`.
- `POST /select-role` validates the chosen role against the authenticated user's assigned roles and stores `active_role_id` in the FRRS session.
- `POST /switch-role` supports switching the active role context.
- `RoleMiddleware` checks the active role context for protected route groups.
- `User::getActiveRoleAttribute()` has a first-assigned-role fallback if a valid active session context is unavailable. Do not trust that fallback for a SyllabiHub handoff. FRRS must explicitly verify a selected, still-assigned role before issuing a handoff code.
- Existing FRRS IDP routes include `/auth/authorize`, `/auth/redirect` and `/auth/callback`. This does not mean the SyllabiHub IDP path is available during FoR.
- No SyllabiHub-specific launch, authorization-code issuance, callback or handoff redemption route was found. The FRRS-to-SyllabiHub launch is a new task for OpenCode.

Relevant local source paths: `routes/web.php`; `app/Http/Controllers/AuthController.php`; `app/Http/Controllers/IDPController.php`; `app/Http/Middleware/RoleMiddleware.php`; `app/Models/User.php`; `app/Models/SystemSetting.php`; `config/session.php`; `config/services.php`; `composer.json`; `resources/js/pages/welcome.tsx`.

### FRRS logout cookie behavior

The reviewed `app/Http/Controllers/AuthController.php` logout paths expire the configured FRRS session cookie and also queue expiration for cookies named `op_access_token`, `op_refresh_token`, `oauth_state` and `XSRF-TOKEN`, while setting a short-lived `just_logged_out` marker. These are cookie-name observations only; cookie/token values were not copied into this report. Since the browser cookie host is shared by FRRS `localhost:8000` and SyllabiHub `localhost:8001`, SyllabiHub must verify whether its own Laravel/Livewire CSRF mechanism would be affected by FRRS expiring the default `XSRF-TOKEN` cookie. Distinct session-cookie names alone do not prove complete cookie isolation. Track under `OPEN-029` / `TEST-068`; do not change FRRS logout or disable CSRF as a shortcut.

### Local authentication diagnostic logging observation

Some existing FRRS authentication/IDP code contains detailed diagnostic logging. The user clarified that this verbosity was intentional for local troubleshooting and that inspection access will be authorized by the user and Kuya Norlan. This review inspected the source logging statements, not runtime log values. When authorized, OpenCode may inspect only the local diagnostic evidence needed to understand the flow; it must not copy raw authorization codes, access/refresh tokens, cookies, secrets, full provider claims or unnecessary personal data into this handoff, prompts, screenshots, committed logs or reports. The user has agreed that the logging/security concerns will be addressed during the OpenCode work. Any change to FRRS logging code still requires the FRRS-change approval gate; SyllabiHub's own logs must be redacted by design.

### FRRS permissions and role boundaries

FRRS role identifiers visible in the source include `superadmin`, `admin`, `director` and `faculty`. HAP appears as an administrative module/context rather than a separate FRRS role identifier in the inspected routes. The user later approved a direct selected-role mapping: `superadmin` → SyllabiHub Super Admin; `admin` → SyllabiHub Admin (HAP context where applicable); `director` → SyllabiHub Director; `faculty` → SyllabiHub Faculty. The mapping is a project decision, not a behavior implemented in this FRRS snapshot.

`routes/web.php` contains a protected `PATCH /submission-tracker/{id}/status` route guarded by `auth` and `role:admin,director`. Both FRRS Admin and FRRS Director can update submission statuses in this local snapshot. Do not characterize the FRRS Director as read-only. SyllabiHub may separately define a narrower read-only Director/oversight role under its own RBAC, but that policy remains subject to approval.

### Local testing accounts and database backup

The user confirms the local test identity/role-selection mapping: the HAP identity can select FRRS `admin` or `superadmin`; the Director identity can select FRRS `director` or `faculty`; the Faculty identity selects `faculty`. Credentials were supplied in conversation but are deliberately excluded from documentation, source fixtures, prompts and reports. Use the existing local FRRS login and role-selection UI under the user's supervision; do not infer the active context from a title or email.

The user-supplied 2026-11-24 staging SQL backup was inspected structurally and in aggregate only. It contains core tables such as `users`, `roles`, `role_user`, `sessions`, `system_settings` and `audit_logs`. Aggregate snapshot: 85 user rows, 89 role-user assignments, 4 multi-role accounts; role assignments reported as 82 faculty, 2 superadmin, 2 admin and 3 director. The user additionally confirmed that the HAP local test identity can select Admin or Super Admin in FRRS, the Director local test identity can select Director or Faculty, and the Faculty local test identity selects Faculty. No usernames, emails, password/hash, session payload or personal record are emitted in this package. The backup is test-environment evidence, not the Chapter 3 respondent population and not proof of current live database counts. It is not included in Handoff v2.

## Four FRRS role walkthrough videos

All four role walkthroughs embedded in Handoff v1 were visually reviewed across their full timelines using approximately two-second frame sampling. The narration was not continuously transcribed. Observed UI workflow evidence:

| Role video | Duration | Frames reviewed | Main visible workflow areas |
|---|---:|---:|---|
| Faculty Users | 4:34 | 137 | Faculty dashboard/summary; requirement and submission listings; file picker; upload progress and completion notices; status/feedback and revision-related panels; archived files; charts/summary cards. |
| Head of Academic Programs (HAP) | 5:02 | 151 | Administrator dashboard; template/requirement management lists; create/edit template/course or syllabus-related forms; academic/schedule configuration; submission review and approve/decline dialogs; metrics and summaries. |
| Super Admin | 4:13 | 126 | System usage dashboard; user management/role-related actions; configuration and authentication/security settings; maintenance toggles; database backup/recovery page and saved backup packages. |
| University Director | 2:05 | 62 | Director dashboard and metrics; graphs; submission/requirement listings; report/document views; local file-open/download activity. |

These are useful for screen-level and workflow-context discovery. A sampled video frame does not prove backend validation, current route names, permission enforcement or state changes. Those must be verified against the current local FRRS source and live local tests when authorized. The video assets remain in the preserved Handoff v1 reference archive; Handoff v2 does not alter them.

## User-confirmed local launch and session arrangement

The latest homepage labels and behavior are:

1. `Login Locally via FRRS` — active during FoR; navigate in the same browser tab to local FRRS. After successful FRRS local authentication and required role selection, return automatically to SyllabiHub through a secure application-to-application handoff.
2. `Login SyllabiHub via FRRS (IDP)` — visible but static/inactive during FoR; it must not navigate or make any request to FRRS IDP routes or the live provider.
3. `Public View Access` — unauthenticated access to the public catalogue, restricted to official approved and publicly eligible versions.

The user-confirmed local run arrangement is FRRS via `php artisan serve` at `http://localhost:8000` and SyllabiHub via `php artisan serve --port=8001` at `http://localhost:8001`, in separate project processes/terminals but the same browser tab. Verify port availability and actual application URLs before use.

Important browser behavior: cookies are not isolated by port. Both applications on `localhost` share the browser cookie host scope. Configure distinct explicit cookie names (proposed: `FRRS_SESSION` and `SYLLABIHUB_SESSION`) and keep separate `APP_KEY`s, `.env` files, databases and session stores. The supplied FRRS `.env` has `APP_URL=http://localhost` (without the port) and no explicit `SESSION_COOKIE`; OpenCode must verify/correct app URL settings within the user's local setup before building redirects. Do not share session cookies or Laravel session storage.

## What is not verified / remaining source limitations

- The archive snapshot is commit `8fe46d7`; the current working tree on the user's PC must be compared for drift before implementation.
- The actual FRRS-to-SyllabiHub launch and one-time handoff are not implemented in the reviewed source. Route names, request/response fields, one-time code persistence, client authentication, callback semantics and revocation contract remain to be designed and approved.
- The desired logout/session behavior is approved: FRRS is the sole normal logout authority; `Go back to FRRS` is navigation only; FRRS logout and role/account-context changes revoke the linked SyllabiHub context; SyllabiHub validates FRRS context for protected requests and fails closed. The exact endpoints, response schema, cryptographic client authentication, durable retry/outbox, outage recovery and revalidation mechanics remain unimplemented and require a contract proposal/approval.
- The authority and data field that marks an officially approved syllabus as publicly eligible remain unverified; public exposure must fail closed until confirmed.
- The full corrected Chapter 1 PDF has not been supplied. The user-provided 2026-11-29 screenshot resolves the passage-level wording: 64 faculty + 1 HAP, faculty are primary respondents, students are excluded from questionnaire evaluation, and public-view functions are assessed technically. The original v5 PDF remains byte-identical and is retained as the frozen supplied copy; the screenshot is supplemental, not a replacement PDF.
- The user clarified that the separately mentioned `syllabihub-frontend-redesign (1).md` is not needed; current approved UI specifications in Handoff v2 are authoritative.
- Current SyllabiHub repository, `.env.example`, dependency manifests, database schema and actual runtime have not been provided/inspected.
- Umo Editor POC, DOCX import fidelity, PDF engine, storage provider, retention policy, upload size/type/scanner, target browser matrix, concurrency policy and production infrastructure remain open.

## Evidence and privacy rules

Do not include `FRRS(2).zip`, `.env`, local credentials, SQL backup or raw personal records in Handoff v2. Refer to source paths/revision without copying secret values. Treat `8fe46d7` as the inspected local archive baseline, not as proof of the current working tree or production. No SyllabiHub or FRRS code was edited and no live IDP, FLSS, production, SMTP or external storage calls were made during this review.


## Post-handoff decisions confirmed after source review (2026-11-29; expanded 2026-11-30)

The user clarified the local integration behavior after reviewing the earlier Handoff v2 package. The 30 November record `02_GOVERNANCE_AND_DECISIONS/07_AUTHENTICATION_AND_RBAC_DECISIONS_2026-11-30.md` is the current consolidated authority for these decisions.

- FRRS and SyllabiHub are separate project folders/repositories. SyllabiHub is a new project, not nested inside FRRS. They run as independent Laravel applications using `php artisan serve`; local ports are FRRS 8000 and SyllabiHub 8001, subject to runtime verification.
- Two same-tab authenticated entry paths exist: (A) SyllabiHub homepage `Login Locally via FRRS` → FRRS login/role selection → secure return to SyllabiHub workspace; (B) authenticated FRRS sidebar `Enter to SyllabiHub` → secure handoff → SyllabiHub workspace directly, bypassing the SyllabiHub homepage.
- A normal direct FRRS login remains on the FRRS dashboard unless a valid pending SyllabiHub Entry A transaction exists. The FRRS sidebar is an explicit Entry B launch intent.
- The explicitly selected FRRS active role maps directly and deterministically to the corresponding SyllabiHub role profile: `faculty` → Faculty; `admin` → Admin (HAP/academic-administration context); `director` → Director; `superadmin` → Super Admin. A multi-role person receives the profile and authority model for the role selected in the current FRRS session. Do not infer from person title/email or `getActiveRoleAttribute()`'s first-role fallback.
- Each mapped profile has a predefined, manually configurable module/action permission checklist. Individual overrides are scoped to stable external identity + selected FRRS role context. Only mapped SyllabiHub Super Admin can edit global role-default checklists. SyllabiHub Admin may manage account overrides only under explicit, bounded, revocable and audited Super Admin delegation. Exact per-action defaults, override conflict precedence and delegation details remain open before RBAC coding (`OPEN-030`, `OPEN-031`); these do not block Sequence 01.
- The local handoff uses the approved OAuth-style `state` validation and PKCE direction, a short-lived single-use authorization code and server-side redemption. Exact routes/payload/client authentication remain unimplemented and require source-based design and approval.
- SyllabiHub maintains its own session but depends on the linked FRRS authentication context. FRRS logout initiates authenticated back-channel revocation; SyllabiHub checks authoritative FRRS context validity on protected requests and fails closed if validity cannot be established. Role switching invalidates the old context and requires a new handoff.
- SyllabiHub has no normal Logout button. The authenticated UI offers `Go back to FRRS`, which is navigation only. Public catalogue access remains anonymous and independent.
- SyllabiHub Maintenance is independent of FRRS Maintenance. Approved control directions include workspace maintenance, workspace read-only mode, public catalogue maintenance, scheduled maintenance, notice and authorized bypass. Detailed operating parameters remain open.

These are approved directions/documentation decisions only. The inspected FRRS snapshot still has no SyllabiHub launcher/handoff/revocation endpoints. No application code has been edited and no integration tests have been executed.


## Confirmed authentication and RBAC governance decisions — 2026-11-30

The user confirmed that the explicitly selected FRRS role determines both the SyllabiHub mapped profile and its authority model. Examples: the HAP identity is SyllabiHub Admin while FRRS Admin is selected and SyllabiHub Super Admin while FRRS Super Admin is selected; the Director identity is SyllabiHub Faculty when FRRS Faculty is selected. There is no separate SyllabiHub role assignment or role selector.

The user approved nine permission checklist categories: Syllabus Workspace Management; Template and Document Management; Submission Handoff Monitoring; Academic Oversight and Review; User and Permission Management; Maintenance Management; Audit Trail Access; System Configuration; Public Catalogue Administration. Only mapped SyllabiHub Super Admin can edit global role-default checklists. Admin may manage account-level overrides only under explicit, bounded, revocable and audited Super Admin delegation. Individual overrides are scoped to stable external identity + selected FRRS role context. Protect the last usable Super Admin governance path; do not create a local-login backdoor.

The per-action checklist matrix in `03_REQUIREMENTS_AND_WORKFLOWS/07_RBAC_AND_PERMISSION_MATRIX.md` is a proposed starting configuration. Exact checkbox values and final allow/deny conflict precedence remain open until reviewed before RBAC implementation (`OPEN-030`); delegation schema/expiry and protected-key catalogue remain open (`OPEN-031`). These do not block Sequence 01, which is only folder and documentation Git setup. See `02_GOVERNANCE_AND_DECISIONS/07_AUTHENTICATION_AND_RBAC_DECISIONS_2026-11-30.md`.
