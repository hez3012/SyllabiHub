# SyllabiHub — Development Sequence and Implementation Gates

**Document ID:** ROADMAP-SEQ-001  
**Status:** Approved development direction; detailed task plans remain subject to repository inspection and user approval where required.  
**Purpose:** Give the user, ChatGPT, and OpenCode one clear, phase-aware order for preparing and developing SyllabiHub. This document distinguishes Handoff v2 preparation from actual application implementation.

---

## 1. How to use this sequence

This is the controlling high-level development order. OpenCode must not skip ahead merely because a later feature is technically possible. Each stage has prerequisites, expected outputs, and an exit gate. Before implementing a substantial stage, OpenCode must inspect the current repository, prepare a feature-specific plan, identify files and data affected, and wait for approval when the root `AGENTS.md` or change-control policy requires it.

The sequence is deliberately incremental. Testing, security, documentation, and traceability are continuous responsibilities, not tasks postponed until the final stage.

### Academic phase boundary

- **Fundamentals of Research (FoR):** Implement the professor's Module 1 and Module 2 requirements.
- **Capstone:** Continue the same SyllabiHub project and implement Module 3: Dashboard, including SyllabiHub AI Integration.
- Do not implement SyllabiHub AI or the full Dashboard during FoR.
- Preserve the finalized Chapters 1–3 unchanged as the approved research baseline and Capstone continuation reference.
- Preserve FRRS's existing OpenAI integration. It is independent of future SyllabiHub AI work.

## 2. Overall sequence at a glance

| Order | Stage | Academic phase | Main outcome |
|---:|---|---|---|
| 0 | Prepare and approve Handoff v2 | Before implementation | Complete development documentation and SyllabiHub-specific OpenCode instructions |
| 1 | Verify environment and establish SyllabiHub foundation | FoR | Separate, runnable Laravel application and database |
| 2 | Inspect FRRS and design/implement secure local authentication handoff | FoR | Verified FRRS-to-SyllabiHub login flow, including role selection |
| 3 | Establish design system, homepage, navigation, and application shell | FoR | Approved responsive foundation and exact access options |
| 4 | Implement Module 1: RBAC, SyllabiHub-owned Maintenance, and Audit Trail | FoR | Application administration and access controls required by the professor |
| 5 | Build and evaluate isolated Umo Editor proof of concept | FoR | Evidence-backed editor integration decision |
| 6 | Implement template retrieval/readiness and faculty course-term workspace | FoR | Authorized workspace with applicable template representation |
| 7 | Implement autosave, recovery, and working revision history | FoR | Reliable faculty drafting lifecycle |
| 8 | Implement DOCX import/export and PDF preview/output | FoR | Tested document-processing workflow |
| 9 | Complete Module 2: end-to-end System Process and FRRS submission handoff | FoR | Faculty preparation through explicit institutional handoff |
| 10 | Implement public syllabus browsing and remaining in-scope administration/access screens | FoR | Public access and remaining approved FoR functions |
| 11 | Integrate, verify, secure, demonstrate, and release FoR scope | FoR | Tested FoR milestone and Capstone-ready handover package |
| 12 | Continue with Module 3: Dashboard | Capstone | Full Dashboard functionality based on approved Capstone requirements |
| 13 | Implement SyllabiHub AI Integration | Capstone | Approved AI capabilities with privacy, safety, evaluation, and cost controls |

The exact internal order of small tasks may be adjusted after repository inspection, but changes to this stage order or academic boundary must be documented and approved. Stages may overlap only where dependencies are clear and the work does not create premature implementation of deferred functionality.

## 3. Stage details and exit gates

### Stage 0 — Prepare and approve Handoff v2

**No application coding begins in this stage.**

Work:
- Inventory and inspect the provided final Chapters 1–3, Handoff v1, approved discussion records, source materials, sanitized FRRS source, prior context pack, and this blueprint.
- Establish source authority, conflict register, approved decision baseline, unresolved items, requirements, business rules, workflows, and traceability.
- Create the complete Handoff v2 folder structure and substantive Markdown documents.
- Create a new SyllabiHub-specific root `AGENTS.md`; do not copy FRRS's `AGENTS.md`.
- Include FoR and Capstone roadmaps, feature gates, quality criteria, OpenCode workflow, security controls, and source references.
- Preserve Handoff v1 and Chapters 1–3 unchanged.

Exit gate:
- Documentation completeness and consistency checks pass.
- All approved decisions are represented and correctly classified.
- All current FoR requirements have traceability and acceptance criteria.
- Deferred Capstone work is clearly marked and blocked from FoR implementation.
- The user reviews and approves Handoff v2 before application implementation begins.

### Stage 1 — Verify environment and establish SyllabiHub foundation

Work:
- Inspect the user's actual local PHP, Composer, Node.js, npm, MySQL, Apache/runtime, required PHP extensions, and available ports.
- Verify the actual FRRS local folder and current branch without modifying FRRS.
- Confirm `C:\Laravel-Projects\SyllabiHub` is a separate new application folder; do not create it inside FRRS.
- Confirm the SyllabiHub database is separate from `frrs_staging_copy` and `frrs_local`.
- Scaffold the approved Laravel/PHP application using versions selected after compatibility checks.
- Establish `.env.example`, local `.env` handling, `.gitignore`, Composer/npm lockfiles, basic health check, and initial automated tests.
- Configure a SyllabiHub-specific `APP_KEY`, session storage, and unique session cookie name. Do not copy FRRS's APP_KEY or session cookie name.
- Keep local mail safe; do not configure real SMTP by default.
- Record actual versions and setup commands in the local development guide.

Exit gate:
- SyllabiHub starts locally and connects only to its own database.
- FRRS databases and files remain unchanged.
- No secrets or real data are committed.
- A clean setup can be reproduced from documented steps.

### Stage 2 — Inspect FRRS and design/implement secure local authentication handoff

Work:
- Reinspect the sanitized FRRS source and the user's current local FRRS checkout where available. Verify route, controller, middleware, role-selection, session, and IDP behavior against actual code.
- Distinguish observed local-fork behavior from unverified production/live behavior.
- Map the single-role and multi-role paths. Role selection must happen in FRRS before handoff.
- Design the FRRS-issued, short-lived, single-use authorization-code approach with allow-listed callback, state/CSRF protection, server-side redemption, issuer/client/audience validation as applicable, expiry, replay prevention, safe claims, failure handling, and safe logging.
- Define logout, expiry, disabled-account, and role-revocation behavior. Do not assume logging out from one application automatically invalidates the other's session.
- Prepare a change plan for the smallest necessary FRRS changes. List affected FRRS files, backward-compatibility safeguards, tests, rollback plan, and approval needs.
- Implement only after the integration contract is supported by code inspection and approved. Do not invent endpoint names, tables, or request/response shapes.
- Test invalid, expired, reused, mismatched-state, disallowed-callback, and failed-redemption cases.

Exit gate:
- Local login returns automatically to SyllabiHub after FRRS authentication and role selection.
- Single-role and multi-role behavior is tested.
- SyllabiHub has its own session and cookie; FRRS session behavior remains intact.
- Security tests and integration evidence are recorded.
- No live institutional service is contacted without explicit authorization.

### Stage 3 — Establish design system, homepage, navigation, and application shell

Work:
- Define and implement the approved white/red brand direction with neutral supporting colors, light mode default, and dark-mode support.
- Establish design tokens, typography after final selection, spacing, sizing, breakpoints, buttons, forms, tables, states, focus styles, and Lucide icon usage.
- Build responsive shell and navigation based on actual user tasks and roles; do not force all pages into a generic dashboard/card layout.
- Preserve the exact homepage options: `Login Locally`, `Login via FRRS (IDP)`, and `Browse Public Syllabi`.
- Keep `Login via FRRS (IDP)` as the approved static staging option until the institutional flow is ready.
- Build only basic homepage, navigation, workspace entry, and necessary status UI during FoR. Do not build the full Module 3 Dashboard.
- Review desktop and mobile screenshots for each major screen before expanding implementation.

Exit gate:
- Design tokens and primary screen specifications are documented and approved.
- Homepage options and login routing work as specified.
- Accessibility, responsive behavior, loading, empty, error, and success states are checked.

### Stage 4 — Implement Module 1: RBAC, Maintenance, and Audit Trail

This stage covers the professor's Module 1 requirements. Login/authentication is established in Stage 2; Stage 4 completes the SyllabiHub-side access and administration responsibilities.

**RBAC and permissions**
- Preserve FRRS as the source of institutional identity and institutional roles.
- Define a SyllabiHub-owned application permission model for module-level actions and approved per-account overrides.
- Derive any mapping from FRRS roles to SyllabiHub access from verified requirements and explicit decisions; do not assume one-to-one mappings.
- Deny access by default where no permission is granted; enforce permissions server-side, not only by hiding UI.
- Test permitted, denied, changed, and revoked access.

**Maintenance**
- Create an ownership matrix before building maintenance screens.
- Build only SyllabiHub-owned configuration and permission maintenance functions that are approved.
- Do not recreate FRRS institutional user, role, academic record, course/program/term, or official HAP-template management.

**Audit Trail**
- Define significant SyllabiHub events, actor/action/resource/time/outcome fields, safe correlation references, visibility permissions, and integrity protections.
- Include relevant authentication handoffs, permission/configuration changes, workspace/document operations, and integration outcomes.
- Never log passwords, secrets, tokens, authorization codes, session secrets, or unnecessary document contents.
- Leave retention periods unresolved until institutionally validated.

Exit gate:
- Professor's RBAC, Maintenance, and Audit Trail requirements have demonstrable acceptance tests.
- Institutional vs. application responsibility is explicit and enforced.
- Unauthorized access is blocked and audited appropriately.

### Stage 5 — Build and evaluate isolated Umo Editor proof of concept

Work:
- Verify the current Umo Editor release, license, maintenance status, dependencies, and compatibility.
- Build a small isolated prototype before integrating the editor into the complete workspace.
- Verify iframe isolation/embedding, secure `postMessage` origin checks, data serialization/restoration, editor-to-Laravel communication, validation/sanitization, and responsive behavior.
- Test representative syllabus content, tables, headings, lists, and formatting.
- Document findings, limitations, and integration method. If the POC fails, report evidence and propose alternatives for approval; do not silently switch editor direction.

Exit gate:
- POC results and selected integration approach are documented.
- User approves proceeding with the selected approach.

### Stage 6 — Implement template retrieval/readiness and faculty course-term workspace

Work:
- Verify the authorized FRRS source and actual retrieval mechanism for applicable course, term, and approved/Finalized HAP master-template information.
- Load the mapped Umo-compatible representation of the applicable approved template by default when an authorized faculty member opens or creates the relevant workspace, subject to verified FRRS behavior.
- Implement SyllabiHub's distinct template-readiness lifecycle: `Retrieved → Under Preparation → Under Validation → Ready for Faculty Use → Retired`.
- Preserve separate version lineages: FRRS master-template versions, SyllabiHub working revisions, and submitted/officially approved syllabus versions.
- Support records with PDF, DOCX, both, or neither; do not assume both are mandatory.
- Keep the workspace focused on faculty authoring, not duplicate FRRS modules.

Exit gate:
- Authorized faculty can open the correct workspace and template representation.
- Template lifecycle and version boundaries are tested and documented.
- Retrieval failures and unavailable templates have safe, understandable behavior.

### Stage 7 — Implement autosave, recovery, and working revision history

Work:
- Define draft ownership, autosave triggers, save acknowledgment, conflict handling, recovery, and version creation rules.
- Preserve working revisions independently from FRRS template versions and official submitted versions.
- Prevent silent overwrite and ensure faculty can identify save state and recover supported prior work.
- Test interrupted connections, repeated saves, concurrent sessions, stale revisions, and recovery paths.

Exit gate:
- Draft content persists reliably and recovery behavior is demonstrated.
- Working revision history is distinguishable from official institutional history.

### Stage 8 — Implement DOCX import/export and PDF preview/output

Work:
- Evaluate PHPWord Word2007 Reader as the first DOCX import candidate; evaluate Mammoth.js as the alternative if needed.
- Use PHPWord as the primary DOCX generation/export direction.
- Test representative source documents with tables, merged cells, page breaks, headers/footers, lists, images, and formatting.
- Select a PDF engine only after comparison using representative syllabus files; the engine remains unresolved until evidence and approval.
- Validate file type, size, authorization, storage, generated file integrity, and private document access.
- Document known conversion limitations; do not claim exact fidelity without test evidence.

Exit gate:
- Import/export and PDF preview/output pass agreed representative-document tests.
- Conversion limitations and selected engine are documented.

### Stage 9 — Complete Module 2: end-to-end System Process and FRRS submission handoff

Work:
- Validate the full faculty workflow from authorized entry through course/term workspace, template preparation, editing, autosave/revisions, document output, and explicit submission initiation.
- Define the actual submission handoff contract only after inspecting authorized FRRS behavior and securing approval for any FRRS modifications.
- FRRS remains responsible for official receipt, institutional validation/review, approval/decline, institutional records, and applicable notifications.
- SyllabiHub maintains its own handoff state/evidence without claiming institutional approval before FRRS confirms it.
- Test success, rejection, timeout, unavailable FRRS, duplicate request, retry, and reconciliation behavior.

Exit gate:
- Module 2 System Process is demonstrable end to end.
- SyllabiHub and FRRS statuses are not conflated.
- Submission outcome and failure behavior are traceable.

### Stage 10 — Implement public syllabus browsing and remaining in-scope administration/access screens

Work:
- Build public browsing without login, restricted to records officially approved and marked eligible for public access.
- Verify no draft, internal notes, faculty-only information, submission metadata, or private files can leak.
- Complete remaining approved SyllabiHub administration and permission screens.
- Do not create the full Dashboard as a substitute for these focused screens.

Exit gate:
- Anonymous and authenticated access tests prove public/private boundaries.
- Remaining FoR administration/access requirements are mapped to acceptance evidence.

### Stage 11 — Integrate, verify, secure, demonstrate, and release FoR scope

Work:
- Run requirement-based functional, integration, regression, security, privacy, accessibility, responsive, and performance checks appropriate to the approved scope.
- Verify all FoR Module 1 and Module 2 requirements against traceability and acceptance evidence.
- Review FRRS changes and confirm local-only integration safety.
- Resolve release-blocking issues; record non-blocking known issues honestly.
- Prepare reproducible setup instructions, safe environment template, database migration history, test results, screenshots using synthetic data, and a Git milestone/release reference.
- Produce the FoR-to-Capstone handover checklist.

Exit gate:
- User reviews and accepts FoR deliverables.
- Every current requirement has evidence or a clearly documented exception.
- Capstone can continue from the preserved implementation without rebuilding unnecessarily.

## 4. Capstone continuation sequence

### Stage 12 — Implement Module 3: Dashboard

- Reconfirm the Capstone professor requirements and any updated manuscript/acceptance criteria before implementation.
- Define dashboard audiences, permissions, metrics, data sources, and refresh behavior.
- Select a visualization library only after requirements and compatibility review.
- Build the full Dashboard as a continuation of the FoR application, not as a separate product.
- Test data correctness, permissions, accessibility, responsiveness, and performance.

### Stage 13 — Implement SyllabiHub AI Integration

- Reconfirm the four approved capabilities: Draft Content, Improve Content, Analyze Syllabus, Summarize and Explain.
- Evaluate providers/models for capability, privacy, retention, data handling, security, and cost before selection.
- Keep SyllabiHub credentials/configuration independent from FRRS.
- Implement server-side provider access, safe prompt/data handling, error/timeout behavior, usage controls, and auditability without logging sensitive content unnecessarily.
- Keep outputs advisory and subject to faculty review. AI cannot independently approve, submit, finalize, or silently overwrite faculty work.
- Build evaluation datasets using synthetic or appropriately authorized data and assess output quality and failure behavior.

Exit gate:
- Capstone requirements and AI acceptance/evaluation criteria are approved and tested.
- Faculty remains the decision-maker for all syllabus content and institutional actions.

## 5. Cross-stage rules

1. **No big-bang implementation.** Work in small features with clear scope and reviewable changes.
2. **Inspect before modifying.** Read relevant code and documents before planning a change.
3. **Plan before substantial work.** State objective, dependencies, files affected, data impact, tests, risks, and rollback approach.
4. **Approval for sensitive changes.** FRRS changes, schema/destructive operations, permission model changes, external services, dependency decisions with meaningful risk, credential changes, and phase-boundary changes require explicit approval according to `AGENTS.md`.
5. **No live operations by default.** Local testing only unless specific external authorization is granted.
6. **Test continuously.** Each stage includes relevant tests; Stage 11 is integration/release hardening, not the first time testing occurs.
7. **Update documentation.** Keep requirements, decisions, architecture, traceability, test evidence, risks, and milestone log synchronized with actual implementation.
8. **Report truthfully.** Distinguish implemented, partially implemented, tested, untested, blocked, and proposed work.
9. **Do not overbuild.** Do not create deferred Dashboard/AI functionality, unused services/tables/placeholders, or speculative infrastructure during FoR.
10. **Preserve ownership boundaries.** FRRS remains the institutional authority; SyllabiHub remains the faculty authoring and complementary workflow system.

## 6. How this document relates to other roadmap files

- `01_IMPLEMENTATION_ROADMAP.md` should summarize the overall sequence and dependencies from this document.
- `02_FUNDAMENTALS_OF_RESEARCH_DELIVERY_PLAN.md` should provide detailed FoR deliverables, tasks, acceptance evidence, and exclusions for Stages 1–11.
- `03_CAPSTONE_CONTINUATION_PLAN.md` should expand Stages 12–13 and any other approved Capstone requirements.
- `04_FoR_TO_CAPSTONE_HANDOVER_CHECKLIST.md` should define the evidence and artifacts carried from Stage 11 into Capstone.
- `05_RELEASE_AND_MILESTONE_LOG.md` records completion evidence; it must not imply a stage is complete without proof.

If those documents conflict with this sequence or the latest explicit approved academic phase decisions, record the conflict and follow the newer approved phase boundary. Do not silently move AI or the full Dashboard into FoR.
