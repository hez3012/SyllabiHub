# Handoff v2 — Markdown Documentation File Tree and File-by-File Specification

**Status:** Approved documentation direction; exact content must be grounded in source inspection.

**Purpose:** Define the intended Handoff v2 directory structure and what every Markdown document must contain. This is the central specification for the package. OpenCode should be able to navigate the documentation without depending on chat history.

---

## 1. Package principles

1. Handoff v2 is a new, independent folder. Do not overwrite, rename, or modify Handoff v1.
2. Final Chapters 1–3 remain unchanged and are the finalized research baseline.
3. The documentation must be divided by subject. Do not consolidate the entire project into a single `README.md`, a single master context file, or an oversized `AGENTS.md`.
4. Root `AGENTS.md` contains operational instructions for OpenCode. Detailed explanations belong in linked subject-specific documents.
5. Every material decision, requirement, risk, workflow, and acceptance criterion must be traceable to an authoritative source or clearly labelled as an inference/proposal awaiting confirmation.
6. Keep the distinction between confirmed, approved direction, proposed, unverified, unresolved, deferred, superseded, and rejected information.
7. The folder tree below is the target structure. If source inspection demonstrates that two documents genuinely overlap, OpenCode may recommend a merge, but it must preserve all required coverage and explain the change. Do not silently omit a topic.
8. Do not create empty placeholder files. An unresolved topic still needs a useful document recording what is known, what is not known, evidence checked, dependencies, and the next validation action.

## 2. Required top-level structure

```text
Handoff v2/
│
├── README.md
├── AGENTS.md
├── 00_START_HERE.md
│
├── 01_PROJECT_CONTEXT/
│   ├── 01_PROJECT_OVERVIEW_AND_HISTORY.md
│   ├── 02_ACADEMIC_PHASES_AND_MODULE_REQUIREMENTS.md
│   ├── 03_SCOPE_AND_SYSTEM_BOUNDARIES.md
│   ├── 04_ACTORS_ROLES_AND_RESPONSIBILITIES.md
│   └── 05_GLOSSARY_AND_TERMINOLOGY.md
│
├── 02_GOVERNANCE_AND_DECISIONS/
│   ├── 01_SOURCE_AUTHORITY_AND_EVIDENCE_REGISTER.md
│   ├── 02_APPROVED_DECISION_BASELINE.md
│   ├── 03_DECISION_LOG.md
│   ├── 04_OPEN_QUESTIONS_RISKS_AND_UNVERIFIED_ITEMS.md
│   └── 05_CHANGE_CONTROL_AND_APPROVAL_RULES.md
│
├── 03_REQUIREMENTS_AND_WORKFLOWS/
│   ├── 01_FUNCTIONAL_REQUIREMENTS.md
│   ├── 02_NON_FUNCTIONAL_REQUIREMENTS.md
│   ├── 03_BUSINESS_RULES_AND_VALIDATION.md
│   ├── 04_USE_CASES_AND_END_TO_END_WORKFLOWS.md
│   ├── 05_REQUIREMENTS_TRACEABILITY_MATRIX.md
│   ├── 06_PHASE_ACCEPTANCE_CRITERIA.md
│   ├── 07_RBAC_AND_PERMISSION_MATRIX.md
│   ├── 08_MAINTENANCE_OWNERSHIP_MATRIX.md
│   └── 09_AUDIT_EVENT_CATALOG.md
│
├── 04_SYSTEM_ARCHITECTURE/
│   ├── 01_SYSTEM_CONTEXT_AND_ARCHITECTURE.md
│   ├── 02_COMPONENTS_AND_RESPONSIBILITY_BOUNDARIES.md
│   ├── 03_DATA_FLOWS_AND_TRUST_BOUNDARIES.md
│   ├── 04_FRRS_INTEGRATION_BOUNDARY.md
│   ├── 05_AUTHENTICATION_HANDOFF_DESIGN.md
│   ├── 06_SESSION_LOGOUT_AND_REVOCATION.md
│   ├── 07_AUTHORIZATION_AND_RBAC_ARCHITECTURE.md
│   ├── 08_AUDIT_TRAIL_ARCHITECTURE.md
│   └── 09_ERROR_HANDLING_AND_RECOVERY.md
│
├── 05_TECHNICAL_DESIGN/
│   ├── 01_TECH_STACK_AND_VERSION_POLICY.md
│   ├── 02_LARAVEL_MVC_AND_CODE_ORGANIZATION.md
│   ├── 03_FRONTEND_ARCHITECTURE.md
│   ├── 04_UMO_EDITOR_PROOF_OF_CONCEPT.md
│   ├── 05_DATABASE_AND_MIGRATION_STRATEGY.md
│   ├── 06_FILE_STORAGE_AND_UPLOAD_HANDLING.md
│   ├── 07_DOCUMENT_PROCESSING_AND_VERSIONING.md
│   ├── 08_API_AND_INTEGRATION_CONTRACTS.md
│   ├── 09_CONFIGURATION_AND_LOCAL_ENVIRONMENT.md
│   ├── 10_FUTURE_DASHBOARD_DESIGN_CAPSTONE_ONLY.md
│   └── 11_FUTURE_AI_DESIGN_CAPSTONE_ONLY.md
│
├── 06_UI_UX_AND_BRAND/
│   ├── 01_BRAND_IDENTITY_AND_VISUAL_DIRECTION.md
│   ├── 02_DESIGN_TOKENS_AND_COMPONENT_STANDARDS.md
│   ├── 03_INFORMATION_ARCHITECTURE_AND_NAVIGATION.md
│   ├── 04_SCREEN_SPECIFICATIONS.md
│   ├── 05_RESPONSIVE_ACCESSIBILITY_AND_UI_STATES.md
│   └── 06_UI_ACCEPTANCE_CRITERIA.md
│
├── 07_SECURITY_AND_PRIVACY/
│   ├── 01_SECURITY_BASELINE_AND_THREAT_MODEL.md
│   ├── 02_DATA_CLASSIFICATION_PRIVACY_AND_RETENTION.md
│   ├── 03_SECRETS_AND_CREDENTIAL_HANDLING.md
│   ├── 04_FILE_AND_DOCUMENT_SECURITY.md
│   └── 05_AUDIT_LOG_PROTECTION_AND_ACCESS.md
│
├── 08_TESTING_AND_QUALITY/
│   ├── 01_TEST_STRATEGY.md
│   ├── 02_TEST_CASES_AND_ACCEPTANCE_MATRIX.md
│   ├── 03_AUTHENTICATION_AND_FRRS_INTEGRATION_TESTS.md
│   ├── 04_DOCUMENT_PROCESSING_TEST_MATRIX.md
│   ├── 05_UI_RESPONSIVENESS_AND_ACCESSIBILITY_TESTS.md
│   └── 06_TEST_DATA_DEFECTS_AND_RELEASE_READINESS.md
│
├── 09_DEVELOPMENT_OPERATIONS/
│   ├── 01_LOCAL_DEVELOPMENT_SETUP.md
│   ├── 02_GIT_BRANCHING_AND_CHANGE_WORKFLOW.md
│   ├── 03_OPENCODE_WORKFLOW_AND_REPORTING.md
│   ├── 04_DEPENDENCY_AND_VERSION_MANAGEMENT.md
│   ├── 05_LOGGING_AND_DIAGNOSTICS.md
│   └── 06_BACKUP_RESTORE_AND_RECOVERY.md
│
├── 10_ROADMAP_AND_HANDOVER/
│   ├── 01_IMPLEMENTATION_ROADMAP.md
│   ├── 02_FUNDAMENTALS_OF_RESEARCH_DELIVERY_PLAN.md
│   ├── 03_CAPSTONE_CONTINUATION_PLAN.md
│   ├── 04_FoR_TO_CAPSTONE_HANDOVER_CHECKLIST.md
│   └── 05_RELEASE_AND_MILESTONE_LOG.md
│
└── 11_REFERENCE_MATERIALS/
    ├── README.md
    ├── approved_discussion_records/
    ├── source_materials/
    ├── diagrams_and_figures/
    └── legacy_historical_only/
```

This is a comprehensive structure of roughly seventy Markdown documents plus source/reference materials. That is a deliberate upper-level breakdown for a complex project, not a requirement to create empty or repetitive pages. If the inspected evidence shows a few adjacent topics are genuinely inseparable, OpenCode may propose merging them while preserving every specified content area, cross-reference, and approval boundary. The goal is navigability and maintainability, not file count for its own sake.

---

## 3. Root documents

### `README.md`

The short package landing page. It must explain:

- What SyllabiHub is and what this Handoff v2 package is for.
- That Handoff v2 is development-focused and separate from Handoff v1.
- Where to start (`00_START_HERE.md`).
- That OpenCode must follow root `AGENTS.md`.
- The folder map and purpose of each section.
- The status-label legend.
- The academic phase boundary: FoR first; Dashboard and SyllabiHub AI deferred to Capstone.
- The authoritative-source hierarchy.
- A warning that reference/legacy files are not automatically active instructions.

Keep it an orientation page, not a duplicate of the entire project context.

### `AGENTS.md`

The SyllabiHub-specific root instruction file for OpenCode. It must contain enforceable, concise project rules and direct links to the detailed documents. It must not be copied from FRRS's `AGENTS.md`. The mandatory sections are specified separately in `02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md`.

### `00_START_HERE.md`

The first-read guide for developers and OpenCode. It must provide:

- Required reading order.
- Project status and current development phase.
- Current immediate priority.
- What can be implemented now and what is deferred.
- Where to find source evidence, decisions, requirements, architecture, and test rules.
- How to interpret decision/status labels.
- Safe local-development warning.
- A short “before changing code” checklist.

Suggested required reading order: `AGENTS.md` → project overview → academic phases/scope → approved decision baseline → requirements and traceability → system architecture → FRRS/auth handoff → relevant technical design → testing/security → roadmap.

---

## 4. `01_PROJECT_CONTEXT/`

### `01_PROJECT_OVERVIEW_AND_HISTORY.md`

Record the official project title, institutional context, problem context, intended users, purpose, high-level solution, project origin, major scope changes, and the distinction between research approval and implementation. Keep factual project history chronological and supported by the source register. Do not rewrite Chapters 1–3 here; summarize and link to them.

### `02_ACADEMIC_PHASES_AND_MODULE_REQUIREMENTS.md`

Record the professor's exact modules and phase boundaries:

- Fundamentals of Research: Module 1 (Log In; RBAC—Roles and Permissions; Maintenance; Audit Trail) and Module 2 (System Process).
- Capstone: Module 3 (Dashboard, including AI Integration).

Explain that both phases are continuation of the same SyllabiHub project and the finalized Chapters 1–3 remain the unchanged research baseline. Clarify that basic navigation, home/access options, and workspace entry are not the full Dashboard module. Explicitly state that SyllabiHub AI functionality is not implemented during FoR but remains part of the overall project for Capstone. Preserve FRRS's existing OpenAI functionality.

### `03_SCOPE_AND_SYSTEM_BOUNDARIES.md`

Define in-scope, out-of-scope, phase-deferred, FRRS-owned, and SyllabiHub-owned capabilities. State that SyllabiHub complements FRRS and does not replace or recreate FRRS modules. Include the separate public syllabus viewing interface, and state that only officially approved/publicly eligible syllabi can be exposed. Link to detailed ownership and requirements matrices.

### `04_ACTORS_ROLES_AND_RESPONSIBILITIES.md`

Describe institutional actors and system responsibilities using verified sources. Separate FRRS institutional identities/roles from SyllabiHub application permissions. Do not assume that FRRS role names map one-to-one to SyllabiHub privileges. Include a responsibility matrix for faculty, FRRS institutional administrators/reviewers, and SyllabiHub administrators only where supported by sources. Mark uncertain actor duties as unresolved.

### `05_GLOSSARY_AND_TERMINOLOGY.md`

Define recurring terms consistently: FRRS, HAP, IDP, institutional role, application permission, template readiness, master-template version, working revision, official syllabus version, workspace, authorization code, audit event, public syllabus, FoR, Capstone, and other terms found in the actual sources. Distinguish similarly named but different concepts.

---

## 5. `02_GOVERNANCE_AND_DECISIONS/`

### `01_SOURCE_AUTHORITY_AND_EVIDENCE_REGISTER.md`

Inventory every source actually reviewed. For each source record title/path, type, date/version if known, scope it supports, relevant page/section/file path, authority level, whether it is current or historical, and review status. Include the final Chapters 1–3, Handoff v1, approved discussion records B/C/D/E/F/H/I, discovery materials, FRRS local source export, and relevant figures. Do not claim a source was read if it was only listed in a ZIP. Record unavailable or unreadable sources honestly.

### `02_APPROVED_DECISION_BASELINE.md`

Create a consolidated, readable record of decisions that must not be casually changed. Organize by project identity, academic phase, boundaries, authentication, local architecture, tech stack, editor, documents, UI/brand, security, data ownership, and workflow. Every decision must have a stable `DEC-###` ID, status, rationale, date/context, evidence/source, affected documents, and constraints. Link to the detailed technical document rather than duplicating all its implementation details.

### `03_DECISION_LOG.md`

Chronological, append-oriented log of decisions and material changes. Distinguish new decisions from clarification of an existing decision. Include: ID, date, subject, previous state, decision, rationale, approver/evidence, status, and documents affected. Never silently overwrite history.

### `04_OPEN_QUESTIONS_RISKS_AND_UNVERIFIED_ITEMS.md`

Track unresolved decisions, technical risks, assumptions, dependencies, owner/decision authority, impact, evidence needed, and next verification action. Include unresolved PDF engine, storage provider, exact SyllabiHub package versions, IDP production flow, final auth handoff contract, Umo integration details, AI provider/model (Capstone only), dashboard visualization library (Capstone only), data retention policy, and any gaps found in the sources. Do not force a decision simply to make the list look complete.

### `05_CHANGE_CONTROL_AND_APPROVAL_RULES.md`

Define which changes OpenCode may make independently within an approved feature and which need the user's explicit approval. Major architecture changes, new dependencies with meaningful risk, data migrations/destructive DB actions, FRRS source changes, permission model changes, changes to approved requirements, external integrations, credential changes, and phase-boundary changes require approval. Require impact assessment, rationale, files affected, tests, rollback plan, and documentation update.

---

## 6. `03_REQUIREMENTS_AND_WORKFLOWS/`

### `01_FUNCTIONAL_REQUIREMENTS.md`

List individually testable functional requirements with stable `FR-###` IDs. Group by the professor's Module 1, Module 2, cross-cutting public access, and future Capstone Module 3. Each requirement must include name, clear “shall” statement, phase, actor, preconditions, expected behavior, alternate/failure behavior, priority if known, source reference, related business rules/use cases, and acceptance criteria. Do not invent requirements from generic software conventions; label recommendations as proposed until approved.

### `02_NON_FUNCTIONAL_REQUIREMENTS.md`

Record evidence-supported NFRs with stable `NFR-###` IDs: security, privacy, reliability, performance, usability, accessibility, maintainability, compatibility, backup/recovery, and auditability as applicable. Quantitative targets such as response time, file size, retention duration, or availability must not be invented. Mark them TBD with a measurement/decision owner where unknown.

### `03_BUSINESS_RULES_AND_VALIDATION.md`

Record domain rules with `BR-###` IDs. Include syllabus lifecycle, ownership boundaries, document/file rules, template-readiness lifecycle, version-lineage separation, public eligibility, faculty-controlled explicit handoff, and any validated course/term rules. Each rule needs a source/evidence and affected requirements. Do not confuse FRRS official HAP statuses with SyllabiHub's internal template readiness.

### `04_USE_CASES_AND_END_TO_END_WORKFLOWS.md`

Describe key flows as numbered steps and diagrams where useful: home/access choices; local FRRS login and return; future IDP route; role selection; opening/creating authorized faculty workspace; retrieving and preparing the mapped template; editing/autosave/recovery/revisions; DOCX/PDF preparation; faculty explicit submission handoff; FRRS institutional review/approval; public browsing; permission maintenance; audit review. Include normal, alternate, and failure paths. Mark future Capstone AI/Dashboard workflows as deferred, not FoR implementation.

### `05_REQUIREMENTS_TRACEABILITY_MATRIX.md`

Map every `FR-###`, `NFR-###`, and `BR-###` to source evidence, academic module/phase, actor, workflow, design document, implementation milestone, test ID, acceptance status, and current state. No current FoR requirement may be unassigned. Deferred Capstone requirements must remain visible and clearly gated.

### `06_PHASE_ACCEPTANCE_CRITERIA.md`

Define what constitutes successful FoR demonstration and what is reserved for Capstone. Include measurable, demonstrable acceptance criteria based on professor requirements and approved scope. Do not treat the existence of a page as proof of complete behavior. Include phase exit criteria and the future Capstone readiness condition.

### `07_RBAC_AND_PERMISSION_MATRIX.md`

Separate FRRS institutional role/context from SyllabiHub app-level permission keys. Include a matrix of proposed SyllabiHub actions by application role/permission only where confirmed or approved. Mark unknown mappings as unresolved. Include default permissions, per-account overrides (approved direction), deny-by-default behavior as a security recommendation, and permission enforcement on the server—not UI visibility alone. Do not recreate FRRS role management.

### `08_MAINTENANCE_OWNERSHIP_MATRIX.md`

Classify every candidate maintenance item as FRRS-owned, SyllabiHub-owned, shared-through-integration, or not yet determined. FRRS-owned items such as institutional users/roles, academic context, official HAP master templates, and formal institutional records remain in FRRS. SyllabiHub may maintain its own app settings, application permissions, and internal configuration where approved. Do not invent a maintenance screen list before source/requirements review.

### `09_AUDIT_EVENT_CATALOG.md`

List events SyllabiHub needs to audit, with event ID, actor, action, target/resource, timestamp, outcome, correlation/reference ID if appropriate, phase, sensitivity, and who may view it. Include significant authentication handoffs, permission/configuration changes, workspace/document operations, and integration outcomes where appropriate. Never log passwords, API keys, authorization codes, session secrets, or unnecessary document contents. Retention policy remains unresolved until validated.

---

## 7. `04_SYSTEM_ARCHITECTURE/`

### `01_SYSTEM_CONTEXT_AND_ARCHITECTURE.md`

Provide system-context diagrams and a concise architecture description. Show FRRS, SyllabiHub, browser, MySQL databases, future IDP, and only verified/approved external systems. Distinguish local-development architecture from intended institutional deployment. Label proposed/future connections.

### `02_COMPONENTS_AND_RESPONSIBILITY_BOUNDARIES.md`

Describe each major component and who owns it. Explain FRRS vs. SyllabiHub responsibilities, Laravel backend, Blade/Bootstrap/Alpine/Livewire frontend, isolated Umo Editor component, database, document processing, and public browsing. Do not add components solely to make the diagram look sophisticated.

### `03_DATA_FLOWS_AND_TRUST_BOUNDARIES.md`

Document identity, role/context, workspace, template, document, submission, approval, and public-viewing flows. Mark trusted/untrusted inputs and data crossing application boundaries. Include data classification and sensitive-data handling. Ensure diagram labels match actual/proposed interfaces.

### `04_FRRS_INTEGRATION_BOUNDARY.md`

Define which system owns each entity/process and the permitted integration interactions. FRRS remains authoritative for institutional identity/authentication, institutional roles and academic context, HAP master-template lifecycle, official submission/review/approval, institutional records, notifications, and oversight. SyllabiHub owns authoring/workspace/drafts/working revisions/template readiness/document processing/app permissions/handoff orchestration/public view. Document each intended FRRS modification with justification and compatibility concerns.

### `05_AUTHENTICATION_HANDOFF_DESIGN.md`

Describe the proposed short-lived, single-use authorization-code handoff. Include actors, sequence, trust boundary, allow-listed callback, state/CSRF validation, expiry, single-use/replay prevention, server-to-server redemption/verification, issuer/client/audience checks as applicable, role-context claims, failure paths, and logging rules. Clearly mark the protocol/API contract as proposed until actual FRRS code and relevant stakeholders validate it. Never invent endpoint names or database schema.

### `06_SESSION_LOGOUT_AND_REVOCATION.md`

Specify separate FRRS and SyllabiHub sessions, unique cookie names, separate APP_KEY and session stores, consistent localhost hostname, cookie attributes, session regeneration, timeout policy (TBD until approved), local logout, FRRS logout, SyllabiHub logout, revocation/stale-role handling, and failure behavior. Explain that browser cookies are not isolated by port: unique names avoid collisions but do not remove port differences.

### `07_AUTHORIZATION_AND_RBAC_ARCHITECTURE.md`

Explain authentication vs. authorization, source of institutional role context, SyllabiHub permission checks, application-level roles and per-account overrides, server-side enforcement, default-deny recommendations, and authorization at route/action/resource level. Cross-reference the role/permission matrix.

### `08_AUDIT_TRAIL_ARCHITECTURE.md`

Describe audit event capture, fields, integrity/access protection, who can view records, sensitive data exclusions, relation to FRRS institutional audit trail, and unresolved retention decisions. SyllabiHub audit data is separate from FRRS's audit system.

### `09_ERROR_HANDLING_AND_RECOVERY.md`

Describe expected behavior for unavailable FRRS, failed/expired handoff, permission denied, missing/retired template, document import/export failure, interrupted autosave, storage failure, and invalid public access. Include user-facing state principles, safe logs, retry/idempotency considerations, and recovery behavior. Do not prescribe unverified FRRS behavior.

---

## 8. `05_TECHNICAL_DESIGN/`

### `01_TECH_STACK_AND_VERSION_POLICY.md`

Record the approved SyllabiHub direction and explicitly distinguish it from FRRS's stack. SyllabiHub: Laravel/PHP backend, MySQL, Blade, Bootstrap, Vanilla CSS, Alpine.js, Livewire; Umo Editor (Vue-based) as an isolated iframe component subject to proof of concept; PHPWord for DOCX generation; PHPWord Word2007 Reader as first DOCX import candidate and Mammoth.js as second candidate. PDF engine, storage provider, exact Laravel/PHP/Node/package versions, dashboard visualization library, and future AI provider remain unresolved. Verify installed local versions before choosing dependencies. Do not automatically copy FRRS's React/Inertia/Tailwind choices into SyllabiHub.

### `02_LARAVEL_MVC_AND_CODE_ORGANIZATION.md`

Define a maintainable Laravel organization: routes declare entry points; controllers handle HTTP orchestration/validation and remain reasonably thin; models represent persistence/relationships; form requests or validators may be used where appropriate; domain/business orchestration belongs in a service/action only when complexity justifies it. Avoid unnecessary repository/service/helper/DTO layers and huge controllers. Preserve separation of responsibilities without overengineering. Show sample directory conventions only after verifying selected Laravel version and project setup.

### `03_FRONTEND_ARCHITECTURE.md`

Document Blade, Bootstrap, Vanilla CSS, Alpine.js, Livewire roles; component boundaries; server/client responsibilities; progressive enhancement; asset organization; no Tailwind/React assumption for SyllabiHub. Explain how the Vue-based Umo Editor will be isolated and integrated only after its POC. Include maintainability and responsive layout principles.

### `04_UMO_EDITOR_PROOF_OF_CONCEPT.md`

Define the isolated POC scope, acceptance criteria, dependencies, license/release verification, iframe embedding, origin-validated `postMessage` communication, serialization/restoration, persistence interface, autosave feasibility, sanitization/validation, keyboard/accessibility behavior, desktop/mobile constraints, and integration risks. Do not treat integration as proven until tested. If it fails, document evidence and alternatives for user approval; do not silently switch to Tiptap or another editor.

### `05_DATABASE_AND_MIGRATION_STRATEGY.md`

Define separate SyllabiHub DB, schema ownership, migration conventions, foreign-key/data-integrity policy, archival/history requirements, and safe schema-change procedure. Do not place SyllabiHub tables in FRRS DB. Do not write speculative schema as confirmed; label proposed tables/relationships. Never run migrations against FRRS. No destructive migration/reset/seeder without approval.

### `06_FILE_STORAGE_AND_UPLOAD_HANDLING.md`

Define file ownership, storage abstraction needs, private/public separation, access authorization, upload validation, file-size limits as unresolved until requirements/hosting are known, malware scanning evaluation, naming/storage paths, retention and deletion rules, backup/recovery, and provider choice. Cloud storage provider remains unresolved; do not assume Supabase/S3 or another provider is approved unless a later explicit decision says so.

### `07_DOCUMENT_PROCESSING_AND_VERSIONING.md`

Document PHPWord generation; PHPWord Word2007 Reader as first import candidate; Mammoth.js as second import candidate; PDF engine unresolved. Test headers/footers, tables, merged cells, lists, page breaks, numbering, fonts, images, and template fidelity. Define distinct lineages for FRRS master-template versions, SyllabiHub working revisions, and submitted/officially approved syllabus versions. Preserve historical metadata (month and year minimum where applicable) and histories when records/files are withdrawn or removed, following validated business rules. A course record may have separate PDF and DOCX files or neither; do not assume both are mandatory.

### `08_API_AND_INTEGRATION_CONTRACTS.md`

Inventory only verified interfaces and clearly marked proposed contracts. Record method, route, authentication, authorization, request/response shape, errors, idempotency, versioning, source of truth, and tests when actually known. Do not fabricate API endpoints or claim proposed handoff protocol is already implemented. No API for SyllabiHub should be declared final merely from a design suggestion.

### `09_CONFIGURATION_AND_LOCAL_ENVIRONMENT.md`

Specify a fresh SyllabiHub environment, separate `.env`, `APP_KEY`, DB, sessions, storage, and cookie name. FRRS local database remains `frrs_staging_copy`, with `frrs_local` preserved. Planned local folders `C:\Laravel-Projects\FRRS` and `C:\Laravel-Projects\SyllabiHub`; provisional ports 8000/8001 must be checked. Use consistent `localhost` hostname. Do not copy the separate environment reference or secrets. Local mail should be safely configured not to send real email. Verify installed PHP/Composer/Node/npm/MySQL and Apache/runtime versions before setup. Do not use XAMPP (user preference). Do not assume that FRRS dependencies are SyllabiHub dependencies.

### `10_FUTURE_DASHBOARD_DESIGN_CAPSTONE_ONLY.md`

Record the future Module 3 Dashboard as deferred. Separate it from FoR's basic homepage/navigation/workspace entry. Capture only approved scope and design considerations; do not specify a visualization library or implement dashboard metrics without evidence/approval. Clearly state “Capstone only.”

### `11_FUTURE_AI_DESIGN_CAPSTONE_ONLY.md`

Record future AI scope for Capstone only: Draft Content, Improve Content, Analyze Syllabus, Summarize and Explain. AI is advisory; faculty remains responsible; no autonomous approval/submission/finalization or silent overwrite. Provider/model, privacy/retention, cost, prompt architecture, logging, and evaluation remain unresolved. Do not implement services, dependencies, schema, credentials, or provider configuration during FoR. Explicitly preserve FRRS's existing independent OpenAI integration.

---

## 9. `06_UI_UX_AND_BRAND/`

### `01_BRAND_IDENTITY_AND_VISUAL_DIRECTION.md`

Document red and white as primary brand colors; neutral gray/charcoal as supporting colors; light mode default with dark-mode option; proposed Manrope or Poppins (not yet locked); Lucide icon family; product wordmark/logo concept as proposed, not final artwork. Capture quality bar and rejected visual patterns: no excessive gradients, glassmorphism, cluttered generic dashboards, meaningless metrics, excessive cards, random floating elements, or AI-slop styling.

### `02_DESIGN_TOKENS_AND_COMPONENT_STANDARDS.md`

Define only approved/proposed tokens and clearly label status: 4px base spacing grid and common 8px multiples; spacing examples (8px icon/label, 8px field label gap, 16px form field gap, 24px card padding, 32–48px major sections, 32px desktop page padding, 16–20px mobile). Specify typography scale, colors, radii, shadows, focus, buttons, fields, tables, alerts, icon sizing, and component rules. Exact values should be consolidated and validated before implementation.

### `03_INFORMATION_ARCHITECTURE_AND_NAVIGATION.md`

Define the three exact homepage access labels: `Login Locally`, `Login via FRRS (IDP)`, `Browse Public Syllabi`. Define navigation by user task and phase. Explain that public browsing does not require login and is limited to officially approved/public-eligible records. Do not introduce the full Dashboard in FoR. Keep page structures purpose-specific rather than repeating one generic dashboard layout.

### `04_SCREEN_SPECIFICATIONS.md`

For every planned screen, document purpose, authorized audience, route placeholder only if unverified, entry/exit points, key components, data needed, actions, permission requirements, responsive behavior, loading/empty/error/success states, and acceptance criteria. Include homepage/access choices, login return state (FRRS side), faculty workspace, template selection/retrieval, editor workspace, document preview/export, handoff status, public search/list/detail, and maintenance/audit screens only when supported. Mark Capstone Dashboard separately as deferred.

### `05_RESPONSIVE_ACCESSIBILITY_AND_UI_STATES.md`

Define supported desktop/tablet/mobile behavior, semantic controls, keyboard navigation, visible focus, contrast, form labeling/errors, screen-reader considerations, reduced motion, and consistent loading/empty/error/success/permission-denied states. Avoid claiming formal accessibility compliance before testing.

### `06_UI_ACCEPTANCE_CRITERIA.md`

Create testable design acceptance criteria per screen and shared component. Require screenshot review at agreed desktop and mobile viewports before treating major screens as approved. Record reviewer feedback and revision status. UI acceptance is separate from functional acceptance.

---

## 10. `07_SECURITY_AND_PRIVACY/`

### `01_SECURITY_BASELINE_AND_THREAT_MODEL.md`

Define assets, trust boundaries, attackers/misuse cases, threat scenarios, security controls, and residual risks. Include authentication-code theft/replay, open redirect, CSRF, session fixation/collision, privilege escalation, unauthorized document/public access, upload abuse, XSS/content injection, IDOR, and sensitive log exposure where relevant. Do not claim a formal standard certification.

### `02_DATA_CLASSIFICATION_PRIVACY_AND_RETENTION.md`

Classify institutional identity data, account/role context, syllabus metadata, working drafts, official syllabus files, audit metadata, and public data. Define least-privilege access, purpose limitation, data minimization, retention/deletion/archive questions, and public exposure rules. Do not invent legal interpretations or retention durations; flag requirements for institutional/privacy validation.

### `03_SECRETS_AND_CREDENTIAL_HANDLING.md`

Require environment-based server-side secrets, safe `.env.example`, no committed keys, rotation procedure, restricted logs, distinct app keys, and independent FRRS/SyllabiHub credentials. Record the prior exposure/rotation recommendation without reproducing any secret values. Never request the user to upload raw `.env` or API key material.

### `04_FILE_AND_DOCUMENT_SECURITY.md`

Cover upload allow-lists, MIME/extension/content validation, size limits (TBD), private storage, authorization checks, safe filenames, generated preview access, download response headers, temporary-file cleanup, document conversion isolation, malicious content risk, and public-file eligibility. Decisions requiring a provider or scanner remain open.

### `05_AUDIT_LOG_PROTECTION_AND_ACCESS.md`

Define audit confidentiality, authorized viewers, integrity/alteration protection, sensitive-data exclusions, retention policy status, and export/access controls. Keep SyllabiHub audit trail distinct from FRRS institutional audit records.

---

## 11. `08_TESTING_AND_QUALITY/`

### `01_TEST_STRATEGY.md`

Define test levels (unit, feature/integration, browser/UI, manual acceptance, security-focused), environments, entry/exit criteria, test data principles, and reporting. Distinguish tests actually executed from planned tests.

### `02_TEST_CASES_AND_ACCEPTANCE_MATRIX.md`

Maintain stable `TEST-###` IDs linked to requirement IDs and acceptance criteria. Include setup, steps, expected result, actual result, status, evidence, and defects. Use normal, negative, boundary, interruption, and recovery scenarios.

### `03_AUTHENTICATION_AND_FRRS_INTEGRATION_TESTS.md`

Include single-role login, multi-role selection, local login return, future IDP return, code expired/reused/mismatched, invalid callback, incorrect state, disabled account, revoked role, FRRS unavailable, SyllabiHub session expiry, independent sessions, simultaneous app sessions, logout/revocation, and regression tests for existing FRRS login/IDP behavior. Clearly separate tests possible in local staging from production/IDP verification requiring authorization.

### `04_DOCUMENT_PROCESSING_TEST_MATRIX.md`

Use representative documents containing headers/footers, tables, merged cells, lists, numbering, page breaks, page numbering, styles/fonts, images, and difficult layouts. Evaluate PHPWord generation, candidate import methods, PDF fidelity, invalid/unsupported documents, and file versions. Record the actual results; do not claim fidelity without test evidence.

### `05_UI_RESPONSIVENESS_AND_ACCESSIBILITY_TESTS.md`

Define browser/viewport coverage, keyboard/visible focus checks, form validation, responsive layouts, theme behavior, UI states, and screenshot review process. Device/browser targets remain subject to local availability and approved requirements.

### `06_TEST_DATA_DEFECTS_AND_RELEASE_READINESS.md`

Define synthetic/test data rules, no production data in test fixtures, defect severity and status, release readiness checklist, known issues, regression record, and phase acceptance evidence. Do not add real student/faculty details into screenshots or logs.

---

## 12. `09_DEVELOPMENT_OPERATIONS/`

### `01_LOCAL_DEVELOPMENT_SETUP.md`

Document exact prerequisites only after environment inventory. Include project folders, ports, database creation, environment setup, dependency installation, local hostnames, Apache/runtime configuration if applicable, and verification steps. Separate FRRS setup from SyllabiHub setup. No XAMPP. Avoid commands that execute destructive operations without an approval gate.

### `02_GIT_BRANCHING_AND_CHANGE_WORKFLOW.md`

Define branch naming, small changes, commit conventions, review expectations, lockfile handling, conflict resolution, rollback/revert practice, and prohibition on committing secrets/runtime files. Preserve the user's actual remote/branch arrangement in FRRS; do not add an upstream remote unless explicitly approved.

### `03_OPENCODE_WORKFLOW_AND_REPORTING.md`

Specify inspect → plan → approval when needed → implement narrowly → test → review diff → update docs → report. Include what OpenCode must report each task: request, inspected files, plan, changed files, tests run/results, skipped tests and reasons, security/data impact, unresolved issue, doc updates, and suggested next step. Never claim tests or actions not performed.

### `04_DEPENDENCY_AND_VERSION_MANAGEMENT.md`

Require version verification before dependency choices, compatibility checks, minimal additions, licenses/security/maintenance review, lockfile updates, and rationale for new packages. Avoid adding packages to pre-build deferred AI/Dashboard capabilities.

### `05_LOGGING_AND_DIAGNOSTICS.md`

Define useful structured/loggable events, correlation identifiers for handoffs, redaction, log location/rotation, and local diagnostics without secret or personal-data exposure. No log file should be included in a shareable source export unless sanitized and approved.

### `06_BACKUP_RESTORE_AND_RECOVERY.md`

Define when backups are required before schema/data changes, how to verify restore safety, what is excluded from source control, how private document storage is backed up, and recovery validation. Exact schedules, retention, and providers remain unresolved until approved.

---

## 13. `10_ROADMAP_AND_HANDOVER/`

### `01_IMPLEMENTATION_ROADMAP.md`

Present the overall staged sequence and dependencies. Reconcile the previously approved technical sequence with the newly confirmed academic phase boundary. Keep AI and full Dashboard in Capstone, even though AI appeared as an earlier numbered step in the older generic roadmap. Do not let the older order override the newer explicit phase decision.

### `02_FUNDAMENTALS_OF_RESEARCH_DELIVERY_PLAN.md`

List FoR deliverables, requirements, build order, acceptance evidence, known dependencies, and explicit exclusions. Prioritize Module 1 and Module 2. Include the foundation, authentication, design, Umo POC, workspace/template, autosave/revisions, document processing, FRRS submission handoff, public viewing/admin work only as mapped to approved scope and academic requirements, and testing/security. Do not implement the full Dashboard or SyllabiHub AI here.

### `03_CAPSTONE_CONTINUATION_PLAN.md`

Define the next phase of the same project: Module 3 Dashboard and approved AI integration, plus other remaining capstone objectives. Carry forward final Chapters 1–3 unchanged unless professor formally instructs otherwise. Revisit AI provider/model, evaluation, privacy, cost, and Dashboard data visualization at Capstone. No SyllabiHub AI implementation during FoR.

### `04_FoR_TO_CAPSTONE_HANDOVER_CHECKLIST.md`

Checklist for Git milestone/tag, app source, database migration history, environment template, current schema, setup instructions, test results, completed/deferred requirements, known defects, integration contracts, security issues, document templates/version history, and outstanding decisions. Ensure Capstone continues from FoR without rebuilding unnecessarily.

### `05_RELEASE_AND_MILESTONE_LOG.md`

Append-only milestone record with date, version/tag, scope, completed requirements, test evidence, known issues, and approval status. Never call a milestone complete without evidence.

---

## 14. `11_REFERENCE_MATERIALS/`

### `README.md`

Explain the purpose and authority level of each reference subfolder and warn that legacy items are historical unless re-approved.

### `approved_discussion_records/`

Preserve the seven approved PDFs: Discussion B, C, D, E, F, H, and I. Do not rewrite the original records. The source register should identify which decisions they support and whether a later decision supersedes any detail.

### `source_materials/`

Use this organization for the relevant original sources retained in Handoff v2:

```text
source_materials/
├── FRRS_Discovery_and_Meeting_Records/
│   ├── Meeting_Notes/
│   ├── Meeting_Transcripts/
│   └── Meeting_How_To_Videos/
└── Initial_Project_Discovery/
```

Retain only source material that materially supports development, workflows, or requirements: FRRS meeting notes and three transcripts; client discovery guide and preliminary requirements analysis; and the four role/how-to videos (Faculty Users, HAP, Super Admin, University Director) where they help verify role workflows. Record exact paths and what each source supports. Do not claim a video was reviewed unless it was actually watched or its contents were otherwise inspected. Do not duplicate the entire Handoff v1 archive unnecessarily.

### `primary_baseline/`

Include unchanged copies of final Chapter 1 v5, Chapter 2 v5, and Chapter 3 v7 PDFs if practical, or clearly identify their separate authoritative location. They are the frozen manuscript baseline. Never modify them as part of Handoff v2.

### `diagrams_and_figures/`

Include approved figures such as current/proposed process flows and conceptual framework only when their source and version are verified. Each diagram must have a caption, source, version/date where known, and a note explaining whether it is research baseline, operational workflow, or a proposed technical design. Do not silently redraw or alter final manuscript figures.

### `legacy_historical_only/`

Store or refer to older technical references and superseded guidance. The relevant historical technical references include `SyllabiHub - Comprehensive Project Planning and Technical Reference (Part 1).pdf`, `Part 2.pdf`, and `SyllabiHub - Revised Scope and Technical Decision - Guide.pdf`. Include a `README.md` that lists what is superseded and why. Especially flag the old Mock Integration Adapter approach (explicitly rejected; use the actual local FRRS source and real authorized integration path), Tailwind-based SyllabiHub frontend (superseded by Bootstrap + Vanilla CSS), Tiptap (superseded by Umo Editor as the primary editor candidate), and obsolete stack proposals. Historical material must never be treated as active OpenCode instruction.

The PUP Research Manual guide, PixCel reference-manuscript guide, and old new-conversation prompt are research/continuation aids rather than active software-development instructions. Do not carry them into the active Handoff v2 root as current technical guidance. They may be omitted or archived under a clearly labelled historical/academic-reference area if there is a concrete reason to retain them. The Capstone Defense Presentation draft is explicitly out of scope and should be disregarded.

The Handoff v1 archive also refers to `syllabihub-frontend-redesign (1).md`, but that file was not present in the inspected Handoff v1 ZIP. Do not assume its contents or claim it was reviewed. If it is provided separately in the new conversation, inspect it and determine whether any approved decisions remain relevant; otherwise rely on the explicit approved UI decisions and record the missing reference as a source gap.

---

## 15. Required Markdown metadata and cross-reference conventions

Each substantive technical/requirements/governance Markdown file should begin with a small metadata block. YAML front matter is acceptable, for example:

```yaml
---
title: Authentication Handoff Design
status: APPROVED_DIRECTION
applicable_phase: FoR
last_reviewed: 2026-11-29
source_basis:
  - "FRRS local source: app/Http/Controllers/AuthController.php (verify exact path/lines)"
  - "Approved project decision DEC-0XX"
related_documents:
  - "../06_SESSION_LOGOUT_AND_REVOCATION.md"
  - "../../07_SECURITY_AND_PRIVACY/01_SECURITY_BASELINE_AND_THREAT_MODEL.md"
---
```

Rules:

- Do not copy the example date/status/source as facts; use actual values.
- Every assertion based on a PDF should cite document title and page/section.
- Every source-code finding should cite exact relative path and, where practical, symbol/line or method name.
- Every decision should link to its `DEC-###` record.
- Every requirement should link to tests and acceptance criteria.
- Use relative Markdown links and verify they resolve.
- Add a “Known limitations / unresolved points” section when applicable.
- Record when a document is a recommendation rather than an approved requirement.

## 16. Stable ID conventions

Use stable IDs across documents. Do not renumber an ID simply because requirements are reordered.

- `DEC-###` — decision records.
- `FR-###` — functional requirements.
- `NFR-###` — non-functional requirements.
- `BR-###` — business rules.
- `UC-###` — use cases.
- `WF-###` — workflows if distinct from use cases.
- `SEC-###` — security requirements/controls.
- `UI-###` — UI acceptance requirements.
- `TEST-###` — test cases.
- `RISK-###` — risks.
- `ASSUMP-###` — assumptions.
- `OPEN-###` — unresolved questions/items.

The exact numbering may begin at 001. IDs must remain unique across the package. Maintain an index or traceability table.

## 17. What “complete” means

Handoff v2 is not complete merely because every file exists. It is complete when:

- All required subject areas are covered with meaningful content or an explicit unresolved status.
- The source register shows what was actually inspected.
- The authority hierarchy and superseded sources are clear.
- Root `AGENTS.md` is actionable and links to detailed policies.
- All current FoR requirements have IDs, owners/actors, design references, and acceptance tests.
- Dashboard and SyllabiHub AI are visibly deferred to Capstone.
- FRRS's existing OpenAI integration is explicitly preserved.
- Authentication, sessions, RBAC, maintenance ownership, and audit trail are documented in detail.
- Data ownership, versioning, template lifecycle, and public access rules are clear.
- All technical decisions are correctly classified as approved, proposed, or unresolved.
- Markdown links, folder tree, and ZIP contents are checked.
- Handoff v1 and final Chapters 1–3 have not been modified.
