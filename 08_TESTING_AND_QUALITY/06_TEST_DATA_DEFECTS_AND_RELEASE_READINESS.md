---
title: "Test Data, Defects and Release Readiness"
status: "APPROVED_DIRECTION"
phase: "FoR + Capstone"
reviewed: "2026-11-29"
sources:
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.2.4-3.2.5 and 3.5-3.6"
  - "Documentation Blueprint Addendum UPDATED, 05_DOCUMENTATION_PREPARATION_SEQUENCE_AND_QUALITY_GATE.md"
related:
  - "01_TEST_STRATEGY.md"
  - "02_TEST_CASES_AND_ACCEPTANCE_MATRIX.md"
  - "../../10_ROADMAP_AND_HANDOVER/05_RELEASE_AND_MILESTONE_LOG.md"
---

# Test Data, Defects and Release Readiness

## Test data policy

Use synthetic data for routine tests, demos, screenshots and fixtures. If institutional or research data are needed, obtain explicit authorization and use the minimum necessary data. Keep questionnaire responses and consent records separate from ordinary development fixtures. Never package real users' records, credentials, private syllabus drafts or database backups.

## Suggested synthetic fixtures

- One HAP/template-steward reference and two academic programs/courses/terms.
- Several faculty accounts with distinct assigned courses.
- One SyllabiHub app administrator and one role with an individual override.
- One Director/oversight context with the approved SyllabiHub scope (proposed read-only). For FRRS regression tests, remember the inspected local source permits both FRRS Admin and Director to update submission statuses.
- Published, kept-private, withdrawn and no-published-file syllabus scenarios.
- Official and archived template versions, including an archived version selected for a new workspace.
- Working documents with multiple revisions, restore event and current/outdated PDF/DOCX artifacts.
- Handoff attempt without receipt, confirmed receipt, approved, declined, timeout and retry cases.
- Malformed/oversized/incorrect MIME test documents, using safe non-malicious test fixtures.

## Defect record

Each defect should include ID, severity/priority, affected requirement/test, build/branch, environment, reproducible steps, expected/actual, evidence, data impact, security/privacy impact, owner, fix reference, retest and disposition. Security/privacy defects and public data leaks are release blockers.

### Recorded defects

| ID | Severity | Area | Environment | Finding | Impact | Disposition |
|---|---|---|---|---|---|---|
| `DEF-003` | Low (environment) | FRRS template retrieval | `local-dev` | The copied `frrs_staging_copy` rows for `INTE 202` and `FIMA 011` point at `storage/app/public/syllabi/...` files that are absent from this checkout. FRRS correctly returns 404; SyllabiHub correctly reports a failure and creates no package. | Full live template retrieval cannot be demoed until a template file exists on the local FRRS disk. No data corruption; no partial packages. | OPEN — owner action: re-upload a `.docx` template in FRRS (or copy the real files into `storage/app/public/syllabi/`), then retry retrieval. |

## Release readiness gates

- Scope gate: all FoR requirements and exclusions mapped; no Capstone AI/full Dashboard included.
- Integration gate: actual FRRS local behavior verified; explicit approvals for any FRRS changes; no mock adapter.
- Data gate: separate databases/storage, safe migration history, backup/restore evidence.
- Security gate: auth handoff, RBAC, public denial, secret handling, file processing and audit access tested; dependency audits clean of unresolved critical findings. No formal penetration test is claimed (`DEC-121`).
- Performance gate: internal budgets met or deviations recorded with evidence (`DEC-122`); list pages show no N+1; downloads streamed.
- Document gate: representative DOCX/PDF tests recorded and known conversion limitations disclosed.
- UI gate: approved browser/device matrix and accessibility/responsive tests reviewed; every screen passes keyboard, viewport and state checks (`DEC-116`, `DEC-123`).
- Quality gate: test suite results, defects and non-blocking known limitations documented.
- Operations gate: reproducible local setup, no secrets, logs useful and redacted, backup/recovery notes.
- Research gate: questionnaires/instruments administered according to Chapter 3 protocol; technical pass/fail remains separate from perception ratings.
- Owner gate: user reviews actual demo and accepts scope; FoR-to-Capstone handover is complete.

## No current release claim

A local implementation and local test evidence exist (see `09_DEVELOPMENT_OPERATIONS/22`–`24`). That is **not** a release: no production deployment, no institutional acceptance, no formal penetration test and no complete regression of the rebuilt application have occurred. The release log records local milestones only.
