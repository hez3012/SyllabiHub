---
title: "FRRS Integration Boundary"
status: "APPROVED_DIRECTION"
phase: "FoR M1/M2"
reviewed: "2026-11-29"
sources:
  - "SyllabiHub - Chapter 1 [Draft v5].pdf, pp. 1-6, 18-24"
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.1-3.2 and 3.7"
  - "SyllabiHub New Conversation Pack, 01_PROJECT_CONTEXT_AND_APPROVED_DECISION_BASELINE.md and 02_FRRS_LOCAL_INSPECTION_AND_SECURITY_NOTES.md"
  - "FRRS AGENTS read-only reference; approved Discussion B/C/H"
related:
  - "05_AUTHENTICATION_HANDOFF_DESIGN.md"
  - "06_SESSION_LOGOUT_AND_REVOCATION.md"
  - "../05_TECHNICAL_DESIGN/08_API_AND_INTEGRATION_CONTRACTS.md"
  - "../09_DEVELOPMENT_OPERATIONS/01_LOCAL_DEVELOPMENT_SETUP.md"
---

# FRRS Integration Boundary

## What FRRS remains authoritative for

- Institutional user identity and authentication.
- Institutional account and role assignments; multi-role selection.
- Academic context and authorized course/term/assignment data.
- HAP master syllabus templates and their official status/version.
- Official submission intake/receipt, institutional validation, reviewer action, approval/decline, official records and related notifications.
- Institutional/director oversight and FRRS-owned audit records.

## What SyllabiHub owns

- Faculty workspace and course/term working documents.
- Mapped SyllabiHub-compatible template representation and internal template readiness.
- Draft saves, recovery and content-based revisions.
- SyllabiHub app role defaults, module/action permissions and individual overrides.
- PDF/DOCX processing and file status for SyllabiHub outputs.
- Faculty-confirmed submission orchestration and local handoff evidence.
- The Director's review decision that gates publication of a SyllabiHub-authored syllabus.
- Public catalogue serving only versions that hold a recorded review approval and are not private or withdrawn.

## Allowed integration capabilities (target)

1. Authenticate/obtain verified user context from FRRS.
2. Resolve institutional role selection in FRRS before SyllabiHub access.
3. Retrieve applicable official template and academic context with authorization.
4. Transfer a faculty-confirmed DOCX package to FRRS for formal submission.
5. Obtain authoritative receipt and later review/approval/decline status.
6. Synchronize an optional official approved-version reference when FRRS supplies one; publication itself follows the recorded Director review decision.
7. Retrieve the FRRS HAP course syllabus template file (`courses.syllabus_file_path`, status `template`) for read-only mapping into a SyllabiHub template snapshot.

**Approved FRRS change set (`DEC-141`, `DEC-142`):** two read-only GET routes and one visibility change, implemented additively with no schema change.

| Endpoint | Purpose | Guards |
|---|---|---|
| `GET /api/syllabihub/course-templates` | Lists retrievable template sources, one entry per course and program, with `source` (`course_level` or `faculty_finalized`), `syllabus_id`, `file_available` and `draft_count` | 503 when integration disabled, 401 on bad HTTP Basic, `throttle:60,1` |
| `GET /api/syllabihub/course-templates/{course}/file` | Streams the stored file; optional `syllabus_id` selects a finalized `course_syllabi` row belonging to that course | Same guards, plus 404 for a missing row, a non-finalized row, or a missing file; no caller-supplied path |

Source precedence: the course-level file (`courses.syllabus_file_path`) first, then the latest `finalized` `course_syllabi` file per program. `draft` files are never exposed. FRRS continues to own `finalized`/`draft` semantics, its `pdf`/`doc`/`docx` uploads and FLSS synchronisation.


## Two distinct authenticated entry paths

- **SyllabiHub homepage Entry A:** SyllabiHub starts a pending state/PKCE transaction, sends the same-tab browser to local FRRS, then FRRS returns to the SyllabiHub callback after local authentication and active-role selection.
- **FRRS sidebar Entry B:** the authenticated FRRS `Enter to SyllabiHub` item starts the same verified handoff and lands directly in the SyllabiHub workspace without showing the public homepage.
- **Direct FRRS login:** if not initiated by a pending SyllabiHub Entry A transaction, ordinary FRRS login remains on the FRRS dashboard.

Both projects remain separate folders/repositories, separately configured Laravel applications, databases, keys, session stores and cookie names. The user-confirmed local run arrangement is FRRS at port 8000 and SyllabiHub at port 8001 using separate `php artisan serve` processes. A browser redirect is to the SyllabiHub URL, not to the physical project folder.

## FRRS-selected role mapping

FRRS is authoritative for the active role selected in the current session. The selected role maps directly to the same SyllabiHub profile: `faculty` → Faculty; `admin` → Admin (HAP context where applicable); `director` → Director; `superadmin` → Super Admin. A multi-role person receives the profile for the role actually selected. There is no second SyllabiHub role-selection step. SyllabiHub applies its own configurable permission checklist and context-scoped overrides. See `10_FRRS_ROLE_TO_SYLLABIHUB_ROLE_MAPPING.md`.

## Logout dependency

SyllabiHub has no normal Logout button; the authenticated UI provides `Go back to FRRS`, navigation only. FRRS logout initiates authenticated back-channel revocation of the linked SyllabiHub authentication context. SyllabiHub checks context validity server-side on protected requests and fails closed when FRRS validity cannot be established. Exact route/message/retry contract remains unimplemented and is documented in `06_SESSION_LOGOUT_AND_REVOCATION.md`.

## Forbidden integration shortcuts

- Direct database connection/table writes into FRRS as a substitute for an approved contract.
- Replicating FRRS accounts/roles or editing official HAP templates in SyllabiHub.
- Assuming the local fork's observed route behavior equals production behavior.
- Claiming an API exists because it appears in a flowchart.
- Creating the rejected Mock Integration Adapter.
- Modifying FRRS without explicit permission, source inspection, minimal-change rationale, regression tests and rollback.

## Local source facts and safety

The user supplied `FRRS(2).zip`, inspected read-only at branch `syllabihub-integration`, commit `8fe46d7`. The user's local working path is `C:\Laravel-Projects\FRRS`; private fork and `origin` only are confirmed in prior project context. Local `.env` safe settings include `APP_ENV=local`, `APP_URL=http://localhost`, `DB_DATABASE=frrs_staging_copy`, `SESSION_DRIVER=database`, `MAIL_MAILER=log`; the raw archive contains `.env` and is not included in this package. Verify the current working tree against this reviewed commit before implementation. The local DB baseline `frrs_local` remains preserved by user instruction. Do not infer live/production behavior from this local source.

## Contract verification checklist

Before coding an integration, inspect and record exact current source for:

- Route declaration, HTTP method, middleware and CSRF/session behavior.
- Auth controller and multi-role selection completion point.
- IDP controller/entry status and local-only restrictions.
- Role/academic context source, stable user/account identifier and revocation behavior.
- Existing file intake/submission route and validation behavior.
- Official receipt ID and status record; approval/decline source.
- Template identifiers, program/course/term association, official version/status and file access.
- Existing rate limits, upload size and accepted formats.
- Tests or observed local behavior proving the contract.

Record findings with the repository revision, exact relative paths, symbols and test output. No endpoint or claim name is supplied in this document intentionally (`OPEN-003` to `OPEN-005`, `OPEN-015`, `OPEN-025`).
