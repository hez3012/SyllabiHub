# Handoff v2 — Documentation Preparation Sequence and Quality Gate

## 1. Required preparation sequence

The new conversation should complete the handoff documentation in a controlled order. Do not start coding SyllabiHub during this task.

### Step 1 — Confirm available files

Create an inventory of every attachment/archive and its actual contents. At minimum, check:

- Earlier New Conversation Pack and this Blueprint Addendum.
- Final Chapter 1 v5, Chapter 2 v5, and Chapter 3 v7 PDFs.
- Original Handoff v1 ZIP.
- Sanitized FRRS source ZIP.
- Any standalone approved diagrams/figures that accompany the final chapters.

Do not substitute filenames or prior summaries for content inspection. Record unreadable, absent, or truncated items.

### Step 2 — Inspect sources by authority and relevance

Review:

- Final Chapters 1–3 for research scope and approved manuscript baseline.
- Handoff v1 root Markdown documents for the original context, source register, decisions, scope, open items, and legacy conflict notes.
- Approved discussion records B, C, D, E, F, H, and I.
- FRRS discovery meeting notes and the three meeting transcript PDFs.
- Four role/how-to videos (Faculty Users, HAP, Super Admin, University Director) or their available transcripts/notes where role workflows require verification; record whether each video was actually reviewed.
- Client discovery guide and preliminary requirements analysis.
- Relevant legacy technical references only as historical context.
- Check whether `syllabihub-frontend-redesign (1).md` is separately attached/available. It was not included in the inspected Handoff v1 ZIP, so do not assume its contents. If unavailable, use the approved UI decisions and record the source gap.
- Sanitized FRRS source files relevant to routes, login, role selection, middleware, IDP, models, migrations, and configuration.

For PDFs, inspect relevant pages and figures. For source code, cite actual relative file paths and symbols/methods. The sanitized source is a snapshot for inspection, not the user's complete deployable project and not live production proof.

### Step 3 — Build the source authority and conflict register

Use this project-specific authority order:

1. Final approved Chapters 1–3 for the frozen research baseline, scope, and evaluation responsibilities.
2. Latest explicit user-approved technical, architecture, UI, academic-phase, and workflow decisions from the continuation discussion/context.
3. Verified local FRRS source for actual behavior in the user's local fork; do not infer live production behavior.
4. Approved discussion records and discovery/meeting materials, interpreted within the newer decisions.
5. Handoff v1 context documents where not superseded.
6. Legacy technical references as historical only; they do not override newer approved decisions.

If sources conflict, record the conflicting passages, authority, and outcome. Do not silently reconcile substantive matters. Use explicit user-approved later clarifications where they resolve the issue. Ask only when a genuinely blocking decision cannot be safely classified; otherwise mark the item unresolved and proceed with the rest.

### Step 4 — Create the Handoff v2 directory structure

Use `01_HANDOFF_V2_FILE_TREE_AND_DOCUMENT_SPECIFICATION.md` as the target structure. Create substantive Markdown documents with clear section ownership and relative links. Do not collapse the structure into one giant document. The tree can be adjusted only with a documented reason and equivalent coverage.

### Step 5 — Draft root instructions first

Draft:

- `README.md`
- `AGENTS.md`
- `00_START_HERE.md`

The root `AGENTS.md` must be SyllabiHub-specific. It may refer to FRRS's own `AGENTS.md` as read-only source guidance, but must not copy it.

### Step 6 — Draft governance and requirements before detailed technical proposals

Create source register, approved decision baseline, decision log, unresolved items, functional/non-functional requirements, business rules, workflow documents, traceability, and phase acceptance criteria. This prevents the architecture from becoming a collection of unverified assumptions.

### Step 7 — Draft architecture and technical design

Describe confirmed boundaries, local FRRS findings, the proposed secure handoff, independent sessions/cookies/DBs, RBAC, maintenance ownership, audit trail, Umo POC, and document processing. Keep proposals and unresolved decisions visibly labelled. Do not fabricate production contracts.

### Step 8 — Draft UI, security, testing, operations, and roadmap

Create the file-by-file documentation specified by the blueprint. Keep FoR and Capstone implementation boundaries consistent across every section.

### Step 9 — Add reference materials and legacy labels

Retain the seven approved discussion records. Preserve the original Handoff v1 separately and unchanged. Include the final Chapters 1–3 PDFs unchanged as the primary research baseline if practical. Include relevant discovery materials and diagrams without altering their originals. Keep old technical reference PDFs under a clearly labelled historical-only area, or reference them in the register without copying them. Do not put the PUP research manual guide, PixCel guide, or old conversation prompt in the active development instruction area. Disregard the Capstone Defense Presentation draft. Do not include raw `.env`, SQL data backup, logs, private uploads, or live data.

### Step 10 — Perform consistency and package validation

Run the checklist below, fix issues, then package the Handoff v2 folder and ZIP.

## 2. Documentation consistency checklist

### Project and academic scope

- [ ] Official project title and institution are consistent.
- [ ] Final Chapters 1–3 are explicitly frozen and unchanged.
- [ ] FoR Module 1 requirements are exact: Log In; RBAC (Roles and Permissions); Maintenance; Audit Trail.
- [ ] FoR Module 2 is System Process.
- [ ] Capstone Module 3 is Dashboard, including AI Integration.
- [ ] SyllabiHub AI is deferred to Capstone, not cancelled.
- [ ] Full Dashboard is deferred to Capstone; ordinary navigation/home/workspace entry remains allowed during FoR.
- [ ] FRRS's existing OpenAI integration is explicitly preserved and independent.

### Ownership and integration

- [ ] FRRS identity/authentication/institutional role/academic context authority is clear.
- [ ] SyllabiHub app permission model is separate from FRRS institutional roles.
- [ ] FRRS owns official HAP master-template and approval/submission processes.
- [ ] SyllabiHub owns authoring, drafts, workspace, working revisions, template readiness, document processing, and handoff orchestration.
- [ ] Maintenance ownership matrix avoids duplicating FRRS modules.
- [ ] SyllabiHub audit trail is distinct from FRRS institutional audit trail.
- [ ] Public viewing is restricted to approved/publicly eligible syllabi.

### Authentication and local environment

- [ ] Exact homepage labels are preserved.
- [ ] Automatic local FRRS login return is described.
- [ ] Multiple-role selection happens in FRRS before handoff.
- [ ] Authorization-code flow is marked as proposed pending source review, not final API.
- [ ] Callback allow-list, state/CSRF, expiry, one-time use, replay prevention, server-side redemption, and safe errors are specified.
- [ ] Logout/session expiry/role revocation are addressed.
- [ ] Unique session cookie names are required because cookies are not isolated by port.
- [ ] Each application has its own APP_KEY/session storage/database/environment.
- [ ] Ports 8000/8001 are provisional and hostname consistency is documented.
- [ ] `frrs_staging_copy` and preserved `frrs_local` are documented correctly.
- [ ] No raw environment files, secrets, SQL backup, logs, vendor, node_modules, or live data are included.

### Technical decisions

- [ ] SyllabiHub stack remains Laravel/PHP, MySQL, Blade, Bootstrap, Vanilla CSS, Alpine.js, Livewire.
- [ ] Umo Editor is a Vue-based iframe POC, not a proven integration.
- [ ] PHPWord generation is primary; PHPWord reader first candidate; Mammoth.js second; PDF engine unresolved.
- [ ] Exact SyllabiHub package versions are verified or left unresolved.
- [ ] No automatic inheritance of FRRS React/Inertia/Tailwind choices.
- [ ] No unnecessary service/repository/helper/DTO boilerplate.
- [ ] Template-readiness lifecycle and three version lineages are documented separately.

### OpenCode operational instructions

- [ ] Root `AGENTS.md` is newly authored for SyllabiHub.
- [ ] It requires inspection and planning before significant changes.
- [ ] It prohibits unrelated refactoring and speculative implementation.
- [ ] It defines approval gates for dangerous or high-impact changes.
- [ ] It requires actual test results and honest reporting.
- [ ] It requires documentation/traceability updates after implementation.
- [ ] It prohibits Capstone AI/Dashboard work during FoR.

### Quality and package integrity

- [ ] Every substantive document has status, source basis, and relevant links.
- [ ] Requirement/decision/test IDs are unique and cross-referenced.
- [ ] All current FoR requirements map to acceptance criteria and tests.
- [ ] Deferred Capstone requirements remain visible.
- [ ] No unsupported assumptions are stated as facts.
- [ ] Internal Markdown links resolve.
- [ ] Handoff v1 and final Chapters 1–3 remain unmodified.
- [ ] ZIP opens and contains the intended folder structure.
- [ ] The assistant reports sources actually inspected and limitations.

## 3. Final deliverables

At completion, deliver:

1. The complete `Handoff v2/` folder.
2. A ZIP of that folder.
3. A concise source-inspection report listing sources actually reviewed and any inaccessible/partially reviewed items.
4. A list of unresolved decisions and risks.
5. A quality-gate summary showing what was checked and any remaining limitations.

Do not claim that OpenCode implementation has begun. Handoff v2 preparation is the first development milestone; actual application work starts only after the user reviews/approves the package and begins the next development sequence.
