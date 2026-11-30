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
| _none yet_ | | | | | | | | | | |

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
