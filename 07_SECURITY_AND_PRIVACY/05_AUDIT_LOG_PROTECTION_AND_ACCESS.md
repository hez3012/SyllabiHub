---
title: "Audit Log Protection and Access"
status: "APPROVED_DIRECTION"
phase: "FoR M1/M2"
reviewed: "2026-11-29"
sources:
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.2.4-3.2.5 and 3.5"
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md"
  - "FRRS 2026-11-09 transcript Part 2"
related:
  - "../03_REQUIREMENTS_AND_WORKFLOWS/09_AUDIT_EVENT_CATALOG.md"
  - "../04_SYSTEM_ARCHITECTURE/08_AUDIT_TRAIL_ARCHITECTURE.md"
  - "01_SECURITY_BASELINE_AND_THREAT_MODEL.md"
---

# Audit Log Protection and Access

## Protection requirements

- Audit events are append-oriented and protected from ordinary user editing/deletion.
- Record who initiated the event, action, affected resource, event timestamp, result, reason code and correlation reference.
- Permission changes, audit access/export and audit configuration changes are themselves auditable.
- Restrict search, read, export and system maintenance permissions separately where justified.
- Avoid full request/response logging or document body snapshots.
- Retain an immutable/tamper-evident source record if the selected storage technology supports it; do not claim immutability without technical proof.

## Visibility model

A faculty member may receive only their own relevant event summaries if approved. Application administrator access is not automatically unrestricted access to faculty document content. SyllabiHub Director/oversight access is read-only only if that SyllabiHub role policy is approved, and only within explicitly granted scope. This does not describe FRRS: the inspected local FRRS source permits both Admin and Director to update submission statuses. Anonymous public viewers receive no audit access. The role mapping is specified in `04_SYSTEM_ARCHITECTURE/10_FRRS_ROLE_TO_SYLLABIHUB_ROLE_MAPPING.md`; detailed audit visibility grants remain part of the proposed per-action checklist review under `OPEN-030`; global checklist governance and bounded override delegation are governed by `OPEN-031`.

## Sensitive data exclusion

Never record raw password, authorization code, API key, cookie, session identifier, secret or full SSO claim. Do not put a complete syllabus body, full PDF/DOCX binary, unrestricted reviewer note, or personal information into event metadata. Use object references and safe status codes.

## Retention

Retention is indefinite (`DEC-085`): no scheduled purge, archive-first deletion, and permanent removal only from the archive with explicit confirmation and audit. Audit export format remains a proposal.
