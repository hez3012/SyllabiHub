---
title: "Handoff v2 Package Manifest"
status: "READY_FOR_OPENCODE_SEQUENCE_01"
phase: "FoR + Capstone"
reviewed: "2026-11-30"
sources:
  - "Documentation Blueprint Addendum UPDATED, complete file-tree specification"
  - "All reference materials preserved under 11_REFERENCE_MATERIALS/ and hashed in SOURCE_FILE_HASHES.sha256"
related:
  - "README.md"
  - "00_START_HERE.md"
  - "SOURCE_INSPECTION_REPORT.md"
  - "QUALITY_GATE_REPORT.md"
  - "FIRST_OPENCODE_SEQUENCE_01.md"
---

# Handoff v2 Package Manifest

## Package inventory

| Measure | Count / status |
|---|---:|
| Total files | 138 |
| Markdown files | 106 |
| Authored Markdown outside `11_REFERENCE_MATERIALS/` | 79 |
| Preserved reference files under `11_REFERENCE_MATERIALS/` | 58 |
| Blueprint-required paths | 71 / 71 present |
| Additional governance record for 2026-11-30 | 1 (`07_AUTHENTICATION_AND_RBAC_DECISIONS_2026-11-30.md`) |

The package contains root orientation/operating files, the complete subject-based documentation tree, the first OpenCode Sequence 01 prompt, the source inspection report, quality report, and the preserved reference collection. `SOURCE_FILE_HASHES.sha256` contains one SHA-256 digest for every one of the 58 reference files.

## Requirements and traceability inventory

| ID family | Unique IDs |
|---|---:|
| `DEC-###` | 71 (`DEC-001` through `DEC-071`) |
| `FR-###` (FoR) | 50 (`FR-001` through `FR-050`) |
| `FR-C##` (Capstone) | 5 (`FR-C01` through `FR-C05`) |
| `NFR-###` | 14 |
| `BR-###` | 55 |
| `UC-###` | 11 |
| `WF-###` | 7 |
| `SEC-###` | 14 |
| `UI-###` | 50 |
| `TEST-###` (FoR) | 77 (`TEST-001` through `TEST-077`) |
| `TEST-C##` (Capstone) | 5 (`TEST-C01` through `TEST-C05`) |
| `OPEN-###` | 35 |
| `RISK-###` | 12 |

The acceptance matrix has 82 test rows in total (77 FoR + 5 Capstone). Every planned test is `NOT_EXECUTED`; no test pass or implementation status is claimed.

## Preserved source collection

`11_REFERENCE_MATERIALS/` contains 58 files, including:

- The three supplied Chapters 1–3 PDFs, preserved byte-for-byte.
- The original Handoff v1 ZIP, preserved byte-for-byte.
- The original SyllabiHub New Conversation Pack ZIP, preserved byte-for-byte.
- The original Documentation Blueprint Addendum ZIP and all nine Markdown files, preserved byte-for-byte.
- Approved discussion records B/C/D/E/F/H/I.
- The conceptual framework and current/proposed process flowcharts, including Proposed Process Flowchart v5.1 Part 2.
- Client discovery, meeting notes/transcripts, FRRS reference guidance, the four role walkthrough MP4s, and the user-supplied updated Chapter 1 participant excerpt screenshot.
- Historical technical references clearly separated under `legacy_historical_only/`.

## Deliberately excluded

The actual local `FRRS(2).zip` was inspected read-only, but is not included because it contains a raw `.env`. The 2026-11-24 FRRS SQL backup is not included because it contains user records. Raw `.env`, credentials, passwords, hashes, session payloads, local user rows, database backups and runtime artifacts are not part of this handoff.

## First OpenCode sequence

Use `FIRST_OPENCODE_SEQUENCE_01.md` and `09_DEVELOPMENT_OPERATIONS/07_PROJECT_BOOTSTRAP_AND_REPOSITORY_SETUP.md` to create the new sibling SyllabiHub folder and local Git documentation baseline. Sequence 01 must not scaffold Laravel, install dependencies, create `.env`/APP_KEY/database, run migrations, implement features or modify FRRS. A GitHub remote named `SyllabiHub` with Private visibility is recommended but requires explicit owner/name/visibility confirmation before creation or push.

## Integrity

The reference hash register was verified after the final documentation changes. All 58 listed reference-file digests matched; the original Chapters 1–3, Handoff v1, New Conversation Pack and Blueprint Addendum copies match their previously recorded SHA-256 values. The ZIP archive itself is checked separately by `QUALITY_GATE_REPORT.md` after packaging.
