---
title: "Fundamentals of Research Delivery Plan"
status: "APPROVED"
phase: "FoR M1/M2"
reviewed: "2026-11-30"
sources:
  - "Documentation Blueprint Addendum UPDATED, 07_DEVELOPMENT_SEQUENCE_AND_IMPLEMENTATION_GATES.md"
  - "SyllabiHub - Chapter 1 [Draft v5].pdf, pp. 18-24"
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.1-3.7"
related:
  - "01_IMPLEMENTATION_ROADMAP.md"
  - "04_FoR_TO_CAPSTONE_HANDOVER_CHECKLIST.md"
  - "../../01_PROJECT_CONTEXT/02_ACADEMIC_PHASES_AND_MODULE_REQUIREMENTS.md"
  - "../../03_REQUIREMENTS_AND_WORKFLOWS/06_PHASE_ACCEPTANCE_CRITERIA.md"
---

# Fundamentals of Research Delivery Plan

## FoR delivery goal

Implement and demonstrate Module 1 (Log In; RBAC/Roles and Permissions; Maintenance; Audit Trail) and Module 2 (System Process) using the approved project boundaries. No SyllabiHub AI or full Dashboard implementation during this phase.

## Stage 0 — SyllabiHub folder and Git baseline (Sequence 01)

- Create the new sibling project folder at the approved path (proposed `C:\Laravel-Projects\SyllabiHub`) only if absent.
- Place the complete Handoff v2 documentation tree at the project root, including the root `AGENTS.md`.
- Add a safe `.gitignore`; initialize local Git on `main` without overwriting an existing repository; commit the documentation baseline after staged-scope review.
- Recommend a Private GitHub remote named `SyllabiHub`, but create/add/push only after the user confirms owner/name/visibility.
- Do not scaffold Laravel, install dependencies, create `.env`/APP_KEY/database or modify FRRS in this sequence.

Exit: separate folder, documentation baseline, local Git repository/initial commit, remote status reported; no app scaffold or FRRS change.

## Stage 1 — Laravel environment and foundation (Sequence 02, after review)

- Inspect actual local PHP, Composer, Node/npm, MySQL and selected Laravel compatibility; pin versions only after verification.
- Scaffold the SyllabiHub Laravel application in the established folder without replacing the handoff documentation or Git history.
- Create a dedicated SyllabiHub database, `.env`, unique APP_KEY, independent session store and explicit cookie names only after target values are approved.
- Verify FRRS local working DB is `frrs_staging_copy` and preserved `frrs_local` is not overwritten.
- Use the user's two `php artisan serve` processes, provisionally FRRS port 8000 and SyllabiHub port 8001; verify cookie/CSRF isolation. Do not substitute Apache/vhosts without a new decision.
- Keep mail log/fake and external services off. Establish migrations/test data only against the confirmed SyllabiHub DB.

Exit: reproducible local app boot, correct DB isolation, no secret leakage, initial tests/logging work.

## Stage 2 — FRRS source inspection and local auth handoff

- Inspect FRRS auth routes/controller/middleware, local login, multi-role selection, IDP path, stable account ID, session/logout and role context.
- Inspect actual source revision and produce a contract report.
- Agree callback allow-list, state, short expiry, one-time code/redeem, claims and revocation behavior.
- Implement only after review/approval; do not invent API or build mock adapter.
- Test tampered/expired/replayed code, wrong callback/audience, multi-role path, app cookie separation and logout.

Exit: safe local FRRS auth handoff tested against actual local source; production equivalence not claimed.

## Stage 3 — Design system, homepage, navigation and application shell

- Implement exact entry labels.
- Create basic public and authenticated layouts; no full Dashboard.
- Add only navigation required to access Module 1/2.
- Review screen states/responsiveness/accessibility.

Exit: homepage and navigation satisfy UI criteria and do not expose unapproved functionality.

## Stage 4 — Module 1 RBAC, Maintenance and Audit Trail

- Confirm SyllabiHub app roles and permission matrix; implement role defaults and account overrides.
- Enforce authorization server-side at route/action/resource level.
- Implement Maintenance only for SyllabiHub-owned configuration/permission items.
- Implement structured audit events and protected audit view.
- Verify access/revocation/override behavior and negative permission cases.

Exit: Modules 1 components demonstrable; FRRS identity/role administration remains untouched.

## Stage 5 — Isolated Umo Editor POC

- Verify Umo version/license/maintenance and build approach.
- Prove iframe, secure postMessage, content serialization/restoration, autosave handshake, sanitization, responsive/accessibility.
- Present POC findings and obtain approval before full workspace integration.

Exit: reviewed GO/NO-GO record. A failed POC triggers discussion, not silent editor replacement.

## Stage 6 — Template retrieval/readiness and workspace

- Integrate only verified FRRS template retrieval/context contract.
- Map approved/Finalized source template to Umo-compatible representation.
- Track internal five-stage readiness lifecycle.
- Create course/term faculty workspace with correct default template and source version.
- Preserve current working docs during source template updates.

Exit: authorized correct template loads, lineage and readiness are traceable, retrieval failures safe.

## Stage 7 — Autosave, recovery and working revisions

- Define save triggers, last-acknowledged state, conflict handling and recovery.
- Create meaningful checkpoints separate from each autosave.
- View/compare/restore; restore creates a new revision.
- Test offline, stale state, concurrent tabs/session and recovery paths.

Exit: content persists and revision history is separate from template and official history.

## Stage 8 — DOCX import/export and PDF preview/output

- Evaluate PHPWord Word2007 Reader first; Mammoth.js second for import.
- Use PHPWord as primary DOCX generation approach.
- Select PDF engine only after comparative test/approval.
- Test representative templates with tables, page breaks, headers/footers, numbering, styles and images.
- Validate file authorization, private storage and independent per-format status.

Exit: document outputs meet agreed fidelity criteria; limitations documented.

## Stage 9 — Module 2 System Process / FRRS submission handoff

- Run faculty workflow end to end: authentication → context → template → workspace → save/revisions → readiness → outputs → confirmation → FRRS handoff.
- Implement actual authorized FRRS handoff contract only after source inspection and approval.
- FRRS retains receipt/review/approval/decline and official records.
- Test success, reject, timeout, FRRS unavailable, duplicate retry and reconciliation.

Exit: demonstrable system process; no false local approval/receipt; handoff outcome traceable.

## Stage 10 — Public browsing and remaining FoR access/admin screens

- Provide anonymous course search and availability indicator.
- Publish only FRRS-approved and publicly eligible versions; preserve history.
- Verify no drafts, internal reports, private files, submission metadata or restricted admin data leak.
- Complete approved Maintenance/oversight screens.

Exit: public/private boundary passes negative tests.

## Stage 11 — Integration, security, evaluation and FoR release

- Run functional, contract, regression, security, privacy, accessibility, responsive and performance tests.
- Map every FoR requirement to executed evidence or approved exception.
- Review all FRRS edits; include regression and rollback evidence.
- Prepare local setup, safe env template, migration history, synthetic test data, logs and backup/restore evidence.
- Administer Chapter 3 quantitative evaluation as approved; keep respondent perception separate from technical testing.
- Demonstrate to user and record acceptance.
- Complete `04_FoR_TO_CAPSTONE_HANDOVER_CHECKLIST.md`.

Exit: user acceptance of FoR scope and complete Capstone continuation evidence.

## FoR exclusions

No SyllabiHub AI provider/prompts/services/schema/dependencies/config/UI; no full Dashboard; no mock FRRS adapter; no FRRS module recreation; no production integration without separate authorization.
