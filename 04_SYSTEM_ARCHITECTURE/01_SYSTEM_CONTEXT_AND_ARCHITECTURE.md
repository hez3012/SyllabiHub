---
title: "System Context and Architecture"
status: "APPROVED_DIRECTION"
phase: "FoR + Capstone"
reviewed: "2026-11-29"
sources:
  - "SyllabiHub - Chapter 1 [Draft v5].pdf, pp. 1-6, 20-24"
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §3.7"
  - "SyllabiHub New Conversation Pack, 01_PROJECT_CONTEXT_AND_APPROVED_DECISION_BASELINE.md"
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md"
related:
  - "02_COMPONENTS_AND_RESPONSIBILITY_BOUNDARIES.md"
  - "03_DATA_FLOWS_AND_TRUST_BOUNDARIES.md"
  - "04_FRRS_INTEGRATION_BOUNDARY.md"
  - "05_AUTHENTICATION_HANDOFF_DESIGN.md"
---

# System Context and Architecture

## Context

SyllabiHub is a separate web application that complements the institutional FRRS. It receives identity, role-selection and academic-context authority from FRRS; it owns faculty drafting and processing; FRRS retains official submission and institutional approval. The Director's SyllabiHub review decision gates publication to the public catalogue. FRRS institutional approval, when it exists, is recorded as a separate fact.

```mermaid
flowchart LR
  Faculty[Faculty Member] -->|Login locally / choose role| FRRS[FRRS System]
  FRRS -->|Verified short-lived handoff - proposed contract| SH[SyllabiHub]
  SH -->|Authorized template retrieval| FRRS
  Faculty -->|Author, save, generate, confirm handoff| SH
  SH -->|Submission package / request| FRRS
  FRRS -->|Receipt, review, decision status| SH
  SH -->|Versions with a recorded review approval, not private| Public[Public Viewer]
  HAP[HAP] -->|Official master template management| FRRS
  Director[Dean / Director] -->|Institutional review / oversight| FRRS
  Director -->|Review decision on submitted syllabus| SH
  Admin[Authorized SyllabiHub Admin] -->|SyllabiHub roles/config/audit| SH
```

The flowchart shows intended responsibilities and interactions. It does not imply that the current FRRS source has the corresponding endpoints, webhooks, API, or data fields. Those remain unverified until actual authorized source is inspected (`OPEN-003` through `OPEN-005`, `OPEN-015`, `OPEN-025`).

## Logical components

1. **Entry/authentication boundary:** three homepage choices; secure FRRS handoff; SyllabiHub session establishment.
2. **Authorization boundary:** verified institutional context + SyllabiHub app permission decision + resource-level academic/ownership scope.
3. **Template integration:** FRRS source lookup/retrieval; SyllabiHub mapping representation; internal readiness lifecycle.
4. **Faculty workspace:** course/term workspace, editor, save/recovery, working revisions and search.
5. **Document processing:** readiness checks; PDF preview and DOCX generation tracked separately; private file storage.
6. **Submission orchestration:** faculty confirmation; package validation; FRRS handoff; receipt/decision synchronization.
7. **Public catalogue:** anonymous search, availability and access to published versions holding a recorded review approval.
8. **Maintenance and audit:** SyllabiHub-specific app permissions/configuration; event catalogue and restricted read access.

## Architectural constraints

- Separate app, database, environment, keys, session storage and cookies.
- No direct shared database or SyllabiHub tables inside FRRS.
- No Mock Integration Adapter.
- Laravel/PHP + MySQL + Blade/Bootstrap/Vanilla CSS/Alpine.js/Livewire direction.
- Umo Editor integration is gated by isolated POC.
- AI and full Dashboard remain Capstone-only.

## Proposed deployment topology

During FoR local development, the user-confirmed arrangement is two independent Laravel applications served with `php artisan serve`: FRRS at `http://localhost:8000` and SyllabiHub at `http://localhost:8001` (verify ports at runtime). Navigate within the same browser tab. Use `localhost` consistently; do not mix `localhost` and `127.0.0.1`. Browser cookies are not scoped by port, so set unique explicit cookie names (proposed `FRRS_SESSION` and `SYLLABIHUB_SESSION`) and retain separate APP_KEYs, session stores and databases. Do not switch this flow to Apache/vhosts without a new decision.

## Known limitations

No current SyllabiHub codebase, production endpoint specification, storage provider, PDF engine, deployment diagram or security assessment is attached. The local FRRS snapshot `FRRS(2).zip` at commit `8fe46d7` has been inspected; it contains `.env` and is not redistributed. This is a logical target architecture, not a verified as-built diagram.
