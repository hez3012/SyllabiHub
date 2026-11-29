---
title: "FoR to Capstone Handover Checklist"
status: "APPROVED_DIRECTION"
phase: "Transition"
reviewed: "2026-11-29"
sources:
  - "Documentation Blueprint Addendum UPDATED, 03_REQUIREMENTS_TRACEABILITY_AND_PHASE_GATES.md and 07_DEVELOPMENT_SEQUENCE_AND_IMPLEMENTATION_GATES.md"
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.1-3.7"
related:
  - "02_FUNDAMENTALS_OF_RESEARCH_DELIVERY_PLAN.md"
  - "03_CAPSTONE_CONTINUATION_PLAN.md"
  - "../02_GOVERNANCE_AND_DECISIONS/04_OPEN_QUESTIONS_RISKS_AND_UNVERIFIED_ITEMS.md"
  - "05_RELEASE_AND_MILESTONE_LOG.md"
---

# FoR-to-Capstone Handover Checklist

Do not mark FoR accepted until each relevant item is evidenced or explicitly accepted as an exception.

## Product and repository

- [ ] SyllabiHub repository URL/path, branch, commit/tag and working-tree state recorded.
- [ ] Local setup reproducible from clean instructions.
- [ ] Exact runtime/dependency versions and lockfiles recorded.
- [ ] FRRS checkout/revision/branch and any approved minimal changes documented.
- [ ] No secrets, live data, SQL dumps or private user files in repo/package.

## FoR Module 1

- [ ] Log In exact choices and local FRRS handoff tested.
- [ ] `Login SyllabiHub via FRRS (IDP)` correctly remains visible but static/inactive during FoR; no provider calls; activate only in Capstone after institutional approval.
- [ ] Session/cookie/APP_KEY/DB isolation tested.
- [ ] SyllabiHub role defaults and individual overrides approved and tested.
- [ ] Maintenance items proven SyllabiHub-owned and not duplicate FRRS administration.
- [ ] Audit trail events, restricted access and redaction tested.

## FoR Module 2

- [ ] FRRS template retrieval/authorization/source version traceable.
- [ ] Template mapping and internal readiness lifecycle tested.
- [ ] Umo POC accepted and full editor constraints documented.
- [ ] Workspaces tied to correct course/term/source template.
- [ ] Autosave/manual save/recovery/revision history tested.
- [ ] DOCX and PDF behavior/status independent and fidelity limitations documented.
- [ ] DOCX required and stored before explicit faculty handoff.
- [ ] Actual FRRS handoff/receipt/review/approval contract verified; retry/reconciliation tested.
- [ ] Public catalogue only displays FRRS-approved + public-eligible versions; negative privacy tests pass.

## Security, quality and operations

- [ ] FoR requirement matrix maps all FR/NFR/BR IDs to executed test evidence.
- [ ] Security/privacy risks and defects dispositioned.
- [ ] Responsive/accessibility target and findings documented.
- [ ] Backup/restore tested for separate SyllabiHub DB and files.
- [ ] Logs redact secrets; no unapproved external services enabled.
- [ ] Test data and research records handled under approved ethics/consent policy.
- [ ] Known limitations and open items carried forward with owners/dependencies.

## Capstone readiness

- [ ] Full Dashboard explicitly deferred; no FoR placeholder implementation remains.
- [ ] SyllabiHub AI explicitly deferred; no FoR provider/prompt/service/schema/dependency/UI remains.
- [ ] Existing FRRS OpenAI integration preserved.
- [ ] Four AI capability names, output-quality dimensions and human authority documented for Capstone.
- [ ] Capstone owner confirms updated scope, acceptance and provider/privacy decision gates.
- [ ] Handoff documents and milestone log reflect actual accepted FoR commit and evidence.
