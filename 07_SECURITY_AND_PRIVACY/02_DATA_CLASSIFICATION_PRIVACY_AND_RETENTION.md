---
title: "Data Classification, Privacy and Retention"
status: "APPROVED_DIRECTION"
phase: "FoR M1/M2 + Capstone"
reviewed: "2026-11-29"
sources:
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.2.4-3.2.5 and 3.5"
  - "SyllabiHub - Chapter 1 [Draft v5].pdf, pp. 20-24"
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md"
related:
  - "01_SECURITY_BASELINE_AND_THREAT_MODEL.md"
  - "03_SECRETS_AND_CREDENTIAL_HANDLING.md"
  - "04_FILE_AND_DOCUMENT_SECURITY.md"
  - "../05_TECHNICAL_DESIGN/05_DATABASE_AND_MIGRATION_STRATEGY.md"
---

# Data Classification, Privacy and Retention

## Working classification proposal

| Class | Examples | Expected handling |
|---|---|---|
| Published syllabus | Version holding a recorded Director review approval, not private and not withdrawn | May be served anonymously through a controlled catalogue; FRRS institutional approval is a separate, optional reference |
| Internal operational | App config keys (non-secret), template mapping metadata, course/term workspace metadata | Authenticated/authorized access; avoid public exposure |
| Confidential academic | Faculty drafts, revisions, DOCX/PDF working outputs, AI analysis in future, private reviewer feedback | Private storage, least privilege, no public route, minimize logs |
| Restricted security | Passwords, APP_KEY, client secret, auth code, token, session cookie, API keys, raw claims | Never display/log/commit/share in package; server secret store only |
| Research participant data | Questionnaire responses, limited role/program background, consent records | Confidential handling, data minimization, pseudonymization and approved research controls |

This classification is a proposal for handling and must be reviewed against institutional data policy. Do not infer that public approval by itself authorizes disclosure of every metadata field.

## Research privacy constraints

Chapter 3 §3.5 calls for informed consent, voluntary participation, confidentiality and appropriate ethics approval. Questionnaire data must be handled for research purposes only. Public visitors and students are not survey respondents under Chapter 3. Use synthetic/authorized documents in system demos/tests; do not expose personal/confidential records to external AI without authorization.

## Data minimization

Collect only fields required for the active task. Keep stable external subject references and the currently verified selected FRRS role/authentication-context reference instead of replicating full FRRS profiles or the institutional role-assignment table. Scope SyllabiHub permission overrides by stable external identity plus selected FRRS role key. Avoid storing full institutional claims, document contents in logs, unnecessary personal identifiers, or analytics traces not approved for the study. For audit, store event metadata rather than full syllabus body or document diff.

## Retention and deletion

Retention is **indefinite** on local private storage (`DEC-085`). Deleting removes an item from active views only; permanent removal is possible only from the archive, requires explicit confirmation and audit, and is irreversible. No automated purge is scheduled. Withdrawn/deleted course behaviour and public-history retention remain subject to institutional confirmation (`OPEN-024`), but historical preservation is the default.

## Public release rule

Public release requires a recorded Director review approval that permits publication, and the version must not be private or withdrawn (`DEC-082`, `DEC-083`). A public file link must not reveal draft/private object locations or expose unpublished historical versions. FRRS institutional approval, when present, is displayed as a separate reference and is never inferred.
