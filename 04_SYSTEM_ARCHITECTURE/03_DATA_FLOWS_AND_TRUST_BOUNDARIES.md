---
title: "Data Flows and Trust Boundaries"
status: "APPROVED_DIRECTION"
phase: "FoR M1/M2"
reviewed: "2026-11-29"
sources:
  - "SyllabiHub - Chapter 1 [Draft v5].pdf, pp. 1-6, 20-24"
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.2.4-3.2.5 and 3.5"
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md"
related:
  - "01_SYSTEM_CONTEXT_AND_ARCHITECTURE.md"
  - "04_FRRS_INTEGRATION_BOUNDARY.md"
  - "05_AUTHENTICATION_HANDOFF_DESIGN.md"
  - "../07_SECURITY_AND_PRIVACY/01_SECURITY_BASELINE_AND_THREAT_MODEL.md"
---

# Data Flows and Trust Boundaries

## Trust zones

1. **Browser / anonymous internet zone:** faculty browser and public visitors; treat requests, URL parameters, browser storage, uploaded files and editor messages as untrusted.
2. **FRRS application zone:** authoritative institutional authentication/role context, academic data, official master templates and formal workflow. Its current internal implementation is not available in this handoff source set.
3. **SyllabiHub application zone:** own authentication callback verifier, sessions, permissions, workspaces, revisions, file metadata, internal audit and public catalogue.
4. **Private file storage zone:** faculty drafts and generated working files; public access only through explicit controlled retrieval of published versions.
5. **Local developer zone:** local repos and staging copy. No live institutional calls by default.

## Principal data flows

| Flow | Data | Trust requirement | Failure behavior |
|---|---|---|---|
| FRRS → SyllabiHub auth | One-time code / identity and role claims after server-side exchange | Validate callback/state, issuer, client/audience, expiry, one-time use and account binding | Deny, log safe reason, no session |
| FRRS → SyllabiHub template | Template file/content or approved retrieval reference, source ID/version, academic metadata | Authenticated service/user, content integrity, safe file handling | Keep previous valid mapped version; mark retrieval/mapping error |
| Faculty → SyllabiHub editor | User-entered syllabus content, save commands, revision actions | Authenticated/authorized user, CSRF, validation, editor postMessage origin controls | Preserve last acknowledged revision; show unsaved/recovery state |
| SyllabiHub → private storage | Working revision artifacts and generated files | Private ACL, path-safe generated identifiers, authorization on download | Fail without exposing private path; retain document state |
| SyllabiHub → FRRS handoff | Prepared DOCX, source/course/revision metadata, idempotency/correlation reference | Explicit faculty consent, stored DOCX, verified endpoint and contract | Record attempt separately; preserve revision; retry only safely |
| FRRS → SyllabiHub outcome | Receipt/approval/decline state and official version refs | Verify authoritative origin and correlate to attempt | Pending reconciliation; do not publish |
| SyllabiHub → public | Published version metadata and document stream (recorded review approval, not private, not withdrawn) | Anonymous route with strict record-level allow condition | Deny by default; no draft fallback |

## Proposed data minimization

Only transfer fields needed for the next step: stable institutional subject/account reference; resolved role/context claims; source-template identifiers/version; course/term references; submission package metadata; receipt/outcome/version references. Never place credentials, long-lived bearer tokens or authorization codes in URLs. Avoid sending personal identifiers or full contents to unrelated services.

## Threat boundary between editor and host page

Umo is intended to run in an isolated iframe. Treat `postMessage` messages as untrusted even though they originate from the embedded editor. Enforce exact `event.origin`, expected `event.source`, message schema/version, size bounds and allowed event type. Do not accept arbitrary editor HTML as safe. Sanitize and validate server-side. Keep iframe CSP, sandbox and allowed origins as POC decisions subject to actual Umo requirements.

## Public boundary invariants

Public query endpoints must filter on a recorded review approval that permits publication, and must exclude private, rejected, pending and withdrawn versions before returning metadata or files. An FRRS institutional approval reference is optional and, when present, is displayed as a separate institutional fact. Never implement public link access based only on a predictable ID or presence of a stored document. Draft and unapproved versions stay private even when the course record is visible.

## Unresolved integration facts

No current route, payload, claims, encryption/signature, push/pull strategy or file size is verified from FRRS source in this package. See `OPEN-003`, `OPEN-004`, `OPEN-012`, `OPEN-015`, `OPEN-018`, `OPEN-025`.
