---
title: "API and Integration Contracts"
status: "APPROVED_DIRECTION_WITH_IMPLEMENTATION_EVIDENCE"
phase: "FoR M1/M2"
reviewed: "2026-12-01"
sources:
  - "SyllabiHub - Chapter 1 [Draft v5].pdf, pp. 1-6 and 17"
  - "SyllabiHub New Conversation Pack, 02_FRRS_LOCAL_INSPECTION_AND_SECURITY_NOTES.md"
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md"
related:
  - "../04_SYSTEM_ARCHITECTURE/04_FRRS_INTEGRATION_BOUNDARY.md"
  - "../04_SYSTEM_ARCHITECTURE/05_AUTHENTICATION_HANDOFF_DESIGN.md"
  - "../04_SYSTEM_ARCHITECTURE/03_DATA_FLOWS_AND_TRUST_BOUNDARIES.md"
  - "../02_GOVERNANCE_AND_DECISIONS/04_OPEN_QUESTIONS_RISKS_AND_UNVERIFIED_ITEMS.md"
---

# API and Integration Contracts

## Current contract status

The local FRRS source snapshot `FRRS(2).zip` at commit `8fe46d7` was inspected. It contains existing local authentication and role-selection routes, but no SyllabiHub launch or one-time handoff issue/redemption route. No SyllabiHub handoff, template retrieval, submission intake, receipt, approval synchronization or public-eligibility endpoint is confirmed. The archive contains a raw `.env` and is not redistributed. The following is a **contract inventory to verify**, not an API specification. Do not invent URI, route name, method, payload field, status code or token format.

> **Status update (2026-12-01).** The handoff contract was subsequently approved as revision 8 and implemented locally (Sequence 03); the owner has directed its **redevelopment** (`DEC-093`). The submission-receipt endpoint is now **approved for local implementation** (`DEC-090`). The public-eligibility contract (API-005) is replaced by the Director review decision (`DEC-082`, `DEC-083`). The inventory below is retained as the verification checklist for the rebuild.

## Contract inventory

| Contract ID | Direction | Purpose | Required evidence to finalize | Status |
|---|---|---|---|---|
| API-001 | Browser → FRRS → SyllabiHub | Local login / one-time handoff | FRRS routes/controllers/middleware, registered client/callback, code issuance/redemption | `UNRESOLVED` |
| API-002 | SyllabiHub → FRRS | Retrieve applicable master template and academic context | Actual authenticated route/model, filters, source version/status, file retrieval permission | `UNRESOLVED` |
| API-003 | SyllabiHub → FRRS | Submit prepared DOCX package | Existing FRRS intake route, required metadata, file constraints, receipt identifier | `UNRESOLVED` |
| API-004 | FRRS → SyllabiHub or SyllabiHub → FRRS | Receipt/review/approval/decline status | Authoritative status source, push/pull mechanism, auth and reconciliation | `UNRESOLVED` |
| API-005 | FRRS → SyllabiHub | Publication sync and optional institutional approval reference | Recorded Director review decision; optional FRRS approval reference; no public-eligibility flag exists in FRRS (verified) | `REPLACED` by `DEC-082`/`DEC-083` |
| API-006 | SyllabiHub → FRRS | Read-only retrieval of the HAP course syllabus template file and metadata | Course/term reference, file stream or signed reference, content hash, source status `template` | `APPROVED` (`DEC-107`) |

## Minimum contract fields to agree (not literal names)

- Client identity, issuer, audience and callback allow-list.
- One-time code ID, expiry, redemption semantics and replay protection.
- Stable FRRS subject reference and selected institutional role/context.
- Template reference, version/status, program/course/term link and authorized content/file retrieval.
- Submission package: DOCX artifact, source revision reference, course/term/template identifiers and safe correlation/idempotency key.
- FRRS receipt identifier and authoritative status transitions.
- Recorded review approval/version reference and optional FRRS institutional approval reference.
- Error categories and retry/reconciliation behavior.

## Implementation rules

- Use the actual authorized local FRRS codebase; no Mock Integration Adapter.
- Prefer the narrowest integration contract that FRRS currently supports and that the owner approves.
- Keep HTTP contract details behind a dedicated integration boundary where real orchestration warrants it.
- Validate origin and response authenticity; do not trust browser-returned metadata alone.
- Never write directly to FRRS DB as a shortcut.
- Timeouts/retries must not duplicate institutional submission. Agree idempotency before enabling retry.
- Store only minimal external references and safe correlation metadata.

## Required evidence report before implementation

For every API-### contract record base URL environment, route/method, middleware, controller/service method, request/response field definitions, auth mechanism, error codes, relevant DB model owner, tests, observed local result and source revision/branch. Production equivalence must not be claimed from local staging behavior alone.


## Local FRRS authentication integration contract (approved security properties; endpoint schema pending)

The local integration requires two app-to-app directions within the same browser tab:

1. SyllabiHub homepage → FRRS local login/role selection → SyllabiHub callback.
2. Authenticated FRRS sidebar `Enter to SyllabiHub` → SyllabiHub workspace directly, using the same handoff contract without rendering the public homepage.

The contract must specify:

- Registered client identity and exact allow-listed callback URL.
- OAuth-style unpredictable `state` bound to the initiating SyllabiHub browser session and exact launch transaction.
- PKCE S256 challenge/verifier binding; the verifier stays server-side in SyllabiHub and is used only during redemption.
- Short-lived, unpredictable, single-use authorization code; hash-at-rest; atomic one-time redemption; wrong-client, expired and replayed codes rejected.
- Server-to-server code exchange authenticated with a secret/certificate or other approved client-auth mechanism held only in server configuration.
- Verified issuer, client/audience, stable external subject, explicitly selected FRRS role key, role-assignment proof, required academic context and expiry metadata.
- Direct deterministic mapping from FRRS role key to SyllabiHub role profile.
- FRRS session introspection/validity check and FRRS-initiated authenticated back-channel revocation.
- Idempotent revocation, retry/reconciliation, durable revocation marker and fail-closed behavior when FRRS is unavailable.

Route names, parameter names, JSON field names, signatures, status codes and storage schema remain unassigned until OpenCode rechecks the current FRRS checkout and proposes a precise contract for approval. Do not invent a route because the UI needs one.

## Role mapping and profile configuration

The verified selected FRRS role key maps to the corresponding SyllabiHub role. SyllabiHub permission checklists are application-owned and configurable. Individual overrides are scoped to the stable external identity plus selected FRRS role key. No arbitrary SyllabiHub role assignment/selection is part of the authentication protocol. See `04_SYSTEM_ARCHITECTURE/10_FRRS_ROLE_TO_SYLLABIHUB_ROLE_MAPPING.md`.

## FRRS logout/revocation integration

FRRS logout must notify SyllabiHub through an authenticated server-to-server channel for the associated opaque authentication-context reference. SyllabiHub persists revocation and denies subsequent protected requests. SyllabiHub also checks authoritative FRRS context validity server-side. Duplicate revocation requests must be idempotent; missed requests must be recoverable through retries/reconciliation. This is a new local integration feature, not an existing route observed in the archive.
