# SyllabiHub Root `AGENTS.md` — Required Contents and OpenCode Operating Rules

**Purpose:** Specify what the new SyllabiHub root `AGENTS.md` must tell OpenCode. This is a specification for creating a fresh file; it is not the final project `AGENTS.md` itself. The final file should be concise enough to work as persistent instructions and link to the detailed Handoff v2 documents.

## 1. Identity and authority

The file must state:

- This repository is SyllabiHub, a separate but complementary application to FRRS.
- FRRS is authoritative for institutional identity, authentication, institutional roles, academic context, official HAP master templates and their official status, formal submission/review/approval/decline, institutional records, notifications, and institutional oversight.
- SyllabiHub owns faculty authoring workspaces, drafts, autosave/recovery, working revisions, its prepared template representations and internal template-readiness lifecycle, document processing/generation, app-level permissions/configuration, faculty-controlled handoff orchestration, and public viewing of officially approved/publicly eligible syllabi.
- SyllabiHub must not recreate FRRS modules, replace FRRS, become a separate institutional identity system, or alter FRRS institutional roles/accounts.

## 2. Academic phase gate — mandatory

OpenCode must understand:

### Current phase: Fundamentals of Research

- Module 1: Log In; RBAC (Roles and Permissions); Maintenance; Audit Trail.
- Module 2: System Process.
- Implement and demonstrate these requirements first.

### Deferred phase: Capstone

- Module 3: Dashboard, including AI Integration.
- The finalized Chapters 1–3 remain unchanged and continue into Capstone.
- AI-assisted authoring and analysis remain part of the overall approved project, but SyllabiHub AI implementation is deferred until Capstone.

During FoR, do not implement SyllabiHub AI providers, prompts, processing services, AI-only dependencies/configuration, AI-specific schema, or AI dashboard elements. Do not implement the full Dashboard module. Basic homepage, navigation, access choices, status information, and workspace entry needed for Module 1/2 are allowed. Do not create speculative placeholder AI services. Preserve FRRS's existing OpenAI integration; do not remove or unnecessarily modify it.

The old broad roadmap listed AI as a numbered workstream before some other features. The later, explicit academic phase decision overrides that ordering: AI belongs to Capstone.

## 3. Login and authentication boundaries

Preserve the exact homepage labels:

- `Login Locally`
- `Login via FRRS (IDP)`
- `Browse Public Syllabi`

Rules:

- `Login Locally` uses FRRS local authentication and automatically returns the user to SyllabiHub only after FRRS authentication and institutional role selection are complete.
- `Login via FRRS (IDP)` is static during current local staging; it is the future institutional IDP path.
- `Browse Public Syllabi` does not require login but may expose only officially approved and publicly eligible syllabi.
- Do not create SyllabiHub username/password authentication or a duplicate identity provider.
- Support both local and future IDP paths through a common verified handoff design when technically validated.
- Multi-role selection stays in FRRS before handoff.
- The short-lived, single-use authorization-code approach is an approved design direction, not an implemented or finalized API contract. Inspect the real local FRRS source and validate the protocol before coding.
- Do not invent endpoints, callback names, token formats, database tables, or OAuth behavior.

Security requirements: registered/allow-listed callback, state/CSRF validation, short expiry, single use, replay prevention, server-side redemption/verification, client/issuer/audience checks as applicable, no credentials or long-lived tokens in URLs, safe errors, and explicit logout/revocation behavior.

## 4. Separate applications, cookies, keys, sessions, and databases

- Keep FRRS and SyllabiHub in separate application directories and databases.
- SyllabiHub gets its own `.env`, `APP_KEY`, database, session store/configuration, and unique session cookie name.
- FRRS keeps its own existing APP_KEY, session, database, and cookie configuration unless a specifically approved FRRS change is necessary.
- Browser cookies are not isolated by port. Unique cookie names prevent collisions; they do not remove port differences.
- Keep local hostname consistent (`localhost` rather than mixing `localhost` and `127.0.0.1`).
- Provisional local ports: FRRS `8000`, SyllabiHub `8001`; verify before use.
- Never put SyllabiHub tables in FRRS database.

## 5. FRRS source and local safety

- The inspected FRRS repository is the user's local fork/working copy, not the actual live production source. Do not claim it proves live system behavior.
- The local FRRS working database is `frrs_staging_copy`; `frrs_local` is preserved as a baseline.
- The user reports that the restored local data is present and working. This is not permission to modify it.
- Never contact live FRRS, FLSS, institutional IDP, AWS/S3, production SMTP, or real external services merely for local testing.
- Never run migrations, seeders, resets, truncations, destructive SQL, or bulk data changes against FRRS without explicit approval. Confirm the database name and connection first.
- Keep local mail safely configured (the inspected local setup used `MAIL_MAILER=log`). Do not copy the separate environment reference into SyllabiHub.
- Never request, display, commit, or reproduce `.env` values, API keys, passwords, authorization codes, session secrets, real user records, or private documents.
- The sanitized FRRS ZIP is a best-effort inspection snapshot, not a deployable replacement for the local FRRS repository.

## 6. FRRS change-control boundary

Any FRRS modification for SyllabiHub integration must:

1. Be necessary for an explicitly requested/approved integration capability.
2. Be based on inspection of the relevant actual local source files.
3. Be limited to the smallest possible set of changes.
4. Explain every changed FRRS file and why it is needed.
5. Preserve existing login, IDP, multi-role selection, role middleware, dashboards, and other existing FRRS behavior unless an approved change explicitly requires otherwise.
6. Include regression tests and a safe rollback plan.
7. Avoid refactoring unrelated FRRS code.
8. Be clearly distinguished from local-only findings that still require production coordination.

Do not copy FRRS's `AGENTS.md` as SyllabiHub's instructions. It is a read-only reference for FRRS-specific repository behavior. The root SyllabiHub `AGENTS.md` must be newly authored.

## 7. Technology direction and coding style

SyllabiHub approved direction:

- Backend: Laravel / PHP.
- Database: MySQL.
- Frontend: Laravel Blade, Bootstrap, Vanilla CSS, Alpine.js, Livewire.
- Rich text editor: Umo Editor (Vue-based) isolated as an iframe component, subject to a small proof of concept.
- DOCX generation: PHPWord.
- DOCX import: evaluate PHPWord Word2007 Reader first; Mammoth.js second.
- PDF generation engine: unresolved.
- File storage provider: unresolved.
- Exact Laravel/PHP/Node/package versions: verify before selecting dependencies.
- Dashboard visualization library: unresolved and Capstone only.
- AI provider/model: unresolved and Capstone only.

Do not import FRRS's React/Inertia/Tailwind frontend decisions into SyllabiHub. Do not use Tailwind for SyllabiHub without an explicit new approval. Do not silently switch from Umo Editor to Tiptap or another editor. The previously discussed Mock Integration Adapter approach was explicitly rejected; do not introduce a mock FRRS integration adapter. Work against the actual local FRRS codebase and real authorized integration behavior, using safe local testing.

Coding style rules:

- Follow maintainable Laravel MVC organization.
- Keep HTTP controllers reasonably thin.
- Keep persistence and relationships in models/repositories only as justified by actual framework/project needs.
- Use service/action classes when there is real business orchestration or complexity; do not create unnecessary layers.
- Avoid huge controllers and avoid needless repository/service/helper/DTO abstractions.
- Keep validation, authorization, persistence, and business logic responsibilities clear.
- Preserve existing project patterns unless they conflict with an approved requirement or security boundary.

## 8. Business rules and document/version boundaries

- SyllabiHub's template-readiness lifecycle is: `Retrieved → Under Preparation → Under Validation → Ready for Faculty Use → Retired`.
- This is separate from FRRS's official HAP template status.
- Preserve three distinct version lineages: FRRS master-template versions; SyllabiHub working revisions; submitted/officially approved syllabus versions.
- Load the mapped Umo-compatible representation of the applicable FRRS HAP approved/Finalized master template by default when an authorized faculty member opens/creates the relevant course/term workspace, subject to verified source behavior.
- PDF and DOCX files are independent; a syllabus record may have one, both, or neither, according to the recorded project rules. Do not impose both as mandatory.
- Preserve historical version metadata (month/year minimum where applicable) and history when source records/files are withdrawn or removed, subject to validated requirements.
- Faculty explicitly initiates a submission handoff. FRRS retains official institutional submission/review/approval authority.
- Public access only for officially approved and publicly eligible content.

## 9. Maintenance, RBAC, and audit trail

- FRRS maintains institutional user accounts, institutional roles, academic context, and official HAP master-template management.
- SyllabiHub maintains only its own application-level settings, module permissions, and account-specific overrides where approved.
- Never recreate FRRS maintenance functions just because they are technically convenient.
- Distinguish institutional roles from SyllabiHub application permissions. Do not assume one-to-one mapping without evidence/approval.
- Enforce permissions server-side; hiding UI controls is not sufficient.
- SyllabiHub has its own audit trail, separate from FRRS's institutional audit trail.
- Audit relevant actor, action, target/resource, timestamp, outcome, and correlation information where appropriate. Restrict access and protect integrity. Never record secrets, full authorization codes, or unnecessary document contents.
- Do not invent retention periods or institutional audit policies.

## 10. UI and product quality

- Red and white are primary brand colors; gray/charcoal are supporting neutrals.
- Light mode is default; a dark-mode option is intended.
- Manrope or Poppins is under consideration; not finally locked.
- Lucide icon family is the current preference.
- Use a 4px base spacing grid and typical 8px multiples; document token status accurately.
- Build screen-specific layouts. Homepage, faculty workspace, public browsing, maintenance, and audit views serve different tasks; do not make every page a generic card dashboard.
- Avoid excessive gradients, glassmorphism, meaningless metrics, clutter, excessive cards, random floating objects, and AI-slop design.
- Test loading, empty, error, success, disabled, permission-denied, and responsive states.
- Obtain review of important screen specifications/screenshots before treating major screens as approved.

## 11. Required OpenCode workflow

Before significant work:

1. Read the relevant Handoff documents and this `AGENTS.md`.
2. Inspect the existing repository and relevant source files.
3. Identify the actual framework/package versions and current patterns.
4. Summarize the requested scope, likely files, dependencies, risks, and tests.
5. Ask for explicit approval where the change-control document requires it.

During work:

- Implement only the requested, approved feature.
- Do not perform unrelated refactors or broad formatting changes.
- Do not add speculative features or implement deferred Capstone capabilities.
- Do not guess institutional rules, integration contracts, API behavior, or roles.
- Keep changes small and reviewable.
- Protect secrets, data, and local database state.

After work:

- Review the diff.
- Run relevant, safe tests and report exact commands/results.
- State tests not run and why.
- Update affected documentation, requirement status, decision log, and roadmap as appropriate.
- Report files changed, behavior implemented, outstanding issues, security/data impact, rollback considerations, and next step.
- Never claim that code works or tests pass without actual verification.

## 12. Documentation upkeep

Every substantive implementation change must update the relevant Handoff v2 documents. Keep IDs stable. Update the requirements traceability matrix, decision log, known issues, test evidence, and milestone record as applicable. If code behavior and docs conflict, do not quietly rewrite approved requirements to match code; identify the discrepancy and seek direction.

## 13. Links that the final `AGENTS.md` must contain

The final file must link to at least:

- `00_START_HERE.md`
- `01_PROJECT_CONTEXT/02_ACADEMIC_PHASES_AND_MODULE_REQUIREMENTS.md`
- `01_PROJECT_CONTEXT/03_SCOPE_AND_SYSTEM_BOUNDARIES.md`
- `02_GOVERNANCE_AND_DECISIONS/02_APPROVED_DECISION_BASELINE.md`
- `03_REQUIREMENTS_AND_WORKFLOWS/05_REQUIREMENTS_TRACEABILITY_MATRIX.md`
- `04_SYSTEM_ARCHITECTURE/05_AUTHENTICATION_HANDOFF_DESIGN.md`
- `04_SYSTEM_ARCHITECTURE/06_SESSION_LOGOUT_AND_REVOCATION.md`
- `04_SYSTEM_ARCHITECTURE/07_AUTHORIZATION_AND_RBAC_ARCHITECTURE.md`
- `05_TECHNICAL_DESIGN/04_UMO_EDITOR_PROOF_OF_CONCEPT.md`
- `05_TECHNICAL_DESIGN/07_DOCUMENT_PROCESSING_AND_VERSIONING.md`
- `07_SECURITY_AND_PRIVACY/01_SECURITY_BASELINE_AND_THREAT_MODEL.md`
- `08_TESTING_AND_QUALITY/01_TEST_STRATEGY.md`
- `09_DEVELOPMENT_OPERATIONS/03_OPENCODE_WORKFLOW_AND_REPORTING.md`
- `10_ROADMAP_AND_HANDOVER/02_FUNDAMENTALS_OF_RESEARCH_DELIVERY_PLAN.md`
- `10_ROADMAP_AND_HANDOVER/03_CAPSTONE_CONTINUATION_PLAN.md`
