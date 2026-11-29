---
title: "Local FRRS Discovery and User Clarifications — 2026-11-29"
status: "CONFIRMED_WITH_PROPOSED_IMPLEMENTATION_DETAILS"
phase: "FoR M1/M2; IDP Capstone"
reviewed: "2026-11-29"
sources:
  - "User-supplied FRRS(2).zip; branch syllabihub-integration; commit 8fe46d7"
  - "User-supplied FRRS staging database backup, 2026-11-24 (structure and aggregate counts only)"
  - "User-provided updated Chapter 1 Study Context and Participants screenshot, 2026-11-29"
  - "SyllabiHub New Conversation Pack, 00_START_HERE_AND_MASTER_PROMPT.md"
  - "FRRS Faculty, HAP, Super Admin and University Director walkthrough videos retained in Handoff v1"
related:
  - "01_SOURCE_AUTHORITY_AND_EVIDENCE_REGISTER.md"
  - "02_APPROVED_DECISION_BASELINE.md"
  - "03_DECISION_LOG.md"
  - "04_OPEN_QUESTIONS_RISKS_AND_UNVERIFIED_ITEMS.md"
  - "../04_SYSTEM_ARCHITECTURE/05_AUTHENTICATION_HANDOFF_DESIGN.md"
  - "../04_SYSTEM_ARCHITECTURE/06_SESSION_LOGOUT_AND_REVOCATION.md"
  - "../09_DEVELOPMENT_OPERATIONS/01_LOCAL_DEVELOPMENT_SETUP.md"
---

# Local FRRS Discovery and User Clarifications — 2026-11-29

## Purpose and status

This record supplements the original project context and the Handoff v2 baseline. It records the user's latest clarifications and the read-only findings from `FRRS(2).zip` and the supplied local FRRS database backup. It does not modify FRRS, does not authorize live IDP/FLSS calls, and does not create application code. The FRRS source archive and database backup are intentionally not copied into this documentation package because the archive contains a raw `.env` and the backup contains user records.

## Verified source snapshot

| Item | Finding | Evidence / qualification |
|---|---|---|
| Archive | `FRRS(2).zip` | Supplied 2026-11-29; archive contains `.env`; do not redistribute in Handoff v2. |
| Git branch | `syllabihub-integration` | Read from archive Git metadata. |
| Commit | `8fe46d7` — `Update frontend dependencies` | Read from archive Git metadata. Recheck current working checkout before implementation. |
| Remote | Private fork's `origin` | URL omitted from this document; no `upstream` assumption. |
| Backend | Laravel 12; PHP constraint `^8.2` | `composer.json`; local source snapshot only. |
| Frontend | React + Inertia.js | `package.json` / frontend source; do not copy this stack into SyllabiHub. |
| Routing | `routes/web.php`; no `routes/api.php` in this snapshot | Do not infer that no internal HTTP endpoints exist elsewhere; inspect the actual routes. |
| Local environment | `APP_ENV=local`; `APP_URL=http://localhost`; `DB_DATABASE=frrs_staging_copy`; `SESSION_DRIVER=database`; `MAIL_MAILER=log` | Safe, non-secret `.env` values only; actual runtime binding/port must be verified. |
| Session cookie | `SESSION_COOKIE` is not explicitly set | Laravel derives the default from `APP_NAME`; SyllabiHub must use a different explicit cookie name. |
| IDP environment | The expected `IDP_*` variables were absent from the supplied `.env` | Values were not read or reproduced. The FRRS IDP code remains in source but the local config intentionally lacks provider credentials/configuration. Do not activate or call the live IDP. |
| FLSS | FLSS configuration keys exist in `.env` | Secret values were not inspected. Do not call FLSS during SyllabiHub local work unless separately authorized. |

## Existing FRRS local authentication behavior

Observed in the supplied source snapshot:

1. `GET /login` renders the FRRS local login page when `SystemSetting::isLocalLoginEnabled()` permits local login; otherwise it redirects away with a local-login-disabled message.
2. `POST /login` routes to `AuthController::frrsLogin` and performs the local authentication path.
3. On successful authentication, FRRS regenerates its session, loads the account's assigned roles, and stores the selected FRRS role context in the session under `active_role_id` when one role is selected.
4. Accounts with multiple roles are sent to `/access-control`. Role choice is posted to `/select-role`; role switching is handled by `/switch-role`. The selected role must belong to the authenticated user's assigned roles.
5. The FRRS `User::getActiveRoleAttribute()` may fall back to the first assigned role when no valid active-role session value resolves. For an application-to-application handoff, do not infer a selected context from that fallback. FRRS must explicitly verify a valid, assigned, active role before issuing a SyllabiHub handoff. Any global fallback change must be minimal, justified and regression-tested.
6. `RoleMiddleware` uses the active role to authorize protected route groups.
7. No SyllabiHub-specific launch, authorization-code issuance, callback, or handoff redemption route was found in this source snapshot. FRRS-to-SyllabiHub launch remains a new implementation task for OpenCode.

Relevant source paths: `routes/web.php`; `app/Http/Controllers/AuthController.php`; `app/Http/Controllers/IDPController.php`; `app/Http/Middleware/RoleMiddleware.php`; `app/Models/User.php`; `app/Models/SystemSetting.php`; `config/session.php`; `config/services.php`; `composer.json`; `resources/js/pages/welcome.tsx`.

## Existing FRRS IDP behavior and FoR boundary

The source contains an IDP controller and IDP routes (`/auth/authorize`, `/auth/redirect`, `/auth/callback`) plus IDP configuration slots in `config/services.php`. The SyllabiHub homepage's `Login SyllabiHub via FRRS (IDP)` option must remain static/inactive during FoR local testing. Its disabled UI must not send a request to FRRS's IDP endpoints, to the institutional IDP, or to token/user-info/logout endpoints. Do not test the live IDP. The IDP path and its credentials/configuration return only in the Capstone phase after institutional authorization.

The supplied FRRS source snapshot contains IDP controller code, route definitions and configuration slots. However, the user explicitly clarified that the FRRS local IDP UI control is static/nonfunctional in this local test setup because the required IDP API/environment configuration was deliberately omitted. Therefore, code and route definitions exist, but no working local-to-live IDP flow is configured or authorized for FoR. Do not infer that the local FRRS IDP control works merely because its route/controller code exists. This is separate from the SyllabiHub homepage IDP button, which must also remain static/inactive during FoR. Do not restore the missing IDP values, trigger provider calls, or refactor the FRRS IDP implementation as part of local FoR work unless separately authorized for the Capstone phase.

## FRRS submission-status permission finding

`routes/web.php` defines `PATCH /submission-tracker/{id}/status` inside `['auth', 'role:admin,director']`. Therefore both FRRS `admin` and `director` contexts can update submission statuses in this local source snapshot. The status-update route is not read-only for Director. Keep this FRRS fact distinct from the proposed SyllabiHub Director/oversight permission, which may be read-only under SyllabiHub's own RBAC policy. FRRS Super Admin and Admin have other separate route groups; do not assume one FRRS role maps automatically to a SyllabiHub role.

## Local test accounts and database backup

The user confirms that local test accounts exist for the relevant HAP/Admin, Super Admin, Faculty and Director contexts. Credentials were supplied in conversation for local testing but are intentionally omitted from this package, prompts, reports and test fixtures. Do not create migrations or seeders containing these credentials. Use the existing local FRRS login UI and account records under the user's supervision.

The supplied 2026-11-24 FRRS database backup was inspected structurally and in aggregate only; no user names, emails, passwords, hashes, session payloads or personal rows were emitted. The snapshot contains 85 user rows, 89 role-user assignments and four accounts with more than one role assignment. Aggregate assignments in this snapshot: 82 faculty, 2 superadmin, 2 admin and 3 director. This is a technical test database snapshot, not the Chapter 3 research population and not proof of current live row counts. The backup and raw SQL are not included in Handoff v2.

## FRRS walkthrough videos

The four full role walkthrough recordings retained in Handoff v1 were reviewed visually across their full timelines using frames sampled at approximately two-second intervals. The recordings total approximately 15 minutes 54 seconds:

| Role video | Duration | Frames reviewed | Visible workflow evidence |
|---|---:|---:|---|
| Faculty Users | 4:34 | 137 | Faculty dashboard and trend/summary cards; requirement/submission listings; selecting local files; upload progress and success notifications; status/feedback and revision-related panels; archived-file view; dashboard summaries. |
| Head of Academic Programs (HAP) | 5:02 | 151 | Administrator dashboard; template/requirement lists; create/edit syllabus or course/template forms; academic/schedule configuration screens; submission review; approval/decline confirmation surfaces; summary/dashboard views. |
| Super Admin | 4:13 | 126 | System/usage dashboard; user management listings and role-related actions; authentication/security or system-setting toggles; maintenance/configuration screens; database backup and recovery page with saved packages. |
| University Director | 2:05 | 62 | Director dashboard and institutional summary metrics; graphs; submission/requirement listings; access to document/report views and local file-opening/download activity. |

The recordings are now substantially reviewed as visual process evidence rather than only isolated cover/dashboard screenshots. The narration was not continuously transcribed. These videos demonstrate the visible UI flow at the time of recording, not the current route contract, database behavior or authorization enforcement. Where code behavior is material, the inspected local FRRS source and a later live local test remain authoritative.

## Updated homepage and same-tab flow — user-confirmed

The SyllabiHub homepage has exactly three entry options using the latest user-specified labels:

1. `Login Locally via FRRS` — active during FoR; navigate in the same browser tab to local FRRS. After FRRS local authentication and completion of FRRS role selection when applicable, FRRS must automatically return the user to SyllabiHub via a secure app-to-app handoff.
2. `Login SyllabiHub via FRRS (IDP)` — visible but static/inactive during FoR. It must not call any IDP route or live provider.
3. `Public View Access` — no login; only official, approved and publicly eligible syllabus versions may be displayed.

No popup, new tab, or `target=_blank` behavior is intended. The original context pack's older button labels are preserved in that historical source file but are superseded for active UI copy by this later user clarification.

## Local run arrangement and cookie isolation

User-confirmed local run arrangement:

- FRRS Laravel project: `php artisan serve`, provisionally `http://localhost:8000`.
- SyllabiHub Laravel project: `php artisan serve --port=8001`, provisionally `http://localhost:8001`.
- Run the two projects independently, normally in separate terminals/processes, and navigate within the same browser tab.
- Use `localhost` consistently; do not mix `localhost` and `127.0.0.1` for one flow.

Critical browser behavior: cookies are not isolated by port. Both apps on `localhost` can receive cookies for the same host/path, regardless of their different ports. Configure distinct cookie names explicitly, for example `FRRS_SESSION` and `SYLLABIHUB_SESSION`. These are proposed values, not verified existing settings. Keep separate `APP_KEY`s, `.env` files, session stores/configuration and databases. Verify `APP_URL` includes the correct port for each application before generating absolute redirect/callback URLs. Do not share session IDs, session storage, cookies or Laravel encryption keys.

## Handoff architecture direction

The user confirms that implementing the FRRS-to-SyllabiHub launch is a task for OpenCode under Handoff v2. The intended same-tab sequence is:

SyllabiHub homepage → FRRS local authentication → FRRS role selection if needed → FRRS issues a short-lived single-use handoff code → SyllabiHub verifies/redeems it server-to-server → SyllabiHub creates its own session → SyllabiHub workspace.

A short-lived one-time code is an approved design direction, not a finalized API contract. OpenCode must inspect the current source, propose the exact callback/issuance/redemption contract, add tests and obtain the required approval before implementation. Never trust role/identity fields supplied by the browser, never accept an email as the sole stable identity key, and never issue a handoff without an explicitly selected/validated FRRS role context.

## Research wording clarification

The user supplied an updated screenshot of Chapter 1's “6. Study Context and Participants” paragraph. It states the population is 65 (64 faculty + 1 HAP), faculty are the primary respondents, students are excluded from respondent/questionnaire evaluation, and public-viewing functions are evaluated through technical testing. This aligns with Chapter 3 §§3.2.2–3.2.3. It corrects the contradictory sentence in the earlier supplied Chapter 1 v5 PDF for this passage only. The PDF remains byte-for-byte unchanged; the screenshot/excerpt is supplemental updated evidence. A complete corrected Chapter 1 PDF has not been supplied.

## Confirmed, proposed and unresolved

**Confirmed:** local FRRS is the current auth entry point; IDP is intentionally inactive for FoR; the three homepage options and same-tab return are required; FRRS and SyllabiHub run independently on local ports; both need distinct session cookies; FRRS admin and director can update submission status in this source; local test accounts exist; the `syllabihub-frontend-redesign (1).md` file is not required by the user.

**Proposed:** explicit cookie names `FRRS_SESSION`/`SYLLABIHUB_SESSION`; a short-lived single-use authorization code with server-side redemption; session/role context binding; local run URLs `localhost:8000` and `localhost:8001` (FRRS source `.env` currently has `APP_URL=http://localhost` without an explicit port).

**Unresolved:** exact new FRRS launch/issue/redeem route names and payload; callback/state storage; stable FRRS subject field; handoff code TTL and redemption idempotency; local SyllabiHub session lifetime; FRRS logout propagation; role-revocation propagation; selected academic context fields; and authoritative public eligibility. Do not invent these.

## Local diagnostic logging clarification

The user says the detailed FRRS authentication/IDP diagnostic logging was intentionally enabled for local troubleshooting and that inspection access will be authorized by the user and Kuya Norlan. The source was reviewed for logging statements; runtime log values were not inspected. Once explicitly authorized, OpenCode may inspect local diagnostics needed for integration discovery, but raw codes, tokens, cookies, secrets, full IDP claims and unnecessary personal data must not be copied into handoff documents, prompts, screenshots, commits or general logs. The agreed remediation work must preserve useful diagnostics while redacting sensitive values. Any FRRS code changes remain subject to the FRRS-change approval gate.

## FRRS logout cookie cleanup observation

The reviewed local `AuthController` logout implementation explicitly expires `XSRF-TOKEN`, `oauth_state`, `op_access_token` and `op_refresh_token`, and sets `just_logged_out` (cookie values were not recorded). Since FRRS and SyllabiHub share the `localhost` cookie host despite different ports, OpenCode must inspect all cookie names, not just `SESSION_COOKIE`. Verify whether Laravel/Livewire's default SyllabiHub CSRF cookie could be removed or overwritten by FRRS logout; namespace SyllabiHub's CSRF transport or prove another safe isolation method. See `OPEN-029` / `TEST-068`.

## Earlier logout recommendation — SUPERSEDED

The independent-logout recommendation in this earlier section is superseded by the later user approval recorded in the follow-up decisions below. Current rule: SyllabiHub has no normal Logout button; `Go back to FRRS` is navigation only; FRRS logout revokes the linked SyllabiHub context, and SyllabiHub verifies FRRS context validity on protected requests. See `DEC-056`, `DEC-062`, `OPEN-027` and `OPEN-032`.


## Follow-up decisions after the initial local source review (2026-11-29)

### Two entry paths and conditional FRRS return

The user confirmed two distinct authenticated paths, both same-tab:

- **Entry A:** SyllabiHub homepage `Login Locally via FRRS` starts an authentication transaction, navigates to local FRRS, completes local authentication and role selection, then automatically returns to the SyllabiHub workspace through a verified handoff.
- **Entry B:** an authenticated FRRS sidebar item labelled `Enter to SyllabiHub` starts the same secure handoff and takes the user directly to the SyllabiHub workspace, bypassing the public homepage.
- A normal direct FRRS login must stay on the FRRS dashboard unless a valid SyllabiHub Entry A transaction is pending. No unconditional FRRS-login redirect to SyllabiHub.

SyllabiHub remains a separate new project directory and future Git repository, sibling to the existing FRRS folder. The browser redirects to its local URL; it does not navigate to a filesystem folder. Both apps run independently with `php artisan serve` (FRRS port 8000, SyllabiHub port 8001) and separate app configuration, keys, databases, sessions and cookies.

### Direct selected-role mapping

The user clarified that the FRRS selected role itself determines the matching SyllabiHub role profile:

| FRRS role selected | SyllabiHub profile |
|---|---|
| `faculty` | Faculty |
| `admin` | Admin (HAP/academic-administration context where applicable) |
| `director` | Director |
| `superadmin` | Super Admin |

The same HAP identity selecting Admin enters as SyllabiHub Admin; selecting Super Admin enters as SyllabiHub Super Admin. A Director identity selecting Faculty enters as SyllabiHub Faculty. No second SyllabiHub role selector or person-title/email inference is allowed. FRRS must validate that the active role was explicitly selected and is currently assigned; do not use the first-assigned-role fallback.

Each mapped SyllabiHub profile has a predefined configurable permission checklist. Individual overrides remain supported, scoped to stable external identity + selected FRRS role context. The mapping itself is deterministic and not manually reassigned per person. Exact grants, override precedence, checklist-management authority and initial Super Admin provisioning remain open for subsequent RBAC discussions.

### Handoff, sessions and logout

The user approved a short-lived single-use authorization-code handoff protected by OAuth-style `state` validation and PKCE. Exact routes/payloads remain to be designed from the current FRRS checkout. FRRS is the sole normal login/logout authority. SyllabiHub does not expose a normal Logout control; its authenticated shell provides `Go back to FRRS`, which is navigation only. FRRS logout must initiate authenticated back-channel revocation of linked SyllabiHub contexts, and SyllabiHub must check FRRS context validity server-side on protected requests, failing closed if FRRS validity cannot be established. A role change requires a new handoff; the old role context must be invalidated. Public catalogue remains no-login and independent of FRRS sessions.

### Maintenance direction

The user approved a SyllabiHub-only Maintenance catalogue: authenticated workspace maintenance, workspace read-only mode, public catalogue maintenance, scheduled maintenance, configurable maintenance notice and permission-controlled administrator bypass. These controls cannot affect FRRS Maintenance or FRRS services. Detailed schedules, mode precedence, bypass authorities and recovery remain to be specified.

### Handoff status

These are documentation decisions only. No FRRS or SyllabiHub code has been modified. OpenCode must recheck the current FRRS working checkout against archive commit `8fe46d7` and obtain approval for exact implementation contracts before modifying either repository.
