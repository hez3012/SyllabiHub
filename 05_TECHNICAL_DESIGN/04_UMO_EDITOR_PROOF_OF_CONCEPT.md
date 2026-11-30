---
title: "Umo Editor Proof of Concept"
status: "APPROVED_DIRECTION"
phase: "FoR M2"
reviewed: "2026-11-29"
sources:
  - "SyllabiHub New Conversation Pack, 01_PROJECT_CONTEXT_AND_APPROVED_DECISION_BASELINE.md"
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §3.7"
  - "Approved Discussion C and D"
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md"
related:
  - "03_FRONTEND_ARCHITECTURE.md"
  - "07_DOCUMENT_PROCESSING_AND_VERSIONING.md"
  - "../08_TESTING_AND_QUALITY/04_DOCUMENT_PROCESSING_TEST_MATRIX.md"
  - "../02_GOVERNANCE_AND_DECISIONS/04_OPEN_QUESTIONS_RISKS_AND_UNVERIFIED_ITEMS.md"
---

# Umo Editor Proof of Concept

## Decision status

Umo Editor is the selected primary editor candidate and replaces earlier Tiptap direction (`DEC-027`, `DEC-032`). The POC is a validation gate, not evidence that Umo is already integrated. Do not silently replace Umo if the POC has issues; document the evidence and seek an explicit new decision.

## POC goal

Prove that a Vue-based Umo editor can be deployed/embedded in a controlled iframe within the Laravel Blade/Livewire application without destabilizing the main frontend, while correctly saving/restoring structured syllabus content and meeting security/accessibility expectations.

## POC scope

- One isolated test route/page and a small representative syllabus template.
- Editor initialization with a predefined, non-confidential sample document.
- Load/serialize/restore document content.
- Host-to-iframe and iframe-to-host message exchange.
- Autosave simulation to a local test endpoint or approved isolated mock of the host persistence boundary only for editor POC; this is not the rejected FRRS Mock Integration Adapter.
- Strict message-origin/source validation, schema/version validation and size limits.
- Keyboard navigation, focus behavior, basic responsive behavior and browser compatibility checks.
- Export/round-trip experiment sufficient to assess DOCX/document model feasibility.

## Word-like feature scope (realistic, to verify in the POC)

The workspace should feel Word-like, but a free editor cannot match Microsoft Word. The split below is the working model; every row is confirmed or corrected by the POC.

| Capability | Editor (Umo) | Handled elsewhere |
|---|---|---|
| Headings, bold/italic/underline, color, highlight | expected | — |
| Alignment, lists, indentation | expected | — |
| Tables, merged cells, row/column operations | expected | — |
| Images, links, horizontal rules | expected | — |
| Undo/redo, basic find | expected (limited) | — |
| Page size, margins, orientation | no | PHPWord course template |
| Headers, footers, logos, page numbers | no | PHPWord course template |
| Track changes, comments, review mode | no | out of scope |
| Mail merge, fields, automatic TOC | no | out of scope |
| Precise pagination / section breaks | limited | template + generation |
| DOCX generation | no | server-side PHPWord |

Unsupported Word features are documented in the UI where relevant. They are never simulated.

**Shell direction (`DEC-111`):** the workspace should feel like Google Docs — a document list, then an editor shell with a title bar, a compact toolbar, a centered page canvas and a persistent save state. The shell may include familiar affordances (document name, last edited, share/context chip) even when the underlying editor is narrower, provided nothing promises a feature that does not work.

**Security gate (`DEC-115`):** integration is blocked until the POC proves origin isolation, minimal sandbox, exact `postMessage` origin/source/schema/size checks, server-side sanitization, restrictive CSP, no tokens or direct authenticated API calls inside the iframe, and passing XSS / origin-spoof / oversized-message tests.

## Required evidence

| Area | Evidence to collect | Go/no-go criterion |
|---|---|---|
| Version and license | Exact Umo release, license text, dependency versions, official project URL and date inspected | License is suitable and dependencies are acceptable |
| Maintenance | Release cadence/activity, issue response, security posture | Project risk is acceptable or owner approves known risk |
| Vue build integration | Reproducible isolated build artifact and deployment path | Can be maintained without loading conflicting framework runtime into Blade unnecessarily |
| Iframe hosting | CSP, sandbox attributes, allowed origin and cookie assumptions | Host can constrain iframe without breaking required functionality |
| postMessage | Typed/versioned message allow-list; check exact origin and `event.source` | Unexpected origin/source/schema rejected |
| Serialization | Load/save/restore representative content deterministically | Round-trip has acceptable structural/content preservation |
| Autosave | Host acknowledgement, retry, offline/error indicator | Never reports save success before host acknowledgment |
| Security | Sanitization, untrusted HTML boundary, no authority in iframe | Server validates/sanitizes and host controls identity/permissions |
| Accessibility | Keyboard, focus, screen reader semantics, contrast | No blocking issues in required editor actions |
| Responsive | Desktop/tablet/mobile viewport checks | Editor remains usable for agreed target devices |
| Browser support | Agreed browser versions | Supported target set passes |

## Message contract (proposed, not final)

Use an explicitly versioned message envelope with an allow-listed `type`, bounded `payload`, monotonic/unique `message_id` where needed and a correlation reference. Candidate events: `EDITOR_READY`, `CONTENT_CHANGED`, `SAVE_REQUESTED`, `SAVE_RESULT`, `LOAD_DOCUMENT`, `RESTORE_DOCUMENT`, `EDITOR_ERROR`. Do not send bearer tokens, authorization codes, user secrets or unrestricted permission claims. The host must validate origin, source, schema, message size and the current workspace/revision context before processing. Exact shape is set only after PoC.

## POC acceptance gate

A decision note must summarize exact Umo version/license/source, build approach, iframe/CSP rules, message contract, document fidelity findings, browser/accessibility tests, limitations, and recommendation. No full workspace/editor implementation begins until user reviews and approves POC findings. See `OPEN-008`.

## POC status (2026-12-02): `NOT_EXECUTED`

The isolated Umo proof of concept has not been executed. Umo is not installed and adding it requires
an authorized dependency installation plus the Stage 5 review gate (`OPEN-008`). The local workspace
therefore uses an interim, server-sanitized contenteditable editor for draft persistence, autosave,
revisions and DOCX output. Umo remains the approved primary editor; the interim surface must not be
presented as Umo integration.