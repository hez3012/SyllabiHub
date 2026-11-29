---
title: "SyllabiHub Handoff v2"
status: "READY_FOR_OPENCODE_SEQUENCE_01"
phase: "FoR + Capstone"
reviewed: "2026-11-30"
sources:
  - "Documentation Blueprint Addendum UPDATED, complete nine-file Markdown set"
  - "Final Chapters 1–3 PDFs and latest user-supplied Chapter 1 participant excerpt"
  - "Handoff v1 original ZIP and New Conversation Pack original ZIP"
  - "FRRS(2).zip local source snapshot and 2026-11-24 FRRS staging database backup (inspected, not redistributed)"
  - "Four FRRS role walkthrough videos"
related:
  - "00_START_HERE.md"
  - "AGENTS.md"
  - "FIRST_OPENCODE_SEQUENCE_01.md"
  - "PACKAGE_MANIFEST.md"
  - "SOURCE_INSPECTION_REPORT.md"
  - "QUALITY_GATE_REPORT.md"
---

# SyllabiHub Handoff v2

Handoff v2 is the development-focused operating documentation for **SyllabiHub: A Centralized Syllabus Management System with AI-Assisted Authoring and Analysis for PUP-Taguig**. It is a new, separate package from Handoff v1. It is not application source code and is not evidence that any feature has been implemented.

## Start here

1. Read [`00_START_HERE.md`](00_START_HERE.md) for status and mandatory reading order.
2. Follow the SyllabiHub-specific root [`AGENTS.md`](AGENTS.md); it is binding for OpenCode inside this project.
3. Review [`SOURCE_INSPECTION_REPORT.md`](SOURCE_INSPECTION_REPORT.md), the [decision baseline](02_GOVERNANCE_AND_DECISIONS/02_APPROVED_DECISION_BASELINE.md), the [30 November authentication/RBAC decision record](02_GOVERNANCE_AND_DECISIONS/07_AUTHENTICATION_AND_RBAC_DECISIONS_2026-11-30.md), and the [requirements traceability matrix](03_REQUIREMENTS_AND_WORKFLOWS/05_REQUIREMENTS_TRACEABILITY_MATRIX.md).
4. For the first OpenCode action, use [`FIRST_OPENCODE_SEQUENCE_01.md`](FIRST_OPENCODE_SEQUENCE_01.md). It creates the separate project folder and local Git baseline only; it does not scaffold Laravel or implement features.
5. Review [`QUALITY_GATE_REPORT.md`](QUALITY_GATE_REPORT.md) and [`PACKAGE_MANIFEST.md`](PACKAGE_MANIFEST.md) for package contents and verification results.

## Package map

| Path | Responsibility |
|---|---|
| `01_PROJECT_CONTEXT/` | Project overview, academic phases, scope, actors and glossary |
| `02_GOVERNANCE_AND_DECISIONS/` | Source authority, decision baseline/log, open items, change control and dated decision records |
| `03_REQUIREMENTS_AND_WORKFLOWS/` | Functional/non-functional requirements, rules, workflows, traceability, RBAC, Maintenance and Audit |
| `04_SYSTEM_ARCHITECTURE/` | System boundaries, FRRS integration, authentication, sessions, RBAC, audit and recovery |
| `05_TECHNICAL_DESIGN/` | Stack, Laravel organization, frontend, Umo POC, database, documents, API contracts and Capstone designs |
| `06_UI_UX_AND_BRAND/` | Brand, design tokens, navigation, screens, responsive/accessibility and UI acceptance |
| `07_SECURITY_AND_PRIVACY/` | Threat model, data/retention, secrets, file security and audit protection |
| `08_TESTING_AND_QUALITY/` | Test strategy, acceptance matrix, FRRS/auth, document and UI test plans |
| `09_DEVELOPMENT_OPERATIONS/` | Local setup, Git, OpenCode workflow, dependency, logging, backups and Sequence 01 bootstrap |
| `10_ROADMAP_AND_HANDOVER/` | FoR implementation, Capstone continuation, transition and release gates |
| `11_REFERENCE_MATERIALS/` | Frozen manuscripts, source/approved records, diagrams, videos and unchanged historical archives |

Root `AGENTS.md` contains operational rules; detailed specifications live in their subject folders. Do not consolidate or replace the subject documentation with a generic overview.

## Current state and first sequence

- Handoff v2 is prepared for OpenCode Sequence 01.
- SyllabiHub does not yet have an application scaffold or a GitHub repository. Sequence 01 establishes the separate local project folder and local Git documentation baseline.
- Existing FRRS remains in its own folder and repository. It is not moved or nested into SyllabiHub.
- Proposed SyllabiHub folder: `C:\Laravel-Projects\SyllabiHub`, as a sibling to the existing `C:\Laravel-Projects\FRRS`; OpenCode must verify the actual paths before acting.
- The two applications are planned to run independently through `php artisan serve` on FRRS port 8000 and SyllabiHub port 8001, subject to local environment verification in a later sequence.
- A GitHub remote named `SyllabiHub` with Private visibility is recommended, but the exact owner/name/visibility must be confirmed before remote creation or push.
- Sequence 01 does not run Laravel scaffolding, Composer/npm installs, database setup, migrations or feature coding. It must not modify FRRS.

## Academic phase boundary

FoR includes Module 1 (Log In, RBAC/Roles and Permissions, Maintenance, Audit Trail) and Module 2 (System Process). Capstone includes Module 3 (full Dashboard, including AI Integration). The full Dashboard and all SyllabiHub AI provider, prompt, inference, schema, dependency and UI implementation are deferred to Capstone. Basic navigation, access choices, security/session notices and the workspace entry required by FoR are not the full Dashboard. Preserve FRRS's existing OpenAI integration.

## Source authority and status labels

Use this source hierarchy: (1) frozen final Chapters 1–3 for research scope and methodology; (2) latest explicit user-approved decisions and this decision baseline for product/technical direction; (3) inspected local FRRS source snapshot for the exact behavior of that snapshot only; (4) approved discussion records and current process diagrams within their scope; (5) meeting/discovery notes and walkthrough videos as supporting workflow evidence; (6) Handoff v1 as unchanged historical context; and (7) legacy technical references only where not superseded. The current local FRRS working checkout must be rechecked against the inspected snapshot before implementation.

Status labels follow the blueprint standard:

- `CONFIRMED`: directly verified from a source or explicitly confirmed current state.
- `APPROVED`: explicit requirement/decision to follow.
- `APPROVED_DIRECTION`: approved direction; exact technical detail still needs validation.
- `PROPOSED`: recommendation not yet binding without approval.
- `UNVERIFIED`: not checked against primary evidence; verify before high-impact use.
- `UNRESOLVED`: no decision or insufficient evidence; do not guess.
- `DEFERRED_CAPSTONE`: deliberately postponed to Capstone, not cancelled.
- `SUPERSEDED` / `REJECTED`: historical only; do not follow as current instructions.
- `IMPLEMENTED_UNVERIFIED`, `TESTED_PASS`, `TESTED_FAIL`: use only with implementation or executed test evidence. No SyllabiHub test is currently represented as passed.

Reference and legacy files are evidence, not automatically active instructions. When a historical source conflicts with a later approved decision, follow the current decision baseline and record the conflict; never silently rewrite the frozen source.

## Key current decisions

FRRS is the sole institutional identity/authentication and selected-role authority. The explicitly selected FRRS role maps directly to the corresponding SyllabiHub profile (`faculty` → Faculty, `admin` → Admin, `director` → Director, `superadmin` → Super Admin); no second role picker or manual per-user SyllabiHub role assignment exists. Each mapped profile has its own predefined configurable permission checklist. Only mapped Super Admin edits global role-default checklists; Admin may manage individual overrides only under explicit, bounded Super Admin delegation. Overrides are scoped to stable external identity + selected FRRS role context.

FRRS and SyllabiHub retain separate folders, repositories, databases, application keys, session stores and cookie names. The local same-tab Entry A/Entry B handoff uses the approved OAuth-style `state` + PKCE + single-use code direction, but exact routes/payload/revocation contract must be derived from the current FRRS checkout and approved before implementation. FRRS logout revokes linked SyllabiHub authentication. The SyllabiHub authenticated shell offers `Go back to FRRS`, not a normal Logout button. Public catalogue access is anonymous and limited to FRRS-approved, publicly eligible versions.

## First OpenCode action

Use [`FIRST_OPENCODE_SEQUENCE_01.md`](FIRST_OPENCODE_SEQUENCE_01.md). It creates the separate SyllabiHub local folder, extracts this documentation tree at the project root, initializes a local `main` branch, and prepares a documentation-only initial commit after the user reviews the staged scope. It must not scaffold Laravel or modify FRRS. GitHub remote creation/push remains gated by explicit owner/name/Private confirmation.

See the [source inspection report](SOURCE_INSPECTION_REPORT.md), [package manifest](PACKAGE_MANIFEST.md), and [quality-gate report](QUALITY_GATE_REPORT.md) for evidence and limitations.
