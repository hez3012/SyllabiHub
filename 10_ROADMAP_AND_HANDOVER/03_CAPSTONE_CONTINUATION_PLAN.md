---
title: "Capstone Continuation Plan"
status: "DEFERRED_CAPSTONE"
phase: "Capstone M3"
reviewed: "2026-11-29"
sources:
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md and 07_DEVELOPMENT_SEQUENCE_AND_IMPLEMENTATION_GATES.md"
  - "SyllabiHub - Chapter 1 [Draft v5].pdf, pp. 1-6"
  - "SyllabiHub - Chapter 2 [Draft v5].pdf, §2.2 and synthesis"
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.1, 3.3-3.5"
related:
  - "02_FUNDAMENTALS_OF_RESEARCH_DELIVERY_PLAN.md"
  - "04_FoR_TO_CAPSTONE_HANDOVER_CHECKLIST.md"
  - "../../05_TECHNICAL_DESIGN/10_FUTURE_DASHBOARD_DESIGN_CAPSTONE_ONLY.md"
  - "../../05_TECHNICAL_DESIGN/11_FUTURE_AI_DESIGN_CAPSTONE_ONLY.md"
---

# Capstone Continuation Plan

## Entry condition

Begin Capstone work only after FoR Module 1 and Module 2 are reviewed/accepted and the handover checklist is complete. Reconfirm current Capstone professor instructions, final research manuscript, user priorities and remaining accepted scope. Do not assume the future details are frozen merely because the four AI capability names are approved.

## Module 3 — Dashboard

- Reconfirm audience, metrics and business questions.
- Define each metric, authoritative source, calculation, refresh and time scope.
- Define role-based visibility and aggregation/privacy rules.
- Select charting library only after requirements and compatibility/license review.
- Implement dashboard as continuation of SyllabiHub; no new standalone product.
- Validate correctness, access, data freshness, performance, responsiveness and accessibility.

## SyllabiHub AI integration

Approved capabilities: Draft Content, Improve Content, Analyze Syllabus, Summarize and Explain. All are advisory; faculty retains authority.

Before implementation, approve provider/model, data residency/privacy/retention, whether confidential course/syllabus material can be submitted, credential handling, prompt design/versioning, context construction, content safety, output validation, timeouts, rate/cost limits, audit/logging/redaction and error/fallback behavior. Use synthetic or explicitly authorized data. Keep FRRS OpenAI integration independent and unchanged.

Evaluate output with the Chapter 2/3 quality dimensions: Accuracy and Preservation of Provided Information and Intended Meaning; Relevance and Completeness of Required Content; Clarity and Coherence. Use standardized scenarios/reference inputs so faculty rate comparable outputs. The questionnaire does not replace technical verification.

## Continuity rules

Reuse the accepted FoR codebase and data model where sound; do not rebuild the system. Preserve FRRS boundary, session/auth contract, permission and audit model, document lineage and public privacy restrictions. Regression-test all FoR workflows after Dashboard/AI changes.

## Capstone exit gate

- Requirements approved and assigned IDs.
- Provider/library choices documented and approved.
- Privacy/security threat model updated.
- Dashboard/AI features tested against accepted criteria.
- Faculty retains final authority; AI does not approve, submit, finalize or silently overwrite.
- FoR regressions pass; research evaluation and final handoff are complete.
