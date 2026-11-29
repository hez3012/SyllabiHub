---
title: "Open Questions, Risks and Unverified Items"
status: "UNRESOLVED"
phase: "FoR + Capstone"
reviewed: "2026-11-30"
sources:
  - "Final Chapters 1–3 PDFs"
  - "SyllabiHub New Conversation Pack, all four Markdown files"
  - "Handoff v1, 08_OPEN_ITEMS_AND_DEFERRED_MATTERS.md and 09_LEGACY_REFERENCE_CONFLICTS.md"
  - "Documentation Blueprint Addendum UPDATED, 03_REQUIREMENTS_TRACEABILITY_AND_PHASE_GATES.md"
related:
  - "01_SOURCE_AUTHORITY_AND_EVIDENCE_REGISTER.md"
  - "03_DECISION_LOG.md"
  - "../03_REQUIREMENTS_AND_WORKFLOWS/05_REQUIREMENTS_TRACEABILITY_MATRIX.md"
  - "../10_ROADMAP_AND_HANDOVER/04_FoR_TO_CAPSTONE_HANDOVER_CHECKLIST.md"
---

# Open Questions, Risks and Unverified Items

Do not silently decide these items. They are recorded with a next verification action. “Owner” means the party expected to provide evidence/approval; implementation ownership is not assumed.

## Open items

| ID | Item | Status / impact | Next verification action | Owner / dependency |
|---|---|---|---|---|
| OPEN-001 | Earlier Chapter 1 v5 PDF contains outdated respondent wording; user supplied a corrected Study Context and Participants excerpt stating 64 faculty + 1 HAP population, faculty primary respondents, students excluded and public functions technically tested. | `RESOLVED_FOR_SCOPE_CLARIFICATION`; the screenshot aligns with Chapter 3 §§3.2.2–3.2.3. The earlier PDF remains frozen and unchanged. | Use the updated excerpt as the latest wording for this passage. Obtain the complete corrected Chapter 1 PDF when available; do not alter the archived v5 PDF. | User / researcher |
| OPEN-002 | FRRS expansion differs across source materials: final chapters use “Faculty Reportorial Requirements System”; older materials sometimes singular “Requirement”. | `UNRESOLVED` terminology conflict. | Use formal Chapter 1/2/3 expansion in new docs; confirm official institutional system name at next client/FRRS review. | Institutional owner |
| OPEN-003 | Local FRRS source snapshot availability and provenance. | `RESOLVED_FOR_LOCAL_DISCOVERY`: `FRRS(2).zip` inspected read-only at branch `syllabihub-integration`, commit `8fe46d7`. Archive contains raw `.env` and is not safe to redistribute in Handoff v2. Local source behavior is not production behavior. | OpenCode must compare the user's current local checkout with this commit and report drift before implementation. Never copy the raw source archive or `.env` into Handoff v2. | User / OpenCode |
| OPEN-004 | New local FRRS-to-SyllabiHub launch, callback, authorization-code issue/redemption routes and exact contract. | `PARTIALLY_RESOLVED`; route does not exist in reviewed snapshot. Same-tab dual entry, authorization-code, OAuth-style state, PKCE, explicit selected-role mapping and FRRS-owned identity are approved. Exact endpoints/schema/client authentication remain unimplemented. | Recheck current checkout; produce route/controller/middleware and data contract proposal for both repositories; obtain technical approval before changes. | User + OpenCode + FRRS owner |
| OPEN-005 | Future institutional IDP configuration and Capstone activation. | `DEFERRED_CAPSTONE`; local `.env` intentionally omits the `IDP_*` variables. FoR IDP button remains static; no live provider calls. | Restore provider configuration only in Capstone after institutional authorization; verify protocol, secrets, callback, scopes and claims then. Do not test live IDP now. | Institution / FRRS owner |
| OPEN-006 | Detailed SyllabiHub Maintenance configuration fields, authorization, schedule semantics and bypass behavior. | `PARTIALLY_RESOLVED`; independent Workspace Maintenance, Workspace Read-only Mode, Public Catalogue Maintenance, scheduling, notices and authorized bypass are approved directions. FRRS Maintenance remains separate. | Define exact states, schedule/time zone, overlap/emergency behavior, bypass permissions, maintenance-page behavior and tests without touching FRRS-owned maintenance. | User + OpenCode + HAP as needed |
| OPEN-007 | Detailed permission checklist contents and override precedence for the mapped SyllabiHub roles. | `PARTIALLY_RESOLVED`; role mapping is approved: `faculty`→Faculty, `admin`→Admin, `director`→Director, `superadmin`→Super Admin. Each mapped role has a configurable predefined checklist; individual overrides are scoped to identity + selected FRRS role. Exact grants and allow/deny precedence remain open. | Continue RBAC discussion: define module/action checklist per role, whether overrides are allow/deny/both, precedence and delegation ceiling. | User + OpenCode/security owner |
| OPEN-008 | Umo Editor current version/license/maintenance/dependency compatibility and iframe POC outcome. | `APPROVED_DIRECTION`, not proven. | Inspect official upstream project/license/releases; build isolated POC only after implementation approval; document browser/accessibility evidence. | Developer + project owner |
| OPEN-009 | DOCX import implementation and required fidelity boundary. | `UNRESOLVED` beyond candidate ranking. | Evaluate PHPWord Word2007 Reader, then Mammoth.js with representative source templates. | Developer |
| OPEN-010 | File storage provider / environment strategy. | `UNRESOLVED`. | Compare local private storage and approved future storage needs; do not use AWS/S3 without explicit approval. | Project owner |
| OPEN-011 | SyllabiHub exact PHP/Laravel/Node/npm/package versions. | `UNVERIFIED`. | Inspect current SyllabiHub environment and compatibility matrix before selecting versions. | Developer |
| OPEN-012 | Authoritative source for the official “public eligible” flag/permission. | `UNRESOLVED`; blocks safe public exposure. | Inspect FRRS model/record and confirm policy owner; default deny until a version is approved and eligible. | FRRS owner + institution |
| OPEN-013 | Retention and deletion schedule for working revisions, submitted outputs, audit events and withdrawn official records. | `UNRESOLVED`; do not invent retention duration. | Obtain written institutional policy; implement retention/deletion only after approval. | Institution / data owner |
| OPEN-014 | Exact session idle/absolute timeout, code lifetime, introspection cadence and operational expiry values. | `PARTIALLY_RESOLVED`; FRRS is sole normal logout authority, FRRS logout revokes linked SyllabiHub context, and SyllabiHub validates FRRS context on protected requests. Exact timeout values and recovery behavior remain to be proposed/tested. | Propose timeout values with security rationale; distinguish 60-second authorization-code candidate from SyllabiHub session lifetime; validate under local tests. | OpenCode + user + FRRS owner |
| OPEN-015 | FRRS submission API/route, receipt ID, idempotency key and retry/reconciliation semantics. | `UNRESOLVED`; do not transmit real submissions yet. | Inspect actual authorized FRRS receive flow and agree duplicate/retry outcomes. | FRRS owner |
| OPEN-016 | `syllabihub-frontend-redesign (1).md` source. | `NOT_REQUIRED_BY_USER`; no longer treated as a blocking reference. | Use current approved UI specifications and obtain any new visual decision directly from the user if needed. | Closed by user clarification |
| OPEN-017 | PDF generation engine. | `UNRESOLVED`. | Evaluate candidates using real representative syllabus layout and deployment compatibility; seek approval. | Developer |
| OPEN-018 | Upload size limit, permitted file types and malware scanner provider. | `UNRESOLVED`. | Determine based on actual use case, server limits and approved security tools; do not copy FRRS 10 MB as a SyllabiHub rule. | Developer/security owner |
| OPEN-019 | Final brand font, logo asset and exact palette tokens. | `UNRESOLVED` within approved visual direction. | Confirm Manrope vs Poppins and supply official logo/brand guide; keep red/white and neutral direction. | User/client |
| OPEN-020 | Browser/device support matrix for evaluation. | `UNRESOLVED`. | Agree desktop/mobile browsers and minimum viewport/browser versions before formal testing. | Research team/client |
| OPEN-021 | Handling credentials present in the uploaded local FRRS `.env` and local test account values shared for debugging. | `SECURITY_HANDLING_REQUIRED`; raw values were not inspected, copied or placed in this package. | Keep raw `.env` and test credentials out of future uploads, docs, prompts and logs. User/project owner to decide whether any real/reused value needs rotation with its owner; never rotate a shared production `APP_KEY` blindly. | User / credential owners |
| OPEN-022 | Production hosting, domain, TLS, reverse proxy and production deployment. | `UNRESOLVED`; outside current local-only discovery. | Obtain institutional infrastructure requirements at appropriate approval gate. | Institution |
| OPEN-023 | Concurrent editing conflict policy. | `PROPOSED`; needs explicit user-facing behavior. | Test single-author assumption vs multi-tab/multi-session editing; approve lock/version conflict approach. | Developer + faculty representative |
| OPEN-024 | Official withdrawn/deleted course/template behavior and public history retention. | `UNRESOLVED` beyond preserving history principle. | Define tombstone/archive and public-unpublish behavior with institution; preserve traceability. | HAP / institution |
| OPEN-025 | How FRRS approval status is pushed/pulled and how public catalogue sync failures reconcile. | `UNRESOLVED`. | Determine webhook/polling/manual sync based on actual FRRS capabilities and approved contract. | FRRS owner |
| OPEN-026 | Explicit local session cookie names, APP_URL values and cookie attributes for both Laravel apps. | `APPROVED_DIRECTION`; use separate explicit session cookie names (proposed `FRRS_SESSION` / `SYLLABIHUB_SESSION`), separate stores/keys/DBs and port-correct app URLs. Runtime values/attributes still need verification. | Configure and browser-test both app URLs, cookie names, path/domain/SameSite/Secure/HttpOnly settings and actual `php artisan serve` ports. | OpenCode + user |
| OPEN-027 | Exact FRRS-initiated SyllabiHub logout/revocation contract and role/account-change propagation. | `PARTIALLY_RESOLVED`; user approved FRRS as sole normal logout authority, no SyllabiHub Logout button, `Go back to FRRS` as navigation only, and FRRS logout revoking the linked SyllabiHub context. Exact routes, durable retry and failure recovery remain open. | Define signed/authenticated back-channel message, opaque context reference, durable revocation storage, idempotency, retry/outbox and recovery; verify old role context is invalid after role switch. | User + OpenCode + FRRS owner |
| OPEN-028 | Local test account to FRRS role mapping and test fixtures. | `USER_CONFIRMED_TEST_ACCOUNTS_EXIST`; credentials are deliberately excluded from docs. Backup aggregates are not an identity roster. | Test through local UI under user's supervision; verify account role membership and multi-role selection without copying credentials or personal rows into the package. | User + OpenCode |

| OPEN-029 | CSRF/XSRF and other host-scoped cookie isolation across local Laravel apps. | `UNVERIFIED`; FRRS logout explicitly expires `XSRF-TOKEN`; SyllabiHub's final Laravel/Livewire mechanism is not yet implemented. | Inventory all cookies from both apps on shared `localhost`; verify whether FRRS logout clears SyllabiHub's CSRF token; design app-specific CSRF token transport/cookie handling and browser test it. Do not disable CSRF or change FRRS without approval. | OpenCode + user |

| OPEN-030 | Exact per-action default checkbox values for Faculty/Admin/Director/Super Admin profiles and final override conflict rule. | `PARTIALLY_RESOLVED`; categories and a complete proposed default checklist are documented. Role mapping, profile configurability and `launch.access` default for all four profiles are approved. Exact per-action grants and explicit deny/allow conflict behavior still require user review before RBAC coding. | Review the proposed matrix in `03_REQUIREMENTS_AND_WORKFLOWS/07_RBAC_AND_PERMISSION_MATRIX.md`; approve or adjust individual grants and the recommended deny-overrides rule before implementation. | User + OpenCode/security owner |
| OPEN-031 | Exact override delegation schema, target/permission ceilings, protected-key catalogue and Super Admin recovery procedure. | `PARTIALLY_RESOLVED`; only mapped Super Admin may edit global role checklists. Admin may manage individual overrides only under explicit bounded delegation; no self-escalation, redelegation, global default edit or Super Admin targeting. Super Admin governance capabilities must be protected. | Finalize delegation record fields/expiry, target-role and permission-key allow-lists, override conflict policy, protected permission catalogue and FRRS-based recovery procedure before building the editor. | User + OpenCode/security owner |
| OPEN-032 | Exact FRRS context introspection and logout-revocation delivery/recovery contract. | `APPROVED_DIRECTION`; per-protected-request validity check and authenticated FRRS back-channel revocation are approved; endpoints/retry guarantees are not implemented. | Design current-context validation, signed/idempotent revocation, durable retry, outage fail-closed behavior and role-switch invalidation. | OpenCode + FRRS owner |
| OPEN-033 | Default `launch.access` checklist state for each FRRS-mapped SyllabiHub role. | `RESOLVED_FOR_INITIAL_DEFAULT`; user approved the launch access intent for Faculty, Admin, Director and specifically authorized SyllabiHub administrator contexts. The initial proposed checklist enables `launch.access` for all four mapped profiles, subject to Super Admin checklist configuration and independent backend enforcement. | Implement the checkbox using the role checklist; test both visible sidebar and backend denial when a profile's effective `launch.access` is disabled. | User + OpenCode |
| OPEN-034 | SyllabiHub Maintenance operational parameters. | `PARTIALLY_RESOLVED`; control categories approved, detailed behavior open. | Finalize mode precedence (workspace unavailable vs read-only), schedule timezone, public catalogue behavior, bypass scope and emergency recovery. | User + OpenCode |

| OPEN-035 | Final SyllabiHub GitHub remote owner/name/visibility. | `PROPOSED`; create a local project folder and local Git repository first. Recommended remote repository name `SyllabiHub`, Private visibility, default branch `main`; owner must be confirmed from the authenticated GitHub CLI/account. | OpenCode must inspect `gh auth status` without displaying tokens, then propose the exact owner/name/private setting and ask the user before creating or pushing to any remote. Local folder and local Git initialization can proceed independently. | User + OpenCode |

## Risk register

| ID | Risk | Affected area | Mitigation / trigger |
|---|---|---|---|
| RISK-001 | Implementing against invented FRRS routes or stale source notes. | Authentication, handoff, role context | Block implementation until current source is inspected; keep source claims `UNVERIFIED`. |
| RISK-002 | Mixing FRRS and SyllabiHub sessions/cookies or DB ownership. | Auth and data isolation | Separate keys, DBs, session stores and cookie names; verify `localhost` hostname and actual cookie scope. |
| RISK-003 | Treating FRRS role name as SyllabiHub permission role. | RBAC | Approved mapping and server-side per-operation tests; account for overrides. |
| RISK-004 | Public leakage of drafts, unapproved or private content. | Public catalogue/storage | Default deny, approved + public-eligible check, private storage, public negative tests. |
| RISK-005 | Confusing file generation, handoff, receipt and official approval. | Document process | Independent status models and immutable submission evidence; FRRS is sole approval authority. |
| RISK-006 | Template update silently changes existing faculty documents. | Template/version history | Preserve source version reference; explicit remapping/upgrade workflow only after approval. |
| RISK-007 | Umo iframe has communication, CSP or accessibility defects. | Editor/workspace | Isolated POC before workspace dependency. |
| RISK-008 | DOCX/PDF conversion damages template fidelity. | Generated syllabus output | Representative-file test matrix; record conversion limits; human inspection. |
| RISK-009 | Scope creep adds AI/full Dashboard to FoR. | Academic compliance | Root AGENTS phase gate; code review; traceability assignment. |
| RISK-010 | Destructive migration/DB action affects FRRS baseline. | Local data | Explicit target verification + approval + backup/rollback; no destructive commands by default. |
| RISK-011 | Overlogging sensitive syllabus content/auth data. | Privacy/audit/security | Structured metadata events, redaction, limited access, approved retention. |
| RISK-012 | Handoff retry duplicates FRRS submission. | Cross-system consistency | Idempotency/reconciliation design only after contract is verified. |

## Assumptions requiring explicit confirmation

- `ASSUMP-001`: Initial integration testing is local-only and uses the authorized local FRRS staging copy, never live services.
- `ASSUMP-002`: SyllabiHub should fail closed if authoritative FRRS role, approval or public-eligibility data cannot be verified.
- `ASSUMP-003`: Public version availability is derived from a verified FRRS-approved state plus a separately confirmed public-eligibility rule.

Do not treat assumptions as decisions; confirm or replace them through change control.
