---
title: "Implementation Roadmap"
status: "APPROVED_DIRECTION"
phase: "FoR + Capstone"
reviewed: "2026-11-29"
sources:
  - "Documentation Blueprint Addendum UPDATED, 07_DEVELOPMENT_SEQUENCE_AND_IMPLEMENTATION_GATES.md"
  - "SyllabiHub - Chapter 1 [Draft v5].pdf, pp. 4-6, 17-24"
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.1-3.7"
related:
  - "02_FUNDAMENTALS_OF_RESEARCH_DELIVERY_PLAN.md"
  - "03_CAPSTONE_CONTINUATION_PLAN.md"
  - "04_FoR_TO_CAPSTONE_HANDOVER_CHECKLIST.md"
  - "05_RELEASE_AND_MILESTONE_LOG.md"
---

# Implementation Roadmap

> **Rebuild note (2026-12-01).** The stage sequence remains valid, with these current decisions: Stage 2 is a **redevelopment** of the handoff (`DEC-093`); Stage 5's Umo POC is a hard gate (`DEC-095`); Stage 8 uses **mPDF + PHPWord** with DOCX import deferred (`DEC-086`, `DEC-097`, `DEC-120`); Stage 9 includes the approved FRRS receipt endpoint (`DEC-090`); Stage 10 uses the Director review/publication model (`DEC-082`, `DEC-083`); the UI targets a high-fidelity Bootstrap design system (`DEC-096`). Evidence from the AI baseline does not carry over to the rebuild.

## Phase ordering

The roadmap follows the addendum's Stage 0–13 sequence. FoR is Stages 0–11 and covers Module 1 plus Module 2. Capstone is Stages 12–13 and covers Module 3 full Dashboard and SyllabiHub AI integration. No Capstone implementation may be moved into FoR without a new explicit approved decision and academic authorization.

| Stage | Focus | Phase | Exit gate |
|---|---|---|---|
| 0 | Prepare and approve Handoff v2 | Documentation | User accepts package; source gaps/open items understood |
| 1 | Verify environment and establish SyllabiHub foundation | FoR | Safe separate app/DB/runtime setup reproducible |
| 2 | Inspect FRRS and design/implement secure local authentication handoff | FoR M1 | Real local contract verified and auth tests pass |
| 3 | Design system, homepage, navigation and app shell | FoR M1/M2 | Exact labels, role-aware shell and basic navigation accepted |
| 4 | Module 1 RBAC, Maintenance and Audit Trail | FoR M1 | Permission matrix, maintenance ownership and audit acceptance pass |
| 5 | Isolated Umo Editor POC | FoR M2 | POC evidence reviewed and Umo integration approved |
| 6 | Template retrieval/readiness and faculty course/term workspace | FoR M2 | Correct source template mapping/readiness demonstrated |
| 7 | Autosave, recovery and working revision history | FoR M2 | Save/recovery/revision tests pass; lineage preserved |
| 8 | DOCX import/export and PDF preview/output | FoR M2 | Representative-document tests and engine decisions recorded |
| 9 | End-to-end System Process and FRRS submission handoff | FoR M2 | Actual FRRS receipt/review contract works; statuses distinct |
| 10 | Public syllabus browsing and remaining in-scope admin/access screens | FoR M2 | Anonymous/public vs private tests pass |
| 11 | Integrate, verify, secure, demonstrate and release FoR | FoR | User accepts FoR scope; traceability and Capstone handover complete |
| 12 | Full Dashboard | Capstone M3 | Dashboard scope/data/permission requirements approved and tested |
| 13 | SyllabiHub AI Integration | Capstone M3 | Provider/privacy/quality gates approved and four capabilities evaluated |

## Dependencies

Stage 2 depends on current FRRS source and confirmed contract. Stage 5 must pass before full editor/workspace investment. Stages 6–9 depend on source-template metadata, revision lineage, storage/document choices and FRRS actual integration. Stage 10 depends on authoritative approval and public-eligibility fields. Stage 11 requires regression and security evidence. Stages 12–13 require new Capstone confirmation and must not block FoR delivery.

## Cross-stage rules

Inspect first, plan significant work, approve sensitive changes, keep diffs small, test continuously, preserve system ownership, avoid speculative abstractions, update documents and report actual state. Full Stage descriptions and detailed FoR/Capstone tasks are in the linked delivery plans.
