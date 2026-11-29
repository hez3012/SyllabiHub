---
title: "Academic Phases and Module Requirements"
status: "APPROVED"
phase: "FoR + Capstone"
reviewed: "2026-11-29"
sources:
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md and 03_REQUIREMENTS_TRACEABILITY_AND_PHASE_GATES.md"
  - "SyllabiHub - Chapter 1 [Draft v5].pdf, pp. 18-24"
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.1, 3.3-3.7"
  - "SyllabiHub New Conversation Pack, 01_PROJECT_CONTEXT_AND_APPROVED_DECISION_BASELINE.md"
related:
  - "03_SCOPE_AND_SYSTEM_BOUNDARIES.md"
  - "../03_REQUIREMENTS_AND_WORKFLOWS/06_PHASE_ACCEPTANCE_CRITERIA.md"
  - "../10_ROADMAP_AND_HANDOVER/02_FUNDAMENTALS_OF_RESEARCH_DELIVERY_PLAN.md"
  - "../10_ROADMAP_AND_HANDOVER/03_CAPSTONE_CONTINUATION_PLAN.md"
---

# Academic Phases and Module Requirements

## Binding phase boundary

The confirmed academic implementation order is:

| Academic phase | Module | Required area | Status |
|---|---|---|---|
| Fundamentals of Research (FoR) | Module 1 | Log In; RBAC (Roles and Permissions); Maintenance; Audit Trail | `APPROVED` — implement first |
| Fundamentals of Research (FoR) | Module 2 | System Process | `APPROVED` — implement after/alongside Module 1 foundations |
| Capstone | Module 3 | Dashboard, including AI Integration | `DEFERRED_CAPSTONE` |

This explicit later clarification is the authority for implementation ordering when older work plans list AI earlier. AI has not been removed from the approved overall project; its implementation is deferred to Capstone.

## FoR Module 1 — Log In

Deliver the approved homepage entry options and verified authentication handoff while FRRS remains the identity authority. Local authentication is initiated through FRRS and returns to SyllabiHub only after institutional role selection is complete. The future institutional IDP button remains a static choice during local staging. Public browsing is independent of authentication and remains restricted to approved/public-eligible content.

## FoR Module 1 — RBAC (Roles and Permissions)

Implement SyllabiHub application-level permissions with a predefined, configurable module/action checklist for each SyllabiHub role profile and individual account overrides. The selected FRRS role maps directly to its corresponding SyllabiHub profile: `faculty` → Faculty, `admin` → Admin (HAP/academic-administration context where applicable), `director` → Director, and `superadmin` → Super Admin. The mapping is based on the explicitly selected, verified FRRS active role—not the person's name/title or first-role fallback. SyllabiHub does not introduce a separate arbitrary role-selection or role-assignment step. Account overrides are scoped to the external identity plus selected FRRS role context and cannot rewrite the mapped role. Detailed permission checklists, override precedence, delegation limits and checklist-management authority are covered by the RBAC discussion/open items. Server-side authorization is mandatory.

## FoR Module 1 — Maintenance

Implement only the SyllabiHub-owned maintenance functions necessary to manage its application-level permission configuration and internal configuration/metadata in the approved scope. Do not duplicate FRRS management of institutional accounts, roles, official academic context, or HAP master templates. The precise menu of maintainable SyllabiHub entities is bounded by the maintenance ownership matrix and remains subject to client confirmation where not explicit.

## FoR Module 1 — Audit Trail

Provide SyllabiHub-side audit events for significant access, permission/configuration, document lifecycle and handoff events as mapped in the audit catalogue. Keep it separate from FRRS institutional audit logs. Restrict audit visibility and do not record secrets or unnecessary document content. Retention remains unresolved pending policy confirmation.

## FoR Module 2 — System Process

Implement the end-to-end faculty syllabus workflow: authorized FRRS identity/role context; retrieval of applicable finalized HAP-approved template; SyllabiHub compatibility mapping and readiness; course/term working workspace; authoring and autosave/manual save; revision view/compare/restore; readiness/completeness checks; independent PDF preview and DOCX generation; DOCX storage verification; explicit faculty handoff confirmation; FRRS receipt and official review/approval/decline; synchronization of approved versions to the public catalogue; public search and download of approved/public-eligible current/historical versions. Failure and retry paths are required. Internal SyllabiHub checks must never be represented as FRRS approval.

## Capstone — Module 3 Dashboard and AI Integration

Full Dashboard is Capstone-only. Basic FoR navigation/homepage/status indicators and workspace entry are not the full Dashboard. The four approved advisory AI capabilities are Draft Content, Improve Content, Analyze Syllabus, and Summarize and Explain. Their provider/model, prompts, data processing, privacy, retention, cost and operational controls require Capstone review and approval. AI suggestions remain under faculty control; AI cannot approve, submit, finalize or silently overwrite a syllabus.

## Strict FoR exclusions

During FoR do not add SyllabiHub AI providers/services/prompts/AI-specific schemas/dependencies/configuration/UI, a full dashboard or speculative placeholder modules. Preserve FRRS's existing OpenAI integration. Do not create “future AI” service stubs to satisfy the deferred scope. Keep a documentation-level design only for Capstone planning.

## Research/evaluation boundary

The latest user-supplied Chapter 1 Study Context and Participants excerpt confirms a target population of 65 (64 faculty + 1 HAP), faculty as primary respondents, students excluded from questionnaire evaluation, and public functions assessed through technical testing. This aligns with Chapter 3's target of 39 purposively selected faculty respondents and one HAP administrative stakeholder; the Branch Director and the faculty member with additional SyllabiHub Admin/Super Admin assignments remain counted within the 64 faculty. The supplied Chapter 1 v5 PDF is preserved unchanged and outdated for that passage only; see `OPEN-001` and the supplementary excerpt.
