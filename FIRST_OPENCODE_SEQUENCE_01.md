---
title: "First OpenCode Sequence 01 — SyllabiHub Folder and Git Bootstrap"
status: "APPROVED_SEQUENCE_WITH_REMOTE_CONFIRMATION_GATE"
phase: "FoR foundation"
reviewed: "2026-11-30"
sources:
  - "User-approved Handoff v2 decisions through 2026-11-30"
  - "09_DEVELOPMENT_OPERATIONS/07_PROJECT_BOOTSTRAP_AND_REPOSITORY_SETUP.md"
related:
  - "AGENTS.md"
  - "00_START_HERE.md"
  - "02_GOVERNANCE_AND_DECISIONS/02_APPROVED_DECISION_BASELINE.md"
  - "09_DEVELOPMENT_OPERATIONS/02_GIT_BRANCHING_AND_CHANGE_WORKFLOW.md"
---

# First OpenCode Sequence 01 — SyllabiHub Folder and Git Bootstrap

Copy this entire prompt into OpenCode after making the final Handoff v2 ZIP available to it.

---

You are beginning Sequence 01 for the SyllabiHub project. Read `00_START_HERE.md`, the root `AGENTS.md`, and `09_DEVELOPMENT_OPERATIONS/07_PROJECT_BOOTSTRAP_AND_REPOSITORY_SETUP.md` completely before acting. The Handoff v2 package is the current project authority.

## Goal

Create the new independent SyllabiHub project directory and local Git repository, with the complete Handoff v2 documentation tree at the project root. The existing FRRS project must remain in its own separate folder and repository.

## Known/proposed local layout

- Existing FRRS: `C:\Laravel-Projects\FRRS` (verify the actual location and state; do not modify it).
- New SyllabiHub: `C:\Laravel-Projects\SyllabiHub` (create only if it does not already exist).
- Local branch: `main`.
- Proposed future remote: `SyllabiHub`, Private visibility; owner/name must be confirmed before remote creation or push.

## Required actions

1. Read the linked governance, local setup and Git workflow documents.
2. Inspect the current FRRS folder read-only: exact path, branch, commit, working-tree status and remotes (do not show embedded credentials). Do not change the FRRS repository.
3. Check whether the SyllabiHub target directory already exists. If it exists, do not delete/overwrite/reinitialize it. Report what is there and ask before reusing it. If it does not exist, create it as a sibling folder to FRRS.
4. Obtain/extract the supplied Handoff v2 ZIP into the SyllabiHub root, preserving the complete documentation and reference tree. Do not create an unnecessary nested package folder.
5. Verify the blueprint-required root files and 11 subject/reference directories are present. Keep original reference copies unchanged.
6. Create a safe Laravel `.gitignore` that excludes `.env`, real credentials, vendor/node_modules, public build outputs, local logs, caches, dumps, backups and editor/OS artifacts, while keeping Markdown documentation and approved references trackable.
7. Initialize local Git on `main` only if no Git repository exists. Do not overwrite existing history. Verify local Git user identity; ask before changing global Git config if missing.
8. Stage the Handoff v2 documentation baseline and `.gitignore`; inspect staged filenames and `git diff --cached --check`. Confirm no `.env`, raw `FRRS(2).zip`, FRRS SQL backup, local account credentials, database/user rows, runtime data, `vendor` or `node_modules` are staged.
9. Present the staged file count and summary. Create a single initial documentation-baseline commit only after the user sees the staged scope.
10. Check whether GitHub CLI is installed and authenticated using `gh auth status` without exposing tokens. Recommend a private remote repository named `SyllabiHub`; ask the user to confirm owner, exact name and Private visibility before creating it, setting `origin` or pushing. If not confirmed, finish with a local-only Git repository.
11. Report exact folder path, branch, commit hash (if created), remote state, document counts and any issues.

## Hard boundaries for Sequence 01

- Do not scaffold Laravel or run `laravel new`, `composer create-project`, `php artisan` or migrations.
- Do not create `.env`, generate `APP_KEY`, install Composer/npm dependencies or create a database.
- Do not implement the FRRS sidebar, local authentication handoff, RBAC UI, Maintenance, Audit Trail or any application feature yet.
- Do not modify FRRS source, `.env`, database, branch, remotes or existing history.
- Do not access live IDP, FLSS, SMTP, production or external institutional services.
- Do not create or push to a GitHub remote until the user explicitly confirms the owner, name and Private visibility.
- Do not guess, silently resolve conflicts, or claim checks passed without executing them.

Stop after Sequence 01 exit criteria are met and wait for the user to review the result before starting Sequence 02 (Laravel application scaffold).
