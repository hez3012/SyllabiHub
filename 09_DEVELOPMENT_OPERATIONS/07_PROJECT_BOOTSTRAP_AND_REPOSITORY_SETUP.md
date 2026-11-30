---
title: "Project Bootstrap and Repository Setup"
status: "APPROVED_SEQUENCE_WITH_REMOTE_CONFIRMATION_GATE"
phase: "FoR foundation"
reviewed: "2026-11-30"
sources:
  - "User confirmation that FRRS and SyllabiHub are separate project folders and Git repositories, 2026-11-29"
  - "User request to begin with SyllabiHub folder and Git repository setup, 2026-11-30"
  - "Documentation Blueprint Addendum UPDATED, 07_DEVELOPMENT_SEQUENCE_AND_IMPLEMENTATION_GATES.md"
related:
  - "01_LOCAL_DEVELOPMENT_SETUP.md"
  - "02_GIT_BRANCHING_AND_CHANGE_WORKFLOW.md"
  - "03_OPENCODE_WORKFLOW_AND_REPORTING.md"
  - "../../00_START_HERE.md"
  - "../../FIRST_OPENCODE_SEQUENCE_01.md"
---

# Project Bootstrap and Repository Setup

> **Historical record (`DEC-126`).** This runbook documents the completed Sequence 01 bootstrap of the AI-built baseline. It is retained for reference and lessons. The rebuild follows the current decisions in `02_GOVERNANCE_AND_DECISIONS/02_APPROVED_DECISION_BASELINE.md`.

## 1. Purpose and scope

This is the first OpenCode execution sequence. Its purpose is to establish a completely separate local SyllabiHub project directory and Git repository, place the approved Handoff v2 documentation at the project root, and make an initial documentation-only commit.

**This sequence does not scaffold Laravel, install Composer/npm dependencies, create a database, run migrations, or implement an application feature.** Those activities belong to later approved sequences.

## 2. Project separation

| Project | Local directory | Repository state |
|---|---|---|
| Existing FRRS | `C:\Laravel-Projects\FRRS` (verify actual current location) | Existing private repository; do not move or replace |
| New SyllabiHub | `C:\Laravel-Projects\SyllabiHub` (proposed sibling directory) | New independent local Git repository; remote not yet created |

Never nest SyllabiHub inside FRRS. Never copy FRRS `.git`, `.env`, `APP_KEY`, `vendor`, `node_modules`, database backup or runtime files into SyllabiHub.

## 3. Sequence 01 operations

1. Read root `AGENTS.md`, `00_START_HERE.md`, and this runbook.
2. Verify the current FRRS path, current branch and working tree read-only. Do not change the FRRS repository during this sequence.
3. Verify `C:\Laravel-Projects` exists or obtain the user's approved parent path. Check whether `C:\Laravel-Projects\SyllabiHub` already exists. If it exists, do not overwrite or clean it; inspect and report its contents/status, then ask before reusing it.
4. If the target does not exist, create the SyllabiHub directory as a sibling of FRRS.
5. Extract the entire approved Handoff v2 package into the SyllabiHub project root, preserving all relative paths and the root `AGENTS.md`. Do not place the application project inside an additional nested `SyllabiHub_Handoff_v2_Revised` folder.
6. Verify all expected root and blueprint paths are present. Verify no raw FRRS source ZIP, SQL backup, `.env`, credentials, `vendor`, `node_modules` or runtime files were copied.
7. Add a Laravel-appropriate `.gitignore` before the first commit. At minimum ignore `.env`, `.env.*` except safe `.env.example`, `/vendor`, `/node_modules`, `/public/build`, `/public/hot`, `/storage/*.key`, `/storage/logs/*`, `/bootstrap/cache/*` runtime outputs, test/cache artifacts, OS/editor files and local database dumps. Do not ignore the authored Markdown handoff.
8. Initialize a new local Git repository on branch `main` only if the directory is not already a repository. Do not overwrite an existing `.git` directory or history.
9. Verify Git author identity is configured. If not, ask the user; do not change global Git configuration without permission.
10. Review `git status`, `git diff --cached --check` and the staged file list. Ensure secrets, local account details and runtime files are absent.
11. Create one initial documentation-baseline commit with a descriptive message, e.g. `docs: establish SyllabiHub Handoff v2 baseline`, after reporting the staged scope to the user.
12. Inspect `gh auth status` only if GitHub CLI is installed. Do not print tokens or private credential values. Recommend a new remote named `SyllabiHub` with **Private** visibility and default branch `main`; ask the user to confirm the exact owner/repository name and private visibility before creating the remote, adding `origin`, or pushing.
13. Stop and report the directory, branch, initial commit hash, file count, remote status, and any blockers.

## 4. Remote repository gate

Recommended remote: repository slug `SyllabiHub`, Private visibility, default branch `main`. The GitHub owner must be read from the authenticated account and confirmed with the user. Do not guess the owner, create a public repository, add a remote, push, or publish documentation containing private institutional reference material without explicit confirmation.

If GitHub CLI is unavailable or not authenticated, complete the local folder and local Git setup only, then provide the exact user action needed to create/connect the private remote.

## 5. Explicit stop conditions

Do not:

- run `laravel new`, `composer create-project`, or `php artisan` to scaffold the application in Sequence 01;
- install dependencies or alter package lockfiles;
- create `.env` or generate `APP_KEY` yet;
- create/connect a database or run migrations/seeders;
- modify FRRS code, database, branch, remotes or `.env`;
- restore IDP/FLSS credentials or make network calls to live services;
- create the SyllabiHub remote or push without explicit owner/name/visibility confirmation;
- add speculative application code.

## 6. Sequence 01 exit criteria

Sequence 01 is complete when:

- the SyllabiHub directory exists separately beside FRRS;
- the full Handoff v2 documentation tree is present at the project root;
- the root `AGENTS.md` is active for subsequent OpenCode work;
- `.gitignore` protects secrets and runtime output;
- a new local Git repository exists on `main` (or an existing target repo was safely inspected and approved for reuse);
- the initial documentation-only commit is recorded;
- no Laravel application scaffold, database, `.env`, credentials or FRRS changes were made;
- remote repository status is accurately reported and any remote creation awaits confirmation.

The next sequence may scaffold the separate Laravel application only after Sequence 01 is reviewed and the project version/stack gate is approved.
