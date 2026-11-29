# SyllabiHub — Project Context and Approved Decision Baseline

**Context package date:** 29 November 2026  
**Purpose:** Persistent project context for a new ChatGPT conversation preparing Handoff v2.  
**Status:** Consolidated from explicit user approvals and prior local-source inspection. Recheck attached source materials before relying on any source-dependent claim.

## 1. Project identity

**Project title:** *SyllabiHub: A Centralized Syllabus Management System with AI-Assisted Authoring and Analysis for the Polytechnic University of the Philippines–Taguig Branch (PUP-Taguig).* 

SyllabiHub is a separate but complementary application to the Faculty Records and Reporting System (FRRS). It fills gaps in the syllabus-related workflow; it must not replace FRRS or reproduce modules that FRRS already owns.

The approved research manuscript Chapters 1–3 are finalized baseline documents and must remain unchanged during this transition. AI remains part of the overall project and will be implemented in the Capstone phase, not the current Fundamentals of Research (FoR) implementation.

## 2. Academic implementation phase requirements

The professor provided these required system modules:

### Fundamentals of Research — current phase

**Module 1**
- Log In
- Role-Based Access Control (RBAC): Roles and Permissions
- Maintenance
- Audit Trail

**Module 2**
- System Process

### Capstone — continuation of the same project

**Module 3**
- Dashboard
- AI Integration

The final Chapters 1–3 remain the research baseline for both academic phases. The FoR phase implements Modules 1 and 2. Capstone continues from the FoR codebase and implements Module 3, including AI integration. Do not create separate projects or rebuild the FoR implementation from scratch.

### Phase boundary rules

During FoR:
- Implement the login experience through FRRS authentication and the SyllabiHub handoff.
- Implement SyllabiHub application-level RBAC (roles and permissions).
- Implement maintenance only for SyllabiHub-owned settings/configuration/permissions.
- Implement SyllabiHub's own audit trail.
- Implement the core syllabus System Process and related workspace functions.
- Provide necessary homepage, navigation, and workspace entry UI.
- Do not implement the full Module 3 Dashboard or SyllabiHub AI functionality.

During FoR, do not create SyllabiHub AI provider integration, AI prompt/processing services, AI-specific database structures, AI dashboard features, or new dependencies/credentials solely for SyllabiHub. Do not add placeholder AI implementations merely to appear Capstone-ready. Keep architecture reasonably extensible without premature implementation.

During FoR, a normal application homepage, navigation, workspace entry, necessary status information, or operational UI is allowed. These are not the full Dashboard module. The complete Dashboard and its analytics/visualizations are deferred to Capstone.

FRRS's existing OpenAI integration is separate and must be preserved. Do not remove or unnecessarily alter it. Do not share FRRS credentials or AI configuration with SyllabiHub.

## 3. System ownership and boundaries

### FRRS remains authoritative for

- Institutional user identity and authentication context.
- Institutional roles and role assignments.
- Academic context and existing academic records.
- HAP master-template management and official template status.
- Institutional submission receipt, validation, review, approval, decline, and official decisions.
- Institutional records and relevant notifications.
- Institutional oversight and existing FRRS modules.

IDP is the intended institutional identity provider in the eventual setup. During staging, local FRRS authentication is used; the future IDP path remains to be implemented/verified.

### SyllabiHub owns

- Faculty authoring/editor workspace.
- Working syllabus drafts.
- Autosave, recovery, and working revision history.
- Mapped Umo-compatible representations of approved FRRS HAP templates.
- SyllabiHub internal template-readiness lifecycle.
- Document import/processing, generation, preview, and private working artifacts.
- Explicit, faculty-controlled submission handoff to FRRS.
- Public-facing browsing of officially approved and eligible syllabi.
- SyllabiHub application-level permissions, module access, account-specific overrides, and SyllabiHub-owned maintenance settings.
- SyllabiHub application audit records.
- AI capabilities during Capstone only.

### Do not duplicate

Do not recreate FRRS user management, institutional roles, courses, programs, academic terms, HAP master-template administration, official review/approval, notifications, or institutional oversight unless a specific, proven gap and explicit approval justify a narrowly scoped addition. Maintenance must respect the same ownership separation.

## 4. Homepage, entry, and access

The homepage must use these exact labels:

1. **Login Locally**
2. **Login via FRRS (IDP)**
3. **Browse Public Syllabi**

Do not rename or append explanatory phrases to these labels.

- `Login Locally`: opens the local FRRS login. After successful authentication and completed role selection, automatically return the user to SyllabiHub using a secure application-to-application handoff.
- `Login via FRRS (IDP)`: static during current local staging; intended to connect to the future FRRS/IDP institutional flow.
- `Browse Public Syllabi`: no login required; only officially approved/eligible syllabi are publicly accessible.

SyllabiHub must not become a separate-login product or the primary institutional entry point.

## 5. Authentication and authorization

### Approved direction

FRRS authenticates the user and supplies verified institutional identity/role context. SyllabiHub then establishes its own application session and evaluates SyllabiHub permissions.

Use one reusable handoff approach for both FRRS local authentication now and the future IDP-authenticated FRRS flow. The handoff must occur only after FRRS has established the authenticated session and finalized role selection.

For multiple-role users, role selection must occur in FRRS before handoff. Single-role users may proceed after the FRRS login flow finalizes their role context.

### Proposed protocol direction — not a finalized contract

Investigate a short-lived, single-use authorization code issued by FRRS and securely redeemed/verified by SyllabiHub. Inspect actual local FRRS code before choosing endpoint names, storage, middleware, payload fields, or protocol details. Do not invent an OAuth contract or claim a SyllabiHub endpoint exists.

Required controls to design and validate:
- Strict allow-list of registered callback URLs.
- State/CSRF protection and correlation validation.
- Short expiry and single-use authorization code.
- Atomic consumption/replay prevention.
- Issuer/client/audience checks as appropriate to the selected design.
- Server-side code redemption and identity/context verification.
- No passwords, long-lived tokens, or trusted role assertions in redirect URLs.
- Explicit failure behavior for disabled/inactive users, expired FRRS sessions, revoked roles, invalid/mismatched state, invalid callbacks, expired/reused codes, network interruptions, and retries.
- Explicit logout/session revocation design; do not assume logging out from one app automatically logs the user out from the other.

### Authentication test cases

At minimum test:
- Single-role local-login user.
- Multiple-role local-login user requiring selection.
- Future IDP path when it becomes available.
- Disabled/inactive account.
- Expired, reused, or invalid code.
- Wrong callback URL.
- Invalid/mismatched state.
- Replay attempt.
- SyllabiHub existing session and session expiry.
- Role revocation / changed institutional context.
- FRRS unavailable during handoff.
- Logout and subsequent re-authentication.

### Institutional RBAC vs SyllabiHub permissions

| Concern | Authority |
|---|---|
| Institutional user identity | FRRS |
| Institutional authentication | FRRS |
| Institutional role assignments | FRRS |
| SyllabiHub application roles/permissions | SyllabiHub |
| SyllabiHub module-level access | SyllabiHub |
| SyllabiHub account-specific permission overrides | SyllabiHub |

SyllabiHub may consume a verified FRRS role/context as an input to access decisions, but must not edit FRRS institutional assignments.

## 6. Separate local applications, sessions, and databases

Planned local application structure:

```text
C:\Laravel-Projects\
├── FRRS\
└── SyllabiHub\
```

Provisional local ports:
- FRRS: `http://localhost:8000`
- SyllabiHub: `http://localhost:8001`

Verify actual port availability before setup. Use a consistent hostname such as `localhost`; avoid alternating between `localhost` and `127.0.0.1` without a reason.

Each application must have:
- A separate database.
- Its own `.env` file.
- Its own `APP_KEY`.
- Its own session cookie name.
- Its own session storage/configuration.
- Its own application dependencies and lockfiles.

Browser cookies are not isolated by port. The applications share the cookie namespace for the same host, so unique cookie names are necessary to prevent session-cookie collisions. Different cookie names do not remove the port distinction. Normal browser redirects should navigate between the applications; users should not need to switch ports manually.

Use suitable `HttpOnly`, `Secure`, and `SameSite` attributes according to the local and production deployment conditions. Do not set broad cookie domains unnecessarily. Do not share session cookies or `APP_KEY` values. Do not add SyllabiHub tables to the FRRS database.

## 7. Confirmed local FRRS state

- The user has downloaded/prepared the FRRS source and its local tech stack.
- The user has not created or set up the SyllabiHub application yet; it will be a fresh application.
- There is no existing SyllabiHub app integration in the local FRRS copy.
- The restored FRRS data is present in local MySQL and the user confirms it works.
- Primary local FRRS database: `frrs_staging_copy`.
- Preserve `frrs_local` as the prior baseline.
- Local login/dashboard feature paths for Superadmin, Admin, Faculty, and Director were confirmed working by the user.
- User forked `arguelles-norlan/FRRS` to private `hez3012/FRRS`, cloned at `C:\Laravel-Projects\FRRS`, branch `syllabihub-integration`.
- Only `origin` remote is configured; `upstream` intentionally omitted.
- User does not have actual live FRRS source locally. The inspected code is the user's fork/local copy and does not establish live production behavior.

No database connection, migrations, seeders, SQL import, real HTTP service calls, or production access were performed in the prior inspection. Do not claim otherwise.

## 8. Previously inspected FRRS code findings

Earlier inspection of the supplied local source found:

- `composer.json` identifies a Laravel 12 project with PHP `^8.2`.
- `package.json` includes React, Inertia React, and Tailwind CSS. These describe FRRS, not the selected SyllabiHub frontend.
- Routes are configured through `routes/web.php` and `bootstrap/app.php`; no `routes/api.php` was found.
- GET `/login` presents the local login page, controlled by `SystemSetting::isLocalLoginEnabled()`.
- POST `/login` calls `AuthController::frrsLogin`.
- POST `/auth/direct-login` routes to `IDPController::directLogin`.
- Existing IDP-related routes include `/auth/authorize`, `/auth/redirect`, `/auth/callback`.
- Local authentication validates credentials and active/enabled account status, authenticates, regenerates the session, loads roles, and routes users with multiple roles to `/access-control`; single-role users go to `/dashboard`.
- Role selection later routes to `/dashboard`.
- Existing IDP callback exchanges the authorization code, retrieves user information, establishes the FRRS session, regenerates the session, and handles role selection.
- No SyllabiHub-specific application handoff was found in the previously inspected local login path.

Reopen and inspect actual source before implementation; findings may become outdated if the user changes the repository. Do not treat local fork behavior as verified live FRRS behavior.

## 9. Environment and security handling

A separate environment reference from Kuya Norlan was adjusted by the user for local use. Treat it as a locally adjusted reference, not an untouched production configuration. It differed from the `.env` in the earlier source ZIP. Do not overwrite the user's working `.env` with the separate reference.

The local `.env` in the earlier FRRS ZIP had these non-secret settings:

- `APP_ENV=local`
- `APP_URL=http://localhost`
- `DB_CONNECTION=mysql`
- DB host `127.0.0.1`, port `3306`
- `DB_DATABASE=frrs_staging_copy`
- `SESSION_DRIVER=database`
- `FILESYSTEM_DISK=local`
- `MAIL_MAILER=log`
- Cache and queue use database-backed configuration.

The separate reference had a different database name, a URL using port 8000, and SMTP mail configuration. It contained credential values, which must not be repeated or shared. Do not assume SMTP is safe for local testing; keep local mail on log/fake unless explicitly authorized.

Previously uploaded environment materials exposed potentially active credentials. The prior recommendation was to coordinate rotation of the IDP client secret, FLSS API key, OpenAI API key, and SMTP password with Kuya Norlan and the respective service owners/providers. Never place credentials in handoff docs. Do not blindly change a shared `APP_KEY`; coordinate first because encrypted data/sessions can be affected.

The earlier FRRS ZIP contained `.env`, `storage/logs/laravel.log`, `vendor`, and `node_modules`. It must not be uploaded again as-is. Use a sanitized code-only source export if the next conversation needs code inspection. Exclude `.env`, logs, user uploads, databases/backups, `vendor`, `node_modules`, caches, and `.git`; retain safe application source, migrations, tests, lockfiles, placeholder-only `.env.example`, and FRRS `AGENTS.md` as reference only. Check for hard-coded secrets before sharing.

The user's local database backup had already been restored and is working according to the user. Do not request or upload the SQL backup for the Handoff v2 documentation task.

## 10. SyllabiHub technology decisions

| Area | Direction | Status |
|---|---|---|
| Backend | Laravel / PHP, MVC | Confirmed direction |
| Database | MySQL, separate DB | Confirmed direction |
| Frontend | Blade, Bootstrap, Vanilla CSS, Alpine.js, Livewire | Confirmed direction |
| Editor | Umo Editor, isolated Vue-based iframe component | Selected; integration PoC required |
| DOCX generation | PHPWord | Primary approach |
| DOCX import | PHPWord Word2007 Reader first; Mammoth.js second | Candidates to evaluate |
| PDF generation | Not selected | Unresolved |
| Cloud storage provider | Not selected | Unresolved |
| AI provider/model | Not selected; Capstone only | Deferred/unresolved |
| Dashboard charting library | Not selected; Dashboard deferred | Unresolved |
| Font | Manrope or Poppins suggested | Not finalized |

Do not change SyllabiHub to React/Inertia/Tailwind based on FRRS's current frontend. Verify installed runtime and package versions before selecting compatible dependencies. Keep code structure maintainable without excessive abstraction or huge controllers.

## 11. Syllabus workflow, templates, and versioning

When a faculty member opens/creates an authorized course/term workspace, the mapped Umo-compatible representation of the applicable FRRS HAP approved/Finalized master template should load by default, subject to actual integration verification.

SyllabiHub's internal template-readiness lifecycle is separate from FRRS's official HAP status:

`Retrieved → Under Preparation → Under Validation → Ready for Faculty Use → Retired`

Keep these lineages distinct:
1. FRRS master-template versions.
2. SyllabiHub working revisions.
3. Submitted/officially approved syllabus versions.

Historical syllabus metadata must capture at least month and year. Support PDF and DOCX independently; course records may have neither. Preserve relevant history when records/files are withdrawn or deleted according to approved requirements.

High-level process:
1. User enters SyllabiHub through FRRS authentication and secure handoff.
2. SyllabiHub establishes its session and application permissions.
3. Faculty accesses an authorized course/term workspace.
4. Applicable prepared template representation loads.
5. Faculty prepares/edits syllabus; autosave and working revision history preserve work.
6. Faculty explicitly initiates submission handoff.
7. FRRS handles official submission, validation, review, approval/decline, and institutional records.
8. Only officially approved and eligible syllabi are available for public browsing.

Test failed template retrieval, autosave interruption/recovery, invalid documents, declined submissions, unavailable FRRS, and public/private access boundaries.

## 12. Maintenance and Audit Trail

### Maintenance

Maintenance is limited to SyllabiHub-owned configurations and permissions. Do not recreate FRRS maintenance for institutional users, courses, programs, terms, master templates, or other FRRS-owned records. Verify ownership and professor requirements before implementing each maintenance screen/function.

### Audit Trail

SyllabiHub keeps its own audit trail, separate from FRRS's institutional audit trail. Record significant events such as authentication handoffs, permission changes, workspace activities, and document operations. Record actor, action, affected resource, timestamp, and outcome where appropriate. Restrict audit access and protect audit records from ordinary modification/deletion. Never log passwords, API keys, tokens, authorization codes, or unnecessary document contents. Retention periods and formal institutional policies remain to be verified.

## 13. Umo Editor proof of concept

Before broad integration, build a small isolated proof of concept. Verify exact release, license (selected direction is MIT), maintenance status, dependencies, and framework compatibility. Test:
- iframe embedding within the chosen SyllabiHub frontend,
- secure `postMessage` with strict origin validation,
- content serialization/restoration,
- communication with the Laravel application,
- autosave and recovery,
- server-side content validation/sanitization,
- desktop and mobile behavior.

Do not assume iframe embedding is automatically compatible with Blade, Livewire, Alpine.js, or the broader app.

## 14. Document processing and file handling

PHPWord is the primary DOCX generation/export approach. PHPWord Word2007 Reader is the first DOCX import candidate; Mammoth.js is the alternative to evaluate.

Use representative test documents containing tables, merged cells, headers/footers, page breaks, page numbering, lists, images, and varied formatting. Compare generated outputs with relevant FRRS HAP template formatting. PDF engine remains unresolved and must be tested against the same representative documents.

Validate uploads by actual file type, size, ownership, authorization, and storage access. Private drafts and processing artifacts must not become public accidentally.

## 15. AI capabilities — Capstone only

The four approved future SyllabiHub AI capabilities are:
1. Draft Content
2. Improve Content
3. Analyze Syllabus
4. Summarize and Explain

These are advisory. Faculty reviews and decides whether to accept suggestions. AI must not independently approve, submit, finalize, or silently overwrite a syllabus. Future design must include privacy/retention/cost assessment, provider credential isolation, user review, and recovery/auditability. Do not implement these functions during FoR.

FRRS's existing OpenAI integration is independent and must be preserved.

## 16. UI and design system

- Red and white are the primary brand colors.
- Gray and charcoal are supporting neutral colors.
- Light mode is default; provide a dark-mode switch.
- Manrope/Poppins are candidate fonts, not final decisions.
- Use a consistent 4px grid, usually 8px multiples.
- Use a consistent Lucide icon family.
- Include responsive behavior, accessible focus states, keyboard usability, contrast, loading/empty/error/success states, and subtle motion.
- Avoid crowded dashboards, meaningless metrics, overuse of cards, excessive gradients, glassmorphism, random floating elements, and generic AI-looking UI.
- Design each interface for its actual task: homepage/access, public browsing, faculty workspace/editor, maintenance/permissions, and necessary oversight.
- Do not implement the full Module 3 Dashboard during FoR.
- Logo concept only: academic document plus connected hub; wordmark and icon variants are not final.
- Require screen specs and desktop/mobile screenshot reviews before coding entire interface areas.

## 17. OpenCode rules

Create a new SyllabiHub-specific `AGENTS.md`; never copy or reuse FRRS's file as SyllabiHub policy. OpenCode must:

- Inspect actual source and project structure first.
- Plan significant changes and list files, assumptions, risks, and tests.
- Change only what the requested feature requires.
- Avoid unrelated refactors and unapproved dependency upgrades.
- Preserve project scope, phase boundaries, and FRRS authority.
- Never invent endpoint contracts or institutional rules.
- Treat the inspected FRRS code as the user's local fork, not live production evidence.
- Modify FRRS only when explicitly approved, with file-by-file rationale and rollback/testing notes.
- Protect secrets and private data.
- Avoid live SMTP, production APIs/services, and institutional endpoints without explicit authorization.
- Avoid migrations, seeders, resets, destructive commands, or DB changes without explicit approval; verify database target first.
- Preserve local database `frrs_staging_copy` and the `frrs_local` baseline.
- Preserve FRRS's OpenAI integration.
- Do not implement SyllabiHub AI or full Dashboard in FoR.
- Report precisely what changed, tests actually run, results, known limitations, and docs updated.
- Seek approval for major architecture changes, new external services, destructive operations, or scope expansion.
- Use feature branches and small reviewable commits for substantial work.

## 18. Implementation roadmap

Approved high-level sequence:
1. Project foundation and local environment.
2. Inspect FRRS and prepare/implement secure local authentication handoff.
3. Design system and homepage.
4. Umo Editor isolated proof of concept.
5. Template retrieval and workspace.
6. Autosave and working revisions.
7. PDF/DOCX generation and processing.
8. SyllabiHub AI features — Capstone only; not FoR.
9. FRRS submission handoff.
10. Public viewing and SyllabiHub permissions/maintenance.
11. Testing, security, and handover.

Develop incrementally, test each milestone, and preserve the FoR work for Capstone. Refine detailed sequencing only when actual dependencies require it; document the reason rather than silently changing approved direction.

## 19. Handoff v2 required contents

At minimum, prepare:
- README and concise start-here guide.
- New SyllabiHub-specific AGENTS.md.
- Project identity, origin/history, current context, approved decisions, source/authority register.
- Functional requirements, non-functional requirements, business rules, workflows, traceability.
- FoR/Capstone phase boundaries and module acceptance criteria.
- System architecture, ownership, and data flow.
- FRRS authentication/integration preparation.
- Laravel MVC/code organization.
- Frontend/design system and Umo Editor PoC.
- Database, storage, document processing, versioning, archive behavior.
- Maintenance ownership matrix and Audit Trail specification.
- Security and application permissions.
- Local setup, environment, testing, acceptance, OpenCode workflow/change control.
- Implementation roadmap, decision log, open questions/risks.
- `reference/legacy/` containing superseded docs for historical context, clearly marked non-authoritative.

## 20. Source authority and legacy handling

Use this precedence:
1. Final approved Chapters 1–3 for research scope and responsibilities, together with the professor's explicitly approved FoR/Capstone module requirements for implementation phase boundaries. Keep them aligned; do not silently rewrite the manuscript.
2. Latest explicit user-approved technical, architecture, security, UI, and workflow decisions.
3. Verified actual behavior in the supplied local FRRS fork/source only.
4. Approved discussion records B, C, D, E, F, H, I.
5. Legacy technical references and old planning docs for history only.

The Handoff v1 ZIP includes seven approved discussion records and original project source materials. Older references contain superseded decisions such as mock integration adapter, Tailwind, and other earlier approaches. The mock integration adapter was explicitly rejected; actual local FRRS code and authorized integration behavior are the chosen direction.

The Handoff v1 ZIP contains a `Meeting_How_To_Videos/` folder, not `Role_How_To_Videos/`. Correct folder references in v2. The Capstone Defense Presentation draft was explicitly disregarded. `syllabihub-frontend-redesign (1).md` was mentioned in an earlier register but was not present in the uploaded ZIP; do not claim to inspect it or invent content.

Old research-only docs such as PUP research manual guidance, PixCel manuscript guide, and old conversation prompts should not remain active OpenCode instructions. Preserve useful source/legacy copies separately and label them historical/context-only.

## 21. Expected assistant working style

Use Taglish conversationally with the user. Write project documents in professional, clear English. Be detailed and careful without over-engineering. Do not repeatedly ask already-answered questions. Ask one concise question only if essential; otherwise proceed with clearly labelled assumptions/proposals/unverified items. Do not claim unperformed inspections, tests, or integrations. Do not start application implementation during the Handoff v2 preparation task.
