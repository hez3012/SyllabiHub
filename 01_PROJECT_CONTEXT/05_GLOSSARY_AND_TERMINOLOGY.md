---
title: "Glossary and Terminology"
status: "APPROVED"
phase: "FoR + Capstone"
reviewed: "2026-11-29"
sources:
  - "SyllabiHub - Chapter 1 [Draft v5].pdf, pp. 1-24"
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, pp. 1-17"
  - "Documentation Blueprint Addendum UPDATED, 06_DOCUMENT_STATUS_IDS_AND_CROSS_REFERENCE_STANDARD.md"
related:
  - "03_SCOPE_AND_SYSTEM_BOUNDARIES.md"
  - "02_GOVERNANCE_AND_DECISIONS/02_APPROVED_DECISION_BASELINE.md"
---

# Glossary and Terminology

| Term | Meaning in this package |
|---|---|
| FRRS | Faculty Reportorial Requirements System — formal expansion used in final Chapters 1–3. Older discovery materials sometimes use singular “Requirement”; see `OPEN-002`. |
| SyllabiHub | Separate complementary faculty syllabus-preparation workspace. |
| HAP | Head of Academic Programs; institutional owner of official HAP template preparation/management in FRRS. |
| IDP | Institutional Identity Provider path; future FRRS/identity route, not active in current local staging. |
| Local login | FRRS local authentication path exposed through the SyllabiHub homepage button `Login Locally via FRRS`; same-tab navigation and verified return are required. |
| Public viewer | Anonymous visitor using `Public View Access`; no SyllabiHub login. |
| Master template | Official institutional syllabus template owned and versioned in FRRS. |
| Mapped template representation | SyllabiHub-compatible version of the relevant FRRS master template, expected to load in Umo; it is not the official source file/status. |
| Template readiness lifecycle | SyllabiHub-only sequence: Retrieved → Under Preparation → Under Validation → Ready for Faculty Use → Retired. |
| Working document | Faculty-created syllabus draft bound to course/term and a source-template reference. |
| Working revision | Identifiable saved checkpoint of working-document content; not every autosave event necessarily creates a historical revision. |
| Submitted version | Immutable output/reference handed off to FRRS for formal institutional processing. |
| Officially approved version | Version/status confirmed by FRRS; only then may it be considered for public display if public-eligible. |
| Handoff | Explicit faculty-initiated transfer of a prepared DOCX and associated metadata to FRRS; not equivalent to receipt or approval. |
| App-level permission | SyllabiHub-controlled access permission, separate from FRRS institutional role. |
| Role default | SyllabiHub permissions attached to an application role. |
| FRRS active role | The institutional role explicitly selected in the current FRRS authenticated session. |
| Mapped SyllabiHub role | The corresponding SyllabiHub permission profile derived from the verified FRRS active-role key. |
| Role-context override | An individual permission exception scoped to one external identity and one selected FRRS role context. |
| One-time authorization-code handoff | A short-lived, single-use code exchanged server-to-server to establish the SyllabiHub session after FRRS authentication. |
| Account override | Specific SyllabiHub permission adjustment for an individual account where authorized. |
| Audit trail | SyllabiHub event record for significant actions; distinct from FRRS institutional audit log. |
| Maintenance | Approved application administration/configuration owned by each system; avoid duplicating FRRS maintenance. |
| FoR | Fundamentals of Research; current delivery phase. |
| Capstone | Later phase for Module 3 Dashboard including SyllabiHub AI integration. |
| PoC | Proof of Concept; small isolated technical validation before broad integration. |
| Umo Editor | Selected primary rich text editor candidate, Vue-based, proposed to be isolated in an iframe; implementation remains subject to PoC. |
| DOCX | Office Open XML Word document format. |
| PDF | Portable Document Format; in-browser preview/output. |
| Source version lineage | History of official FRRS master template revisions. |
| Working revision lineage | History of SyllabiHub faculty editing checkpoints. |
| Approved syllabus lineage | Official submitted/approved institutional version history, referenced from FRRS. |

Use **FRRS** and the expansion above consistently in new development docs. Preserve historical source wording when quoting or referring to a source exactly.
