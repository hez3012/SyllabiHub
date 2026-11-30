---
title: "Error Handling and Recovery"
status: "APPROVED_DIRECTION"
phase: "FoR M1/M2"
reviewed: "2026-11-29"
sources:
  - "SyllabiHub - Chapter 1 [Draft v5].pdf, p. 17 flowchart Part 2 and pp. 4-6"
  - "Approved Discussion D and H"
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.2.4-3.2.5"
related:
  - "../03_REQUIREMENTS_AND_WORKFLOWS/03_BUSINESS_RULES_AND_VALIDATION.md"
  - "../05_TECHNICAL_DESIGN/07_DOCUMENT_PROCESSING_AND_VERSIONING.md"
  - "../08_TESTING_AND_QUALITY/02_TEST_CASES_AND_ACCEPTANCE_MATRIX.md"
---

# Error Handling and Recovery

## Principles

- Fail closed for identity, permission, public eligibility and official approval checks.
- Preserve last acknowledged working content and generated-file associations when a downstream operation fails.
- Separate transient infrastructure failures from validation, authorization and business-state failures.
- Give users a safe, actionable message without exposing internal secrets, filesystem paths, stack traces or sensitive record details.
- Correlate application events, handoff attempts and FRRS responses without logging credentials.

## Failure behavior by workflow

| Area | Failure | Required behavior |
|---|---|---|
| Authentication handoff | Invalid/expired/replayed code, wrong state/callback, FRRS unavailable | Reject sign-in; clear pending state; retain no partial privileged session; safe retry |
| Template retrieval | FRRS unavailable, unauthorized, missing/withdrawn source | Do not mark mapping current/ready; retain previous provenance safely; inform admin/faculty appropriately |
| Template mapping/readiness | Required field/layout unsupported, validation fail | Keep state Under Preparation/Under Validation; report specific failed rule; no default faculty availability |
| Autosave/manual save | Network timeout or server error | Show last acknowledged save state; do not falsely confirm save; provide recovery/retry; prevent stale overwrite |
| Revision restore | Target missing or concurrent update | Preserve current revision; no destructive replacement; retry after conflict resolution |
| PDF generation | Engine unavailable or conversion failure | PDF status Failed; DOCX status unaffected; retain saved revision |
| DOCX generation | PHPWord or storage failure | DOCX status Failed; handoff disabled; preserve draft; retry allowed |
| Handoff | Timeout, no receipt, duplicate, FRRS unavailable | Mark attempted/unconfirmed/failed as appropriate; retain DOCX/revision; reconcile before retry; never assume receipt |
| Review decision | Rejection | Return the submission to Faculty with the reason; never publish; preserve decision history |
| Publication | Approval recorded but publication fails | Keep publication pending and retry; public remains unpublished until the publication transaction succeeds; never publish partially |
| Approval reference sync | FRRS reference received but storage fails | Keep the institutional reference pending; publication state is unaffected; retry reconciliation |
| Public lookup | no approved version / ineligible / sync stale | Show safe availability notice or deny; never serve a draft as fallback |
| Permission change | Invalid/unauthorized settings | Reject atomically; retain prior permission state; audit denial |

## Status separation

Maintain separate state models for: working document, revision, template readiness, PDF, DOCX, handoff, FRRS receipt/review/approval, and public publication/synchronization. Do not compress them into one overloaded `status` field.

## Recovery and data safety

Use idempotent operations where the verified integration supports it. The actual FRRS idempotency/reconciliation contract is not known yet. Protect retries from duplicate receipt/submission. A restore action must produce a new revision. Generated files must remain linked to the exact source revision. Backup/restore must follow separate-app database/storage rules and approval.
