---
title: "Logging and Diagnostics"
status: "APPROVED_DIRECTION"
phase: "FoR M1/M2"
reviewed: "2026-11-29"
sources:
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md"
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.2.4-3.2.5"
  - "FRRS AGENTS read-only reference"
related:
  - "../../03_REQUIREMENTS_AND_WORKFLOWS/09_AUDIT_EVENT_CATALOG.md"
  - "../../04_SYSTEM_ARCHITECTURE/08_AUDIT_TRAIL_ARCHITECTURE.md"
  - "../../07_SECURITY_AND_PRIVACY/03_SECRETS_AND_CREDENTIAL_HANDLING.md"
---

# Logging and Diagnostics

## Distinguish application logs from audit trail

Application logs diagnose exceptions, timing and infrastructure issues. The SyllabiHub audit trail records significant business/security actions. They are related through safe correlation IDs but are not interchangeable. FRRS maintains its own logging/audit system.

## Logging requirements

- Use structured levels and include timestamp, environment, component, severity and correlation reference.
- Record exception class/safe code and stack traces only in protected local logs; user responses remain safe.
- Avoid duplicate full payload logging.
- Redact Authorization/Cookie headers, codes, tokens, APP_KEY, database credentials and personal data.
- Never log full syllabus body, DOCX/PDF bytes or raw editor HTML.
- Make integrations observable through request correlation, latency and safe result category; do not log payload secrets.
- Keep local logs out of Git and handoff packages.

## Useful diagnostic categories

Authentication callback validation; FRRS contract/timeout; permission denial; template retrieval/mapping; autosave failure; revision conflict; PDF/DOCX generation; storage access; handoff attempt/receipt reconciliation; public sync; backup/restore. Use safe event/correlation references to relate logs to audit events.

## Local safety

Use log/fake mail; no production SMTP. Do not enable verbose output that leaks secrets. Protect log files with local access controls, rotate them and avoid packaging logs. Retention policy remains open.
