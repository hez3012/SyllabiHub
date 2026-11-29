---
title: "First OpenCode Session Prompt"
status: "APPROVED_SEQUENCE_WITH_REMOTE_CONFIRMATION_GATE"
phase: "FoR foundation"
reviewed: "2026-11-30"
sources:
  - "FIRST_OPENCODE_SEQUENCE_01.md"
  - "09_DEVELOPMENT_OPERATIONS/07_PROJECT_BOOTSTRAP_AND_REPOSITORY_SETUP.md"
  - "AGENTS.md"
related:
  - "00_START_HERE.md"
  - "02_GOVERNANCE_AND_DECISIONS/02_APPROVED_DECISION_BASELINE.md"
---

# First OpenCode Session Prompt

The first OpenCode session is now **Sequence 01 — SyllabiHub folder and Git bootstrap**. Use [`FIRST_OPENCODE_SEQUENCE_01.md`](FIRST_OPENCODE_SEQUENCE_01.md) as the complete copy-ready prompt.

Sequence 01 creates the separate local SyllabiHub directory, places the full Handoff v2 documentation tree at its root, initializes a new local Git repository on `main`, and creates an initial documentation-only commit after the user reviews the staged scope. A GitHub remote is recommended as a Private repository named `SyllabiHub`, but owner/name/visibility must be confirmed before remote creation or push.

Do not scaffold Laravel, install dependencies, create `.env`/APP_KEY/database, run migrations, implement app features or modify FRRS during Sequence 01. Sequence 02 (Laravel scaffold) begins only after Sequence 01 is reviewed and approved.
