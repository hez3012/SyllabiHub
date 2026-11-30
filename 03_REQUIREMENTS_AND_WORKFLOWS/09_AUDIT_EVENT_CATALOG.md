---
title: "Audit Event Catalog"
status: "APPROVED_DIRECTION"
phase: "FoR M1/M2"
reviewed: "2026-11-30"
sources:
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.2.4-3.2.5, 3.3 and 3.5"
  - "SyllabiHub New Conversation Pack, 01_PROJECT_CONTEXT_AND_APPROVED_DECISION_BASELINE.md"
  - "FRRS 2026-11-09 transcript Part 2"
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md"
related:
  - "../04_SYSTEM_ARCHITECTURE/08_AUDIT_TRAIL_ARCHITECTURE.md"
  - "../07_SECURITY_AND_PRIVACY/05_AUDIT_LOG_PROTECTION_AND_ACCESS.md"
  - "07_RBAC_AND_PERMISSION_MATRIX.md"
---

# Audit Event Catalog

## Purpose and separation

SyllabiHub maintains its own application audit trail. This is not the same as the FRRS institutional audit log and does not replace FRRS's official audit/receipt trail. Audit entries support accountability and troubleshooting without storing secrets or full syllabus content.

## Minimum event fields

`event_id`, `event_type`, `occurred_at_utc`, `actor_ref` (or safe service identity), `actor_context_ref` where available, `action`, `resource_type`, `resource_ref`, `result` (success/denied/failed), `reason_code` (safe bounded value), `correlation_ref`, `source_system` and metadata limited to changed identifiers/permission names. Exact schema is a proposed technical shape, not a final migration.

## Event catalogue

| Event ID | Event | Required metadata | Do not record |
|---|---|---|---|
| AUD-001 | Local FRRS handoff accepted/rejected | Attempt/correlation ref, validation outcome, safe reason | Authorization code, token, password, full claims |
| AUD-002 | Session established/expired/logout | Actor ref, time, outcome, session correlation hash if approved | Session ID, cookie, secrets |
| AUD-003 | Permission default changed | Mapped Super Admin actor context, target mapped profile, permission keys changed, before/after values, outcome and correlation | Password/token; no unnecessary before/after PII |
| AUD-004 | Individual override changed/revoked | Super Admin or delegated Admin context, target external identity reference + selected FRRS role key, target permission keys, delegation reference, before/after state and outcome | Raw profile data/credential; email as sole identity key |
| AUD-005 | Maintenance setting changed | Actor, setting key, safe old/new enum or redacted value, result | Secret values |
| AUD-006 | Template source retrieved/mapping changed | Source template ref/version, mapping ref/version, result | Full template body unless strictly necessary |
| AUD-007 | Template readiness state changed | Mapping ref, prior/new lifecycle state, actor/service, outcome | FRRS official state mutation (not owned) |
| AUD-008 | Working document created/archived | Workspace/doc ref, course/term refs, result | Full syllabus contents |
| AUD-009 | Draft save/recovery event | Document/revision ref, save type, outcome, safe conflict ID | Full saved body |
| AUD-010 | Working revision created/restored | Source and new revision refs, action, result | Full document diff in audit metadata |
| AUD-011 | Readiness/completeness check | Revision ref, rule-set version, pass/fail and rule IDs | Full private text |
| AUD-012 | PDF generation result | Revision ref, generator version, artifact ref, status | Document contents |
| AUD-013 | DOCX generation result | Revision ref, PHPWord/version reference, artifact ref, status | Document contents |
| AUD-014 | Submission handoff requested/confirmed | Revision/artifact refs, user confirmation event, attempt/correlation ref, status | Token or external secret; avoid unnecessary submitted content |
| AUD-015 | FRRS receipt/status received | FRRS receipt ref, authoritative status, sync time, correlation ref | Unredacted private submission body |
| AUD-016 | Approval/decline sync | FRRS official record/version ref, status, sync result | Internal reviewer notes unless explicitly authorized |
| AUD-017 | Public approved version published/unpublished | Approved version ref, eligibility decision/reference, outcome | Any draft/private fields |
| AUD-018 | Restricted resource access denied | Actor/anonymous context, resource ref, safe reason | Raw request secrets or document content |
| AUD-019 | Administrative audit view/export | Viewer actor, filter scope, export outcome | Audit data copied into general logs |
| AUD-020 | Syllabus review decision recorded | Submission/revision ref, decision (`approved`/`rejected`), Director context ref, bounded comment ref, correlation ref, outcome | Full syllabus body, comments containing sensitive third-party data |
| AUD-021 | Syllabus version published | Version ref, decision ref, publication time, acting context, correlation ref | Private draft fields |
| AUD-022 | Syllabus version withdrawn | Version ref, decision ref, withdrawing Super Admin context, reason code, correlation ref | Deleted history or private body content |
| AUD-023 | Publication suppressed (keep private) | Version ref, decision ref, acting context, correlation ref | Confidential classification details beyond the reason code |

## Access and tamper protection

- Ordinary users cannot edit or delete audit events.
- Only a narrowly authorized role may view app audit records.
- Changes to permissions and audit configuration themselves produce audit records.
- Log storage access is limited; exported audit material is handled as sensitive data.
- Retention, archival and deletion remain unresolved until an approved institutional policy is supplied (`OPEN-013`).
- Avoid cascading deletion of audit records when an associated account or business resource is archived.


## FRRS authentication and mapped-role events

| Event key | Trigger | Required metadata | Never record |
|---|---|---|---|
| `FRRS_HANDOFF_ACCEPTED` | A one-time FRRS handoff is successfully redeemed | Correlation ID, issuer, stable external subject reference (safe internal ID), selected role key, mapped SyllabiHub role, timestamp, outcome | Auth code, PKCE verifier, browser cookie, access token, password, full claims |
| `FRRS_HANDOFF_REJECTED` | Invalid/expired/replayed/mismatched handoff | Correlation ID, rejection category, client reference, timestamp | Raw code, state, verifier, token, secrets |
| `FRRS_CONTEXT_REVOKED` | Authenticated FRRS back-channel revocation accepted | Opaque context reference, issuer, event ID, received time, outcome | Raw FRRS session cookie/secret, token |
| `FRRS_CONTEXT_CHECK_FAILED` | Protected request cannot verify current FRRS context | Correlation ID, safe failure category, selected mapped profile, timestamp | Credentials, raw endpoint payload or secrets |
| `FRRS_ROLE_CONTEXT_CHANGED` | New handoff establishes a different active FRRS role | Stable subject reference, previous/new role keys, mapped profile keys, correlation IDs, timestamp | User email or unrelated profile claims unless strictly required |

These event names are proposed catalogue keys, not existing code identifiers. Confirm naming against the implementation style. Audit entries must not include full document contents or raw authentication material.


## Additional RBAC governance events

| Event key | Trigger | Required metadata | Never record |
|---|---|---|---|
| `RBAC_DELEGATION_CREATED` | Super Admin creates bounded Admin override delegation | Grantor context, delegated Admin context, target profile allow-list, permission-key allow-list, delegation reference, created time, result | Credentials, tokens or unrelated personal profile data |
| `RBAC_DELEGATION_REVOKED` | Delegation is disabled/revoked | Grantor/revoker context, delegated actor reference, delegation reference, time and outcome | Secrets or raw session identifiers |
| `RBAC_PROTECTED_CHANGE_DENIED` | Attempt to remove protected Super Admin governance capability or self-escalate | Actor context, target profile/key, safe denial reason, time and correlation | Request secrets, credentials or full document content |
