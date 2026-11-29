---
title: "Start Here — SyllabiHub Handoff v2"
status: "APPROVED_DIRECTION"
phase: "FoR + Capstone"
reviewed: "2026-11-30"
sources:
  - "Documentation Blueprint Addendum UPDATED, 01_HANDOFF_V2_FILE_TREE_AND_DOCUMENT_SPECIFICATION.md"
  - "SyllabiHub New Conversation Pack, 00_START_HERE_AND_MASTER_PROMPT.md"
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.1-3.7"
related:
  - "AGENTS.md"
  - "FIRST_SESSION_PROMPT.md"
  - "FIRST_OPENCODE_SEQUENCE_01.md"
  - "09_DEVELOPMENT_OPERATIONS/07_PROJECT_BOOTSTRAP_AND_REPOSITORY_SETUP.md"
  - "02_GOVERNANCE_AND_DECISIONS/01_SOURCE_AUTHORITY_AND_EVIDENCE_REGISTER.md"
  - "02_GOVERNANCE_AND_DECISIONS/04_OPEN_QUESTIONS_RISKS_AND_UNVERIFIED_ITEMS.md"
  - "10_ROADMAP_AND_HANDOVER/02_FUNDAMENTALS_OF_RESEARCH_DELIVERY_PLAN.md"
---

# Start Here

## Project state

Handoff v2 is a documentation package updated through 2026-11-30. No SyllabiHub or FRRS application code has been modified. The actual local FRRS source archive `FRRS(2).zip` was inspected read-only at branch `syllabihub-integration`, commit `8fe46d7`; the raw archive is intentionally not included because it contains `.env`. The SQL backup was inspected structurally/aggregately only and is not included. The next action is OpenCode Sequence 01: create the separate SyllabiHub folder, place this documentation tree at its root, initialize a local Git repository on `main`, and commit the documentation baseline. Laravel scaffolding and FRRS changes are explicitly out of scope for Sequence 01.

## Required reading order

1. Root [`AGENTS.md`](AGENTS.md) — binding OpenCode operating rules.
2. [`01_PROJECT_CONTEXT/02_ACADEMIC_PHASES_AND_MODULE_REQUIREMENTS.md`](01_PROJECT_CONTEXT/02_ACADEMIC_PHASES_AND_MODULE_REQUIREMENTS.md) — FoR/Capstone gate.
3. [`02_GOVERNANCE_AND_DECISIONS/01_SOURCE_AUTHORITY_AND_EVIDENCE_REGISTER.md`](02_GOVERNANCE_AND_DECISIONS/01_SOURCE_AUTHORITY_AND_EVIDENCE_REGISTER.md) — actual inspected materials and limitations.
4. [`02_GOVERNANCE_AND_DECISIONS/02_APPROVED_DECISION_BASELINE.md`](02_GOVERNANCE_AND_DECISIONS/02_APPROVED_DECISION_BASELINE.md) — approved decisions and qualifications.
5. [`02_GOVERNANCE_AND_DECISIONS/06_LOCAL_FRRS_DISCOVERY_AND_USER_CLARIFICATIONS_2026-11-29.md`](02_GOVERNANCE_AND_DECISIONS/06_LOCAL_FRRS_DISCOVERY_AND_USER_CLARIFICATIONS_2026-11-29.md) — read-only local FRRS source, role-video and database evidence.
6. [`02_GOVERNANCE_AND_DECISIONS/07_AUTHENTICATION_AND_RBAC_DECISIONS_2026-11-30.md`](02_GOVERNANCE_AND_DECISIONS/07_AUTHENTICATION_AND_RBAC_DECISIONS_2026-11-30.md) — consolidated decisions from the subsequent authentication, session, role-mapping, RBAC and first-sequence discussion.
7. [`03_REQUIREMENTS_AND_WORKFLOWS/05_REQUIREMENTS_TRACEABILITY_MATRIX.md`](03_REQUIREMENTS_AND_WORKFLOWS/05_REQUIREMENTS_TRACEABILITY_MATRIX.md) — scope, phases, designs and tests.
8. [`04_SYSTEM_ARCHITECTURE/10_FRRS_ROLE_TO_SYLLABIHUB_ROLE_MAPPING.md`](04_SYSTEM_ARCHITECTURE/10_FRRS_ROLE_TO_SYLLABIHUB_ROLE_MAPPING.md) — direct selected-role mapping and no-independent-assignment rule.
9. Relevant architecture, technical, UI, security and testing documents for the work being planned.
10. [`FIRST_OPENCODE_SEQUENCE_01.md`](FIRST_OPENCODE_SEQUENCE_01.md) — copy-ready first OpenCode prompt for creating the separate SyllabiHub folder and local Git baseline. See [`FIRST_SESSION_PROMPT.md`](FIRST_SESSION_PROMPT.md) for a short pointer.
11. [`09_DEVELOPMENT_OPERATIONS/07_PROJECT_BOOTSTRAP_AND_REPOSITORY_SETUP.md`](09_DEVELOPMENT_OPERATIONS/07_PROJECT_BOOTSTRAP_AND_REPOSITORY_SETUP.md) — Sequence 01 scope, stop conditions and exit gate.
12. [`10_ROADMAP_AND_HANDOVER/02_FUNDAMENTALS_OF_RESEARCH_DELIVERY_PLAN.md`](10_ROADMAP_AND_HANDOVER/02_FUNDAMENTALS_OF_RESEARCH_DELIVERY_PLAN.md) — subsequent FoR implementation sequence.

## Immediate priority — OpenCode Sequence 01

- Follow [`FIRST_OPENCODE_SEQUENCE_01.md`](FIRST_OPENCODE_SEQUENCE_01.md) and [`09_DEVELOPMENT_OPERATIONS/07_PROJECT_BOOTSTRAP_AND_REPOSITORY_SETUP.md`](09_DEVELOPMENT_OPERATIONS/07_PROJECT_BOOTSTRAP_AND_REPOSITORY_SETUP.md).
- Create the separate SyllabiHub sibling folder only if the target is absent; do not overwrite an existing directory.
- Extract the complete Handoff v2 tree into the project root and verify relative paths.
- Initialize a new local Git repository on `main`, add a safe `.gitignore`, review the staged file list and make a documentation-only initial commit after user review.
- A private GitHub remote named `SyllabiHub` is recommended, but the exact owner/name/Private visibility must be confirmed before creating or pushing.
- Do not scaffold Laravel, install dependencies, create `.env`/APP_KEY/database, run migrations or modify FRRS during Sequence 01.

After Sequence 01, the user reviews the result. Sequence 02 may then scaffold the Laravel application after local environment/version checks.

## What is in FoR and what is deferred

**FoR:** Module 1 (Log In; RBAC / Roles and Permissions; Maintenance; Audit Trail) and Module 2 (System Process). The system process covers the approved syllabus workflow including template readiness, workspace authoring, revisions, DOCX/PDF output, confirmed handoff to FRRS, and approved public browsing as mapped in the requirements.

**Capstone only:** Module 3 (full Dashboard) and SyllabiHub AI integration. The four AI capabilities remain part of the overall project scope, but no SyllabiHub provider, prompt, service, AI-specific dependency/configuration/schema/UI or dashboard element is to be implemented during FoR. FRRS's pre-existing OpenAI integration must be preserved.

## Core system boundary

FRRS is the institutional source of identity, authentication, selected institutional role, academic context, HAP-approved master templates, formal receipt/review/approval/decline, institutional records, notification and oversight. The explicitly selected FRRS role maps directly and deterministically to the corresponding SyllabiHub profile (`faculty`→Faculty, `admin`→Admin, `director`→Director, `superadmin`→Super Admin). There is no separate manually assigned SyllabiHub role/profile. Each mapped profile has a predefined configurable permission checklist; individual overrides are scoped to the external identity + selected FRRS role context. SyllabiHub is the complementary faculty authoring workspace, working-document manager, configurable role-checklist/override layer, document processor and handoff orchestrator, plus a public catalogue restricted to approved/publicly eligible versions. FRRS logout revokes linked SyllabiHub authentication; the authenticated SyllabiHub shell only offers `Go back to FRRS`, not a normal logout button.

## Reading source claims

A meeting statement, screenshot, video frame or old planning page is not the same as verified code behavior. A FRRS route/API contract may be documented as implemented only after it is found and tested in the currently authorized local source. The reviewed `FRRS(2).zip` is an unsanitized snapshot at commit `8fe46d7`, not the current working checkout or production; OpenCode must recheck the actual checkout and report drift before implementation. Where behavior or a contract has not been verified, use `UNVERIFIED` or `UNRESOLVED`.

## Before changing code

1. Read root `AGENTS.md` and the relevant subject documents.
2. Confirm IDs, accepted scope, phase, dependencies and open blockers.
3. Inspect all files to be changed and their callers/tests.
4. Prepare a plan listing file changes, data impact, FRRS impact, security risks, tests and rollback.
5. Obtain explicit user approval for sensitive changes listed in `AGENTS.md`.
6. Make the smallest reviewable change; do not perform unrelated cleanup.
7. Run only safe, relevant local checks and report actual commands/results.
8. Update requirements, architecture, decisions, traceability, test evidence and milestone records.

## Package verification

Review [the source inspection report](SOURCE_INSPECTION_REPORT.md), [the package manifest](PACKAGE_MANIFEST.md), and [the quality-gate report](QUALITY_GATE_REPORT.md) before relying on this handoff. Preserved reference-file digests are listed in `SOURCE_FILE_HASHES.sha256`.

