---
title: "Audit Trail Architecture"
status: "APPROVED_DIRECTION"
phase: "FoR M1/M2"
reviewed: "2026-11-29"
sources:
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.2.4-3.2.5, 3.3, 3.5"
  - "FRRS 2026-11-09 transcript Part 2"
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md"
related:
  - "../03_REQUIREMENTS_AND_WORKFLOWS/09_AUDIT_EVENT_CATALOG.md"
  - "../07_SECURITY_AND_PRIVACY/05_AUDIT_LOG_PROTECTION_AND_ACCESS.md"
  - "07_AUTHORIZATION_AND_RBAC_ARCHITECTURE.md"
---

# Audit Trail Architecture

## Purpose

Provide an application-owned record of significant SyllabiHub events for accountability, security review and workflow diagnosis. It is separate from FRRS's authoritative institutional audit trail. An audit event is not a substitute for a business-state record (for example, handoff attempts also need a handoff record).

## Event lifecycle

1. A domain action reaches a validated state transition.
2. SyllabiHub produces a structured event with actor/service identity, action, target resource, event time, result, safe reason code and correlation reference.
3. Event is persisted to an append-oriented protected store with limited write authority.
4. Authorized viewers can query event metadata within their allowed scope.
5. Administrative permission/audit-setting changes themselves are audited.
6. Retention/archive/deletion follow an approved policy; no duration is assumed yet.

## Integrity and access

- Ordinary users cannot edit or delete audit events.
- Application event writers should not permit arbitrary client-supplied payload fields.
- Limit access to a specific audit permission; public and ordinary faculty do not see all events.
- Protect exports and audit query endpoints as sensitive data.
- Keep immutable source references and correlation IDs without copying raw tokens or documents.
- Ensure clock source/timezone is consistent; store timestamps in UTC and render locale-specific time in UI.
- Avoid duplicate full event payload in app logs; use correlation references.

## Data that must never be logged

Passwords, raw session cookies/IDs, authorization codes, bearer tokens, private keys, `.env` values, full syllabus body text, full DOCX/PDF bytes, unnecessary personal data, private reviewer comments unless expressly approved, and raw claims dumps.

## Operational design questions

- Storage schema/index strategy and event volume.
- Retention, archival, privacy and export authorization.
- Whether audit access is user-specific, admin-wide or oversight read-only.
- Tamper-evidence/append-only guarantees at selected storage level.

These remain proposals/open questions and are tracked in `OPEN-013`, `OPEN-021` and `OPEN-022`.
