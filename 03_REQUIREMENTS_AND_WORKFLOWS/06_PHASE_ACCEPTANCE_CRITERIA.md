---
title: "Phase Acceptance Criteria"
status: "APPROVED"
phase: "FoR + Capstone"
reviewed: "2026-11-29"
sources:
  - "SyllabiHub - Chapter 1 [Draft v5].pdf, pp. 18-24"
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.1-3.7"
  - "Documentation Blueprint Addendum UPDATED, 03_REQUIREMENTS_TRACEABILITY_AND_PHASE_GATES.md and 07_DEVELOPMENT_SEQUENCE_AND_IMPLEMENTATION_GATES.md"
related:
  - "01_FUNCTIONAL_REQUIREMENTS.md"
  - "05_REQUIREMENTS_TRACEABILITY_MATRIX.md"
  - "../10_ROADMAP_AND_HANDOVER/02_FUNDAMENTALS_OF_RESEARCH_DELIVERY_PLAN.md"
  - "../10_ROADMAP_AND_HANDOVER/04_FoR_TO_CAPSTONE_HANDOVER_CHECKLIST.md"
---

# Phase Acceptance Criteria

## Global acceptance rules

- Acceptance is evidence-based; documented intent alone is not a pass.
- The evaluator uses the approved test environment, synthetic/authorized records and expected results.
- Each requirement must be mapped to executed tests, evidence location and recorded disposition.
- Failed, blocked and not-executed tests remain visible. A defect cannot be silently converted into a pass.
- Role groups must only assess features within their authorized access.

## FoR Module 1 — Log In / RBAC / Maintenance / Audit Trail

### Log In acceptance

- All three exact labels display correctly.
- `Login Locally via FRRS` navigates in the same browser tab to local FRRS and returns to SyllabiHub only after authentication and role selection.
- Invalid, expired, reused, altered, wrong-audience or wrong-callback handoff is rejected without establishing a SyllabiHub session.
- `Login SyllabiHub via FRRS (IDP)` remains visible but static/non-operational in FoR; no live provider request occurs.
- Public browse does not require a session but is restricted to versions with a recorded review approval that are not marked private and have not been withdrawn.

### RBAC acceptance

- Approved SyllabiHub role defaults and individual overrides are implemented from a confirmed permission matrix.
- Every protected action is checked server-side.
- Unauthorized view/create/update/delete/submit/admin actions are denied and create appropriate security/audit evidence without leaking sensitive detail.
- FRRS institutional roles/accounts are unchanged.

### Maintenance acceptance

- Only approved SyllabiHub-owned maintenance items are present.
- FRRS-owned user accounts, institutional role assignment, academic master data and official HAP template maintenance are not duplicated.
- Changes are validated, audited and limited to the actor's authorized scope.

### Audit acceptance

- Critical access, admin, document lifecycle, generation and handoff events are catalogued and recorded.
- Records include actor/action/resource/time/outcome and safe correlation metadata.
- Secrets and full document content are not logged by default.
- Audit access is restricted and the log cannot be modified by an ordinary user.

## FoR Module 2 — System Process acceptance

- Authorized faculty can locate their assigned course/term workspace and applicable mapped template.
- Template lifecycle is traceable and distinct from FRRS official source status.
- Authoring, autosave, manual save, recovery, view/compare/restore work as specified.
- DOCX and PDF are independent, with correct per-format statuses and revision association.
- Readiness and completeness checks run before handoff.
- Handoff is impossible without valid stored DOCX and explicit faculty confirmation.
- SyllabiHub does not claim FRRS receipt/approval until authoritative evidence exists.
- Failure/retry paths preserve the working revision and prevent duplicate submission where the contract supports idempotency.
- Only versions with a recorded review approval, not marked private and not withdrawn can be displayed publicly; public data tests include negative cases.
- A Director can record exactly one review decision per submission; a rejection returns it to Faculty and never publishes it.
- A Director approval publishes automatically unless "Approve but keep private" is selected; Super Admin can withdraw a published version without deleting its history.
- Review, publication and withdrawal attempts show the approved modal text and audit event, and never describe the SyllabiHub decision as FRRS institutional approval.

## FoR release gate

- All `FoR` requirements in the traceability matrix have evidence or a specifically approved exception.
- Blocking security/privacy defects are resolved.
- FRRS changes, if any, have explicit approval, regression evidence and rollback.
- Local setup, migrations, seed/test data, configuration template, backups, tests and milestone record are reproducible.
- The user reviews and accepts the delivered FoR scope.
- A complete FoR-to-Capstone handover package is prepared.

## Capstone acceptance gate

- Capstone professors/client reaffirm Dashboard/AI scope and acceptance before implementation.
- Dashboard metrics, data sources and role access are approved and tested.
- AI provider, model, privacy, retention, cost and safe handling are approved before implementation.
- Four advisory AI capabilities have output-quality evaluation based on the Chapter 2/3 dimensions.
- AI never independently approves, submits, finalizes or silently overwrites faculty work.
- Existing FoR workflows regress successfully after Capstone additions.

## Academic evaluation is separate from technical acceptance

Chapter 3 specifies quantitative evaluation after guided familiarization, including six perceived ISO/IEC 25010:2023 quality characteristics, AI-output quality, TAM PU/PEOU and perceived workflow ease. These responses must not replace technical functional/security verification. See `08_TESTING_AND_QUALITY/01_TEST_STRATEGY.md`.
