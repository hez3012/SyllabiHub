---
title: "Test Execution Log"
status: "TEMPLATE"
phase: "FoR + Capstone"
created: "2026-12-01"
related:
  - "02_TEST_CASES_AND_ACCEPTANCE_MATRIX.md"
  - "03_AUTHENTICATION_AND_FRRS_INTEGRATION_TESTS.md"
  - "04_DOCUMENT_PROCESSING_TEST_MATRIX.md"
  - "05_UI_RESPONSIVENESS_AND_ACCESSIBILITY_TESTS.md"
  - "06_TEST_DATA_DEFECTS_AND_RELEASE_READINESS.md"
---

# Test Execution Log

One row per executed test. A test moves off `NOT_EXECUTED` only when its row is complete and evidence exists.
Previous results from the pre-rebuild implementation are historical and do not carry over to the rebuilt code.

## Execution environment presets

| Preset | SyllabiHub | FRRS | Databases |
|---|---|---|---|
| `local-dev` | `http://localhost:8001` | `http://localhost:8000` | `syllabihub_local` / `frrs_staging_copy` |
| `test-disposable` | same ports, disposable schema | same ports, disposable schema | `syllabihub_*_tests` / `frrs_*_tests` |

Never write synthetic domain rows into a protected working database. Record the exact command and commit.

## Log

| Test ID | Date | Tester | Commit | Environment | Command / steps | Expected | Actual | Result | Evidence path | Defect |
|---|---|---|---|---|---|---|---|---|---|---|
| TPL-01 | 2026-12-01 | OpenCode | `b487760` | `test-disposable` | `php artisan test --filter=TemplateRetrievalTest` | DOCX snapshot stored privately with transition and audit event | 15 passed, 66 assertions | PASS | `09_DEVELOPMENT_OPERATIONS/30_PHASE_05_TEMPLATES_REPORT.md` | — |
| TPL-02 | 2026-12-01 | OpenCode | `b487760` | `test-disposable` | `php artisan test --filter=TemplateRetrievalTest` | PDF/DOC source becomes `unsupported_format` and cannot advance | Blocked with "DOCX required" | PASS | same | — |
| TPL-03 | 2026-12-01 | OpenCode | `b487760` | `test-disposable` | `php artisan test --filter=TemplateRetrievalTest` | One official per `(course_code, program)`; new official archives the previous | Unique index enforced; previous archived | PASS | same | — |
| TPL-04 | 2026-12-01 | OpenCode | `b487760` | `local-dev` | `GET http://localhost:8000/api/syllabihub/course-templates` with HTTP Basic | 200 with metadata and program mappings; 401 without credentials | 200 for 2 courses; 401 unauthenticated and with wrong credentials | PASS | same | — |
| TPL-05 | 2026-12-01 | OpenCode | `b487760` | `local-dev` | `GET .../course-templates/{id}/file` | Stream the stored file; 404 when absent | 200 with correct MIME and filename for a probe file; 404 for the two real rows | PASS | same | `DEF-003` |
| TPL-06 | 2026-12-01 | OpenCode | `b487760` | `local-dev` | `TemplateRetrievalService::sync()` against the live FRRS | Report failures instead of creating partial packages | 2 failures reported, 0 packages created | PASS | same | `DEF-003` |
| TPL-07 | 2026-12-01 | OpenCode | `951b98c` | `local-dev` | `GET .../course-templates/57/file?syllabus_id=10` | Stream the finalized file; refuse a draft | 200, correct MIME, 838,638 bytes; `syllabus_id=11` (draft) → 404 | PASS | `09_DEVELOPMENT_OPERATIONS/30_PHASE_05_TEMPLATES_REPORT.md` | — |
| TPL-08 | 2026-12-01 | OpenCode | `951b98c` | `local-dev` | `TemplateRetrievalService::sync()` after `DEC-142` | Retrieve the finalized fallback and skip missing sources | 1 package created (`ACCO 013`, 819 KB docx), 5 missing skipped, 0 failed | PASS | same | `DEF-003` |
| TPL-09 | 2026-12-01 | OpenCode | `951b98c` | `test-disposable` | `php artisan test --filter=TemplateRetrievalTest` | File card shows the full file name and upload date; toast markup renders | 17 passed, 75 assertions | PASS | same | — |
| TPL-10 | 2026-12-01 | OpenCode | `10dc154` | `test-disposable` | `php artisan test` | Deletion reconciliation, restore, and per-course report behaviour | 74 passed, 551 assertions | PASS | `09_DEVELOPMENT_OPERATIONS/30_PHASE_05_TEMPLATES_REPORT.md` | — |
| TPL-11 | 2026-12-01 | OpenCode | `10dc154` | `local-dev` | `TemplateRetrievalService::sync()` after deleting the FRRS docx | Snapshots with no available source are removed and lose the official marker | active=0, removed=2, official=0; audit `TEMPLATE_SOURCE_REMOVED` written | PASS | same | — |
| TPL-12 | 2026-12-01 | OpenCode | `10dc154` | `local-dev` | `GET /api/syllabihub/course-templates` | Drafts are counted but never exposed | `draft_count` present (BUMA 018 = 1); no draft entry in `data` | PASS | same | — |
| TPL-13 | 2026-12-01 | OpenCode | `73c79c9` | `test-disposable` | `php artisan test` | Table layout, expandable versions, retrieval modal and status guide render | 75 passed, 554 assertions | PASS | `09_DEVELOPMENT_OPERATIONS/30_PHASE_05_TEMPLATES_REPORT.md` | — |

## Result vocabulary

- `PASS` — executed, expected result observed, evidence stored.
- `FAIL` — executed, expected result not observed, defect recorded.
- `BLOCKED` — cannot execute because a dependency is unresolved; state the blocker.
- `NOT_EXECUTED` — no execution recorded (default).

## Evidence rules

- Screenshots use synthetic data only; redact emails, names, tokens and cookies.
- Never store authorization codes, tokens, passwords, session identifiers or document bodies in evidence.
- Evidence paths are relative to the repository or to an explicitly documented local folder.
- A test without evidence is not a pass.
