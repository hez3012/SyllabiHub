---
title: "Test Strategy"
status: "APPROVED_DIRECTION"
phase: "FoR + Capstone"
reviewed: "2026-11-29"
sources:
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.1, 3.2.4-3.2.5, 3.3-3.6"
  - "SyllabiHub - Chapter 2 [Draft v5].pdf, §2.3 and §2.2"
  - "Documentation Blueprint Addendum UPDATED, 03_REQUIREMENTS_TRACEABILITY_AND_PHASE_GATES.md"
related:
  - "02_TEST_CASES_AND_ACCEPTANCE_MATRIX.md"
  - "03_AUTHENTICATION_AND_FRRS_INTEGRATION_TESTS.md"
  - "04_DOCUMENT_PROCESSING_TEST_MATRIX.md"
  - "05_UI_RESPONSIVENESS_AND_ACCESSIBILITY_TESTS.md"
  - "06_TEST_DATA_DEFECTS_AND_RELEASE_READINESS.md"
---

# Test Strategy

## Purpose and separation

Testing has two related but distinct purposes:

1. **Technical verification:** determine whether implemented SyllabiHub functions operate according to requirements and expected behavior. Tests cover authentication, public access, document processing, revision history, FRRS handoff/status sync, permissions, maintenance and audit.
2. **Quantitative research evaluation:** collect structured participant ratings after guided familiarization. Survey results describe perceived system quality, AI output quality, faculty acceptance and perceived workflow ease; they are not proof of security, technical correctness or ISO certification.

Chapter 3 §3.1 and §§3.3-3.4 establish this separation.

## Technical test levels

- Unit tests for deterministic permission, state-transition, validation and status logic.
- Feature/integration tests for route authorization, saves, revision operations, file processing and app persistence.
- Contract/integration tests against actual authorized local FRRS behavior after contract verification; no Mock Integration Adapter.
- End-to-end tests for the two-page approved user workflow and public browsing.
- Security/privacy tests for authentication handoff, role enforcement, file access and public negative cases.
- Regression tests for any FRRS change, if separately approved.
- Responsive/accessibility checks after target device/browser matrix approval.

## Research evaluation instruments

Chapter 3 specifies structured questionnaires/role-specific evaluation items, a stakeholder consultation guide and an AI-output evaluation sheet. The questionnaire uses five-point scales, with response descriptions adapted by measure. Faculty challenges are measured across Manual Document Retrieval, Disconnected Authoring and Revision Management, and Repeated Manual File Uploads. Perceived product quality uses six selected ISO/IEC 25010:2023 characteristics. AI output quality uses three study-specific dimensions. TAM uses PU and PEOU separately. Workflow ease is perceived ease after guided hands-on familiarization.

The sampling plan is purposive: target 39 faculty respondents from the 64 faculty population, plus the one HAP administrative stakeholder for applicable consultation/evaluation. Students and anonymous public visitors are excluded from the questionnaire respondent population; public-view functions are assessed through technical testing (Chapter 3, pp. 2-4; latest user-supplied Chapter 1 Study Context and Participants excerpt). This wording aligns with Chapter 3 and resolves the contradictory sentence in the older Chapter 1 v5 PDF for that passage only. These numbers are research planning facts, not system access limits.

## Required test discipline

- Every requirement links to at least one test ID.
- Every test defines preconditions, steps, expected result, data, environment and evidence.
- Use synthetic data or data explicitly authorized for the local staging environment.
- Keep FRRS and SyllabiHub DB/test storage separate.
- This package's test definitions are specifications. Later implementation reports record locally executed results; anything without evidence remains `NOT_EXECUTED`.
- Record actual command, environment, commit, date, result, logs/screenshots and defect references before changing a test to PASS/FAIL/BLOCKED.

## Quality characteristics

The research uses selected characteristics: Functional Suitability, Performance Efficiency, Compatibility, Interaction Capability, Reliability and Security (ISO/IEC 25010:2023 as identified in Chapter 2/3). Questionnaire ratings are perceived product quality, not a standards certification. Technical tests separately verify function and permission/security behavior.
