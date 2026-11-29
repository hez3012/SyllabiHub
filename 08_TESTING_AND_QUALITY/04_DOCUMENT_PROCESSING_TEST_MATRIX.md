---
title: "Document Processing Test Matrix"
status: "APPROVED_DIRECTION"
phase: "FoR M2"
reviewed: "2026-11-29"
sources:
  - "Approved Discussion D and H"
  - "SyllabiHub - Chapter 1 [Draft v5].pdf, pp. 4-6 and 17-24"
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.1-3.3 and 3.7"
  - "Documentation Blueprint Addendum UPDATED, 04_APPROVED_TECHNICAL_DECISIONS_AND_DEFERRED_ITEMS.md"
related:
  - "../../05_TECHNICAL_DESIGN/04_UMO_EDITOR_PROOF_OF_CONCEPT.md"
  - "../../05_TECHNICAL_DESIGN/06_FILE_STORAGE_AND_UPLOAD_HANDLING.md"
  - "../../05_TECHNICAL_DESIGN/07_DOCUMENT_PROCESSING_AND_VERSIONING.md"
  - "02_TEST_CASES_AND_ACCEPTANCE_MATRIX.md"
---

# Document Processing Test Matrix

## Representative test corpus

Use synthetic copies of authorized PUP-Taguig syllabus structures, never confidential production copies unless explicitly authorized. Include simple and complex documents: headings, paragraphs, tables, merged cells, nested tables where present, bullet/numbered lists, page/section breaks, headers/footers, page numbers, fonts/styles, images, hyperlinks and long text. Retain a reference PDF/render for visual comparison.

## Test matrix

| DP ID | Scenario | Inputs / operation | Expected observation |
|---|---|---|---|
| DP-001 | DOCX generation baseline | Basic mapped template + content using PHPWord | Valid DOCX, expected sections/style/metadata, checksum and revision association |
| DP-002 | Complex table fidelity | Tables, merged cells, borders, widths, nested content | Layout/reading order preserved within documented limits |
| DP-003 | Header/footer/page setup | Headers, footers, logos if authorized, page numbers, margins | Correct page-level behavior; limitations recorded |
| DP-004 | Lists and numbering | Bullets, multilevel numbering, ordered lists | Numbering hierarchy remains understandable and stable |
| DP-005 | Page and section breaks | Long content and explicit breaks | Pagination/section formatting acceptable |
| DP-006 | Images and links | Authorized images and hyperlinks | Safe handling; correct scaling; no active content execution |
| DP-007 | DOCX import PHPWord reader | Representative Office Open XML document | Content structure and unsupported elements reported |
| DP-008 | Alternative import Mammoth.js | Same source corpus if primary reader inadequate | Comparative preservation/limitations; decision note before adoption |
| DP-009 | PDF preview | Render current saved revision to in-browser PDF using selected engine | Readable pages, correct layout, safe private retrieval |
| DP-010 | PDF engine comparison | Same corpus through candidate engines | Fidelity, fonts, CSS support, license, runtime and maintenance comparison |
| DP-011 | Output independence | DOCX succeeds/PDF fails and inverse | Separate statuses and retry behavior |
| DP-012 | Outdated artifact | Generate then edit new working revision | Earlier output remains linked to its original revision and is marked stale/outdated as designed |
| DP-013 | Storage failure | Block private storage/write | No false success; draft persists; artifact marked failure |
| DP-014 | Corrupt/malicious input | Invalid signature, MIME mismatch, oversized file, malformed DOCX | Reject safely; no parser crash or path exposure |
| DP-015 | Round-trip Umo content | Load/save/restore structured editor content | Content model remains stable; unsupported content is not silently lost |
| DP-016 | Historical metadata | Month/year and source version available/missing | Display supplied metadata only; missing values not fabricated |

## DOCX generation direction

PHPWord is primary. Exact PHPWord version, output profile and formatting limitations are not fixed yet. For DOCX import, evaluate PHPWord Word2007 Reader first; Mammoth.js second. Do not promote either import tool to “approved and tested” until the corpus tests and decision note are complete.

## PDF engine direction

No engine has been selected. Compare candidates only when real local environment and representative documents are available. Record license, rendering dependencies, pagination, fonts, tables, images, long-document performance, security, PHP/runtime compatibility, maintainability and deployment needs. Do not install a speculative PDF package during documentation-only handoff.

## Status

All DP cases are `NOT_EXECUTED`. PDF engine selection remains `OPEN-017`; storage provider/upload constraints remain `OPEN-010` and `OPEN-018`.
