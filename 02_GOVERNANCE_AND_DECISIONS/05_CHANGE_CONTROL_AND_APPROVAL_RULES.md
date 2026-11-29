---
title: "Change Control and Approval Rules"
status: "APPROVED_DIRECTION"
phase: "FoR + Capstone"
reviewed: "2026-11-29"
sources:
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md and 07_DEVELOPMENT_SEQUENCE_AND_IMPLEMENTATION_GATES.md"
  - "SyllabiHub New Conversation Pack, 02_FRRS_LOCAL_INSPECTION_AND_SECURITY_NOTES.md"
related:
  - "03_DECISION_LOG.md"
  - "04_OPEN_QUESTIONS_RISKS_AND_UNVERIFIED_ITEMS.md"
  - "../09_DEVELOPMENT_OPERATIONS/02_GIT_BRANCHING_AND_CHANGE_WORKFLOW.md"
---

# Change Control and Approval Rules

## Standard change record

Before a change is made, record: objective; affected `FR/NFR/BR/DEC/OPEN/RISK` IDs; academic phase; files/modules; current source evidence; proposed behavior; data/schema/file impact; FRRS impact; privacy/security assessment; test plan; rollback approach; and approval status. Use a new `DEC-###` when a material project decision is made or changed.

## Changes requiring explicit user approval

- Any FRRS code, configuration, route, middleware, schema, database or behavior change.
- Any destructive or irreversible operation (migration with destructive effect, reset, truncate, delete, bulk rewrite, restore over an existing database/files, or history removal).
- Any live/production, FLSS, institutional IDP, external identity, AWS/S3 or production SMTP call.
- New external service/provider or sensitive dependency; AI provider/model; telemetry/analytics that transmit data.
- Authentication protocol, session cookie/key/storage, logout/revocation, institutional role mapping, SyllabiHub RBAC or permission precedence changes.
- Data model changes that affect historical revisions, approved/public copies, generated artifacts, audit or retention.
- Moving Capstone-only AI or Dashboard scope into FoR, or changing a frozen research claim.
- Changing the approved stack, editor, document-generation direction, or integration strategy.
- Any operation that may expose confidential documents, identity claims or institutional records.

## Minimal-change discipline

Inspect before editing. Touch only files needed for the approved requirement. Avoid unrelated refactors, speculative abstractions, and formatting churn. Keep FRRS modifications separate in review and provide an exact changed-file list. Never reformat, replace or regenerate FRRS files merely to make integration easier.

## Documentation update rule

When an implementation or decision changes, update its subject document, source basis, affected requirements, traceability matrix, acceptance test cases, risk/open item, and milestone record. Do not mark a decision as confirmed until evidence supports it. Keep superseded decisions in the log and link the replacement.

## Approval record format

| Field | Required value |
|---|---|
| Change ID | Unique `CHANGE-###` |
| Decision ID | New `DEC-###` or pointer to existing baseline |
| Requested by / approved by | Named role/person only if known; do not invent names |
| Date | Actual approval date |
| Scope | Exact behavior and files |
| Phase | FoR or Capstone |
| Risks | Security/data/integration/dependency |
| Evidence | Source path/revision, test output, document/page |
| Rollback | Specific reversible steps |

No approval record currently authorizes production integration, destructive DB operations or Capstone implementation during FoR.
