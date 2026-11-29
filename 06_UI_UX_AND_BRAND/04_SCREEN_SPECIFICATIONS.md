---
title: "Screen Specifications"
status: "APPROVED_DIRECTION"
phase: "FoR M1/M2"
reviewed: "2026-11-30"
sources:
  - "SyllabiHub - Chapter 1 [Draft v5].pdf, pp. 1-6, 13-14, 17, 20-24"
  - "Proposed Process Flowchart v5 Part 1 PNG and v5.1 Part 2 PNG"
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.1-3.3"
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md"
related:
  - "03_INFORMATION_ARCHITECTURE_AND_NAVIGATION.md"
  - "05_RESPONSIVE_ACCESSIBILITY_AND_UI_STATES.md"
  - "../03_REQUIREMENTS_AND_WORKFLOWS/01_FUNCTIONAL_REQUIREMENTS.md"
---

# Screen Specifications

The screen list below describes target FoR screens. It is not a claim that any screen exists in source code. Role visibility and precise fields must be finalized against the RBAC matrix.

| UI ID | Screen | Main content/actions | Required states / guardrails | Linked FR |
|---|---|---|---|---|
| UI-001 | Homepage / access chooser | Brand header and exact three buttons: `Login Locally via FRRS`, `Login SyllabiHub via FRRS (IDP)`, `Public View Access` | Public/unauthenticated; no password collection; local path stays same-tab; IDP path is static/inactive in FoR | FR-001, FR-002, FR-003 |
| UI-002 | FRRS local login return | Same-tab redirect to local FRRS login; after authentication and role selection, return to SyllabiHub through verified handoff | Loading, role selection, expired/invalid handoff, safe failure; no new tab, popup, identity leak or unverified role fallback | FR-002, FR-005 |
| UI-003 | IDP entry choice | `Login SyllabiHub via FRRS (IDP)` static/inactive control | No click-through, redirect, fetch/XHR, or live IDP request during FoR | FR-003 |
| UI-004 | Public catalogue landing | `Public View Access` opens search by course subject/title; filters where approved | No login; no private metadata | FR-004 |
| UI-005 | Verified session landing | Show authenticated identity/context summary using safe display | No raw claims/token; role/context failure | FR-005 |
| UI-006 | Assigned course/term workspace list | Assigned course/term rows, template readiness, working doc status | Empty/error/unassigned; no other faculty drafts | FR-006 |
| UI-007 | Template retrieval/readiness details | Source template name/version, internal mapping/readiness | Source official status distinct from internal readiness | FR-007 |
| UI-008 | Template mapping preview | Umo-compatible representation preview and mapping errors | Do not expose edit to faculty without permission | FR-008 |
| UI-009 | Internal readiness administration | Lifecycle, validation results and action | Authorized admin only; every transition validated/audited | FR-009 |
| UI-010 | Create/open working document | Confirm course/term/source template and create | No implicit submission; avoid duplicate workspaces | FR-010 |
| UI-011 | Faculty editor | Umo editor canvas, course context, Save Now, save state | Loading/dirty/saving/saved/error; secure iframe | FR-011 |
| UI-012 | Autosave state indicator | Last acknowledged save and pending/error status | Never show saved before server acknowledgment | FR-012 |
| UI-013 | Manual save confirmation | Save Now action and acknowledgment | Validation/conflict/failure | FR-013 |
| UI-014 | Revision history | Checkpoint list with author/time/source | Current vs historical clearly distinguished | FR-014 |
| UI-015 | Revision compare | Side-by-side/diff view for selected revisions | Access checked for both revisions; large-doc handling | FR-015 |
| UI-016 | Restore revision confirmation | Preview chosen source; restore to new revision | Explicit confirmation; no historical overwrite | FR-016 |
| UI-017 | Search/discovery | Keyword, filters, sort, role-aware results | No result leakage; empty/error/partial | FR-017 |
| UI-018 | Readiness check result | Pass/fail rule list and actionable issues | Revision-specific; internal checks clearly labelled | FR-018 |
| UI-019 | PDF preview | Browser display/preview, page nav, failure notice | Private until approved; no inline untrusted HTML | FR-019 |
| UI-020 | DOCX output/download | Generate, inspect/download and status | Successful storage required before handoff | FR-020 |
| UI-021 | Format status panel | Separate PDF and DOCX status and source revision | No combined ambiguous status | FR-021 |
| UI-022 | Submit confirmation | Display target, revision, DOCX artifact and user confirmation | Hand-off action disabled unless prerequisites pass | FR-022 |
| UI-023 | Handoff status timeline | Attempt, pending, receipt and safe retry state | Attempt != receipt != approval | FR-023 |
| UI-024 | Official review outcome | FRRS-confirmed receipt/review/approve/decline status | Source/correlation reference; no locally invented approval | FR-024 |
| UI-025 | Approved version history sync | Current/historical approved records | Show only synced authoritative eligible versions | FR-025 |
| UI-026 | Public search results | Course record + approved file availability | Course may exist without file | FR-026 |
| UI-027 | Public version selector/viewer | Current/historic selection, preview/download | Only approved+eligible files | FR-027 |
| UI-028 | Public unavailable notice | “No approved syllabus currently available.” + back/search | No private explanation or draft reference | FR-028 |
| UI-029 | Role permission defaults | Role list, modules, actions | Server authorization and audit | FR-029 |
| UI-030 | Individual overrides | Account selection and override actions | Admin delegation limit, precedence, audit | FR-030 |
| UI-031 | Maintenance home | SyllabiHub-owned app settings/permission area | No FRRS user/role/template CRUD | FR-031 |
| UI-032 | SyllabiHub audit list | Filtered event metadata | Restricted permission; no secrets/content | FR-032 |
| UI-033 | Read-only oversight view | Authorized limited activity/status summary | No draft content unless separately approved | FR-033 |
| UI-034 | Failure/retry state | Clear cause, retry eligibility and retained work | Retry must not duplicate; no loss | FR-034 |
| UI-035 | Archive/withdraw state | Historical reference / public unpublish if approved | Keep lineage; retention policy open | FR-035 |
| UI-036 | Access denied | Safe denial message and next action | No internal stack or permission-detail leakage | FR-036 |
| UI-037 | Document provenance panel | Source template, working revision, generated file, handoff refs | Correct lineage separation | FR-037 |
| UI-038 | Public negative state | Denied private/draft route | Do not reveal resource existence unnecessarily | FR-038 |
| UI-039 | Historical metadata display | Version month/year and format availability | Do not invent missing metadata | FR-039 |
| UI-040 | Environment/app boundary admin notice | No shared DB setting visible or editable | App data stays isolated | FR-040 |
| UI-041 | Session status / logout | Current app logout and expiration feedback | Separate app session handling | FR-041 |
| UI-042 | FRRS integration error | Safe integration unavailable/contract error | No mock state disguised as real response | FR-042 |
| UI-043 | Basic FoR post-login navigation | Assigned workspace shortcut and module entry | Not full Dashboard; no fake metrics | FR-043 |
| UI-044 | FRRS authenticated sidebar launch item `Enter to SyllabiHub` | Show for an eligible selected FRRS role; same-tab handoff; no homepage | Visibility is convenience only; SyllabiHub validates server-side | FR-044 |
| UI-045 | Conditional FRRS login return | FRRS dashboard for direct login; SyllabiHub return only for valid pending SH launch | Reject unregistered return URLs/open redirects | FR-045 |
| UI-046 | Active institutional role indicator | Display the mapped role corresponding to the verified FRRS selected role | No SyllabiHub role selector; display label is not authorization | FR-046 |
| UI-047 | Authenticated SyllabiHub top/navigation action | `Go back to FRRS` | No normal SH Logout; action only navigates and does not revoke | FR-047 |
| UI-048 | Role checklist and context-scoped override administration | Predefined permission checklist per mapped role; context-specific overrides | No role picker or per-person profile assignment; show management controls only to the mapped Super Admin, with bounded override controls for explicitly delegated Admin | FR-048 |
| UI-049 | Global role checklist editor | Category and module/action checkboxes for Faculty, Admin, Director and Super Admin profiles | Only mapped Super Admin can save global defaults; display before/after diff and confirm; protect required governance permissions; audit all changes | FR-049 |
| UI-050 | Individual account override management | Exact external identity + selected FRRS role context + permission keys | Super Admin by default; Admin only with explicit bounded delegation; no self-escalation; no global checklist changes | FR-050 |
| UI-C01 | Capstone full Dashboard | Approved role-specific metrics/charts | Capstone only; no invented metrics | FR-C01 |
| UI-C02–C05 | Capstone AI advisory UI | Four capability request/result/review surfaces | Capstone only; user retains choice | FR-C02–C05 |

## Common screen rules

Every screen must define the authorized actor, data source, main action, read/write boundary, loading/empty/error state, validation feedback, responsive behavior, keyboard/focus behavior and linked test ID. Avoid exposing raw IDs/paths unless useful and authorized. Do not render external document content through unsafe HTML without sanitization.
