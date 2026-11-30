---
title: "Non-Functional Requirements"
status: "APPROVED"
phase: "FoR + Capstone"
reviewed: "2026-11-29"
sources:
  - "SyllabiHub - Chapter 2 [Draft v5].pdf, §2.3, pp. 4-6"
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.1, 3.3, 3.5, 3.7"
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md"
related:
  - "01_FUNCTIONAL_REQUIREMENTS.md"
  - "05_REQUIREMENTS_TRACEABILITY_MATRIX.md"
  - "../07_SECURITY_AND_PRIVACY/01_SECURITY_BASELINE_AND_THREAT_MODEL.md"
---

# Non-Functional Requirements

These describe quality, security, operational and compatibility constraints. Where the study defines perception-based evaluation but no numeric threshold, this document does not invent an SLA or score target.

| ID | Status | Phase | Quality area | Requirement | Planned Test | Source |
|---|---|---|---|---|---|---|
| NFR-001 | APPROVED | FoR M1/M2 | Security | Separate identity trust: SyllabiHub accepts authenticated context only through a verified FRRS handoff; no duplicate credentials. | TEST-044 | Blueprint Addendum 02; Chapter 1 pp. 1-2. |
| NFR-002 | APPROVED | FoR M1/M2 | Security | Enforce least privilege and authorization at the server-side route/action/data layer, including role defaults and account overrides. | TEST-045 | Chapter 2 v5 pp. 5-6; Chapter 3 v7 §3.1. |
| NFR-003 | APPROVED | FoR M1 | Auditability | Significant events are traceable to actor, action, resource, timestamp, outcome and safe correlation reference. | TEST-046 | Chapter 3 v7 §§3.2.4-3.2.5; context pack. |
| NFR-004 | APPROVED | FoR M1/M2 | Confidentiality | Drafts, internal reports, restricted metadata and private generated files remain inaccessible to anonymous public users. | TEST-047 | Chapter 3 v7 §3.2.4; Chapter 1 pp. 20-24. |
| NFR-005 | APPROVED_DIRECTION | FoR M2 | Reliability | Autosave, manual save, generation failure and handoff failure must preserve valid saved work and provide recoverable states. | TEST-048 | Discussion D/H; Chapter 1 p. 17 workflow. |
| NFR-006 | APPROVED | FoR M1/M2 | Compatibility | SyllabiHub uses Laravel/Blade/Bootstrap/Vanilla CSS/Alpine/Livewire and must not inherit FRRS frontend framework choices without approval. | TEST-049 | Chapter 3 v7 §3.7; current approved context. |
| NFR-007 | APPROVED | FoR M2 | Performance | Performance efficiency is assessed as perceived product quality and technical behavior; no institutional SLA is set. Engineering budgets (`PROPOSED_INTERNAL_BUDGET`, `DEC-122`): list/detail response < 300 ms locally, save < 500 ms, DOCX < 3 s, PDF < 5 s for a typical syllabus; no N+1 on lists; all lists paginated; no document bodies in list queries; streamed downloads; indexed filters. | TEST-050 | Chapter 2 v5 §2.3; Chapter 3 v7 §3.3; owner instruction 2026-12-01. |
| NFR-008 | APPROVED | FoR M1/M2 | Usability | Primary workflows must be understandable for faculty and role-specific administrative actors, with evaluation after guided hands-on familiarization. | TEST-051 | Chapter 3 v7 §§3.1, 3.3-3.4. |
| NFR-009 | APPROVED_DIRECTION | FoR M2 | Document fidelity | DOCX/PDF output must be evaluated against representative institutional templates; opening successfully alone is not evidence of fidelity. | TEST-052 | Discussion H; Chapter 1 pp. 4-6; Blueprint Addendum 04. |
| NFR-010 | APPROVED_DIRECTION | FoR M1/M2 | Maintainability | Use conventional, maintainable Laravel MVC organization and avoid unnecessary service/repository/helper/DTO layers. | TEST-053 | Chapter 3 v7 §3.7; approved coding preference. |
| NFR-011 | APPROVED_DIRECTION | FoR M1/M2 | Recoverability | Backups and restore procedures must preserve data integrity and keep FRRS and SyllabiHub stores separate; backup cadence/retention are unresolved. | TEST-054 | FRRS AGENTS read-only reference; Blueprint Addendum 02; OPEN-013. |
| NFR-012 | APPROVED_DIRECTION | FoR M1/M2 | Accessibility | Editor and other screens require keyboard support, readable focus states, semantic controls and responsive layout; exact formal conformance target is unresolved. | TEST-055 | Umo POC requirements; UI direction; Chapter 3 evaluation. |
| NFR-013 | APPROVED_DIRECTION | FoR M2 | Interoperability | Integration must use explicit authorized contracts and preserve system ownership; no direct shared DB or mock adapter. | TEST-056 | DEC-001, DEC-031, DEC-044; Blueprint Addendum 02. |
| NFR-014 | APPROVED | FoR M1/M2 | Privacy | Do not log secrets, authorization codes, tokens, passwords or unnecessary syllabus body content. Use data minimization and approved retention. | TEST-057 | Chapter 3 v7 §3.5; Blueprint Addendum 02. |

## Quantitative evaluation boundary

Chapter 3 uses six selected ISO/IEC 25010:2023 characteristics for perceived product-quality evaluation: Functional Suitability, Performance Efficiency, Compatibility, Interaction Capability, Reliability and Security. This is not certification. Technical tests separately verify behavior (Chapter 2 v5 §2.3; Chapter 3 v7 §§3.1, 3.3).

## Unresolved thresholds

No fixed response-time SLA, maximum upload size, audit-retention duration, RPO/RTO or browser support matrix is established by the supplied final chapters. Record these in `OPEN-013`, `OPEN-018`, `OPEN-020`, and `OPEN-022` and seek approval before implementation hardening.
