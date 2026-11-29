---
title: "Local Development Setup"
status: "APPROVED_DIRECTION"
phase: "FoR M1/M2"
reviewed: "2026-11-29"
sources:
  - "SyllabiHub New Conversation Pack, 02_FRRS_LOCAL_INSPECTION_AND_SECURITY_NOTES.md and 03_NEW_CONVERSATION_FILE_CHECKLIST.md"
  - "FRRS AGENTS read-only reference"
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md"
related:
  - "../../05_TECHNICAL_DESIGN/01_TECH_STACK_AND_VERSION_POLICY.md"
  - "../../05_TECHNICAL_DESIGN/09_CONFIGURATION_AND_LOCAL_ENVIRONMENT.md"
  - "02_GIT_BRANCHING_AND_CHANGE_WORKFLOW.md"
  - "06_BACKUP_RESTORE_AND_RECOVERY.md"
---

# Local Development Setup

## Scope

This document describes the safe local setup target. It is not an executed installation guide because no current SyllabiHub repository or runtime inventory was attached. Verify every value before using it.

## Known FRRS setup history

Prior project context records:

- Private fork `hez3012/FRRS`.
- Local checkout `C:\Laravel-Projects\FRRS`.
- Working branch `syllabihub-integration`; only `origin` remote configured intentionally.
- Local DB `frrs_staging_copy`; preserve `frrs_local` baseline.
- Local app roles (Superadmin, Admin, Faculty, Director) reported operational.
- Local mail configured to `MAIL_MAILER=log`.

These are user-reported/historical facts to re-check in the actual environment. Do not assume they are still current. The root FRRS AGENTS reference contains FRRS-specific safety policies and is retained read-only.

## SyllabiHub target

- Proposed separate directory: `C:\Laravel-Projects\SyllabiHub`.
- Dedicated MySQL database and credentials; exact database name TBD.
- Separate `.env`, APP_KEY, session storage/configuration, unique cookie name and private file storage.
- User-confirmed local run mode is `php artisan serve` for each Laravel project, using separate terminals/processes.
- Provisional local URLs: FRRS `http://localhost:8000`; SyllabiHub `http://localhost:8001`.
- Use the same hostname `localhost` consistently; do not mix `localhost` and `127.0.0.1` in callbacks or cookies.
- Explicitly set unique session cookie names (proposed `FRRS_SESSION` and `SYLLABIHUB_SESSION`) because cookies are not isolated by port. Verify app URLs include their ports.
- User does not want XAMPP. For the current local FRRS-to-SyllabiHub flow, the user explicitly uses `php artisan serve` for both applications; do not substitute Apache/vhosts without a new decision.

## Setup runbook (execute only after approval to begin implementation)

1. Inspect current SyllabiHub project path/repo/branch/working tree. Do not initialize or overwrite an existing folder blindly.
2. Record OS, PHP version/extensions, Composer, Node.js, npm and MySQL versions.
3. Read current `composer.json`, lockfile, `package.json`, npm lockfile, Laravel config and routes.
4. In the FRRS project run `php artisan serve` (default local port 8000 unless the user specifies otherwise). In SyllabiHub run `php artisan serve --port=8001`. Keep them in separate terminals/processes and verify URLs independently. Do not add `--host` options or switch to Apache/vhosts without confirming the user's actual setup.
5. Create a dedicated SyllabiHub MySQL DB/user; confirm connection target explicitly before migrations.
6. Create `.env.example` with placeholders; keep real `.env` local and ignored; generate unique APP_KEY.
7. Configure a unique session cookie name and separate session store; confirm no FRRS cookie collision on `localhost`.
8. Configure local mail to log/fake; no SMTP/external notifications.
9. Configure private local storage; no AWS/S3 unless separately authorized.
10. Install only approved compatible dependencies; preserve lockfiles.
11. Run initial health checks and document exact commands/results.

## Never do by default

Do not use XAMPP; do not connect SyllabiHub to FRRS DB; do not reuse APP_KEY or cookies; do not copy FRRS `.env` or separate environment reference; do not connect live FRRS/FLSS/IDP/AWS/SMTP; do not run destructive FRRS migrations/seeders/resets/truncates/bulk SQL; do not package private DB files or user records.


## Two separate project directories and repositories

- Existing FRRS project remains in its existing directory/repository (historically `C:\Laravel-Projects\FRRS`). Do not move it or nest SyllabiHub inside it.
- Create SyllabiHub as a new independent Laravel project in a sibling directory (proposed `C:\Laravel-Projects\SyllabiHub`). It has its own Git repository/remotes and own database/configuration.
- Run FRRS in its own terminal using `php artisan serve` on the confirmed port 8000.
- Run SyllabiHub in another terminal using `php artisan serve --port=8001`.
- Use the same browser tab for SyllabiHub homepage → FRRS → SyllabiHub return and for FRRS sidebar → SyllabiHub direct entry.
- A browser redirect addresses the local HTTP URL, not the filesystem folder. Keep the two project roots and Git histories independent.
- A direct FRRS login remains on FRRS. The sidebar `Enter to SyllabiHub` action explicitly starts a new handoff and enters SyllabiHub without the public homepage.
- SyllabiHub shows `Go back to FRRS`; FRRS remains the only normal logout authority and its logout revokes the linked SyllabiHub context.
