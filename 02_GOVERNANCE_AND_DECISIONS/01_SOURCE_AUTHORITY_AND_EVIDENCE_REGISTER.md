---
title: "Source Authority and Evidence Register"
status: "CONFIRMED"
phase: "FoR + Capstone"
reviewed: "2026-11-30"
sources:
  - "All source files listed in the package manifest and SHA-256 register"
  - "Documentation Blueprint Addendum UPDATED, 05_DOCUMENTATION_PREPARATION_SEQUENCE_AND_QUALITY_GATE.md"
related:
  - "02_APPROVED_DECISION_BASELINE.md"
  - "03_DECISION_LOG.md"
  - "04_OPEN_QUESTIONS_RISKS_AND_UNVERIFIED_ITEMS.md"
  - "07_AUTHENTICATION_AND_RBAC_DECISIONS_2026-11-30.md"
  - "../11_REFERENCE_MATERIALS/README.md"
---

# Source Authority and Evidence Register

## Authority hierarchy

1. **Frozen final research baseline:** Chapters 1–3 define research purpose, scope, respondent/evaluation approach and declared product expectations. They are not edited by this package.
2. **Latest explicit approved project decisions:** current New Conversation Pack and later decisions documented in the project context baseline govern technical direction, ownership and academic phase ordering.
3. **Verified local FRRS source snapshot:** `FRRS(2).zip`, branch `syllabihub-integration`, commit `8fe46d7`, is the current inspected local-fork evidence for code behavior. It contains `.env`, so it is not redistributed. Recheck the user's working checkout for drift before coding. This is not evidence of production behavior.
4. **Approved discussions:** B, C, D, E, F, H, I are supporting approved decisions, interpreted within newer directions.
5. **Discovery notes/transcripts/role how-to videos/client guide/preliminary analysis:** evidence of stakeholder context and historical workflow, not final API or code proof. The four role walkthrough videos were visually sampled at multiple points across their full timelines; no continuous audio transcription is claimed.
6. **Handoff v1:** preserved unchanged; use as decision history where not superseded.
7. **Legacy technical references:** historical guidance only; never override current approved direction.

## Inspected source inventory

| ID | Material | Inspection performed | Authority/use | Limitations |
|---|---|---|---|---|
| SRC-001 | Chapter 1 v5 PDF (27 pages) | Full text extracted/read; pages with framework/workflow inspected visually | Frozen study problem/scope, requirements, respondent scope, diagrams | The supplied v5 copy contains a contradictory sentence in §1.5; the user later supplied an updated excerpt correcting that passage. PDF is preserved unchanged. |
| SRC-002 | Chapter 2 v5 PDF (11 pages) | Full text and relevant page images read | Literature basis for EDMS, AI quality, ISO/IEC 25010:2023, TAM | Not an implementation/API source |
| SRC-003 | Chapter 3 v7 PDF (17 pages) | Full text and relevant page images read | Methodology, 65-person population, 39 faculty target, survey, tests, ethics, declared design | Does not define actual FRRS endpoint contracts |
| SRC-004 | Handoff v1 original ZIP | Archive inventory and all Markdown/context references inspected; relevant PDFs reviewed; four embedded how-to videos sampled | Original project history, decisions, approved records, discovery materials | Retained as historical; video review was sampled, not full playback |
| SRC-005..011 | Approved Discussions B, C, D, E, F, H, I | All seven PDFs inspected through text extraction and workflow sections | Approved source template sync, faculty workflow, revisions, AI, search, documents, evaluation | Must not override later academic phase decision |
| SRC-012 | New Conversation Pack ZIP | All four Markdown files read | Newest consolidated project context and local safety notes | Includes historical claims from earlier local source inspection; not a code snapshot |
| SRC-013 | Documentation Blueprint Addendum UPDATED ZIP | All nine Markdown files read | Detailed Handoff v2 architecture and quality gate | It specifies documentation; not a substitute for client/project decisions |
| SRC-014 | Conceptual Framework v6 PNG | Visually inspected | IPO + feedback framing | Research diagram, not system architecture |
| SRC-015 | Current Process Flowchart v3.5 PNG | Visually inspected | Historical manual workflow | Workflow baseline only |
| SRC-016 | Proposed Process Flowchart v5 Part 1 PNG | Visually inspected | Template setup, faculty workflow, AI advisory placeholder path, roles, source template readiness | AI branch is deferred in FoR by later approved phase gate |
| SRC-017 | Proposed Process Flowchart v5.1 Part 2 PNG | Visually inspected | Readiness, DOCX/PDF, handoff, FRRS review, public browsing | Flowchart does not prove APIs exist |
| SRC-018 | FRRS Meeting Notes PDF (5 pages) | Text extracted/read | Stakeholder discussion and ownership signals | Dated discovery record; not code truth |
| SRC-019..021 | 2026-11-09 transcripts Parts 1–3 | PDFs text-extracted/read | Detailed discovery discussions across template, access, maintenance, audit | Some transcription interpretation/terminology may vary |
| SRC-022..025 | Faculty, HAP, Super Admin, University Director how-to videos | All four videos visually reviewed through frames sampled at approximately two-second intervals across the full timeline: Faculty 137, HAP 151, Super Admin 126, Director 62 frames | Supplementary role-specific UI and visible workflow evidence | Visual review only; no continuous audio transcription; videos do not prove source routes, backend validation or actual permissions |
| SRC-026 | Client Interview Preparation Guide v2 PDF | Text extracted/read | Initial discovery question guide | Questions are not a client-approved answer set |
| SRC-027 | Preliminary Requirements Analysis PDF | Full text extracted/read | Candidate requirements and discovery synthesis | Explicitly preliminary; not final spec where newer approval differs |
| SRC-028 | FRRS AGENTS.md from V1 | Read and retained read-only | FRRS repository-specific safety/process context | Not copied as SyllabiHub root `AGENTS.md` |
| SRC-032 | User-supplied `FRRS(2).zip` | Read-only archive/Git metadata and source inspection at branch `syllabihub-integration`, commit `8fe46d7`; authentication routes/controllers/model/middleware/session/config/role guards reviewed | Actual local login and multi-role behavior; absence of SyllabiHub launch route; Admin/Director status update permission | Contains raw `.env`; values not copied; local fork only, not production; do not include archive in Handoff v2 |
| SRC-033 | User-supplied 2026-11-24 FRRS database backup `.sql.gz` | Schema and aggregate role assignment counts only; no user rows/PII/passwords/session payloads read into report | Structural existence of `users`, `roles`, `role_user`, `sessions`, `system_settings`, `audit_logs` and aggregate testing-data scale | Not included in package; 85 users, 89 role assignments, 4 multi-role accounts; not the academic respondent population |
| SRC-034 | User-supplied updated Chapter 1 Study Context and Participants screenshot | Text visually inspected | Latest respondent wording: faculty primary; students excluded; public UI technically tested; aligns with Chapter 3 | Screenshot is an excerpt, not a complete replacement Chapter 1 PDF; archived PDF remains unchanged |
| SRC-035 | Four embedded FRRS role walkthrough videos in Handoff v1 | Full-timeline visual review using approximately two-second frame sampling; 476 frames total across Faculty, HAP, Super Admin and Director recordings | Role-specific FRRS UI and visible workflow evidence | Visual evidence only; narration was not continuously transcribed and backend behavior must be verified from source |
| SRC-029..031 | Two Comprehensive Technical Reference PDFs and Revised Scope Guide | Retained and inspected as historical context | Decision evolution/history | Superseded directions must not be revived |

## Missing or only partially inspected sources

- **FRRS source available, but not sanitized:** the user supplied `FRRS(2).zip`; it was inspected read-only at branch `syllabihub-integration`, commit `8fe46d7`. It contains a raw `.env` and is therefore intentionally not redistributed in Handoff v2. The user confirms the IDP API/configuration values were deliberately omitted from that local `.env`; no live institutional IDP calls were made. OpenCode must inspect the user's current local checkout and compare its branch/commit/working tree against this snapshot before implementation. This archive is evidence of a local fork snapshot, not production.
- **Not required:** `syllabihub-frontend-redesign (1).md` was not supplied and the user has clarified that it is not needed. Current approved UI docs remain the active reference.
- **Partial:** all four role how-to videos were visually reviewed across their full timelines using approximately two-second frame sampling. The role workflows and visible screens are documented, but the narration was not continuously transcribed and video screens do not establish backend route behavior.
- **Partial:** the database backup was inspected structurally and in aggregate only; no personal user rows, credentials, session payloads or raw data are included in Handoff v2.
- **Not provided:** current SyllabiHub source repository, actual dependency manifests, local SyllabiHub `.env` template/database schema, PDF engine choice, storage provider selection, final Umo PoC evidence, and the newly agreed FRRS-to-SyllabiHub handoff route contract. These remain discovery/design tasks.
- **Excluded:** Capstone Defense Presentation draft; it is expressly disregarded by current context and not a source for requirements.

## Evidence discipline

Use manuscript citations as `Chapter 1 v5 PDF, p. 22, §1.5`. Use approved discussion citations with exact discussion filename and page where a decision is cited. Use repository source citations only after inspecting the live local checkout or an authorized source export; cite exact relative path, symbol/method and revision/branch. For current reviewed evidence cite `FRRS(2).zip`, branch `syllabihub-integration`, commit `8fe46d7`, and exact source path/symbol. Recheck the working tree before implementation. Do not cite this package as evidence of implementation. See `04_OPEN_QUESTIONS_RISKS_AND_UNVERIFIED_ITEMS.md` for unresolved matters.


## Latest user-confirmed decisions through 2026-11-30

The 30 November discussion record `07_AUTHENTICATION_AND_RBAC_DECISIONS_2026-11-30.md` records the latest approvals: two separate project folders/repositories; Sequence 01 folder + documentation-only Git baseline; three homepage entries; Entry A/Entry B same-tab FRRS handoff; static FoR IDP entry; public access only for FRRS-approved and publicly eligible documents; one-time authorization code with state and PKCE; separate sessions with FRRS-dependent validity and FRRS-controlled revocation; selected FRRS role maps directly to the SyllabiHub profile/authority; per-profile configurable permission checklists; Super Admin-only global checklist editing; bounded delegated Admin account overrides; protected Super Admin governance; and independent SyllabiHub Maintenance and Audit Trail. Exact route schemas, checkbox grants, override conflict rules, delegation details and operational values remain documented as open/proposed where appropriate.
