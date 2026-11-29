---
title: "Requirements Traceability Matrix"
status: "APPROVED_DIRECTION"
phase: "FoR + Capstone"
reviewed: "2026-11-30"
sources:
  - "Final Chapters 1–3 PDFs; all approved Discussions B/C/D/E/F/H/I"
  - "Documentation Blueprint Addendum UPDATED, 03_REQUIREMENTS_TRACEABILITY_AND_PHASE_GATES.md"
  - "Proposed Process Flowchart v5 Part 1 and v5.1 Part 2"
related:
  - "01_FUNCTIONAL_REQUIREMENTS.md"
  - "02_NON_FUNCTIONAL_REQUIREMENTS.md"
  - "03_BUSINESS_RULES_AND_VALIDATION.md"
  - "06_PHASE_ACCEPTANCE_CRITERIA.md"
  - "../08_TESTING_AND_QUALITY/02_TEST_CASES_AND_ACCEPTANCE_MATRIX.md"
---

# Requirements Traceability Matrix

This matrix is the index connecting requirements to approved decisions, implementation documents and planned verification. The detailed requirement text and acceptance criteria are held in the linked catalogue; test definitions live in `08_TESTING_AND_QUALITY/`. All test states begin `NOT_EXECUTED`.

## Functional requirement coverage

| Requirement range | Function | Phase | Decision / rules | Design references | Planned tests |
|---|---|---|---|---|---|
| FR-001–FR-005 | Home access, FRRS auth entry, future IDP state, public entry, verified context | FoR M1 | DEC-002–006, DEC-045–050, DEC-052–053; BR-001–006 | `04_SYSTEM_ARCHITECTURE/04-07`; `06_UI_UX_AND_BRAND/03-04` | TEST-001–005, TEST-058–062, TEST-064, TEST-066; auth integration tests |
| FR-006–FR-011 | Workspace, source retrieval, mapping, readiness, authoring editor | FoR M2 | DEC-007–010, DEC-027; BR-007–013 | `04_SYSTEM_ARCHITECTURE/02-04`; `05_TECHNICAL_DESIGN/02-05` | TEST-006–011; document/editor tests |
| FR-012–FR-018 | Save, revisions, search, internal readiness | FoR M2 | DEC-011–014; BR-014–019, BR-023 | `05_TECHNICAL_DESIGN/05-07`; `06_UI_UX_AND_BRAND/04` | TEST-012–018 |
| FR-019–FR-024 | PDF, DOCX, output statuses, explicit handoff, receipt/status | FoR M2 | DEC-015–019; BR-020–028 | `04_SYSTEM_ARCHITECTURE/04,09`; `05_TECHNICAL_DESIGN/06-08` | TEST-019–024; document and integration tests |
| FR-025–FR-028 | Approved-version sync, public search, approved-version view/download, unavailable notice | FoR M2 | DEC-018, DEC-020–021; BR-029–033 | `04_SYSTEM_ARCHITECTURE/03-04`; `06_UI_UX_AND_BRAND/03-05` | TEST-025–028; public privacy tests |
| FR-029–FR-036, FR-044–FR-050 | App RBAC, selected-role mapping, Super Admin-only global checklist governance, delegated account overrides, maintenance, audit, oversight, recovery, server authorization, dual FRRS entry paths and FRRS-driven revocation | FoR M1/M2 | DEC-022–025, DEC-054–071; BR-005–006, BR-034–055 | `03_REQUIREMENTS_AND_WORKFLOWS/07-09`; `04_SYSTEM_ARCHITECTURE/07-08,10`; `07_SECURITY_AND_PRIVACY/05` | TEST-029–036; TEST-069–077 |
| FR-037–FR-043 | Traceability, public denial, history metadata, DB isolation, session separation, no mock adapter, basic navigation | FoR M1/M2 | DEC-001, DEC-031, DEC-037, DEC-044; BR-001, BR-017–019, BR-038–042 | Architecture, technical, security, UI and operations sections | TEST-037–043, TEST-060, TEST-063–068 |
| FR-C01–FR-C05 | Full Dashboard and four advisory AI capabilities | Capstone M3 | DEC-034–036; BR-040–041 | `05_TECHNICAL_DESIGN/10-11`; `10_ROADMAP_AND_HANDOVER/03` | TEST-C01–C05 (Capstone, not FoR) |

## Non-functional requirement coverage

| NFR | Requirement area | Design reference | Planned tests |
|---|---|---|---|
| NFR-001–NFR-002 | Identity boundary, secure handoff, least privilege and session isolation/logout policy | `04_SYSTEM_ARCHITECTURE/05-07`; `07_SECURITY_AND_PRIVACY/01` | TEST-044–045, TEST-060, TEST-065, TEST-067–068 |
| NFR-003–NFR-004 | Auditability and confidentiality | `04_SYSTEM_ARCHITECTURE/08`; `07_SECURITY_AND_PRIVACY/02,05` | TEST-046–047 |
| NFR-005–NFR-006 | Recovery and stack compatibility | `04_SYSTEM_ARCHITECTURE/09`; `05_TECHNICAL_DESIGN/01-03` | TEST-048–049 |
| NFR-007–NFR-009 | Performance, usability and document fidelity | `05_TECHNICAL_DESIGN/04,07`; UI and testing docs | TEST-050–052 |
| NFR-010–NFR-013 | Maintainability, recoverability, accessibility, interoperability | Technical, operations and security docs | TEST-053–056 |
| NFR-014 | Privacy/data minimization | `07_SECURITY_AND_PRIVACY/02-05` | TEST-057 |

## Business rule coverage

- `BR-001`–`BR-006`: identity, session and permission boundaries → FR-001–005, FR-029–033, FR-036; TEST-001–005, TEST-029–033, TEST-036.
- `BR-007`–`BR-013`: source template, mapping and workspace → FR-006–011; TEST-006–011.
- `BR-014`–`BR-019`: save, revision and version history → FR-012–017, FR-035, FR-037, FR-039; TEST-012–017, TEST-035, TEST-037, TEST-039.
- `BR-020`–`BR-029`: documents and handoff → FR-018–025, FR-034; TEST-018–025, TEST-034.
- `BR-030`–`BR-033`: public browsing/privacy → FR-026–028, FR-038; TEST-026–028, TEST-038.
- `BR-034`–`BR-038`: maintenance/audit/retention → FR-031–033, FR-035; TEST-031–035.
- `BR-039`–`BR-042`: academic phase and real FRRS boundary → FR-C01–C05, FR-042–043; Capstone tests C01–C05 and TEST-042–043.

## Traceability rules

1. New requirements require stable IDs and source/status/phase/actor/acceptance/test references before work starts.
2. No FoR requirement may point only to a Capstone implementation.
3. Any `UNVERIFIED` integration detail must be linked to its `OPEN-*` blocker and cannot be claimed implemented.
4. A requirement with no valid acceptance test is incomplete documentation and must not be marked release-ready.
5. If an approved source contradicts a requirement, create a decision/open-item entry; do not silently resolve it.


## Post-handoff role and launch traceability additions (2026-11-29)

| Requirement | Decision | Architecture / UI reference | Planned test |
|---|---|---|---|
| FR-044 FRRS sidebar direct launch | DEC-057, DEC-058, DEC-063 | `04_SYSTEM_ARCHITECTURE/04_FRRS_INTEGRATION_BOUNDARY.md`, `05_AUTHENTICATION_HANDOFF_DESIGN.md`, `06_UI_UX_AND_BRAND/03_INFORMATION_ARCHITECTURE_AND_NAVIGATION.md` | TEST-069 |
| FR-045 Conditional FRRS login return | DEC-057 | `04_SYSTEM_ARCHITECTURE/05_AUTHENTICATION_HANDOFF_DESIGN.md` | TEST-070 |
| FR-046 Selected-role mapping and display | DEC-054 | `04_SYSTEM_ARCHITECTURE/10_FRRS_ROLE_TO_SYLLABIHUB_ROLE_MAPPING.md`, `07_AUTHORIZATION_AND_RBAC_ARCHITECTURE.md` | TEST-071 |
| FR-047 Go back to FRRS; FRRS-driven revocation | DEC-056, DEC-062 | `04_SYSTEM_ARCHITECTURE/06_SESSION_LOGOUT_AND_REVOCATION.md` | TEST-067, TEST-072 |
| FR-048 Configurable role checklists + context overrides | DEC-055 | `03_REQUIREMENTS_AND_WORKFLOWS/07_RBAC_AND_PERMISSION_MATRIX.md`, `04_SYSTEM_ARCHITECTURE/07_AUTHORIZATION_AND_RBAC_ARCHITECTURE.md` | TEST-073 |

The direct selected-role mapping, profile checklist categories, Super Admin-only global checklist management, bounded Admin override delegation, and Super Admin governance protection are approved. The proposed per-action default checkbox values and exact allow/deny conflict rule remain identified for user review before RBAC coding (`OPEN-030`, `OPEN-031`).
