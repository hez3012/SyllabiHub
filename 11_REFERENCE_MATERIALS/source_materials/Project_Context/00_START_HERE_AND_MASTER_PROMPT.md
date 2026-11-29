# SyllabiHub — New Conversation Starter and Master Prompt

**Purpose:** Continue the SyllabiHub project in a fresh ChatGPT conversation without losing the decisions, constraints, research baseline, or technical findings established in the previous conversation.

**Immediate task:** Prepare **Handoff v2** as the first step of the next development sequence. Do not start implementing the SyllabiHub application yet.

---

## Copy-ready prompt for the new conversation

I am continuing the development planning of **SyllabiHub** in this new conversation because the previous conversation is approaching its maximum length. I have attached a context package and selected source files. Please read the attached materials carefully and use them as the continuation context for this project.

### Your immediate assignment

Our first next step is to prepare **SyllabiHub Handoff v2**, a new development-focused handoff package for OpenCode. This is a documentation and preparation task, not an application implementation task.

I will create a new `Handoff v2` folder on my computer. The existing Handoff v1 must remain intact and must not be overwritten, renamed, or modified. Prepare a separate, coherent Handoff v2 package that I can download and place in that new folder.

Before drafting, inspect the uploaded final Chapters 1–3, the Handoff v1 ZIP and its contents, the approved discussion records, and `FRRS_SOURCE_FOR_HANDOFF_SANITIZED.zip` if attached. Use the attached sources as evidence. Do not assume that an older summary or filename is a substitute for inspecting the source where the source is available. For PDFs, inspect the relevant pages, including figures/screenshots where necessary. Do not request or ask the user to re-upload the raw, unfiltered `FRRS.zip`; the filtered source export has already been prepared from it.

### Project context and non-negotiable decisions

The project is **SyllabiHub: A Centralized Syllabus Management System with AI-Assisted Authoring and Analysis for the Polytechnic University of the Philippines–Taguig Branch (PUP-Taguig).**

SyllabiHub is a separate but complementary system to FRRS. It is not a replacement for FRRS, not the primary institutional entry point, and not a separate institutional identity system. Users begin through FRRS for institutional authentication and context. FRRS remains authoritative for institutional identity, authentication, institutional roles, academic context, official HAP master-template management, official submission receipt and review, approval/decline decisions, institutional records, notifications, and institutional oversight.

SyllabiHub owns its faculty authoring workspace, working drafts, autosave/recovery, working revision history, prepared template representations, its own template-readiness lifecycle, document processing and generation, faculty-controlled submission handoff, public viewing of officially approved syllabi, and its own application-level permissions and configuration.

Do not recreate FRRS modules or move institutional authority into SyllabiHub. Do not create a separate SyllabiHub username/password identity system. Do not alter FRRS institutional roles or account management.

### Academic implementation phases

The professor's module requirements define the current academic implementation sequence:

**Fundamentals of Research (current implementation phase):**

- **Module 1:** Log In; Role-Based Access Control (Roles and Permissions); Maintenance; Audit Trail.
- **Module 2:** System Process.

**Capstone (continuation of the same project):**

- **Module 3:** Dashboard, including AI Integration.

The final approved Chapters 1–3 remain unchanged and will continue into Capstone. AI-assisted authoring and analysis remain part of the overall approved SyllabiHub project; their implementation is deferred until Capstone. Do not describe AI as cancelled or removed from the project.

During Fundamentals of Research, do not implement SyllabiHub AI functionality: no AI provider integration, AI prompt or processing services, AI-specific database implementation, AI dashboard functionality, or AI dependencies/configuration solely for SyllabiHub. Architecture may remain reasonably extensible, but do not create speculative placeholder services or unused structures. The full Module 3 Dashboard is also deferred. Basic navigation, homepage, access options, and faculty workspace entry needed for Modules 1 and 2 are allowed and are not the full Dashboard module.

**Important:** FRRS already has an existing OpenAI integration. Preserve it. Do not remove, disable, migrate, or unnecessarily modify FRRS's existing OpenAI functionality. Keep FRRS AI configuration and credentials independent from any future SyllabiHub AI implementation.

### Login and authentication decisions

The SyllabiHub homepage must retain these exact labels:

1. `Login Locally`
2. `Login via FRRS (IDP)`
3. `Browse Public Syllabi`

- `Login Locally` opens the local FRRS login flow. After successful FRRS authentication and completion of role selection where applicable, the user should automatically return to SyllabiHub through a secure application-to-application handoff.
- `Login via FRRS (IDP)` is currently static during local staging; it is intended for the future institutional IDP flow.
- `Browse Public Syllabi` is available without login, but only officially approved and publicly eligible syllabi may be exposed.

The handoff should be designed to support both FRRS authentication paths eventually: local login and the future IDP flow. The same verified handoff mechanism should be invoked only after FRRS has established the authenticated user and finalized the institutional role/context. For multiple-role accounts, role selection must occur in FRRS before returning to SyllabiHub.

The proposed security direction is a short-lived, single-use authorization code issued by FRRS and securely redeemed/verified by SyllabiHub. This is an approved direction for investigation, **not a finalized API contract**. Inspect the actual local FRRS source before designing endpoints, data storage, middleware, or protocol details. Never invent endpoint names or assume an OAuth contract that is not present in the source.

Security requirements include strict callback allow-listing, state/CSRF validation, code expiry, one-time use, replay prevention, issuer/client/audience checks as applicable, secure server-side redemption, no credentials or long-lived tokens in redirect URLs, and safe handling of disabled accounts, expired sessions, revoked roles, failures, and retries. Define logout and session-revocation behavior explicitly; do not assume logging out of one application automatically invalidates the other application's session.

### Separate applications, sessions, databases, and local ports

Keep FRRS and SyllabiHub in separate application folders and use separate databases. The planned local layout is:

```text
C:\Laravel-Projects\
├── FRRS\
└── SyllabiHub\
```

Local ports are provisionally FRRS `8000` and SyllabiHub `8001`; verify availability rather than assuming. Each application must have its own session cookie name, `APP_KEY`, session storage/configuration, environment file, and database. Use a consistent hostname (`localhost` rather than mixing `localhost` and `127.0.0.1`). Browser cookies are not isolated by port, so unique cookie names are necessary to prevent collisions. Separate cookie names do not eliminate port differences; browser redirects should handle navigation between the two local applications.

Do not add SyllabiHub tables to the FRRS database merely to simplify integration. Do not share FRRS and SyllabiHub session cookies or application keys.

### FRRS local environment and existing source findings

The user has a local FRRS source checkout and a working local MySQL database. The user confirms the restored FRRS data is present and working locally. The primary local FRRS database is `frrs_staging_copy`; `frrs_local` is preserved as a baseline. Local FRRS roles tested by the user include Superadmin, Admin, Faculty, and Director.

The user forked `arguelles-norlan/FRRS` into private `hez3012/FRRS`, cloned it at `C:\Laravel-Projects\FRRS`, and works on branch `syllabihub-integration`. Only `origin` is configured; no `upstream` remote is intentionally configured. The user does not possess the actual live FRRS source locally. The inspected repository is the user's fork/local codebase, not proof of live production behavior.

The earlier inspection of the supplied FRRS source found a Laravel 12 project with PHP `^8.2` in `composer.json`, Inertia/React frontend dependencies and Tailwind CSS in `package.json`, and relevant routes in `routes/web.php` (no `routes/api.php` was found). The local code showed:

- GET `/login` presents the local login page, controlled by `SystemSetting::isLocalLoginEnabled()`.
- POST `/login` is handled by `AuthController::frrsLogin`.
- POST `/auth/direct-login` points to `IDPController::directLogin`.
- Existing IDP-related routes include `/auth/authorize`, `/auth/redirect`, and `/auth/callback`.
- Local login validates credentials and account status, authenticates, regenerates the FRRS session, loads roles, and routes multiple-role users to `/access-control`; single-role users continue to `/dashboard`.
- Role selection later routes to `/dashboard`.
- The IDP callback exchanges the authorization code, obtains user information, establishes the FRRS session, regenerates the session, and handles role selection.
- No SyllabiHub-specific app-to-app handoff was found in the previously inspected local-login path.

Treat these as findings from the previously inspected local source, not as guaranteed live FRRS behavior. Reinspect the source files before any implementation or finalizing the handoff contract.

### Environment and security warning

A separate environment file supplied as a reference by Kuya Norlan was subsequently adjusted by the user for local use. It should not be treated as an untouched production environment file. The supplied reference and the `.env` inside the earlier FRRS ZIP differed. Do not overwrite the user's working local `.env` with the separate reference file. The local FRRS `.env` previously inspected used `APP_ENV=local`, `APP_URL=http://localhost`, `DB_DATABASE=frrs_staging_copy`, `SESSION_DRIVER=database`, `FILESYSTEM_DISK=local`, and `MAIL_MAILER=log`. The separate reference file had different values, including an SMTP mailer; do not assume it is safe for local use.

Previously uploaded files exposed sensitive configuration values. Do not repeat, quote, or place any secret in documentation. The user was advised to coordinate rotation of potentially exposed IDP client secret, FLSS API key, OpenAI API key, and SMTP password with the responsible owner/providers. Do not blindly rotate a shared production `APP_KEY`; coordinate first. Do not upload raw `.env` files again.

The earlier `FRRS.zip` contained an actual `FRRS/.env`, `storage/logs/laravel.log`, `vendor`, and `node_modules`. Do not attach that original ZIP again. If source code is needed, provide a sanitized source export excluding secrets, runtime logs, user uploads, database backups, `vendor`, `node_modules`, caches, and `.git` history. Preserve source files, migrations, tests, route/controller/middleware files, `composer.json`, `composer.lock`, `package.json`, lockfiles, `.env.example` with placeholders only, and FRRS's `AGENTS.md` as a read-only FRRS-specific reference. Do not copy FRRS's `AGENTS.md` into SyllabiHub.

The earlier SQL backup has already been restored locally according to the user. Do not ask for or upload the SQL backup unless a later, specific schema-only inspection is necessary and approved. Never include database rows, credentials, or actual student/faculty data in Handoff v2.

### Confirmed SyllabiHub technology direction

- Backend: Laravel / PHP using a straightforward MVC organization.
- Database: MySQL, separate from FRRS.
- Frontend: Laravel Blade, Bootstrap, Vanilla CSS, Alpine.js, and Livewire.
- Do not switch the SyllabiHub frontend to React, Inertia, or Tailwind merely because FRRS currently uses those technologies.
- Primary editor: Umo Editor, a Vue-based editor isolated/embedded through an iframe. Its exact integration method is not yet proven.
- DOCX generation/export: PHPWord is the primary approach.
- DOCX import: evaluate PHPWord Word2007 Reader first; Mammoth.js is the second candidate.
- PDF generation engine: unresolved; compare candidates using representative syllabi.
- Cloud file storage provider: unresolved.
- AI provider/model: unresolved and deferred to Capstone.
- Dashboard visualization library: unresolved and deferred until Dashboard requirements are implemented.
- Verify the actual installed PHP, Composer, Node.js, npm, MySQL, and package versions before choosing SyllabiHub dependencies. Do not assume that the FRRS installed toolchain dictates all SyllabiHub package versions.

Keep code organization practical and maintainable. Avoid unnecessarily splitting every small operation into service/repository/helper classes, but do not create oversized controllers. Add abstractions when their benefit is clear.

### Syllabus ownership, templates, workflows, and versioning

FRRS owns the official HAP master-template management and official statuses, institutional submission receipt, validation, review, approval/decline, official records, institutional notifications, and related oversight. SyllabiHub must not recreate those functions.

SyllabiHub owns the faculty editing workspace, drafts, autosave/recovery, working revision history, prepared template representations compatible with Umo Editor, document generation/preview, AI capabilities in the future Capstone phase, and explicit faculty-controlled handoff to FRRS.

When a faculty member opens or creates an authorized course/term workspace, the mapped Umo-compatible representation of the applicable FRRS HAP approved/Finalized master template should load by default, subject to verified integration behavior.

SyllabiHub has its own internal template-readiness lifecycle, separate from FRRS's official HAP template status:

`Retrieved → Under Preparation → Under Validation → Ready for Faculty Use → Retired`

Keep these version lineages distinct:

1. FRRS master-template versions.
2. SyllabiHub working revisions.
3. Submitted/officially approved syllabus versions.

Preserve syllabus history and relevant metadata when records/files are withdrawn or deleted according to the approved requirements. Historical syllabus version metadata must capture at least month and year. Support PDF and DOCX files independently; course records may have neither file.

### FoR Maintenance and Audit Trail boundaries

Maintenance must cover SyllabiHub-owned configurations and permissions only. Do not recreate FRRS management of courses, programs, academic terms, official HAP templates, users, or institutional roles. Confirm ownership against actual FRRS capabilities and professor requirements before implementing each maintenance function.

SyllabiHub maintains its own audit records for significant application actions, such as authentication handoffs, permission changes, workspace activities, and document operations. Capture actor, action, affected resource, timestamp, and outcome where appropriate. Restrict audit access and protect records from ordinary modification/deletion. Never log passwords, API keys, authorization codes, tokens, or unnecessary document contents. Retention periods and institutional policy requirements remain unresolved pending verification. SyllabiHub audit records are distinct from FRRS's institutional audit trail.

### Umo Editor proof of concept

Before integrating the editor throughout the application, create a small isolated proof of concept. Verify the exact Umo Editor release, MIT license, maintenance status, and dependencies. Test iframe embedding, secure `postMessage` communication with strict origin validation, content serialization/restoration, Laravel communication, autosave/recovery, server-side validation/sanitization, and desktop/mobile compatibility. Do not assume iframe integration will work correctly without testing.

### Document processing validation

Test PHPWord generation and candidate import behavior with representative DOCX files containing tables, merged cells, headers/footers, page breaks, page numbering, lists, formatting, and images. Compare generated outputs against relevant FRRS HAP formatting. Select a PDF engine only after testing representative documents. Validate uploaded files by type, size, ownership, and access permissions.

### UI and design direction

- Primary brand colors: red and white; gray and charcoal are supporting neutrals.
- Light mode is the default; provide a dark-mode switch.
- Manrope or Poppins was suggested, but font choice is not finalized.
- Use a consistent 4px spacing grid, normally in 8px multiples.
- Use a consistent Lucide icon family, accessible focus states, responsive layouts, and loading/empty/error/success states.
- Avoid cluttered dashboards, meaningless metrics, generic repeated cards, excessive gradients, glassmorphism, random floating decoration, and AI-slop styling.
- Design each screen according to its purpose: homepage/access, public syllabus browsing, faculty workspace/editor, maintenance/permissions, and any necessary read-only oversight. Do not force every page into the same dashboard/card layout.
- Logo is not finalized. The concept is an academic document plus connected hub symbol, with full wordmark, compact icon, favicon, and light/dark variants.
- Require approved screen specifications and desktop/mobile screenshot review before implementing whole interface areas.

### Security, implementation, and OpenCode behavior

Create a **new SyllabiHub-specific `AGENTS.md`**. Do not copy or reuse FRRS's `AGENTS.md`. The SyllabiHub instructions must tell OpenCode to:

1. Inspect the actual repository and relevant source before making changes.
2. Plan before significant implementation and state assumptions, risks, affected files, and tests.
3. Work only on the requested feature; avoid unrelated refactoring or architecture changes.
4. Preserve approved scope, FRRS/SyllabiHub boundaries, phase boundaries, and technology decisions.
5. Never invent integration endpoints, institutional rules, database structures, or API contracts.
6. Treat FRRS code as local fork evidence; do not claim verified production behavior.
7. Make FRRS changes only when explicitly authorized and limited to the approved integration need; list each affected file and rationale.
8. Never expose, print, commit, or document secrets. Never use real SMTP, production services, or live institutional services during local tests without explicit authorization.
9. Avoid destructive commands, database migrations/seeders/resets, or data-changing operations without explicit approval.
10. Preserve existing local databases and data; verify target DB before any DB operation.
11. Do not implement SyllabiHub AI or the full Dashboard during FoR. Preserve FRRS's existing OpenAI integration.
12. Test the requested behavior, report precisely what was and was not tested, list files changed, unresolved issues, and update documentation.
13. Ask for approval for significant architecture changes, new external services, data-destructive operations, or scope expansion.
14. Use feature branches and small, reviewable commits for substantial work.

Direct host-side service calls, live HTTP calls, external integrations, and migrations must not be run merely to inspect the project. Local work must be explicitly scoped and safe.

### Handoff v2 documentation goals

Prepare a development-focused package that includes, at minimum:

- Root `README.md` and `00_START_HERE.md`.
- New SyllabiHub-specific `AGENTS.md`.
- Master project context, history, approved decisions, and evidence/source authority.
- Functional requirements, non-functional requirements, business rules/workflows, and requirements traceability.
- FoR versus Capstone implementation phase boundaries and module acceptance criteria.
- System architecture and data ownership boundaries.
- FRRS integration and authentication handoff design/preparation.
- Laravel MVC/code organization guidance.
- Frontend/design system and Umo Editor proof-of-concept plan.
- Database, file storage, document processing, versioning, and archival behavior.
- Maintenance ownership matrix and Audit Trail specification.
- Security/access-control requirements.
- Local development setup and environment safety rules.
- Testing strategy, test scenarios, and acceptance criteria.
- OpenCode workflow, change control, and development rules.
- Implementation roadmap, decision log, unresolved questions, risks, and source/authority register.
- `reference/legacy/` archive for old materials that are useful historically but must not be treated as current instructions.

Use the previously approved implementation roadmap:

1. Project foundation and local environment.
2. Inspect FRRS and prepare/implement the local authentication handoff.
3. Design system and homepage.
4. Umo Editor isolated proof of concept.
5. Template retrieval and workspace.
6. Autosave and working revisions.
7. PDF/DOCX generation and processing.
8. AI features — **Capstone only; not FoR**.
9. FRRS submission handoff.
10. Public viewing and application permissions/maintenance.
11. Testing, security, and handover.

Keep each milestone incremental and tested. The order can be clarified in the detailed plan, but do not silently reorder approved dependencies or start everything at once.

### Authority order and treatment of source materials

Use this precedence when resolving conflicts:

1. The final approved Chapters 1–3 for research scope, study responsibilities, and evaluation, together with the professor's explicitly approved module/phase requirements for FoR vs. Capstone. Keep the two aligned; the professor's module requirements define current implementation phasing, not a silent rewrite of the manuscript.
2. The user's latest explicit and approved technical, architecture, security, UI, and workflow decisions in the current context package.
3. Verified behavior in the supplied local FRRS fork/source code, only for what that local source actually demonstrates.
4. Approved discussion records B, C, D, E, F, H, and I.
5. Legacy technical references and old planning documents, for historical context only. They are superseded where they conflict with newer approved decisions.

Do not treat old Tailwind, React, mock integration adapter, or other superseded plans as active SyllabiHub decisions. The mock integration adapter was explicitly rejected; the user wants the actual local FRRS codebase and authorized real integration behavior tested locally.

The current Handoff v1 ZIP includes seven approved discussion PDFs (B, C, D, E, F, H, I), source meeting notes/transcripts, role how-to videos, client-discovery materials, legacy technical references, the PUP research manual, and a reference manuscript. Some folder naming in older docs is inconsistent; the actual archive contains `Meeting_How_To_Videos/`, not a folder named `Role_How_To_Videos/`. Correct references in Handoff v2 based on the archive's actual contents.

The Capstone Defense Presentation draft was explicitly disregarded by the user and should not be treated as a source. A file named `syllabihub-frontend-redesign (1).md` was mentioned in an earlier source register but was absent from the uploaded Handoff v1 ZIP; do not claim to have inspected it or invent its contents. Reconstruct only from approved current decisions if needed.

### Expected working style

Use conversational Taglish when responding to me, but write the project documentation in clear, professional English unless there is a good reason otherwise. Be careful, detailed, and evidence-based. Do not repeatedly ask questions that have already been answered. Ask one concise question only when an essential decision cannot reasonably be inferred. Otherwise make a documented best effort and label assumptions/proposals/unverified matters clearly.

Do not over-engineer. Do not turn every open question into a blocker. Do not claim work, tests, or source inspections that have not actually happened. Preserve source originals. Do not start coding SyllabiHub during this Handoff v2 preparation stage.

### First actions in this new conversation

1. Confirm receipt of the context package and identify which requested source files are actually attached.
2. Inspect the final Chapters 1–3 and Handoff v1 ZIP; distinguish current authorities from legacy documents.
3. Inspect the sanitized FRRS source if provided, concentrating on the authentication, role-selection, route, middleware, session, and relevant configuration behavior. Do not execute the application or connect to its database/services just to inspect it.
4. Produce a source/evidence inventory and identify any genuine conflicts or missing authoritative sources.
5. Prepare the complete Handoff v2 folder structure and documentation files, including the fresh `AGENTS.md`.
6. Package Handoff v2 separately as a ZIP and provide the key Markdown files individually for review.
7. Do not modify or replace Handoff v1, the FRRS repository, the local database, environment files, or existing project source files.

The goal is a reliable, development-ready Handoff v2 that OpenCode can use to understand what SyllabiHub is, what to build now, what to defer, what belongs to FRRS, what must not be changed, and what must be verified before implementation.

---

## Short instruction if this file is attached rather than pasted

Please read this file first and follow the copy-ready master prompt above. Then inspect the other attached context/source files and begin Handoff v2 preparation. Do not start application coding.
