---
title: "Security Baseline and Threat Model"
status: "APPROVED_DIRECTION"
phase: "FoR M1/M2"
reviewed: "2026-11-29"
sources:
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.2.4-3.2.5 and 3.5"
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md"
  - "FRRS AGENTS read-only reference"
related:
  - "02_DATA_CLASSIFICATION_PRIVACY_AND_RETENTION.md"
  - "03_SECRETS_AND_CREDENTIAL_HANDLING.md"
  - "04_FILE_AND_DOCUMENT_SECURITY.md"
  - "05_AUDIT_LOG_PROTECTION_AND_ACCESS.md"
  - "../04_SYSTEM_ARCHITECTURE/03_DATA_FLOWS_AND_TRUST_BOUNDARIES.md"
---

# Security Baseline and Threat Model

## Security objectives

Protect institutional identity and authorization context, faculty working content, revision history, private generated outputs, submission evidence, app permissions and the public/private boundary. Preserve FRRS authority and avoid weakening the local/production system separation.

## Control IDs

| ID | Threat/control | Required mitigation | Acceptance evidence |
|---|---|---|---|
| SEC-001 | Forged or replayed FRRS login handoff | Allow-listed callback, state, short expiry, one-time code, server-side redemption and issuer/audience validation | TEST-002/005/044 |
| SEC-002 | Session fixation and host-scoped session/CSRF cookie collision | Session regeneration, unique session cookie, app-specific CSRF token transport, separate store/key and hostname consistency | TEST-041, TEST-044, TEST-060, TEST-068 |
| SEC-003 | Privilege escalation through role/override | Deny-by-default, server-side policy and delegation ceiling; approved precedence | TEST-029/030/036/045 |
| SEC-004 | Cross-faculty document access | Resource ownership/academic assignment checks on every view/update/download | TEST-047 |
| SEC-005 | Public disclosure of drafts/unapproved files | Recorded review approval filter plus private/withdrawn exclusion at the data-access layer; private file storage | TEST-004/026–028/038/047 |
| SEC-006 | Malicious upload/document | Extension+MIME+signature+size validation, safe private storage, approved scanner if available, safe preview | TEST-052 and file security matrix |
| SEC-007 | XSS/injection via rich text | Server-side sanitization, safe output encoding and editor trust boundary | Umo PoC tests |
| SEC-008 | postMessage origin/source spoofing | Exact origin/source/schema/version checks, bounded payload, allow-listed event types | Umo POC acceptance |
| SEC-009 | Secret leakage | `.env`/keys/tokens excluded from logs, repo and handoff ZIP; secret rotation process | TEST-057 |
| SEC-010 | Audit tampering or overexposure | Restricted read, append-only design, audit permission and audit-of-audit changes | TEST-046 |
| SEC-011 | FRRS data damage | Separate DB, approval for FRRS changes, backup and rollback, no destructive commands | TEST-040/054 |
| SEC-012 | Duplicate handoff retry | Verified idempotency/correlation and reconciliation before retry | TEST-023/034 |
| SEC-013 | Data loss on save/generation failure | Acknowledged-save semantics, revision checkpoint, recovery and separate output status | TEST-012–021/034/048 |
| SEC-014 | AI data leakage (Capstone) | Separate provider approval, data minimization, server-side secret handling, no confidential content without authorization | Capstone security gate only |

## Core controls

- Authentication and SyllabiHub authorization are distinct. FRRS verifies identity; SyllabiHub verifies its app permissions and resource scope.
- Fail closed if source approval/public eligibility/context cannot be verified.
- Keep apps, databases, sessions, storage and secrets separate.
- Use CSRF protections and safe HTTP security headers appropriate to actual deployment.
- Validate every server request; never trust client-side UI, role names or editor messages.
- Keep private working artifacts out of public web root and public storage.
- Redact logs and provide restricted audit access.
- Use synthetic data for testing and screen captures.
- Local-only testing by default; no live FRRS/FLSS/IDP/S3/SMTP access without approval.
- Formal penetration testing is **disregarded** (`DEC-121`) because it requires budget and an external engagement. Free dependency audits (`composer audit`, `npm audit`) remain a normal build step. No security certification or penetration-test claim is made.

## Threat model scope

Assets: identity context, faculty documents, approved files, audit events, DB, sessions, API/handoff credentials and institutional trust. Threat actors: anonymous visitor, malicious/compromised authenticated user, over-privileged administrator, compromised browser/editor, malicious uploaded document, misconfigured integration, developer tooling accident. Trust boundary diagrams are in `04_SYSTEM_ARCHITECTURE/03_DATA_FLOWS_AND_TRUST_BOUNDARIES.md`.

## Out of scope / unresolved controls

No penetration test, threat assessment or security scan was executed during handoff preparation. Retention (`DEC-085`), upload cap and malware scanning (`DEC-087`) and the PDF engine (`DEC-086`) are now resolved. Production TLS/reverse proxy, exact token format, provider selection and formal accessibility/security standards remain to be selected or approved. See `OPEN-003`–`OPEN-022`.


## App-to-app authentication, role binding and revocation controls

The local FRRS-to-SyllabiHub handoff must use OAuth-style `state` validation and PKCE, an exact callback allow-list, short-lived single-use code, server-side redemption and issuer/client/audience/subject validation. The selected FRRS role must be explicitly verified against current FRRS assignment; never trust a browser-supplied role or first-role fallback. SyllabiHub maps the verified role to the approved corresponding app profile.

FRRS logout must produce authenticated back-channel revocation of linked SyllabiHub context. SyllabiHub must persist revocation and verify FRRS context validity for protected requests, failing closed if FRRS validity is unavailable. Do not rely only on browser callbacks. SyllabiHub provides `Go back to FRRS`, not a normal Logout button.

Both applications use separate session/CSRF cookie handling even when running on different ports under `localhost`; ports do not isolate browser cookies. Do not disable CSRF to work around XSRF collisions. See the auth/session architecture and tests.
