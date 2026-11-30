---
title: "Release and Milestone Log"
status: "CONFIRMED"
phase: "FoR + Capstone"
reviewed: "2026-11-29"
sources:
  - "Documentation Blueprint Addendum UPDATED, 05_DOCUMENTATION_PREPARATION_SEQUENCE_AND_QUALITY_GATE.md"
  - "SyllabiHub New Conversation Pack and final Chapters 1–3 PDFs"
related:
  - "01_IMPLEMENTATION_ROADMAP.md"
  - "02_FUNDAMENTALS_OF_RESEARCH_DELIVERY_PLAN.md"
  - "04_FoR_TO_CAPSTONE_HANDOVER_CHECKLIST.md"
---

# Release and Milestone Log

> **Rebuild note (2026-12-01).** MILESTONE-002, -003, -004 and -006 describe the AI-built baseline. The rebuild restarts their evidence; none of those results carry over automatically. MILESTONE-001 (documentation) remains valid.

## Baseline

| Milestone ID | Name | Phase | Status | Evidence |
|---|---|---|---|---|
| MILESTONE-001 | Handoff v2 documentation package | Pre-implementation | Prepared for user review | This folder, package manifest and quality gate report |
| MILESTONE-002 | SyllabiHub local foundation | FoR | `COMPLETE` | Laravel 13.44.1 scaffold at `ce0c5f4`; `09_DEVELOPMENT_OPERATIONS/08_SEQUENCE_02_INSTALLATION_RECORD.md`; re-verified 2026-11-30 in `09_DEVELOPMENT_OPERATIONS/10_TESTING_DATABASE_SETUP.md` and `11_SESSION_AND_COOKIE_ISOLATION_BASELINE.md`. Testing foundation completed and verified 2026-11-30: `syllabihub_test` schema and least-privilege `syllabihub_test`@`127.0.0.1` account created, with grants only on that schema; local `.env.testing` configured and confirmed Git-ignored; focused safety suite 7 passed (21 assertions); full suite 9 passed (23 assertions); the three scaffold migrations remained `Ran` in Batch 1. Evidence: `09_DEVELOPMENT_OPERATIONS/09_SEQUENCE_02_1_VERIFICATION_RECORD.md` |
| MILESTONE-003 | FRRS auth handoff | FoR M1 | `IN_PROGRESS` - contract `APPROVED`; issuer/storage implemented; final integrated browser regression passed 38/38 checks; no runtime blocker remains from the two corrected Sequence 03 tasks, and step 03.11 sidebar launcher is now implemented and focused browser-verified 13/13; milestone is not marked `COMPLETE` because `S03-OPEN-05`, `S03-OPEN-06`, `OPEN-004/026/027/032` remain owner-level/unresolved. `D-25`, `OPEN-030` and `OPEN-031` are resolved for implementation and locally executed as of 2026-11-30 (`DEC-072`-`DEC-075`): four-role eligibility, deny-over-allow permission governance, bounded Admin delegation and `launch.access` gating are implemented and tested. |

FRRS checkout started at branch `syllabihub-integration`, commit `8fe46d7675d6e81354949f40a4593dc772a6f9fa`; approved contract revision 9 (`D-01`, Option 3, AES-256-GCM, Approach B) plus separately approved `S03-OPEN-09`. FRRS storage migration applied to `frrs_staging_copy` after a protected backup and isolated rehearsal; issuer, token, introspection, role-path resume, revocation/outbox and RBAC launch-access gate implemented. Tests: FRRS full suite **38 passed / 320 assertions** on the disposable MySQL test database (14 pre-existing deprecations); focused FRRS evidence **15 passed / 210 assertions**; SyllabiHub full suite **60 passed / 265 assertions**; focused RBAC/handoff evidence **25 passed / 156 assertions**. Local browser testing passed both entries, four role contexts, non-Faculty access, protected-route denial, role switch, `launch.access` deny/restore, replay, fail-closed logout/outage and restore against disposable schemas with process-scoped switches. Both switches remain disabled and protected databases are unchanged. Browser matrix: **18/18**. Evidence: `09_DEVELOPMENT_OPERATIONS/22_SEQUENCE_03_RBAC_AND_LAUNCH_ACCESS_REPORT.md` and `22_SEQUENCE_03_RBAC_LAUNCH_ACCESS_BROWSER_RESULTS.json`. `S03-OPEN-05`, `S03-OPEN-06`, `OPEN-004/026/027/032` and individual `PROPOSED_DEFAULT` grants remain open. | FRRS checkout started at branch `syllabihub-integration`, commit `8fe46d7`; approved contract revision 8 (`D-01`, Option 3, AES-256-GCM, Approach B) plus separately approved `S03-OPEN-09`. FRRS storage migration applied to `frrs_staging_copy` after a protected backup and isolated rehearsal; issuer, token, introspection, role-path resume and revocation/outbox implemented. Tests: FRRS full suite 33 passed / 173 assertions on the disposable MySQL test database (14 pre-existing deprecations); focused FRRS evidence 20 passed / 83 assertions; SyllabiHub full suite 45 passed / 174 assertions; focused `TEST-130` evidence 29 passed / 127 assertions. Local browser testing passed both entries, Faculty access, non-Faculty denial, protected-route denial, replay, fail-closed logout/outage and restore against disposable schemas with process-scoped switches. Both switches remain disabled and protected databases are unchanged. `TEST-129` was subsequently passed with real Chrome cookie and token-transport evidence after SyllabiHub adopted its own `SYLLABIHUB_XSRF` cookie while FRRS retained `XSRF-TOKEN`; both navigation orders and cross-application token rejection passed 46/46 browser checks. Durable revocation delivery was subsequently corrected and verified with the real FRRS sender and SyllabiHub receiver on disposable schemas: valid signed delivery, `204`-only acknowledgement, idempotent duplicate, invalid/malformed rejection, wrong-secret dead-letter, transport retry, dead-letter exhaustion and successful retry passed; focused receiver suite 3 passed / 13 assertions and full SyllabiHub suite 48 passed / 187 assertions. Evidence: `09_DEVELOPMENT_OPERATIONS/12_SEQUENCE_03_STAGE_2_HANDOFF_CONTRACT.md`, `17_SEQUENCE_03_FRRS_STORAGE_AND_RECOVERY_REPORT.md`, `18_SEQUENCE_03_BROWSER_INTEGRATION_REPORT.md`, `19_SEQUENCE_03_REVOCATION_DELIVERY_REPORT.md`, `20_SEQUENCE_03_CSRF_COOKIE_ISOLATION_REPORT.md`, `20_SEQUENCE_03_CSRF_COOKIE_ISOLATION_BROWSER_RESULTS.json`, `21_SEQUENCE_03_FINAL_INTEGRATED_REGRESSION_REPORT.md`, `21_SEQUENCE_03_FINAL_INTEGRATED_REGRESSION_BROWSER_RESULTS.json`. Final integrated browser regression: 38/38 checks passed for both entries, Faculty access, non-Faculty denial, CSRF isolation/token cases, durable `204` revocation, replay idempotency, revoked/outage denial and restore; full suite 52 passed / 203 assertions after temporary probes were removed. Step 03.11 follow-up: FRRS sidebar `Enter to SyllabiHub` added to the four role sidebars with a shared `syllabihub.launch_access` gate that reuses explicit-role/Faculty eligibility; bare `/syllabihub/authorize` delegates to the existing SyllabiHub transaction start. Focused FRRS suite 12 tests passed, full FRRS suite 35 passed / 222 assertions with 14 pre-existing deprecations, build passed, and real Chrome verified 13/13 checks including literal Faculty click-to-handoff, non-Faculty absence/manual denial, role-navigation preservation and protected-route outcomes. Temporary probe removed, disposable schemas dropped, protected DB counts unchanged, both switches `false`, repository `HEAD`s unchanged and no staging/commit performed. `D-25`, `S03-OPEN-05`, `S03-OPEN-06`, `OPEN-004/026/027/032` and `OPEN-030`/`OPEN-031` remain open |
| MILESTONE-004 | FoR Module 1 | FoR M1 | `NOT_STARTED` | No application tests executed |
| MILESTONE-005 | Umo Editor POC | FoR M2 | `NOT_STARTED` | POC specification only |
| MILESTONE-006 | FoR Module 2 | FoR M2 | `NOT_STARTED` | Requirements/workflow documentation only |
| MILESTONE-007 | FoR release/handover | FoR | `NOT_STARTED` | Acceptance/test evidence not available |
| MILESTONE-008 | Capstone Dashboard | Capstone M3 | `DEFERRED_CAPSTONE` | Planning docs only |
| MILESTONE-009 | SyllabiHub AI integration | Capstone M3 | `DEFERRED_CAPSTONE` | Planning docs only |

## Future entry template

For each milestone record: ID/name, phase, requirement IDs accepted, commit/tag, date, owner, tests run and results, evidence path, defects/known limitations, security review, user acceptance and next dependency. Never move a milestone to `COMPLETE` based only on a written plan.

## Revision 10 milestone update (2026-12-01)

| Milestone ID | Name | Phase | Status | Evidence |
|---|---|---|---|---|
| MILESTONE-003 | FRRS auth handoff | FoR M1 | `IN_PROGRESS` (unchanged) | Revision 10 re-executed the FRRS suite 38 passed / 320 assertions and re-verified all four real role contexts against the live local database. The Faculty launcher disappearance was an environment fault (integration flags off, local SyllabiHub schema unmigrated), repaired and re-verified. `S03-OPEN-05`, `S03-OPEN-06` and `OPEN-004/026/027/032` remain open. |
| MILESTONE-004 | FoR Module 1 | FoR M1 | `IN_PROGRESS` | RBAC catalog (62 keys), permission checklist, bounded delegation, audit access and the nine-module permission surface are implemented and tested: SyllabiHub 77 passed / 927 assertions; browser 43/43. The full Module 1 feature breadth (workspace draft CRUD, maintenance controls) is not complete. |

Evidence: `09_DEVELOPMENT_OPERATIONS/23_SEQUENCE_03_RBAC_MODULE_ENFORCEMENT_REPORT.md` and
`23_SEQUENCE_03_RBAC_MODULE_ENFORCEMENT_BROWSER_RESULTS.json`. No milestone is marked `COMPLETE`.
## Full application milestone update (2026-12-02)

| Milestone ID | Name | Phase | Status | Evidence |
|---|---|---|---|---|
| MILESTONE-003 | FRRS auth handoff | FoR M1 | `IN_PROGRESS` | Launcher re-verified live for Faculty/Director/Admin/Super Admin; role switch revocation re-verified in the 41-check browser run. `S03-OPEN-05/06`, `OPEN-004/026/027/032` remain open. |
| MILESTONE-004 | FoR Module 1 | FoR M1 | `IN_PROGRESS` | RBAC governance, maintenance notices/read-only mode, audit, configuration and the nine-module surface are implemented and tested. |
| MILESTONE-006 | FoR Module 2 | FoR M2 | `IN_PROGRESS` | Workspace, revisions, template readiness, PDF/DOCX artifacts, DOCX generation, oversight, handoff monitoring and catalogue presentation are implemented. Umo Editor, PHPWord, DOCX import, a PDF engine and the FRRS submission-receipt contract remain external dependencies. |

No milestone is marked `COMPLETE`. Local evidence: SyllabiHub 92/1018, FRRS 38/320, browser 41/41;
`09_DEVELOPMENT_OPERATIONS/24_FULL_APPLICATION_REPORT.md`.