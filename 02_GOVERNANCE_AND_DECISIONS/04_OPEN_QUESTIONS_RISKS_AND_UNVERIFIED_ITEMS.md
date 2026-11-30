---
title: "Open Questions, Risks and Unverified Items"
status: "UNRESOLVED"
phase: "FoR + Capstone"
reviewed: "2026-12-01"
revision: 11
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

| OPEN-030 | Exact per-action default checkbox values and final override conflict rule. | `RESOLVED_FOR_IMPLEMENTATION` (`DEC-073`); explicit `DENY` overrides explicit `ALLOW`; missing, ambiguous, expired, revoked or unknown grants deny. The documented nine-category matrix is the fail-closed baseline. Individual `PROPOSED_DEFAULT` grants and resource scopes are not new institutional approvals and remain fail-closed at the operation/data layer. | Implement the evaluator and seeded defaults from `03_REQUIREMENTS_AND_WORKFLOWS/07_RBAC_AND_PERMISSION_MATRIX.md` without expanding grants; enforce resource scope in each concrete operation. **Local implementation `TESTED_PASS` 2026-11-30**: `PermissionEvaluator` and 148 seeded defaults; SyllabiHub full suite 60/265. **Revision 10 (2026-12-01)**: 62 granular keys across the same nine categories, six explicit scopes and 248 seeded defaults; evaluator scope helpers and a 77-test suite (927 assertions) pass. | User + OpenCode/security owner |
| OPEN-031 | Exact override delegation schema, target/permission ceilings, protected-key catalogue and Super Admin recovery procedure. | `RESOLVED_FOR_IMPLEMENTATION` (`DEC-074`); delegation is explicit, target-account/profile bounded, permission-key bounded, expiring, revocable and audited. Self-escalation, redelegation, global checklist edits, Super Admin targeting and protected-key grants are denied; ambiguous delegations deny. FRRS-Super-Admin-based recovery remains the only governance recovery path. | Implement bounded delegation records and evaluator checks; keep Super Admin governance permissions protected. **Local implementation `TESTED_PASS` 2026-11-30**: bounded/expiring/revocable delegation and protected Super Admin paths tested; `/rbac/checklists` server-enforced. **Revision 10 (2026-12-01)**: delegation lifecycle exercised in Chrome (create → Admin scoped override → revoke → Admin `403`); protected governance keys cannot be changed by a crafted checklist post. | User + OpenCode/security owner |
| S03-OPEN-01 / D-25 | Non-Faculty eligibility for `admin`, `director` and `superadmin` handoff. | `RESOLVED` (`DEC-072`); eligible when the FRRS user exists, is not soft-deleted, the explicitly selected role is assigned, and the FRRS session is valid. Faculty keeps the active-term rule; no global account-status field is invented. | Remove the prior non-Faculty denial in FRRS issuance/introspection and SyllabiHub callback; preserve effective `launch.access` and server-side permission checks. **Local implementation `TESTED_PASS` 2026-11-30**: four-role browser handoffs; FRRS 38/320 and focused 15/210. **Revision 10 (2026-12-01)**: re-verified live for real Faculty (1), Director (10) and the same HAP identity (86) as `admin` and `superadmin`; re-executed FRRS full suite 38/320. | Owner resolution 2026-11-30 |
| OPEN-032 | Exact FRRS context introspection and logout-revocation delivery/recovery contract. | `APPROVED_DIRECTION`; per-protected-request validity check and authenticated FRRS back-channel revocation are approved; endpoints/retry guarantees are not implemented. | Design current-context validation, signed/idempotent revocation, durable retry, outage fail-closed behavior and role-switch invalidation. | OpenCode + FRRS owner |
| OPEN-033 | Default `launch.access` checklist state for each FRRS-mapped SyllabiHub role. | `RESOLVED_FOR_INITIAL_DEFAULT`; user approved the launch access intent for Faculty, Admin, Director and specifically authorized SyllabiHub administrator contexts. The initial proposed checklist enables `launch.access` for all four mapped profiles, subject to Super Admin checklist configuration and independent backend enforcement. | Implement the checkbox using the role checklist; test both visible sidebar and backend denial when a profile's effective `launch.access` is disabled. **Local implementation `TESTED_PASS` 2026-11-30**: sidebar visibility and backend denial verified in Chrome; see report 22. **Revision 10 (2026-12-01)**: the missing Faculty launcher was traced to disabled integration flags and an unmigrated local SyllabiHub schema, repaired, and re-verified for all four real role contexts and in the 43-check browser run. | User + OpenCode |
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

## Risk addendum (2026-12-01)

| ID | Risk | Affected area | Mitigation / trigger |
|---|---|---|---|
| RISK-013 | The FRRS launcher silently disappears because the sidebar gate fails closed: `SYLLABIHUB_ENABLED`/`FRRS_INTEGRATION_ENABLED` are off, the SyllabiHub RBAC schema is unmigrated, the SyllabiHub process is down, or the signed `launch.access` call fails. This affects all four roles, not only Faculty. | Launch and handoff | `S03-OPEN-01`/`OPEN-033` remain fail-closed by design. Before any demo, verify both flags in the serving process, run `php artisan migrate:status` on the SyllabiHub database, and confirm the signed `launch-access` endpoint answers `active:true, allow:true`. Recorded in `23_SEQUENCE_03_RBAC_MODULE_ENFORCEMENT_REPORT.md`. |
| RISK-014 | The in-code permission registry and the seeded `role_permission_defaults` rows drift after a catalogue change. | RBAC | Every catalogue change ships an idempotent alignment migration and a catalogue test asserting category, scope, defaults and protected-key invariants. Revision 10 aligns 62 keys × 4 profiles = 248 rows. |

## Implementation evidence (2026-12-01)

Revision 10 is implemented and locally executed.

| Item | Status | Evidence |
|---|---|---|
| `OPEN-030` action-level catalogue | `TESTED_PASS` (local) | 62 keys, nine categories, six scopes; `PermissionCatalogueTest` (7 tests) passes. |
| `OPEN-031` delegation | `TESTED_PASS` (local) | Delegation create/scope/expiry/revoke unit + browser coverage; Admin `403` after revocation. |
| `OPEN-033` launch default | `TESTED_PASS` (local) | `launch.access` allow for all four profiles; live probe and browser launcher checks pass. |
| `S03-OPEN-01` / `D-25` | `TESTED_PASS` (local) | FRRS full 38/320; four-role handoffs. |
| Nine-module enforcement | `TESTED_PASS` (local) | `ModuleEnforcementTest` (10 tests) and 43 browser checks; modules 1/5/7 fully exercised, others permission-surface only. |
| SyllabiHub suite | `TESTED_PASS` (local) | 77 passed / 927 assertions. |
| FRRS suite | `TESTED_PASS` (local) | 38 passed / 320 assertions (14 pre-existing deprecations). |

`OPEN-012`, `OPEN-013` and the production/institutional items remain unresolved and are not silently
resolved by this revision.
## Full application implementation evidence (2026-12-02)

| Item | Status | Note |
|---|---|---|
| Workspace/draft/revision feature | `TESTED_PASS` (local) | Ownership-scoped CRUD, autosave, checkpoint save, compare and restore; 15 module tests plus browser journey. |
| Template readiness lifecycle | `TESTED_PASS` (local) | Admin prepares/validates, Super Admin publishes/retires; role boundaries enforced. |
| DOCX output | `TESTED_PASS` (local) | Real OOXML package generated from the saved revision and downloaded with correct MIME. PHPWord remains the approved library but is not installed. |
| PDF output | `PARTIAL` | Upload + authorized inline preview implemented; generation engine `OPEN-017` unresolved. |
| Handoff | `PARTIAL` | Attempt/preflight/duplicate prevention/monitoring/retry implemented; no authorized FRRS receipt endpoint, so attempts stay `blocked` and receipt is never claimed. |
| Oversight | `TESTED_PASS` (local) | Aggregate-only reports and scoped CSV export. |
| Maintenance | `TESTED_PASS` (local) | Notices, severity/window, read-only mode and protected bypass. |
| Configuration | `TESTED_PASS` (local) | Strict allow-list; secrets never rendered. |
| Catalogue | `PARTIAL` | Presentation listing, public search/detail; `OPEN-012` boundary preserved and no official file served. |

### New risk

| ID | Risk | Affected area | Mitigation / trigger |
|---|---|---|---|
| RISK-015 | A dependency-free fallback (interim editor, OOXML writer) is mistaken for the approved Umo/PHPWord implementation, or the blocked handoff is mistaken for a completed FRRS submission. | Document/handoff presentation | The UI and this documentation state the limitation on every relevant page. Do not present Umo/PHPWord/FRRS receipt as implemented until the dependencies and contract are authorized. |

`OPEN-008` (Umo POC), `OPEN-009` (DOCX import), `OPEN-010` (storage provider), `OPEN-017` (PDF engine),
`OPEN-018` (upload limits/scanner), `OPEN-012` (public eligibility) and `OPEN-013` (retention) remain
unresolved. No unresolved policy was silently decided.

## Resolution update — 2026-12-01 (owner session)

| ID | New status | Resolution | Decision |
|---|---|---|---|
| OPEN-012 | `RESOLVED_FOR_IMPLEMENTATION` | Director approves/rejects the course syllabus in SyllabiHub; approval auto-publishes; "Approve but keep private" and Super-Admin withdraw exist. Verified: no FRRS public-eligibility column exists. | `DEC-082`, `DEC-083`, `DEC-084` |
| OPEN-013 | `RESOLVED_FOR_IMPLEMENTATION` | Indefinite local retention; archive-only deletion; permanent removal only from the archive with confirmation and audit. | `DEC-085` |
| OPEN-014 | `RESOLVED` | Code lifetime 180s; session idle 120 min; absolute 8h; autosave during authoring. | `DEC-089` |
| OPEN-015 | `APPROVED_FOR_LOCAL_IMPLEMENTATION` | FRRS receipt endpoint authorized; exact contract to be recorded before coding. | `DEC-090` |
| OPEN-017 | `RESOLVED` | mPDF 8.3 installed and smoke-tested. | `DEC-086` |
| OPEN-018 | `PARTIALLY_RESOLVED` | 100 MB; DOCX/PDF only; MIME + magic-byte validation; ClamAV 1.5.5 installed. | `DEC-087` |
| OPEN-010 | `RESOLVED` | Local private disk confirmed. | `DEC-088` |
| OPEN-019 | `PARTIALLY_RESOLVED` | Poppins + Manrope accepted; logo and exact palette pending. | `DEC-091` |
| OPEN-035 | `RESOLVED` | `hez3012/SyllabiHub`, owner Hezekiah Mejilla; local `origin` matches. | `DEC-092` |
| OPEN-004 | `APPROVED_FOR_REDEVELOPMENT` | Redevelop after folders 03–11 are reviewed; not frozen. | `DEC-093` |

**Evidence for the `OPEN-012` resolution.** The inspected FRRS checkout (`syllabihub-integration`,
`8fe46d7`) has no `is_public`, `publish_status`, `visibility` or `published_at` column. It exposes only
`course_syllabi.syllabus_status` (`draft|template|finalized`), `course_syllabi.faculty_decision`
(`pending|accepted|revised|declined`) and `submissions.status` (`pending|approved|declined`). Course
syllabus status is writable only inside the `role:admin` route group; Director can update submission
status only (`PATCH /submission-tracker/{id}/status`). No public route serves syllabus files.

`OPEN-006` / `OPEN-034` (Maintenance parameters) and `OPEN-009` (DOCX import) remain open and are
deferred until the remaining documentation folders are reviewed.