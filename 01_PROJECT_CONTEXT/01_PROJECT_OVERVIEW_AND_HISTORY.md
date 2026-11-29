---
title: "Project Overview and History"
status: "CONFIRMED"
phase: "FoR + Capstone"
reviewed: "2026-11-29"
sources:
  - "SyllabiHub - Chapter 1 [Draft v5].pdf, pp. 1-2, 18-24"
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.1-3.2 and 3.7"
  - "SyllabiHub New Conversation Pack, 01_PROJECT_CONTEXT_AND_APPROVED_DECISION_BASELINE.md"
  - "SyllabiHub Research Handoff v1, 02_PROJECT_ORIGIN_AND_TIMELINE.md"
related:
  - "02_ACADEMIC_PHASES_AND_MODULE_REQUIREMENTS.md"
  - "03_SCOPE_AND_SYSTEM_BOUNDARIES.md"
  - "../02_GOVERNANCE_AND_DECISIONS/01_SOURCE_AUTHORITY_AND_EVIDENCE_REGISTER.md"
---

# Project Overview and History

## Product identity

**Formal title:** SyllabiHub: A Centralized Syllabus Management System with AI-Assisted Authoring and Analysis for PUP-Taguig.

SyllabiHub is a faculty-oriented syllabus preparation workspace intended to complement—not replace—the Polytechnic University of the Philippines–Taguig Faculty Reportorial Requirements System (FRRS). It addresses the preparation stage that precedes official institutional submission: retrieval of the relevant approved source template, faculty authoring, working revision management, document preparation, and controlled submission handoff. FRRS continues to own official institutional records, submission, review and approval.

## Existing context

Chapter 1 describes the former Google Drive–Messenger workflow: HAP maintained a shared folder with course templates and completed syllabi; faculty downloaded a template, edited it in Word or Google Docs, and uploaded the completed syllabus; the Dean/Director reviewed submissions and sent revision comments through Messenger; faculty repeatedly downloaded, revised and re-uploaded. FRRS existed as an institutional platform but had not fully replaced the described process at the point captured by the manuscript (Chapter 1, pp. 1-2).

FRRS discovery discussions and walkthrough materials demonstrate a range of institutional modules and role-specific screens. They are evidence of historical process context, not a substitute for present-day source inspection. The FRRS repository policy has its own identity, environment and code-change constraints; it is included as a read-only reference.

## Project direction

The intended response is a separate SyllabiHub application with FRRS-authoritative identity and institutional context. Faculty are directed from FRRS or enter through the approved local authentication path; SyllabiHub supplies the authoring workspace and records a faculty-initiated handoff. The system also includes an unauthenticated public catalogue for current and previous officially approved syllabus versions that are public-eligible.

## Decision evolution that matters to development

- SyllabiHub must use the actual authorized FRRS codebase and real integration behavior for local validation. A Mock Integration Adapter was explicitly rejected.
- The primary editor direction changed from earlier Tiptap discussion to Umo Editor, subject to an isolated POC.
- The SyllabiHub frontend direction is Blade, Bootstrap, Vanilla CSS, Alpine.js and Livewire—not FRRS's React/Inertia/Tailwind frontend.
- FRRS remains the start/identity context; SyllabiHub is not a separate institutional login product.
- The academic phase clarification reorders implementation: FoR Modules 1–2 first; full Dashboard and SyllabiHub AI are Capstone-only.

## Current state for this handoff

Only documentation preparation and read-only FRRS source inspection have been performed. Handoff v1 and the supplied research PDFs remain unchanged. The user supplied `FRRS(2).zip`, inspected at local fork branch `syllabihub-integration`, commit `8fe46d7`; no SyllabiHub launch/handoff route exists in that snapshot. The archive contains raw `.env` and is not included in Handoff v2. No production behavior is claimed. Current SyllabiHub repository path/branch still needs to be supplied/verified in OpenCode discovery.
