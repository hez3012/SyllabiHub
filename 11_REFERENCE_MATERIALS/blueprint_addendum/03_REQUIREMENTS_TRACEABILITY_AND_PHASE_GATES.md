# SyllabiHub — Requirements Traceability, Academic Phase Gates, and Acceptance Rules

## 1. Academic phase baseline

SyllabiHub is one continuing project across Fundamentals of Research and Capstone. The finalized Chapters 1–3 are the unchanged research baseline and continue into Capstone.

| Phase | Professor's module | Required items | Implementation boundary |
|---|---|---|---|
| Fundamentals of Research | Module 1 | Log In; RBAC (Roles and Permissions); Maintenance; Audit Trail | Current implementation priority |
| Fundamentals of Research | Module 2 | System Process | Current implementation priority |
| Capstone | Module 3 | Dashboard, including AI Integration | Deferred; do not implement during FoR |

AI-assisted authoring and analysis remain part of the approved overall project. They are deferred, not cancelled. FRRS's existing OpenAI integration is separate and must be preserved.

## 2. Interpret the module boundaries correctly

### 2.1 Log In is not a second SyllabiHub identity system

The professor's Log In requirement is fulfilled through FRRS's identity/authentication authority and the approved handoff into SyllabiHub. SyllabiHub maintains its own application session after secure handoff, but it must not create an independent institutional username/password store.

### 2.2 RBAC is split by authority

FRRS provides authenticated identity and institutional role/context. SyllabiHub owns its application-level permissions, module access, and account-specific permission overrides where approved. Do not assume direct role mapping unless supported by FRRS code and approved requirements.

### 2.3 Maintenance follows system ownership

Maintenance is not a blanket instruction to recreate FRRS admin screens. FRRS retains institutional users/roles, academic context, and official HAP master-template management. SyllabiHub maintains only SyllabiHub-owned configuration and permissions. Candidate maintenance functions must be classified in the maintenance ownership matrix before implementation.

### 2.4 Audit Trail is application-specific

SyllabiHub keeps an independent audit trail for significant SyllabiHub activity. FRRS's institutional audit trail remains FRRS-owned. No secrets or unnecessary document content may be logged. Retention periods and institutional rules require verification.

### 2.5 System Process is an end-to-end workflow

The process should be described and tested end to end: FRRS authentication/context → SyllabiHub authorization → appropriate faculty course/term workspace → mapped approved FRRS template representation → authoring/editing/autosave/revisions → document preparation → faculty-initiated handoff to FRRS → FRRS official review/decision → eligible public viewing. Each transition must be supported by evidence and detailed as normal, alternative, and failure flows. Do not claim an integration exists before it has been implemented and tested.

### 2.6 Dashboard is not ordinary navigation

FoR may have a basic landing page, navigation, access options, status displays, and workspace entry. Those do not authorize building the full Dashboard module, analytics, visualization panels, or AI-related dashboard behavior. The full Dashboard is Capstone-only.

### 2.7 SyllabiHub AI is Capstone-only

No SyllabiHub AI providers, API credentials, prompt services, processing services, AI-specific schema, AI-only dependencies, or AI UI should be implemented during FoR. The future four capabilities remain:

1. Draft Content
2. Improve Content
3. Analyze Syllabus
4. Summarize and Explain

All future AI outputs are advisory; faculty must review them. AI cannot independently approve, submit, or finalize syllabi or silently overwrite faculty work.

## 3. Requirement record template

Every requirement in `01_FUNCTIONAL_REQUIREMENTS.md` and `02_NON_FUNCTIONAL_REQUIREMENTS.md` should use a consistent format:

```markdown
### FR-001 — [Requirement name]

- **Status:** CONFIRMED / APPROVED_DIRECTION / PROPOSED / UNRESOLVED / DEFERRED
- **Academic phase:** FoR / Capstone / Cross-phase
- **Module:** Module 1 / Module 2 / Module 3 / Cross-cutting
- **Actor:** [verified actor]
- **Source:** [document + page/section, meeting record, or source-code path]
- **Related rules:** BR-###
- **Related use cases/workflows:** UC-### / WF-###
- **Related design:** [relative document link]
- **Related tests:** TEST-###

**Requirement statement:** The system shall ...

**Preconditions:** ...

**Expected behavior:** ...

**Alternative/failure behavior:** ...

**Acceptance criteria:**
- Given ... when ... then ...
```

Do not use this as a command to invent requirement content. The statement must be derived from approved source evidence or marked proposed/unresolved.

## 4. Source traceability rules

Each requirement must point to one or more sources:

- Final Chapters 1–3: research scope, objectives/problem framing, respondents/evaluation, conceptual framework, and approved system scope.
- Professor's module instructions: current academic module and phase assignments.
- Approved discussion records B/C/D/E/F/H/I: detailed workflow and feature discussions where applicable.
- FRRS discovery records, meeting notes/transcripts, and role walkthroughs: observed FRRS processes and actor behavior.
- Sanitized FRRS source: actual local code behavior, routes, middleware, models, integrations, and existing implementation details.
- Latest explicit user-approved decisions: technology, architecture, scope clarifications, phase boundaries, and current decisions.

Source-code findings are not automatically proof of production FRRS behavior because the inspected code is the user's local fork/working copy, not the actual live production source.

## 5. Suggested crosswalk to technical documents

| Requirement area | Primary technical/design document | Test evidence |
|---|---|---|
| Login and handoff | Authentication handoff design; session/logout design | Authentication and FRRS integration tests |
| RBAC and permissions | Authorization/RBAC architecture; permission matrix | Permission matrix tests, deny/allow cases |
| Maintenance | Maintenance ownership matrix; screen specifications | Ownership and authorized-action tests |
| Audit Trail | Audit event catalog; audit trail architecture | Event capture, access restriction, secret-exclusion tests |
| System Process | Use cases/workflows; system context/data flows | End-to-end workflow tests |
| Template readiness | Business rules; document/template versioning | Template lifecycle tests |
| Editor and workspace | Umo POC; frontend architecture; screen specifications | POC acceptance and workspace tests |
| DOCX/PDF processing | Document processing/versioning | Document processing matrix |
| Public viewing | Scope; public workflow; file security | Approved-only access tests |
| Dashboard | Future Dashboard design (Capstone only) | Deferred Capstone test plan |
| AI Integration | Future AI design (Capstone only) | Deferred Capstone test plan and model evaluation |

## 6. Phase gate rules

### Gate A — Documentation readiness

Before implementation begins:

- Approved decisions and requirements are documented.
- Current FoR requirements are identified and traceable.
- FRRS/SyllabiHub ownership and authentication boundaries are clear.
- Open questions and technical risks are recorded.
- SyllabiHub local stack versions are verified or explicitly pending.
- Root `AGENTS.md` is approved and present.

### Gate B — Feature readiness

Before each feature implementation:

- Requirement and acceptance criteria exist.
- Relevant source files and current patterns are inspected.
- Dependencies and security/data impact are understood.
- Proposed file changes and test approach are identified.
- Required user approval is obtained for high-impact changes.

### Gate C — Feature completion

A feature is complete only when:

- Implementation meets acceptance criteria.
- Relevant tests have actually run and results are recorded.
- No known high-severity issue is hidden.
- Security and authorization behavior have been reviewed.
- Documentation and traceability status are updated.

### Gate D — FoR exit / Capstone handover

Before the FoR-to-Capstone transition:

- FoR Modules 1 and 2 have evidence-based acceptance status.
- Completed/deferred requirements are clear.
- A Git milestone/release reference exists.
- Database migrations and setup instructions are documented.
- Known defects and security limitations are documented.
- Test evidence is retained.
- Deferred Dashboard and AI requirements remain intact for Capstone.
- Capstone can continue from the existing application without rebuilding the FoR foundation.

## 7. Rules for the traceability matrix

The matrix must contain at least:

| ID | Requirement | Source | Phase/module | Actor | Workflow | Design doc | Test ID | Status | Evidence/notes |
|---|---|---|---|---|---|---|---|---|---|

Allowed statuses should distinguish at least:

- Not yet analyzed
- Specified
- Approved
- In development
- Implemented (not yet tested)
- Tested / passed
- Tested / failed
- Blocked
- Deferred to Capstone
- Rejected / superseded

Do not use “Complete” when code exists but acceptance testing has not been performed.
