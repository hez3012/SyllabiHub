---
title: "SyllabiHub Rebuild Plan"
status: "PROPOSED"
phase: "FoR M1/M2"
created: "2026-12-01"
owner_role: "Senior Full-Stack Developer (implementation)"
reviewer_role: "Project Owner (QA and acceptance)"
related:
  - "02_GOVERNANCE_AND_DECISIONS/02_APPROVED_DECISION_BASELINE.md"
  - "05_TECHNICAL_DESIGN/02_LARAVEL_MVC_AND_CODE_ORGANIZATION.md"
  - "08_TESTING_AND_QUALITY/01_TEST_STRATEGY.md"
  - "08_TESTING_AND_QUALITY/07_TEST_EXECUTION_LOG.md"
  - "10_ROADMAP_AND_HANDOVER/01_IMPLEMENTATION_ROADMAP.md"
---

# SyllabiHub Rebuild Plan

This plan rebuilds SyllabiHub from a clean application foundation while preserving the documentation, the approved decisions and the old AI implementation as a reference branch. I implement; you review and accept at each gate.

## 1. Operating model

- **I am the senior full-stack developer.** I write code, migrations, tests, and stage reports.
- **You are QA and reviewer.** You approve each gate, test the demo, and accept or reject a stage.
- **No stage is "done" without evidence.** Every stage ends with a report: files changed, commands run, tests and results, screenshots for UI, known limitations, rollback.
- **Small stages, reviewable diffs.** No big-bang rewrite inside a single commit.
- **The approved decision baseline wins** over any older document, including the outdated chapters.

## 2. Environment baseline

| Item | Value |
|---|---|
| Project folder | `C:\Laravel-Projects\SyllabiHub` (same folder) |
| Reference branch | `reference/ai-baseline` |
| Working branch | `main` (rebuild) |
| App URL | `http://localhost:8001` |
| FRRS URL | `http://localhost:8000` |
| Fresh database | `syllabihub_fresh` |
| Fresh test database | `syllabihub_fresh_test` |
| Reference database (do not touch) | `syllabihub_local` |
| PHP / Laravel | 8.5.12 / 13.44.1 (verified) |
| MySQL | 8.0.46 |
| Session cookie | `SYLLABIHUB_SESSION` |
| CSRF cookie | `SYLLABIHUB_XSRF` |
| Storage | local private disk |
| Mail | `log` |

## 3. Cross-cutting standards

- Conventional Laravel MVC. No repository/helper/DTO layers that only forward calls.
- Server-side authorization on every protected route, action and record.
- All list pages paginated; no document body loaded in list queries; downloads streamed.
- Every stage ships tests. `PASS` requires an execution-log row with evidence.
- No secrets, tokens, cookies or document bodies in logs or evidence.
- Every FRRS change is minimal, separately committed, regression-tested and reversible.
- Every stage ends with a Git commit and a short report in `09_DEVELOPMENT_OPERATIONS/`.

## 4. Phase overview

| Phase | Stage | Goal | Gate |
|---|---|---|---|
| 0 | Preparation | Preserve reference, create fresh DBs, approve destructive step | Owner approval |
| 1 | Foundation | Fresh Laravel, config, design tokens, testing guard | Skeleton builds and tests pass |
| 2 | Authentication handoff | FRRS↔SyllabiHub login, Option 3, Approach B, revocation, CSRF | Browser end-to-end |
| 3 | RBAC | 65 keys, evaluator, governance, module gates | Matrix and tests reviewed |
| 4 | UI shell | Homepage, auth shell, design system, responsive | Visual QA |
| 5 | Templates | HAP template retrieval, snapshots, official/archived, readiness | Template flow demo |
| 5B | Template authoring (FoR) | HAP workspace, Umo editor, presets, import, revisions, PDF/DOCX reference, send to FRRS as draft | Authoring and draft-push demo |
| 6 | Workspace | Drive-like list, editor, autosave, revisions, search, archive | Authoring demo |
| 7 | Umo POC | Isolated iframe proof with security gate | GO/NO-GO |
| 8 | Documents | mPDF PDF, PHPWord DOCX, artifacts, fidelity | Generated-file review |
| 9 | Handoff | FRRS receipt endpoint, attempts, retry, monitoring | No false receipt |
| 10 | Review and publication | Director review, auto-publish, official/archived, public view | Public boundary demo |
| 11 | Maintenance, audit, config | App-owned admin surfaces | QA review |
| 12 | Security, high-fidelity UI/UX redesign and release | Audits, design-system and UI-skeleton rebuild, a11y, performance, regression, docs | FoR release gate |
| 13 | Handover | Checklist, evidence, Capstone continuation | Owner acceptance |

---

## Phase 0 — Preparation and safety

**Goal:** preserve the AI build, prepare clean databases, and get explicit approval for the destructive rebuild step.

### Tasks

1. Run `git status` and record the dirty working tree.
2. Create `reference/ai-baseline` from the current state and commit everything, including documentation and the AI implementation. Tag it `ai-baseline-2026-12-01`.
3. Verify the reference branch contains the full AI build and the docs.
4. Create `syllabihub_fresh` (utf8mb4 / utf8mb4_unicode_ci) and a least-privilege user.
5. Create `syllabihub_fresh_test` and its least-privilege user.
6. Confirm the rebuild never points at `syllabihub_local` or any FRRS database.
7. Clear old local FRRS logs that may contain leaked session references (`DEC-130`).
8. Remove the AI application code from `main` only after the reference branch is verified.

### Files/areas removed on `main` (rebuild)

`app/`, `routes/`, `resources/views/`, `resources/js/` (rebuilt), `resources/css/` (rebuilt), `database/migrations/`, `database/seeders/`, `tests/`, `config/` overrides, `composer.json`/`composer.lock`, `package.json`/`package-lock.json`, `vite.config.js`.

Kept: all Markdown documentation, `AGENTS.md`, `.gitignore`, `.editorconfig`, safe `.env.example` (rewritten).

### Approval gate

**This is the only destructive step.** It is executed only after you confirm the reference branch and the database names.

### Rollback

Checkout `reference/ai-baseline`; drop only the new `syllabihub_fresh*` databases.

---

## Phase 1 — Foundation

**Goal:** a clean Laravel application that builds, boots, connects to the fresh database, and exposes the design-token foundation.

### Stage 1.1 — Scaffold and configuration

- Scaffold Laravel 13 into a temporary directory, copy the skeleton into the project without touching documentation.
- Configure `.env` locally: `APP_NAME`, `APP_URL=http://localhost:8001`, `DB_DATABASE=syllabihub_fresh`, `SESSION_COOKIE=SYLLABIHUB_SESSION`, `MAIL_MAILER=log`, `FILESYSTEM_DISK=local`.
- Generate a unique `APP_KEY`.
- Remove Tailwind. Install Bootstrap 5.3, Alpine.js and Lucide.
- Install `phpoffice/phpword` and `mpdf/mpdf`.
- Add `pint` and the base test setup.

**Files:** `composer.json`, `package.json`, `vite.config.js`, `config/*`, `.env.example`, `bootstrap/app.php`, `resources/`.

### Stage 1.2 — Design system foundation

- CSS variables for color, spacing (4px base), radius, elevation, focus rings.
- Poppins headings, Manrope body; Lucide icons.
- Base layouts: public, authenticated shell, error/maintenance.
- Components: button, input, select, table, badge, notice, modal, empty state, pagination.
- Dark-mode tokens prepared but not enabled.
- WCAG 2.2 AA contrast target.

**Files:** `resources/css/tokens.css`, `resources/css/components.css`, `resources/views/layouts/*`, `resources/views/components/*`.

### Stage 1.3 — Testing foundation

- `phpunit.xml` forces MySQL + `syllabihub_fresh_test`.
- `tests/TestCase.php` fail-closed guard: rejects development, reference and FRRS databases and SQLite.
- `TestingDatabaseSafetyTest` proves isolation.
- `composer audit` and `npm audit` run clean or documented.

### Stage 1.4 — Base routes and health

- `/` temporary status page; `/up` health check; safe 404/419/500 pages.
- No product features yet.

### Gate

- `php artisan test` passes.
- `npm run build` passes.
- `vendor/bin/pint --test` passes.
- Database isolation test passes.
- You review the design tokens and base layouts.

---

## Phase 2 — Authentication handoff

**Goal:** the approved FRRS↔SyllabiHub login, session, revocation and CSRF design, rebuilt from the contract with the corrected decisions.

### Stage 2.1 — FRRS integration (minimal change set)

- Add `config/services.php` `syllabihub` block.
- Add `routes/api.php` + register API routing in `bootstrap/app.php`.
- Add `SyllabiHubAuthorizeController` (authorize/token/introspect) or the approved service split.
- Add integration models and migration: authorization codes, auth contexts, revocation outbox, with `session_id_enc`.
- Add AES-256-GCM cipher service with dedicated key, fresh nonce, associated data, key version.
- Add outbox delivery command, dead-letter listing, manual replay; schedule retry.
- Patch logout/unauthorized-logout/role-switch/forced-termination to queue revocation.
- Patch logout diagnostics to remove cookies, session id and raw email (`DEC-128`).
- Correct `APP_URL` to `http://localhost:8000` (`DEC-129`).
- Add the four sidebar `Enter to SyllabiHub` links behind the effective `launch.access`.
- Keep the integration disabled by default.

**Files:** as listed in the approved contract, limited to the minimum.

### Stage 2.2 — SyllabiHub receiver

- `config/services.php` `frrs` block.
- Routes: `/auth/frrs/redirect`, `/auth/frrs/callback`, `/auth/frrs/back`, `/api/frrs/revocations`.
- `FrrsHandoffController`, `FrrsRevocationController`.
- Models: `ExternalIdentity`, `AuthTransaction`, `AuthContext`, `FrrsRevocation`; migration.
- `EnsureFrrsContextIsValid` (zero positive cache).
- `FinalizeFrrsHandoff` + `SessionPersistenceVerifier` (Approach B).
- `SyllabiHubRequestForgery` subclass with `SYLLABIHUB_XSRF`, encryption exclusion, frontend token transport.

### Stage 2.3 — Security and browser tests

- Replayed/expired/tampered code, wrong state/PKCE/nonce, wrong callback.
- Entry A, Entry B, direct FRRS login stays on FRRS.
- Role switch revokes the old context; logout revokes; outage fails closed.
- Cookie inventory and CSRF after FRRS logout.
- Integration switches disabled behaviour.

### Gate

- FRRS regression suite passes.
- Browser end-to-end passes for the four roles.
- No secret, code or raw session id in logs or evidence.
- You review the handoff demo.

---

## Phase 3 — RBAC

**Goal:** the 64-key permission model, evaluator, governance and module gates.

### Tasks

- `PermissionRegistry`: 9 categories, 6 scopes, 64 keys, 256 defaults, protected governance keys.
- `PermissionEvaluator`: deny-over-allow, ambiguity deny, expiry/revocation, delegation bounds, scope helpers, one effective set per request.
- Migrations and alignment seeder for defaults.
- Middleware: `EnsureFrrsContextIsValid`, `EnsurePermission`, `EnsureModuleAccess`.
- Governance UI: global checklists (Super Admin), overrides, delegations, history.
- Module registry for the nine modules with honest status.
- Audit events for every governance action.
- Deny direct-URL access.

### Gate

- Catalogue invariants pass.
- Governance protection tests pass.
- Module matrix passes.
- You review the permission matrix and a governance demo.

---

## Phase 4 — UI shell and public homepage

> **Baseline, not final.** This phase builds the working shell and visual baseline.
> The full high-fidelity UI skeleton and design-system rebuild happens in Phase 12.

**Goal:** the familiar, high-quality interface.

### Tasks

- Public homepage: exactly three entries with current labels; IDP static.
- Authenticated shell: role badge, `Switch role in FRRS`, `Go back to FRRS`, role-aware navigation.
- Design-system components applied consistently.
- Notice/warning/empty/error/disabled states.
- Responsive layouts at 360/768/1024/1440.
- Public catalogue shell (metadata only until Phase 10).
- Keyboard and focus behaviour.

### Gate

- Visual QA: screenshots at the four viewports.
- A11y smoke: labels, focus, contrast.
- No dead controls, no fake metrics.

---

## Phase 5 — Templates

**Goal:** HAP templates become versioned SyllabiHub template packages.

> **Status (`2026-12-01`): Stage 5.1 and 5.2 complete.** Report:
> `09_DEVELOPMENT_OPERATIONS/30_PHASE_05_TEMPLATES_REPORT.md`. Live template file
> retrieval is blocked locally because the copied FRRS staging data references
> files that are not present in this checkout (`DEF-003`); re-upload a `.docx`
> template in FRRS to demo the full flow.

### Stage 5.1 — FRRS read-only retrieval

- Keep FRRS's existing `finalized`/`draft` semantics and accepted `pdf`/`doc`/`docx` uploads unchanged.
- Add a read-only retrieval endpoint for the course template file and metadata.
- SyllabiHub records `pdf`/`doc` templates as `unsupported_format`; readiness is blocked with a clear "DOCX required" message.

### Stage 5.2 — SyllabiHub template package
- Retrieve and store a snapshot: source course, program, file name, hash, copied file.
- Readiness lifecycle: Retrieved → Under Preparation → Under Validation → Ready for Faculty Use → Retired.
- Exactly one `official` per `(course_code, program)`; new official archives the previous.
- Admin UI: official in the main table, archived in a collapsed table; set official.
- Workspace creation: official preselected; archived selectable with a warning; continued drafts keep their version.
- Program resolution from `section_courses.program_id`; ambiguous = not ready.

### Gate

- Template retrieval and versioning demo.
- Official/archived rules verified.
- DOCX-only enforcement verified.

---

## Phase 5B — Course Syllabus Template Authoring (FoR)

> **Scope change (`DEC-148`).** This module is part of FoR delivery. It expands
> the earlier phase boundary that limited FoR to Modules 1 and 2. The full brief
> for the manuscript is `09_DEVELOPMENT_OPERATIONS/32_FOR_SCOPE_CHANGES_FOR_MANUSCRIPT.md`.

**Goal:** the HAP Administrator authors a course syllabus template inside
SyllabiHub and sends it to FRRS as a draft, without manual file uploads.

**Ordering:** execute **Phase 7 (Umo proof of concept)** first. The editor must
prove import and export fidelity before this module is built on it (`DEC-149`).

### Scope

- Workspace list and editor shell for authored templates.
- Immutable revisions with autosave; a push references one exact revision.
- **Preset-first creation (`DEC-153`)**: the template is created from the PUP
  structure, so merged cells and nested tables are correct by construction.
- **Placeholder policy (`DEC-154`)**: Vision, Mission, Quality Policy, ILO and
  College Goals arrive with their content; every other section arrives as an
  outline with blank content for the faculty.
- Add, remove, rename, reorder sections, tables, rows and columns.
- Assisted DOCX import as a **content-level** convenience, with a preview of
  anything not carried across (`DEC-149`).
- **DOCX generated from the structured model** using the PHPWord table API, not
  from editor HTML, so `gridSpan` and `vMerge` survive.
- **Fixed header and footer (`DEC-157`)**: institutional identity, logo, document
  title band, page numbering and document control applied at DOCX/PDF
  generation; locked for Admin and Faculty, changeable only through a preset
  update by the Super Admin.
- PDF and DOCX **reference** downloads produced by the editor.
- **Send to FRRS as draft (`DEC-155`)**: choose the program, generate the DOCX
  from the saved revision, push it, then show the result with a link to the FRRS
  Course Syllabus Template screen and an OK action.

### Data

New tables, separate from `template_packages`:

- `syllabus_workspaces`
- `syllabus_workspace_revisions`
- `syllabus_section_presets`
- `syllabus_pushes`

### FRRS change (approved)

A new server-to-server write endpoint that accepts a generated DOCX and stores it
as a **draft** on a `course_syllabi` row with `faculty_id = null` and the chosen
`program_id` (`DEC-155`). Each push **appends a new row** (`DEC-158`). It must
validate type and size, reject arbitrary paths, be audited, and never request
`finalized`. Only Admin and Super Admin may push (`DEC-159`).

### Security and audit

- Private storage, no public URLs, authorization on every action.
- Import validation: extension, MIME, signature, 100 MB cap.
- Audit: workspace created, revision saved, import completed, reference
  downloaded, push attempted, push result.

### Tests

- Preset loads with every section.
- Sections, rows and columns can be added and removed.
- Revisions are immutable and ordered.
- Import preserves text, headings, lists and table structure; preview lists gaps.
- PDF and DOCX reference downloads match the saved revision.
- Push sends the exact revision, always as a draft, and records success/failure.
- Faculty cannot push; Admin cannot push beyond its scope.
- Oversized and wrong-type uploads are rejected.

### Gate

- Authoring demo with a real course syllabus.
- Import and export fidelity reviewed against a real Word file.
- Push lands in FRRS as a draft and finalizing stays in FRRS.
- Ownership, audit and failure reporting accepted.

---

## Phase 6 — Workspace and authoring

**Goal:** a Google Docs-like workspace with reliable drafts and revisions.

### Delivered

- Authoring workspaces for HAP Administrators, bound to a real FRRS course,
  program and section (`DEC-167`).
- Faculty workspaces started from the official template as an independent copy
  (`DEC-164`); no download step.
- Editor shell with autosave, immutable revisions, restore-as-new-revision and
  assisted Word import.
- DOCX and PDF export from a saved revision; FRRS draft push with revision
  selection (`DEC-168`).
- Archive/delete guards while a workspace is sent to FRRS or with the Director.
- Send to Director with frozen DOCX/PDF artefacts and a read-only workspace
  (`DEC-165`).

See `09_DEVELOPMENT_OPERATIONS/33_PHASE_05B_AUTHORING_PLAN.md` through
`09_DEVELOPMENT_OPERATIONS/41_PHASE_06_FACULTY_WORKSPACE_REPORT.md`.

### Remaining

- Director review, approval, official publishing and archiving of the previous
  official version (Phase 10).

### Gate

- Authoring demo: create, edit, save, revision, restore, delete, recover.
- No cross-faculty access.
- Drafts never disappear from the owner's view.
- Faculty flow: official template → edit → send to Director → locked.

---

## Phase 7 — Umo Editor POC

**Goal:** decide whether Umo can be integrated safely and well.

### Tasks

- Isolated Vue build and iframe host.
- Origin isolation, minimal sandbox, CSP.
- Versioned `postMessage` contract: exact origin/source, schema, size, allow-listed types.
- Server-side sanitization; no tokens or authenticated calls inside the iframe.
- Load/save/restore round-trip; autosave handshake.
- Keyboard, focus, responsive, browser checks.
- Security tests: XSS, origin spoof, oversized message, malformed schema.
- GO/NO-GO note.

### Gate

- Security gate passes.
- You review the POC evidence before any integration.
- If NO-GO, the interim editor remains and a new decision is required.

---

## Phase 8 — Documents

**Goal:** produce a real PDF preview and a real DOCX from a saved revision.

### Tasks

- PDF generator with mPDF from the saved revision; print stylesheet; page layout from the template.
- DOCX generator with PHPWord, template-first: placeholders, table rows, `addHtml()`.
- Artifact records: format, status, checksum, size, revision link, generator version.
- Independent PDF/DOCX statuses; outdated marking.
- Authorized preview/download; streamed responses.
- Fidelity corpus: simple, heavy tables, merged cells, headers/footers, images, long content.
- Known limitations documented.

### Gate

- Generated files open correctly.
- Tables and headers match the template within documented limits.
- You review sample PDFs and DOCX files.

---

## Phase 9 — Handoff and receipt

**Goal:** a truthful submission attempt with a real receipt.

### Tasks

- FRRS receipt endpoint: server-to-server, idempotent, returns a receipt reference; maps to the course-syllabus record.
- SyllabiHub handoff attempt: prerequisites, explicit faculty confirmation, package metadata, correlation id.
- States: blocked, attempted, receipt-confirmed, failed; never claim receipt without it.
- Duplicate prevention and safe retry.
- Monitoring timeline.
- Failure/outage behaviour.

### Gate

- Receipt is recorded only when FRRS confirms.
- Retry does not duplicate.
- You review the handoff demo.

---

## Phase 10 — Director review and publication

**Goal:** the approved review and public catalogue model.

### Delivered

- Director queue of submitted syllabi with course, program, faculty reference,
  revision and submission time.
- Review screen built on the frozen submitted PDF/DOCX.
- Approve with a **publish** choice, or approve privately; return with a required note.
- Official syllabus per course and program, enforced by a DB unique index; the
  previous official steps down to archived but stays publicly visible.
- Public catalogue: anonymous list and reader, search, previous versions, PDF and
  DOCX endpoints, guarded to published and non-withdrawn versions.

See `09_DEVELOPMENT_OPERATIONS/42_PHASE_10_OVERSIGHT_AND_CATALOGUE_REPORT.md`.

### Remaining

- Super Admin withdraw with history and the catalogue administration surface.
- Reviewer assignment so the queue is scoped to the assigned Director.
- Faculty notification when a syllabus is returned.

### Revision (`DEC-181`, `DEC-182`)

- **FRRS is the only template catalogue.** The SyllabiHub Templates and Documents
  module is removed; faculty start from the finalized FRRS syllabus.
- Approval always publishes; the published copy is frozen at approval.
- An approved syllabus stays editable and can be sent to the Director again.
- The public catalogue shows one row per course and program, with a collapsed
  “See archived versions” history.

See `09_DEVELOPMENT_OPERATIONS/44_PHASE_10_REVISION_FRRS_TEMPLATES_REPORT.md`.

### Gate

- Public boundary: drafts, rejected, private and withdrawn are not exposed.
- Official/archived behaviour verified.
- You review the public catalogue as an anonymous visitor.

---

## Phase 11 — Maintenance, audit, configuration, oversight

### Tasks

- Maintenance notices, workspace read-only mode, public catalogue maintenance, bypass.
- Audit trail: events, restricted viewer, scoped export.
- System configuration: strict allow-list; no secrets rendered.
- Oversight: aggregate-only reports and scoped export.
- All surfaces permission-gated and audited.

### Gate

- Read-only mode blocks writes except bypass.
- Audit contains no secrets or document bodies.
- You review each admin surface.

---

## Phase 12 — Security, high-fidelity UI/UX redesign and release

### 12.0 Visual reference (PROPOSED)

The owner supplied a dark, high-contrast SaaS landing reference: charcoal
surfaces, large bold headline, bright pill CTA, floating product cards, rounded
geometry and a soft glow.

Proposed reconciliation with the folder standard: use the reference's
composition and a dark public hero, keep institutional red/white as the brand in
the authenticated app, and use the bright accent only as a secondary highlight or
in the dark theme. The exact palette is confirmed before the redesign begins.

### 12.1 High-fidelity UI/UX redesign

This is **not a cosmetic polish pass**. It rebuilds the UI skeleton and design
system into a finished, high-fidelity product while preserving every behaviour,
route, permission and test.

**Scope**

- Design tokens: color, typography (self-hosted Poppins and Manrope), spacing,
  radius, elevation, motion and focus rings.
- UI skeleton: public layout, authentication layout, application shell
  (sidebar, topbar, content width, page header, action bar, breadcrumbs),
  and page templates for list, detail, form, settings, review and empty states.
- Navigation patterns: role-aware primary navigation, section grouping,
  active states, mobile drawer, keyboard navigation.
- Component system: buttons, inputs, selects, tables, filters, pagination,
  tabs, modals, drawers, toasts, alerts, timelines, steppers, cards and
  status chips.
- Density and rhythm: consistent 4px spacing scale, table density, form
  spacing, content max-widths and responsive breakpoints.
- Interaction: hover, focus, active, disabled, loading, skeleton and error
  states; reduced-motion support.
- Accessibility: WCAG 2.2 AA contrast, keyboard paths, visible focus,
  semantic landmarks and screen-reader labels.
- Responsive: 360, 768, 1024 and 1440 px with no broken actions.
- Visual QA: screenshot set for every screen, consistency checklist and a
  final owner review.

**Guardrails**

- No changes to behaviour, routes, permissions, data model or business rules.
- Every existing automated test must still pass.
- No backend refactor disguised as a redesign.
- Screens are migrated incrementally; no screen ships with a missing state.
- The public catalogue and every planned module get the same skeleton, even if
  their data arrives in later phases.

**Gate**

- Every screen uses the new skeleton and component system.
- All viewports and states pass review.
- Accessibility checks pass.
- Owner visual acceptance.

### 12.2 Security, performance and release

- `composer audit`, `npm audit`.
- Performance budgets and query-count checks.
- Full regression across all stages.
- Traceability: requirements → tests → evidence.
- Milestone log and release notes.
- Demo and acceptance.

### Gate

- All FoR requirements have evidence or an approved exception.
- No blocking security/privacy defect.
- The high-fidelity UI redesign is accepted.
- You accept the FoR scope.

---

## Phase 13 — Handover

### Tasks

- Complete the FoR-to-Capstone checklist.
- Record the accepted commit, environment and limitations.
- Document Capstone prerequisites: Dashboard, AI, provider/privacy gates.

### Gate

- You sign off the handover package.

---

## 5. Stage report format

Every stage report contains:

```text
Stage:
Goal:
Files changed:
FRRS impact:
DB/storage impact:
Security/privacy impact:
Commands run:
Tests run + exact results:
Screenshots/evidence:
Known limitations:
Rollback:
Next gate:
```

## 6. Test and evidence rules

- Every test starts `NOT_EXECUTED`.
- `PASS` requires a row in `08_TESTING_AND_QUALITY/07_TEST_EXECUTION_LOG.md`.
- Disposable databases only for destructive tests.
- Screenshots use synthetic data; no secrets or personal data.
- Previous AI-baseline results are historical and do not carry over.

## 7. Risk register (rebuild-specific)

| Risk | Mitigation |
|---|---|
| Losing the AI reference | Reference branch + tag verified before deletion |
| Pointing at the wrong database | Explicit DB name checks before every migration |
| FRRS regression from the handoff patch | Minimal diff, full FRRS regression, rollback |
| Umo security defect | POC gate; no integration until pass |
| DOCX/PDF fidelity | Corpus tests; documented limits |
| Silent publication of private content | Data-access filter + negative tests |
| Performance drift | Query budgets, pagination, indexes |
| Scope creep into Capstone | Phase gate and traceability |

## 8. Approval gates summary

| Gate | What you approve |
|---|---|
| G0 | Reference branch + destructive rebuild + fresh DB names |
| G1 | Foundation and design tokens |
| G2 | Authentication handoff |
| G3 | RBAC |
| G4 | UI shell |
| G5 | Templates |
| G6 | Workspace |
| G7 | Umo POC GO/NO-GO |
| G8 | Documents |
| G9 | Handoff |
| G10 | Review and publication |
| G11 | Admin surfaces |
| G12 | FoR release |
| G13 | Handover |

---

## 9. Module services and role capabilities

Each module has explicit backend services. Every service re-checks permission **and** resource scope; UI visibility is never the boundary. The role columns show the effective default: `own`, `assigned`, `oversight`, `delegated`, `global`, or `—`.

### 9.1 Module 1 — Syllabus Workspace Management

**Services:** `WorkspaceService` (list, create, update, archive, recover, export), `DocumentService` (current draft), `RevisionService` (checkpoint, compare, restore), `WorkspaceSearchService`.

| Capability | Faculty | Admin (HAP) | Director | Super Admin |
|---|---|---|---|---|
| Enter the authenticated shell (`launch.access`) | ✅ | ✅ | ✅ | ✅ |
| View own/assigned workspace | ✅ own | — | — | — |
| Create workspace from template | ✅ own | — | — | — |
| Edit / save own draft | ✅ own | — | — | — |
| Archive/delete own draft (archive-first) | ✅ own | — | — | — |
| Recover own archived draft | ✅ own | — | — | — |
| Export own workspace metadata | ✅ own | — | — | — |
| Read-only workspace oversight | — | ✅ oversight | ✅ oversight | — |
| Workspace metadata view | — | ✅ oversight | — | — |
| Support access (metadata, no body editing) | — | — | — | ✅ |

**Rules:** no cross-faculty body access by default; oversight never renders draft body content; delete is archive-first; drafts never disappear from the owner's list.

**Reconciliation note:** `DEC-108` allows faculty to delete their own draft, but the seeded matrix currently denies `workspace.archive.own` for Faculty. Phase 3 will set that key to **allow for Faculty** (no new key, 64 keys unchanged) and update the acceptance test.

### 9.2 Module 2 — Template and Document Management

**Services:** `TemplateRetrievalService`, `TemplatePackageService` (create, validate, publish, retire), `TemplateMappingService`, `ReadinessService`, `DocumentGenerationService` (PDF/DOCX), `ArtifactService`, `DownloadService`.

| Capability | Faculty | Admin (HAP) | Director | Super Admin |
|---|---|---|---|---|
| View applicable source template | ✅ assigned | ✅ | — | — |
| View template mapping | ✅ | ✅ | ✅ | ✅ |
| Manage template mapping | — | ✅ | — | — |
| View readiness state | ✅ | ✅ | ✅ | ✅ |
| Manage readiness transitions | — | ✅ | — | ✅ |
| Create template package | — | ✅ | — | ✅ |
| Validate template package | — | — | — | ✅ |
| Publish / retire template package | — | — | — | ✅ |
| Generate PDF / DOCX | ✅ own | — | — | — |
| Download own artifacts | ✅ own | — | — | — |
| Archive a document record | — | — | — | ✅ |

**Rules:** Admin prepares and validates mappings/readiness; only Super Admin publishes/retires a package; a non-DOCX template cannot become Ready; no silent rebase of existing drafts.

### 9.3 Module 3 — Submission Handoff Monitoring

**Services:** `HandoffService` (preflight, initiate, retry), `ReceiptService`, `HandoffMonitorService`.

| Capability | Faculty | Admin (HAP) | Director | Super Admin |
|---|---|---|---|---|
| Initiate handoff for own document | ✅ own | — | — | — |
| View own handoff status | ✅ own | — | — | — |
| Retry own handoff | ✅ own | — | — | — |
| Oversight of handoff status | — | ✅ oversight | ✅ oversight | ✅ |
| Manage retries | — | ✅ bounded | — | ✅ |
| Troubleshoot handoff | — | — | — | ✅ |

**Rules:** handoff requires a stored DOCX and explicit faculty confirmation; an attempt is never a receipt; blocked attempts are visible and retryable; no duplicate official receipt.

### 9.4 Module 4 — Academic Oversight and Review

**Services:** `OversightReportService`, `ReviewService` (queue, decide), `PublicationService` (publish, keep private), `WithdrawalService`.

| Capability | Faculty | Admin (HAP) | Director | Super Admin |
|---|---|---|---|---|
| View own progress | ✅ own | — | — | — |
| Operational oversight | — | ✅ oversight | — | ✅ |
| View / export oversight reports | — | — | ✅ oversight | — |
| Record review decision (approve/reject) | — | — | ✅ assigned | — |
| Publish on approval | — | — | system consequence | — |
| Choose "approve but keep private" | — | — | ✅ | — |
| Withdraw a published version | — | — | — | ✅ |

**Rules:** exactly one Director decision per submission; rejection returns to Faculty and never publishes; approval publishes unless private; withdrawal preserves history.

### 9.5 Module 5 — User and Permission Management

**Services:** `RbacService` (profiles, checklists, overrides, delegations, history), `PermissionEvaluator`.

| Capability | Faculty | Admin (HAP) | Director | Super Admin |
|---|---|---|---|---|
| View own permissions | ✅ self | — | — | — |
| View global role checklists | — | — | — | ✅ |
| Edit global role checklists | — | — | — | ✅ protected |
| View overrides | — | — | — | ✅ |
| Manage individual overrides | — | ✅ module-scoped | — | ✅ |
| Create/revoke delegations | — | — | — | ✅ |
| View delegation records | — | — | — | ✅ |
| View permission audit history | — | — | — | ✅ |

**Admin standing override scope (`DEC-137`):** Admin may adjust individual account overrides only for the modules it administers — Template and Document Management, Submission Handoff Monitoring, Academic Oversight (operational), Audit (operational) and Public Catalogue monitoring. Admin cannot edit global defaults, target the Super Admin profile, grant protected governance keys, self-escalate, or act outside that scope. Super Admin may delegate additional scopes.

**Rules:** deny-over-allow; ambiguity denies; protected governance keys are non-overrideable; Admin authority is module-scoped and self-escalation is forbidden; every change is audited.

### 9.6 Module 6 — Maintenance Management

**Services:** `MaintenanceService` (notices, read-only mode, public catalogue maintenance, bypass).

| Capability | Faculty | Admin (HAP) | Director | Super Admin |
|---|---|---|---|---|
| View maintenance notices | ✅ | ✅ | ✅ | ✅ |
| Manage notices | — | — | — | ✅ |
| Enable workspace read-only mode | — | — | — | ✅ |
| Manage public catalogue maintenance | — | — | — | ✅ |
| Bypass read-only mode | — | — | — | ✅ protected |
| Configure scheduled maintenance | — | — | — | ✅ |

**Rules:** SyllabiHub-only; never affects FRRS; bypass is audited; revocation/health endpoints remain operational.

### 9.7 Module 7 — Audit Trail Access

**Services:** `AuditService` (record, query, export), `AuditExportService`.

| Capability | Faculty | Admin (HAP) | Director | Super Admin |
|---|---|---|---|---|
| View own event history | ✅ own | — | — | — |
| Operational audit view | — | ✅ delegated | — | — |
| Summary audit view / export | — | — | ✅ oversight | — |
| Full audit view / export | — | — | — | ✅ |

**Rules:** append-oriented; no secrets, tokens or document bodies; export is separately privileged; audit access is itself audited.

### 9.8 Module 8 — System Configuration

**Services:** `ConfigurationService` (allow-listed settings).

| Capability | Faculty | Admin (HAP) | Director | Super Admin |
|---|---|---|---|---|
| View configuration | — | — | — | ✅ |
| Manage configuration | — | — | — | ✅ |

**Rules:** strict allow-list; secrets never rendered; no arbitrary environment editor; changes audited.

### 9.9 Module 9 — Public Catalogue Administration

**Services:** `CatalogueService` (presentation, sync status, monitor), `PublicCatalogueQueryService` (search, detail), `WithdrawalService`.

| Capability | Faculty | Admin (HAP) | Director | Super Admin |
|---|---|---|---|---|
| View public catalogue (authenticated) | ✅ | ✅ | ✅ | ✅ |
| View sync status | — | ✅ | ✅ | ✅ |
| Monitor catalogue | — | ✅ | — | ✅ |
| Manage catalogue presentation | — | — | — | ✅ |
| Withdraw a published version | — | — | — | ✅ |
| Anonymous public search/view/download | ✅ public route | ✅ public route | ✅ public route | ✅ public route |

**Rules:** public access is a separate anonymous route, not a role; only versions with a recorded review approval that are not private or withdrawn are visible; previous published versions remain available; no drafts or private metadata.

### 9.10 Role summary

| Role | Primary services |
|---|---|
| **Faculty** | Workspace authoring, revisions, PDF/DOCX generation, own handoff, own audit, public view |
| **Admin (HAP)** | Template mapping/readiness, template package creation, oversight, handoff monitoring, operational audit, catalogue monitoring, **individual overrides within its module scope** |
| **Director** | Review decision, publication consequence, oversight reports/export, summary audit, public view |
| **Super Admin** | Permission governance, configuration, maintenance, full audit, template publish/retire, catalogue withdrawal |

**Not granted to any role by default:** FRRS account/role administration, official HAP template editing in FRRS, hard deletion of history, permission bypass outside governed paths, or blanket access to faculty draft bodies.

### 9.11 Service-to-screen map

| Module | Backend services | Primary screens |
|---|---|---|
| 1 Workspace | `WorkspaceService`, `DocumentService`, `RevisionService` | UI-006, UI-010–017, UI-058, UI-059 |
| 2 Templates/Documents | `TemplateService`, `ReadinessService`, `DocumentGenerationService` | UI-007–009, UI-019–021, UI-055, UI-056 |
| 3 Handoff | `HandoffService`, `ReceiptService` | UI-022–024, UI-034 |
| 4 Oversight/Review | `OversightReportService`, `ReviewService`, `PublicationService` | UI-033, UI-051–054 |
| 5 Users/Permissions | `RbacService`, `PermissionEvaluator` | UI-029, UI-030, UI-048–050 |
| 6 Maintenance | `MaintenanceService` | UI-031 |
| 7 Audit | `AuditService` | UI-032 |
| 8 Configuration | `ConfigurationService` | UI-031 |
| 9 Public Catalogue | `CatalogueService`, `PublicCatalogueQueryService` | UI-025–028, UI-057, UI-060 |
