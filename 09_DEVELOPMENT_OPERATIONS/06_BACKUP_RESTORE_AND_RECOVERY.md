---
title: "Backup, Restore and Recovery"
status: "APPROVED_DIRECTION"
phase: "FoR M1/M2"
reviewed: "2026-11-29"
sources:
  - "FRRS AGENTS read-only reference"
  - "SyllabiHub New Conversation Pack, 02_FRRS_LOCAL_INSPECTION_AND_SECURITY_NOTES.md"
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md"
related:
  - "../../05_TECHNICAL_DESIGN/05_DATABASE_AND_MIGRATION_STRATEGY.md"
  - "../../05_TECHNICAL_DESIGN/06_FILE_STORAGE_AND_UPLOAD_HANDLING.md"
  - "../../07_SECURITY_AND_PRIVACY/02_DATA_CLASSIFICATION_PRIVACY_AND_RETENTION.md"
---

# Backup, Restore and Recovery

## Separation

FRRS and SyllabiHub require separate database and file backups. Do not restore a SyllabiHub backup into FRRS or vice versa. Historical FRRS notes state `frrs_staging_copy` is the local working copy and `frrs_local` is preserved; confirm actual target before any backup/restore action.

## Before backup/restore

- State exact app, DB name, filesystem path/provider and environment.
- Confirm operation is authorized and whether it overwrites existing data.
- Verify backup completeness, timestamp, checksum, encryption and access controls.
- Stop or quiesce writes where consistency requires it.
- Document rollback and recovery owner.

## Backup scope

For SyllabiHub: database (metadata, revisions, handoff references, permissions, audit records) plus private file storage and necessary configuration template without secret values. Back up generated artifacts and revision metadata consistently. Secret management is handled separately; never embed raw `.env` credentials in a backup distributed in chat.

## Restore test

Restore into an isolated test database/storage, verify record counts/foreign keys and file checksums, verify source revision/artifact associations, verify public/private permissions, and run smoke tests. Record restore duration and any missing elements. No restore test has been performed for this handoff.

## Recovery rules

- Do not delete prior versions to reduce storage before a policy is approved.
- Do not overwrite FRRS staging data without explicit approval.
- Never run production recovery without institutional authorization and an approved recovery plan.
- Backup cadence, RPO/RTO, retention and offsite strategy remain unresolved.
