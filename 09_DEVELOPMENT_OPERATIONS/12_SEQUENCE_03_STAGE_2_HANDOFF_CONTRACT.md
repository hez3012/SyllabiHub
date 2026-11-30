---
title: "Sequence 03 Plan - Roadmap Stage 2 FRRS Authentication Handoff Contract"
status: "APPROVED"
phase: "FoR M1"
reviewed: "2026-12-01"
revision: "10 - approved revision 8 security contract plus implementation notes (launch gate runtime dependency, RBAC catalogue enforcement)"
sources:
  - "Owner approval of contract revision 7 as the implementation baseline, 2026-11-30 (D-01 approved; S03-OPEN-03 Option 3; S03-OPEN-08 AES-256-GCM; S03-OPEN-10 Approach B; mandatory authoritative read-after-write session-persistence verification added to TEST-130)"
  - "Owner decisions on the Sequence 03 contract audit, 2026-11-30 (D-01 remains the approval gate; D-02-D-13 recommendations accepted subject to technical validation)"
  - "Owner review of contract revision 2, Phase 2.1 security corrections, 2026-11-30 (zero positive introspection cache, session-identifier protection, HMAC event-id signing, role-switch scope, non-Faculty fail-closed, nonce lifecycle, outbox dead-letter handling, integration-switch status policy, migration-specific rollback)"
  - "Owner review of contract revision 3, Phase 2.2 final technical reconciliation, 2026-11-30 (session-binding option comparison, session-regeneration binding ordering, nonce commitment, delivery acknowledgment, retry attempt count, cookie-name documentation)"
  - "Owner review of contract revision 4, Phase 2.3 final owner-review corrections, 2026-11-30 (session-reference threat model, backup restoration, Option 2 data flow, conditional table count, cross-database atomicity, nonce wording, complete CSRF inventory)"
  - "Owner review of contract revision 5, Phase 2.4 final security and transaction-consistency corrections, 2026-11-30 (Option 2 direct correlation, SyllabiHub session-persistence boundary, qualified Option 3 risk, CSRF step reconciliation, TEST-130)"
  - "Owner review of contract revision 6, Phase 2.4a middleware-lifecycle and security-wording clarification, 2026-11-30 (verified StartSession save ordering, Approach B pending-to-active recommendation, Option 3 / AES-256-GCM recommendation, application-server compromise wording)"
  - "Laravel framework 13.44.1 Illuminate\\Session\\Middleware\\StartSession::handleStatefulRequest(), read-only source review, 2026-11-30"
  - "SyllabiHub_Sequence_03_Contract_Audit_Package_2026-11-30.txt, Parts 1-10 (read-only review artifact)"
  - "FRRS local checkout, branch syllabihub-integration, commit 8fe46d7 (read-only inspection, 2026-11-30)"
  - "SyllabiHub working tree, commit ce0c5f4 plus preserved uncommitted Sequence 02.1 items"
  - "04_SYSTEM_ARCHITECTURE/05_AUTHENTICATION_HANDOFF_DESIGN.md"
  - "04_SYSTEM_ARCHITECTURE/06_SESSION_LOGOUT_AND_REVOCATION.md"
  - "04_SYSTEM_ARCHITECTURE/10_FRRS_ROLE_TO_SYLLABIHUB_ROLE_MAPPING.md"
  - "08_TESTING_AND_QUALITY/03_AUTHENTICATION_AND_FRRS_INTEGRATION_TESTS.md"
  - "10_ROADMAP_AND_HANDOVER/01_IMPLEMENTATION_ROADMAP.md"
related:
  - "11_SESSION_AND_COOKIE_ISOLATION_BASELINE.md"
  - "10_TESTING_DATABASE_SETUP.md"
  - "../../02_GOVERNANCE_AND_DECISIONS/02_APPROVED_DECISION_BASELINE.md"
  - "../../02_GOVERNANCE_AND_DECISIONS/04_OPEN_QUESTIONS_RISKS_AND_UNVERIFIED_ITEMS.md"
  - "../../03_REQUIREMENTS_AND_WORKFLOWS/06_PHASE_ACCEPTANCE_CRITERIA.md"
  - "../../08_TESTING_AND_QUALITY/02_TEST_CASES_AND_ACCEPTANCE_MATRIX.md"
---

# Sequence 03 Plan - Roadmap Stage 2

> **Status note (2026-12-01).** Revision 8 remains the approved security baseline and the reference for the rebuild. Later owner decisions supersede specific values: authorization-code lifetime is **180 s** (`DEC-089`), non-Faculty eligibility is **resolved** (`DEC-072`), the FRRS logout logging patch is **approved** (`DEC-128`), the FRRS `APP_URL` correction is **approved** (`DEC-129`), and the implementation is being **redeveloped** (`DEC-093`). File-level plans in §7 describe the AI baseline and are not a rebuild diff. `S03-OPEN-05` (account-level invalidation) remains open.

**Approval status: `APPROVED` as the implementation baseline (2026-11-30).** The owner approved this
contract as a whole (`D-01`) and authorized `S03-OPEN-03` (Option 3), `S03-OPEN-08` (AES-256-GCM with
a dedicated FRRS-only key, subject to implementation validation) and `S03-OPEN-10` (Approach B,
pending-to-active lifecycle with a mandatory authoritative read-after-write persistence check).
The routes, payloads, tables and configuration below are the approved implementation target.
Implementation proceeds one sub-step at a time (section 8) and preserves the existing working FRRS
login, roles, sessions and database behaviour.

**Not resolved by the contract approval.** `S03-OPEN-05` account-level invalidation, `S03-OPEN-06`, `S03-OPEN-02`, `S03-OPEN-07`, `OPEN-013` (retention) and individual `PROPOSED_DEFAULT` grants remain open. `D-25`/`S03-OPEN-01`, `OPEN-030` and `OPEN-031` were resolved for implementation on 2026-11-30 (`DEC-072`–`DEC-074`) and implemented/tested; see revision 9 and `22_SEQUENCE_03_RBAC_AND_LAUNCH_ACCESS_REPORT.md`. `S03-OPEN-09` was approved separately later on 2026-11-30. `OPEN-029`
(CSRF browser verification) remain open or partially resolved, with their restrictions in force.
`S03-OPEN-09` (restored-session invalidation) was approved separately on 2026-11-30 and rehearsed on an
isolated disposable copy; see 6.4.11 and `TEST-128`.
Approval does not authorize destructive operations, production or external calls, unrelated FRRS
changes or movement of Capstone scope into FoR.

## 0. Revision control

| Revision | Date | Change |
|---|---|---|
| 1 | 2026-11-30 | Initial proposal. Source re-verified at FRRS `8fe46d7`. Contract blocked on `D-01`-`D-13`. |
| 2 | 2026-11-30 | Reconciliation against the read-only audit package. Nine documentation conflicts (`C-01`-`C-09`) resolved as documentation changes. Owner decisions on `Q-01`-`Q-05` applied. Test identifiers renumbered from `TEST-084`. Contract remains `PROPOSED`. |
| 3 | 2026-11-30 | Security corrections and consistency review after owner review of revision 2. Zero positive introspection cache, session-identifier protection, HMAC event-id signing, role-switch scope, non-Faculty fail-closed, nonce lifecycle, outbox dead-letter handling, single integration-switch status policy, migration-specific rollback. New decisions `D-26`-`D-34`, new cases `TEST-106`-`TEST-121`. Contract remains `PROPOSED`. |
| 4 | 2026-11-30 | Final technical reconciliation before `D-01` approval. Three-option session-binding comparison against the verified FRRS session implementation (none selected), session-regeneration binding ordering, nonce commitment replacing raw-nonce carriage, delivery acknowledgment definition, retry attempt-count reconciliation, cookie-name documentation. New decisions `D-35`-`D-38`, new cases `TEST-122`-`TEST-126`. Contract remains `PROPOSED`. |
| 5 | 2026-11-30 | Final owner-review corrections. Threat model corrected for full-database and backup disclosure; proposed fail-closed backup-restore recovery; Option 2 fingerprint data flow completed; FRRS integration table count made conditional on `S03-OPEN-03`; cross-database non-atomicity and lost-token-response recovery; nonce wording aligned with digest-only design; complete CSRF implementation inventory; minor numbering, secret-count, rollback and encryption-terminology fixes. New decisions `D-39`-`D-42`, new cases `TEST-127`-`TEST-129`. Contract remains `PROPOSED`. |
| 6 | 2026-11-30 | Final security and transaction-consistency corrections. Option 2's direct fingerprint crosswalk made explicit across all options; SyllabiHub database transaction atomicity separated from Laravel session persistence with Approaches A/B recorded but unselected; Option 3 raw-ID recovery distinguished from browser-cookie forgery and actual impersonation; CSRF step references and model/table wording reconciled; `TEST-128` placed in end-to-end verification; `TEST-130` added. New decisions `D-43`-`D-46`, open question `S03-OPEN-10`. Contract remains `PROPOSED`. |
| 7 | 2026-11-30 | Phase 2.4a clarification. Verified Laravel 13.44.1 `StartSession` save ordering documented; Approach A demoted to a non-recommended alternative and Approach B recorded as the preferred engineering recommendation with a pending-to-active context lifecycle; Option 3 with an AES-256-GCM candidate recorded as the preferred engineering recommendation; application-server-compromise wording aligned; `TEST-130` requirements refined. No option, approach or primitive is selected and no new decision ID is created. Contract remains `PROPOSED`. |
| 8 | 2026-11-30 | **Owner approval and implementation baseline.** `D-01` approved; `S03-OPEN-03` resolved to Option 3; `S03-OPEN-08` resolved to AES-256-GCM with a dedicated FRRS-only key; `S03-OPEN-10` resolved to Approach B. Mandatory driver-aware authoritative read-after-write session-persistence verification added before activation, and `TEST-130` extended accordingly. New decisions `D-47`-`D-49`. Contract status `PROPOSED` → `APPROVED`. Unresolved items and their restrictions unchanged. |
| 9 | 2026-11-30 | **RBAC and non-Faculty eligibility implementation.** `D-25`/`S03-OPEN-01` resolved to `DEC-072`: `admin`, `director` and `superadmin` handoffs are eligible under explicit-role, assignment, non-soft-deleted and valid-session rules; Faculty retains the active-term rule. `OPEN-030` and `OPEN-031` resolved for implementation to `DEC-073` and `DEC-074`: deny-over-allow with fail-closed ambiguity and bounded expiring revocable audited Admin delegation. `launch.access` defaults remain enabled for all four profiles per `DEC-069`. FRRS `resumePendingAuthorize()` now uses `Inertia::location()` so Inertia XHR login/role selection cannot swallow the cross-application resume. Local evidence: FRRS **38 passed / 320 assertions**, SyllabiHub **60 passed / 265 assertions**, browser **18/18**; see `09_DEVELOPMENT_OPERATIONS/22_SEQUENCE_03_RBAC_AND_LAUNCH_ACCESS_REPORT.md`. Contract status remains `APPROVED`; `S03-OPEN-05`, `S03-OPEN-06`, `OPEN-004/026/027/032` and individual `PROPOSED_DEFAULT` grants remain unresolved. |
| 9 | 2026-11-30 | **Implementation evidence and separate recovery approval.** `S03-OPEN-09` approved separately; `TEST-128` rehearsed on an isolated disposable MySQL instance. FRRS storage, issuer, token, introspection, role-path resume and revocation/outbox code implemented with local test evidence. No change to the approved decision baseline; both integration switches remain disabled and end-to-end/browser verification remains outstanding. Evidence: `09_DEVELOPMENT_OPERATIONS/17_SEQUENCE_03_FRRS_STORAGE_AND_RECOVERY_REPORT.md`. |
| 10 | 2026-11-30 | **`TEST-130` automated fault-path evidence.** Added executable persistence-to-activation lifecycle and authorization-gate coverage; corrected the activation boundary to fail closed on verification errors and unavailable context rows; registered the per-request context gate. Focused run: 29 passed / 127 assertions. Full SyllabiHub suite: 45 passed / 174 assertions. No browser SSO, no switch enablement and no working-database write. Status is `TESTED_PASS` for automated fault paths only; browser end-to-end remains outstanding. |
| 11 | 2026-11-30 | **Local two-application browser integration executed.** Switches enabled by process-scoped overrides only; both apps used disposable schemas on an isolated MySQL instance. Both entries, Faculty access, non-Faculty denial, protected-route denial, replay, logout-driven fail-closed introspection, outage and restore passed. Cookie inventory exposed the unresolved shared `XSRF-TOKEN` collision; the SyllabiHub revocation receiver is absent and FRRS outbox events dead-lettered. No retained production change; artifacts and switches restored. Evidence: `09_DEVELOPMENT_OPERATIONS/18_SEQUENCE_03_BROWSER_INTEGRATION_REPORT.md`. |
| 12 | 2026-11-30 | **Durable revocation delivery corrected and verified.** Root cause was absence of `routes/api.php` and `api` registration, not URL, method, middleware, switch or signature configuration. Added the contract receiver route/controller with raw-byte HMAC validation, idempotent durable persistence and 204-only acknowledgment; no FRRS production change. Real FRRS service and SyllabiHub receiver verified on disposable schemas: valid delivery, duplicate, invalid signatures, malformed body, wrong secret, transport failure, dead-letter, retry success and disabled-switch acceptance. Focused suite 3 passed / 13 assertions; full suite 48 passed / 187 assertions. Evidence: `09_DEVELOPMENT_OPERATIONS/19_SEQUENCE_03_REVOCATION_DELIVERY_REPORT.md`. |
| 13 | 2026-11-30 | **CSRF/XSRF cookie isolation implemented and browser-verified.** Implemented approved section 5.15 option 1: replaced the Laravel web CSRF guard with a SyllabiHub subclass that emits `SYLLABIHUB_XSRF` while preserving all framework validation and cookie attributes; FRRS keeps `XSRF-TOKEN`. Real Chrome/DevTools browser checks on disposable databases passed 46/46 in both navigation orders, including valid, missing, invalid and cross-application tokens, alternating requests, and FRRS logout preservation. Focused suite 4 passed / 16 assertions; full suite 52 passed / 203 assertions. `OPEN-029` and `TEST-129` no longer block Sequence 03. Evidence: `09_DEVELOPMENT_OPERATIONS/20_SEQUENCE_03_CSRF_COOKIE_ISOLATION_REPORT.md` and its JSON result inventory. |

What revision 8 changed:

1. **Contract approved** (`D-01`, section 11). The document is now the approved implementation
   baseline; implementation proceeds through the section 8 sub-steps.
2. **Option 3 selected** (`D-47`, 6.4.5, 6.4.7). Authenticated encryption of the raw FRRS session id
   at rest is the approved session-reference mechanism. Options 1 and 2 are not to be implemented.
3. **AES-256-GCM selected** (`D-48`, 6.4.5, 6.5). The primitive is approved subject to successful
   implementation validation, secure key handling and testing; all binding requirements in 6.4.5
   remain in force. No option-dependent session-handler or `sessions`-table change is authorized.
4. **Approach B selected** (`D-49`, 5.10.1). The pending-to-active lifecycle is the approved
   persistence design, extended with a **mandatory driver-aware authoritative read-after-write
   verification** of the persisted session (authoritative write connection; actual `sessions` row
   and expiry for the `database` driver; never cookie presence or a read replica) before activation.
   Failure keeps the context non-authorizing and requires a fresh handoff when recovery is unsafe.
5. **`TEST-130` extended** (9.5) with the read-after-write verification, authoritative-connection and
   fail-closed cases. It remains `NOT_EXECUTED` until implemented and run.
6. **Open items preserved.** `D-25`/`S03-OPEN-01`, `S03-OPEN-05`, `S03-OPEN-02`,
   `S03-OPEN-06`, `S03-OPEN-07`, `OPEN-013` and `OPEN-029` remain unresolved or partially resolved
   with their restrictions unchanged. `S03-OPEN-09` was approved separately later on 2026-11-30
   after revision 8; see section 11 and `TEST-128`.

What revision 7 changed:

1. **Middleware lifecycle verified and documented** (5.10.1). `StartSession::handleStatefulRequest()`
   starts the session, calls the downstream handler, adds the session cookie to the in-memory
   response, calls `saveSession()` and returns the response. A manual save inside the controller
   transaction does not remove that later middleware save, so two writes cannot be assumed to
   preserve the intended rollback and cookie-delivery guarantees. Approach A is therefore retained
   only as a non-recommended alternative.
2. **Approach B recommendation recorded** (5.10.1). A pending-to-active authentication-context
   lifecycle is recorded as the preferred engineering recommendation for owner review. The five
   operations stay distinct, activation happens outside and after `StartSession` while the response
   is still under application control, and pending/failed contexts never authorize access.
   `S03-OPEN-10` remains `UNRESOLVED`.
3. **`TEST-130` refined** (9.5). The case now covers successful persistence followed by activation,
   failed persistence leaving a non-authorizing context, failed activation leaving no usable
   context, pending-context denial, unpersisted-session denial and fresh-handoff recovery. It stays
   `PROPOSED`, `BLOCKED_ON_DECISION` and `NOT_EXECUTED`.
4. **Option 3 recommendation recorded** (6.4.5, 6.4.7, 12). AES-256-GCM with a dedicated FRRS-only
   key is recorded as the preferred engineering recommendation for owner review, with its
   prerequisite list and the regression-risk rationale. `S03-OPEN-03` and `S03-OPEN-08` remain
   `UNRESOLVED`; the primitive is not claimed as tested.
5. **Application-server wording aligned** (6.4.10 cross-reference; primarily
   `04_SYSTEM_ARCHITECTURE/06_SESSION_LOGOUT_AND_REVOCATION.md`). Compromise of the application
   server is a materially more severe, separate threat that no session-reference option defeats.

What revision 6 changed:

1. **Option 2 correlation risk corrected** (6.4.4, 6.4.6, 6.4.10, 6.6). The same keyed fingerprint
   in `sessions`, the authorization-code row and the FRRS integration context row permits a direct
   database join from handoff context to session row without the HMAC key or the raw session id.
   Options 1 and 3 are distinguished precisely; no option is selected.
2. **SyllabiHub session-persistence boundary added** (5.8.1, 5.10.1). The contract no longer claims
   that Laravel's normal session save is part of the controller database transaction. Approach A
   (explicit in-transaction persistence) and Approach B (separate persistence with compensation)
   are documented with trade-offs and left undecided under `S03-OPEN-10`. New `TEST-130` is
   `PROPOSED` and `NOT_EXECUTED`.
3. **Option 3 hijacking language qualified** (6.4.5, 6.4.10, 6.6). Database access plus the
   dedicated encryption key is a serious confidentiality/correlation risk and can expose a raw
   session id, but that alone does not establish browser-cookie forgery or successful
   impersonation. Cookie signing/encryption keys or application-server compromise are a materially
   different threat level.
4. **Revision roadmap reconciled** (1). The row now identifies revision 5 as the preceding
   revision and revision 6 as this result.
5. **CSRF status reconciled** (8, 13). CSRF isolation is planned/required in step 03.9, not
   "Fixed in 03.8"; `OPEN-029` remains unresolved until browser verification.
6. **Option-dependent inventory corrected** (7.1). `FrrsSyllabiHubSessionBinding.php` is explicitly
   Option 1 only; the rest of the table inventory is unchanged.
7. **Backup recovery coverage placed** (8, 9.5). `TEST-128` is now included in the end-to-end
   verification step with its `S03-OPEN-09` blocker and dedicated rehearsal/approval requirement.
8. **Option 2 schema wording corrected** (6.4.4). "Chosen candidate" became "Preferred candidate if
   Option 2 is later selected" so no option appears selected.

What revision 5 changed:

1. **Session-reference threat model corrected** (6.4.10). The `sessions` table already contains raw
   session ids, so no option protects those ids from full FRRS database disclosure. Protection is
   now described per scenario: integration tables only, `sessions` read access, full database read,
   database backup disclosure, database plus key compromise, and application-server compromise.
   Full-database backups are classified as sensitive authentication material (6.4.11).
2. **Backup-restoration recovery added** (6.4.11). A proposed fail-closed procedure keeps both
   integration switches disabled, invalidates restored FRRS sessions, reconciles restored
   integration records and revocation obligations, requires fresh authentication and handoff, and
   verifies the result before re-enabling either switch. Nothing was executed.
3. **Option 2 data flow completed** (6.4.4). Every field is named from the in-memory raw session id
   through the HMAC fingerprint, the `sessions` column, the authorization-code row, the context row
   and the indexed introspection lookup. The opaque `session_binding_id` is not used as an implicit
   fingerprint mapping; minimal schema alternatives are compared.
4. **Storage ownership and table count made conditional** (6.1, 6.2, 7.1, `D-13`). Three FRRS
   integration tables are common to all options; Option 1 adds a fourth binding table. Option 2
   alters the existing `sessions` table and Option 3 adds a context column. No SyllabiHub domain
   table goes into the FRRS database.
5. **Cross-database atomicity corrected** (5.8.1). Code consumption is atomic inside FRRS;
   transaction/nonce consumption is atomic inside SyllabiHub; the two-database exchange is not one
   transaction. A lost token response after code consumption requires a fresh handoff, never a
   reused code.
6. **Nonce wording aligned** (6.2, and section "The nonce commitment" in
   `05_AUTHENTICATION_HANDOFF_DESIGN.md`). Only `state`, PKCE and `nonce_digest` are transaction
   values; the raw nonce is never stored or retained.
7. **CSRF implementation inventory completed** (5.15, 7.2). Middleware subclass and web-group
   replacement, cookie encryption exclusion, the current bare SyllabiHub frontend, FRRS logout
   cookie interaction, cookie attributes and browser verification are all explicit. CSRF remains
   enabled; `OPEN-029` is not resolved until verified.
8. **Minor corrections** applied: the duplicate `03.12` step removed (8), the secret prerequisite
   requires exactly one session-reference key (5.1, 8), rollback cleanup refers to active secrets
   (10), and Option 3's encryption primitive is explicitly unselected and requiring validation
   (6.4.5, 6.5, `S03-OPEN-08`).

What revision 4 changed:

1. **Session binding reopened** - revision 3's keyed fingerprint plus registry is no longer presented as the accepted mechanism. Three options are compared against the verified FRRS session implementation and none is selected; `S03-OPEN-03` stays `UNRESOLVED` (6.4).
2. **Session regeneration ordering** - the binding must be registered for the regenerated session before a code is issued in the same request; an absent, stale or pre-regeneration binding refuses issuance (6.4.8, `TEST-122`, `TEST-125`, `TEST-126`).
3. **Nonce commitment** - the browser carries `nonce_digest`, never the raw nonce. SyllabiHub stores the digest, FRRS stores the digest, the token response returns the digest, and SyllabiHub compares digests (5.4, 5.4.1, 5.8, `D-35`).
4. **Delivery acknowledgment** - success is an HTTP `204` received after the receiver verified the request signature and durably recorded the event. No response signature exists and none is claimed (5.12.6, `D-36`).
5. **Retry attempt count reconciled** - 7 attempts total: 1 initial delivery plus 6 retries, dead-letter after the 7th failure (5.12.5, `D-37`).
6. **Cookie names documented** - the observed local FRRS cookie `frrs-session` is distinguished from the proposed `FRRS_SESSION` override and from SyllabiHub's explicit `SYLLABIHUB_SESSION`; neither runtime configuration is changed (5.15, `06_SESSION_LOGOUT_AND_REVOCATION.md`).
7. **Tests extended** - `TEST-122`-`TEST-126` added; `TEST-111`, `TEST-112` and `TEST-120` updated in place; no identifier was renumbered (9.5).

What revision 3 changed:

1. **`D-05` zero positive introspection cache** - `introspection_ttl` is `0`, every protected request performs a fresh FRRS validation, no grace window, and any future caching needs a separate security review (5.1, 5.11, 5.17, 11).
2. **No plaintext session identifier** - the raw `frrs_session_id` column is withdrawn. A keyed one-way fingerprint plus an FRRS-maintained session-binding registry replaces it, with the lookup limitation stated explicitly (5.12.3, 6.2, 6.4, 6.6, `S03-OPEN-03`). **Reopened in revision 4**: the mechanism is compared against two alternatives and none is selected (6.4).
3. **Revocation signature covers the event id** - canonical string is `timestamp + "." + event_id + "." + rawBody`, verified over the exact received bytes with a constant-time comparison, plus a full rejection matrix (5.12.1).
4. **Role-switch scope narrowed** - a switch invalidates contexts bound to the affected FRRS browser session only; account-level invalidation is a separate, still-unresolved policy (5.13, `S03-OPEN-05`).
5. **Non-Faculty fail-closed** - `admin`, `director` and `superadmin` handoffs are denied while `D-25` is unresolved; the earlier interim rule is withdrawn (5.9.2).
6. **Nonce lifecycle added** - generation, binding, storage, code binding, token-exchange return, one-time consumption, expiry and replay rejection, kept distinct from `state` and PKCE (5.4.1, 5.8, 5.10). **Corrected in revision 4**: the browser now carries only a digest, never the raw nonce (5.4.1).
7. **Outbox retry and dead-letter handling completed** - back-off, maximum attempts, dead-letter state, operator visibility, safe manual replay, idempotency, sanitised errors (5.12.5).
8. **Single integration-switch status policy** - one table covering every endpoint, including the two that remain functional when disabled (5.16, 5.2, 5.3).
9. **Test plan extended** - `TEST-106`-`TEST-121` added; `TEST-084`-`TEST-105` and the canonical `TEST-069`-`TEST-077` unchanged (9.5).
10. **Rollback corrected** - batch `migrate:rollback --step=1` removed in favour of a migration-specific, rehearsed, backup-verified recovery procedure (10).

What revision 2 changed:

1. `C-01` test identifiers: new cases now start at `TEST-084`; `TEST-069`-`TEST-077` keep their existing canonical meanings, with an old-to-new mapping table (section 9).
2. `C-02` / `Q-01` eligibility: role-specific eligibility replaces the removed `users.status` assumption (section 5.9).
3. `C-03` / `Q-02` unauthenticated Entry A: public pending-authorization initiation replaces the `auth`-guarded authorize route (section 5.5).
4. `C-04` / `Q-03` role paths: the pending handoff now covers all four role-setting paths and both response mechanisms (section 5.6).
5. `C-05` / `Q-04` revocation: `logoutUnauthorized()` and the forced-termination path are in scope; a durable event is queued before termination and delivery never blocks logout (section 5.12).
6. `C-06` / `D-20` diagnostics: the future logout patch removes the session id, the request cookie map and the raw email address (section 5.12.4).
7. `C-07` / `D-18` kill switch: an explicit integration-enabled control is defined on both sides, with defaults, failure behavior and rollback sequence (section 5.16).
8. `C-08` / `D-19` revocation secret: separate configuration homes and a secret distinct from the client secret (section 5.1).
9. `C-09` / `D-21` launcher visibility: visibility follows the effective `launch.access` permission, not unconditional display (section 5.13).
10. `P-01`-`P-07` precision items: eight IDP keys, `frrs-session` derivation, `app-sidebar.tsx` exclusion, CSRF override cost, table-ownership wording, current SyllabiHub working-tree state, `OPEN-011` retained.

## 1. Roadmap reconciliation

The approved roadmap is authoritative. Sequence numbers are local delivery batches; roadmap
stages are the gates.

| Roadmap stage | Focus | Delivery sequence | State |
|---|---|---|---|
| 0 | Project and Git baseline | Sequence 01 | `COMPLETE` (`ceff680`) |
| 1 | Laravel environment and foundation | Sequence 02 + 02.1 | `COMPLETE` for the scaffold; testing/cookie gaps closed |
| 2 | FRRS source inspection and secure local authentication handoff | **Sequence 03 (current)** | Source re-verified; revision 7 was the preceding revision and the contract was approved as revision 8 on 2026-11-30; `IN_PROGRESS`, with multi-role acceptance additionally blocked on `D-25` |
| 3 | Design system, homepage, navigation, application shell | Sequence 04 | Not started |
| 4 | RBAC, Maintenance, Audit Trail | Sequence 05 | Not started |
| 5 | Umo Editor POC | Sequence 06 | Not started |
| 6-11 | Remaining FoR System Process and release | later | Not started |
| 12-13 | Capstone Dashboard and AI | Capstone only | `DEFERRED_CAPSTONE` |

**Conclusion:** the next major sequence is Stage 2. No homepage, navigation or shell work may
start first. The only UI permitted inside Sequence 03 is the minimum needed to exercise the
handoff (a start link, a pending/status page and safe error pages); the approved three-button
homepage belongs to Stage 3.

## 2. Source re-verification

### 2.1 FRRS (authority source, read-only)

| Check | Result |
|---|---|
| Path | `C:\Laravel-Projects\FRRS` exists |
| Branch / commit | `syllabihub-integration` / `8fe46d7675d6e81354949f40a4593dc772a6f9fa` |
| Working tree | Clean; `git status --porcelain=v1 --untracked-files=all` returned no entries |
| Remote | `origin` -> `https://github.com/hez3012/FRRS.git` (only remote) |
| Drift vs reviewed snapshot | None detected |
| Stack | Laravel `^12.0`, PHP `^8.2`, Inertia + React |
| Existing SyllabiHub integration | None: no route, controller, config block, table, model or sidebar entry |
| Installed framework (Phase 2.2 check) | `laravel/framework` `v12.49.0` from `vendor/composer/installed.json` |
| Custom session handler (Phase 2.2 check) | **None.** No `SessionHandler` subclass, `Session::extend()` call or custom `SessionServiceProvider` binding in `app`, `config` or `bootstrap`; `SessionManager::createDatabaseDriver()` constructs the framework `DatabaseSessionHandler` directly (84-98) |
| Session configuration (Phase 2.2 check) | `database` driver; `lifetime` 480 min; `table` `sessions`; `lottery` `[2, 100]`; `SESSION_COOKIE` unset so cookie = `Str::slug(APP_NAME).'-session'` (`config/session.php` 21, 35, 89, 117, 130-133) |

### 2.2 SyllabiHub (target application)

| Check | Result |
|---|---|
| Branch / commit | `main` / `ce0c5f4090e2389f218f6dd85fb3b6eab134644b` |
| Working tree | 6 modified files and 6 untracked files: the four Sequence 02/02.1 items plus the two architecture documents revised in this pass, and the six intentionally untracked Sequence 02.1/03 files. This contract is one of the untracked files. Nothing is staged. |
| Declared stack | `composer.json`: `php ^8.3`, `laravel/framework ^13.17` |
| Installed framework | `v13.44.1` (from `composer.lock`) |
| Application state | Bare scaffold: one public `/` route, empty `withMiddleware()` closure, no `app/Http/Middleware` directory, no `frrs` config block, no auth code |

`OPEN-011` (exact SyllabiHub PHP/Laravel/Node/npm/package versions and compatibility matrix)
remains `UNVERIFIED`. The versions above are manifest and lock-file facts, not a completed
compatibility verification. This revision does not close `OPEN-011`.

### 2.3 Documentation integrity note

The audit package reports source-document line counts of 496, 117 and 84 for this contract and
the two architecture documents. Those are **total** line counts and match the files on disk. An
earlier working figure of 395 was a non-blank line count produced by a counting method that
excludes empty lines. The authoritative integrity check is byte length plus SHA-256, both of
which matched at revision 1. The audit package is a point-in-time review artifact and was not
modified by this revision.

## 3. Verified FRRS facts the contract must respect

All paths are relative to `C:\Laravel-Projects\FRRS`. Line numbers refer to commit `8fe46d7`
with a clean tree. Items marked **CORRECTED** were inaccurate or incomplete in revision 1.

| # | Fact | Evidence |
|---|---|---|
| F1 | Local login is `GET /login` (name `login`, guarded by `SystemSetting::isLocalLoginEnabled()`) and `POST /login` -> `AuthController::frrsLogin` | `routes/web.php` 58-65 |
| F2 | Multi-role selection is `GET /access-control`, `POST /select-role`, `POST /switch-role` | `routes/web.php` 75-77 |
| F3 | `frrsLogin` regenerates the session id, then forgets `active_role_id` for multi-role accounts and sets it for single-role accounts. Laravel's `regenerate()` preserves the session payload, so data written before login survives it. | `AuthController.php` 95-107 |
| F4 | `showAccessControl` falls back to `$user->role` when the pivot is empty and, for a single assigned role, sets `active_role_id` and redirects to `/dashboard` instead of rendering the selector | `AuthController.php` 110-140 (shortcut 128-131) |
| F5 | `selectRole` validates an integer `role_id`, requires membership in the assigned-role collection, writes `active_role_id`, then returns a plain `redirect('/dashboard')` | `AuthController.php` 142-169 |
| F6 | `switchRole` performs the same validation but returns `Inertia::location('/dashboard')`; no context revocation exists | `AuthController.php` 171-198 |
| F7 | `User::getActiveRoleAttribute()` falls back to the first assigned role when `active_role_id` is missing or unmatched; `getRoleAttribute()` exposes the same fallback through `$user->role` | `app/Models/User.php` 66-105 |
| F8 | **CORRECTED.** `users` has `id`, nullable `code`, unique `email`, nullable indexed `idp_user_id`, `last_login_at` and soft deletes. `users.status` was **dropped** by migration `2026_08_12_000000_remove_status_from_users_table_and_create_user_academic_terms.php`; status now lives in `user_academic_terms.status` per (user, academic term). `users.role_id` was dropped in favour of the `role_user` pivot. | migrations `2026_03_08_141754`, `2026_07_21_011026`, `2026_08_12_000000`, `2026_08_22_000000` |
| F9 | Role names are exactly `superadmin`, `admin`, `director`, `faculty` | `database/seeders/RoleSeeder.php` 13-30 |
| F10 | `RoleMiddleware` compares `strtolower(active_role->name)` against the route role list; Inertia requests are redirected to `/dashboard`, others receive 403 | `app/Http/Middleware/RoleMiddleware.php` 12-28 |
| F11 | `RoleMiddleware` and three `AuthController` paths reach the fallback accessor, so a route gate can be satisfied by an implicit first role | F7, F4, F5, F6 |
| F12 | `logout()` logs `is_auth`, the raw `email`, `session_id` and `$request->cookies->all()`, then forgets named keys, calls `invalidate()` and `regenerateToken()` | `AuthController.php` 213-283 (log 215-220) |
| F13 | `logout()` expires `frrs-session`, `just_logged_out`, `op_access_token`, `op_refresh_token`, `oauth_state` and `XSRF-TOKEN` | `AuthController.php` 285-324 |
| F14 | `logoutUnauthorized()` is a second action that calls `Auth::logout()`, `invalidate()`, `regenerateToken()` and clears the same cookie set without logging cookies | `AuthController.php` 334-408 |
| F15 | `CheckUserStatus` middleware is appended to the `web` group and force-terminates the session when `Auth::user()->status === 'Inactive'`. `users.status` no longer exists, so this is a **pre-existing stale FRRS defect**. | `app/Http/Middleware/CheckUserStatus.php` 15-55 (check 18, logout 44-50) |
| F16 | `bootstrap/app.php` registers only `web` and `commands` routing; there is no `routes/api.php`. `redirectGuestsTo(fn () => abort(401))` makes guests receive 401 rather than a login redirect. CSRF exceptions are exactly `logout` and `logout-unauthorized`. | `bootstrap/app.php` 13-41 |
| F17 | `config/services.php` already contains an OAuth-shaped `idp` block with **eight** keys: `client_id`, `client_secret`, `redirect`, `authorize_url`, `token_url`, `userinfo_url`, `logout_url`, `internal_logout_url` | `config/services.php` 46-55 |
| F18 | **CORRECTED.** `SESSION_COOKIE` is unset, so the session cookie name derives from `Str::slug(APP_NAME).'-session'` -> `frrs-session`. It is not a hard-coded universal value, and it is not the proposed `FRRS_SESSION` of `DEC-048`. | `config/session.php` 130-133 |
| F19 | **NEW.** Each of the four role layouts imports its own role-specific sidebar: `AdminLayout` -> `admin-components/admin-sidebar`, `DirectorLayout` -> `director-components/director-sidebar`, `FacultyLayout` -> `faculty-components/faculty-sidebar`, `SuperAdminLayout` -> `superadmin-components/superadmin-sidebar`. `resources/js/components/app-sidebar.tsx` (4,395 bytes, 175 lines) is **imported by no file** and is unused legacy code. | layout imports at lines 7/7/7/9; repository-wide search for `app-sidebar` returned no importers |
| F20 | Shared Inertia props derive a display status from `user_academic_terms` for the active term and fall back to the literal `'Active'` when no row is found. That fallback is display-only and must never be used as authorization evidence. | `app/Http/Middleware/HandleInertiaRequests.php` 64-73 |
| F21 | **NEW.** The active academic term is resolved as `academic_terms.is_active = true` throughout the application. Most call sites use `->value('id')` or `->first()`, which silently accept an ambiguous multi-row result; `ScheduleUploadController` 148 deactivates all terms before activating one. | repository-wide search of `academic_terms`/`is_active` |
| F22 | **NEW.** A scheduler is registered in `routes/console.php`, so a durable revocation retry can be scheduled there without new infrastructure. | `routes/console.php` |
| F23 | No SyllabiHub launch, handoff, token, introspection or revocation route/controller/config exists; full-text search of `app`, `routes`, `resources`, `config` returns zero matches | verified at revision 2 |
| F24 | CSRF cookie name `XSRF-TOKEN` is a framework literal in `PreventRequestForgery::newCookie()` and is passed as a literal to `EncryptCookies::serialized()`; `ValidateCsrfToken` is a deprecated subclass with no behaviour of its own | `vendor/laravel/framework/src/Illuminate/Foundation/Http/Middleware/PreventRequestForgery.php` 239-242, 307; `ValidateCsrfToken.php` 5-9 |
| F25 | **NEW.** FRRS uses the `database` session driver (`SESSION_DRIVER=database`, the config default). The `sessions` table is `id` (string, **primary key** - the raw session id), `user_id` (nullable, indexed), `ip_address`, `user_agent`, `payload` (longtext), `last_activity` (integer, indexed). Because the table is keyed by the raw session id, a one-way hash of that id **cannot** be used to look a row up. This is the constraint that rules out a plain-hash session reference (6.4). | `config/session.php` 21, 89; `database/migrations/2026_03_03_192732_create_sessions_table.php` |
| F26 | **NEW.** No nonce, session-binding registry, authentication-context or context-revocation concept exists anywhere in the reviewed FRRS source. Nothing can be reused; every element of sections 5.4.1, 5.12.5 and 6.2 is new work. | full-text search of `app`, `routes`, `config` |
| F27 | **NEW, Phase 2.2.** The session handler is the framework `DatabaseSessionHandler` (Laravel `v12.49.0`): `read()` uses `find($sessionId)` on the primary key, `write()` inserts or updates by `id`, `destroy()` deletes by `id`, `gc()` deletes rows with `last_activity <= now - lifetime`. No custom handler exists. | `vendor/.../Session/DatabaseSessionHandler.php` 94-111, 130-173, 266-281; `SessionManager.php` 88-98 |
| F28 | **NEW, Phase 2.2.** The session row is written to storage only at the **end** of the request: `StartSession::handleStatefulRequest()` calls `$next($request)`, sets the response cookie, then `saveSession()`. Therefore a newly regenerated session id has **no row** during the request in which it was generated. | `vendor/.../Session/Middleware/StartSession.php` 109-131, 221-249; `Store.php` 181-191 |
| F29 | **NEW, Phase 2.2.** `Store::regenerate()` calls `migrate($destroy = false)` by default: the old row is **not** deleted, `exists` is reset and a new id is generated. `invalidate()` calls `flush()` then `migrate(true)`, which destroys the old row. `frrsLogin()` calls `regenerate()` with the default `false`. | `vendor/.../Session/Store.php` 605-641; `AuthController.php` 95 |
| F30 | **NEW, Phase 2.2.** The single-role login shortcut sets `active_role_id` and returns `redirect('/dashboard')` in the **same request** as `regenerate()`; `showAccessControl` one-role shortcut and `selectRole`/`switchRole` do not regenerate. | `AuthController.php` 99-107, 128-131, 160-168, 189-197 |
| F31 | **NEW, Phase 2.2.** Framework encryption is `AES-256-CBC` with a key derived from `APP_KEY`; `APP_PREVIOUS_KEYS` supports rotation. No GCM/AEAD cipher is configured. | `config/app.php` 98-104; `vendor/.../Encryption/Encrypter.php` |

### 3.1 Pre-existing FRRS defects documented, not repaired

These are recorded so the contract does not silently build on broken assumptions. **None of them
is modified by this sequence**, and repairing them requires a separate approved change.

| Defect | Evidence | Consequence for this contract |
|---|---|---|
| Stale `users.status` reads | `AuthController.php` 56, `IDPController.php` 233, `CheckUserStatus.php` 18 | The handoff must not reuse these checks; it defines its own eligibility rule (section 5.9). `CheckUserStatus` may never fire, so it cannot be relied on to terminate a deactivated session. |
| First-role fallback reachable from role gates | F7, F10, F11 | The issuer and introspection read `session('active_role_id')` directly and verify assignment; they never call the accessor. |
| Cross-application cookie and session-id logging on logout | F12 | In scope for the future authorized patch (`D-20`); not fixed here. |
| Shared `XSRF-TOKEN` cookie | F13, F24 | CSRF isolation is a prerequisite for end-to-end testing (section 5.15). |

## 4. Owner decisions applied

| ID | Question | Owner disposition | Effect in this revision |
|---|---|---|---|
| D-01 | Approve the contract as a whole | **APPROVED 2026-11-30** | Document is `APPROVED` as the implementation baseline; implementation proceeds one sub-step at a time |
| D-02 | Token-endpoint client authentication | Recommendation accepted subject to validation | HTTP Basic proposed; credentials never logged (5.8) |
| D-03 | Code lifetime | Accepted subject to validation | 60 s proposed, separate from session lifetime (5.7) |
| D-04 | Transaction lifetime | Accepted subject to validation | 10 minutes proposed (5.4, 5.5) |
| D-05 | Introspection positive cache | **Corrected in revision 3** | **Zero** positive cache: `introspection_ttl = 0`, fresh FRRS validation on every protected request (5.11) |
| D-06 | Revocation delivery | Accepted subject to validation | Signed HMAC + durable outbox + scheduled retry (5.12) |
| D-07 | CSRF isolation | Accepted subject to validation | App-owned cookie name; framework subclass required (5.15) |
| D-08 | Launcher visibility | Accepted, corrected per `C-09` | Visibility follows effective `launch.access` (5.13) |
| D-09 | Subject identifier | Accepted | `users.id`, issuer-scoped; never email (5.9) |
| D-10 | FRRS `APP_URL` correction | Accepted | Local configuration action before redirects (7, 10) |
| D-11 | Remove logout cookie logging | Accepted, expanded per `C-06` | Session id, cookie map and email removed (5.12.4) |
| D-12 | Entry B round-trip through SyllabiHub start route | Accepted | Single transaction model for both entries (5.3, 5.5) |
| D-13 | Storage shape | Accepted, clarified per `P-05`; table count conditional in revision 5 | Ownership split and `frrs_syllabihub_*` naming (6); no plaintext session reference in **new** records; mechanism and table count pending `S03-OPEN-03` (6.1, 6.2, 6.4) |

Decisions `D-14` to `D-42`, including the revision-3, revision-4 and revision-5 corrections, are
recorded in full in section 11.

## 5. Proposed contract (approval required)

### 5.1 Client registration and configuration

There is exactly one client, registered in configuration on both sides - not in a database
table, and not user-editable.

FRRS `config/services.php` gains:

```php
'syllabihub' => [
    'enabled'                 => env('SYLLABIHUB_ENABLED', false),
    'base_url'                => env('SYLLABIHUB_BASE_URL', 'http://localhost:8001'),
    'client_id'               => env('SYLLABIHUB_CLIENT_ID'),
    'client_secret'           => env('SYLLABIHUB_CLIENT_SECRET'),
    'revocation_secret'       => env('SYLLABIHUB_REVOCATION_SECRET'),
    // Exactly ONE of the next two keys is populated, depending on S03-OPEN-03.
    // Fingerprint key for Option 1 or Option 2:
    'session_fingerprint_key' => env('SYLLABIHUB_SESSION_FINGERPRINT_KEY'),
    // Encryption key for Option 3 only; distinct from APP_KEY and every key above.
    'session_encryption_key'  => env('SYLLABIHUB_SESSION_ENC_KEY'),
    'redirect'                => env('SYLLABIHUB_REDIRECT', 'http://localhost:8001/auth/frrs/callback'),
    'code_ttl'                => env('SYLLABIHUB_CODE_TTL', 60),
    'transaction_ttl'         => env('SYLLABIHUB_TRANSACTION_TTL', 600),
],
```

SyllabiHub `config/services.php` gains a mirrored `frrs` block:

```php
'frrs' => [
    'enabled'           => env('FRRS_INTEGRATION_ENABLED', false),
    'base_url'          => env('FRRS_BASE_URL', 'http://localhost:8000'),
    'issuer'            => env('FRRS_ISSUER', 'http://localhost:8000'),
    'client_id'         => env('FRRS_CLIENT_ID'),
    'client_secret'     => env('FRRS_CLIENT_SECRET'),
    'revocation_secret' => env('FRRS_REVOCATION_SECRET'),
    'redirect'          => env('FRRS_REDIRECT', 'http://localhost:8001/auth/frrs/callback'),
    'introspection_ttl' => env('FRRS_INTROSPECTION_TTL', 0),
],
```

Secret handling rules:

- **Exactly three active secrets, never interchanged** (`D-19`, `D-27`, corrected in revision 5):
  1. the **client authentication secret** (`*_CLIENT_SECRET`), used only for the token endpoint and introspection client authentication;
  2. the **revocation signing secret** (`*_REVOCATION_SECRET`), used only as the HMAC key for revocation notices;
  3. **exactly one** FRRS-only session-reference key, selected by `S03-OPEN-03`:
     - **fingerprint key** (`SYLLABIHUB_SESSION_FINGERPRINT_KEY`) for Option 1 or Option 2, used only to derive the keyed one-way fingerprint (6.4); or
     - **session encryption key** (`SYLLABIHUB_SESSION_ENC_KEY`) for Option 3, distinct from `APP_KEY`, the client secret and the revocation secret.
  The fingerprint key and the encryption key are **mutually exclusive**: at most one is populated
  and required at any time. None is derived from another, and none is used for two purposes.
  Both configuration keys may appear in the proposed config block above, but only the one belonging
  to the selected option may be supplied.
- The FRRS `SYLLABIHUB_REVOCATION_SECRET` and the SyllabiHub `FRRS_REVOCATION_SECRET` must hold the **same** value; that shared value is the HMAC key. Neither the fingerprint key nor the encryption key is **ever** shared with SyllabiHub.
- All configured values exist only in each application's local `.env`, which stays Git-ignored. They are not committed, not written to documentation and not printed in logs or test evidence.
- Proposed minimum length is 32 random bytes, base64url encoded. Exact generation commands belong to implementation, not to this document.
- Rotation is proposed as an overlap window: a `*_REVOCATION_SECRET_PREVIOUS` value may be accepted for a bounded period (proposed 24 hours), after which only the current secret verifies. Verification fails closed when neither key matches. Exact overlap duration requires owner confirmation at implementation (`S03-OPEN-02`). Fingerprint-key and encryption-key rotation are addressed in 6.4.9.
- `introspection_ttl` defaults to `0`, meaning no positive cache at all (`D-05`, 5.11). It is not a tuning knob: raising it requires a separate security review.
- Configuration values are read through `config()`, never `env()`, outside config files, so configuration caching remains correct.

### 5.2 Routes - FRRS (all new)

| Method | Path | Middleware | Purpose |
|---|---|---|---|
| `GET` | `/syllabihub/authorize` | `web` **only** (no `auth`) | Public entry: validate the request, persist a pending transaction, then either redirect to `/login` or issue a one-time code |
| `POST` | `/api/syllabihub/token` | `api` (stateless), `throttle` | Server-to-server code redemption |
| `POST` | `/api/syllabihub/introspect` | `api` (stateless), `throttle` | Server-to-server context validity check |

`/api` routes require adding `api: __DIR__.'/../routes/api.php'` to `withRouting()` in
`bootstrap/app.php` (one line) and a new `routes/api.php`. This keeps the token endpoints
outside the session/CSRF middleware instead of weakening `validateCsrfTokens`.

The authorize route is deliberately **not** behind `auth`, because `redirectGuestsTo(abort(401))`
would otherwise return 401 to a SyllabiHub-originated user who has no FRRS session yet (`C-03`).
Authentication is enforced inside the handler instead.

When `services.syllabihub.enabled` is false, the three routes follow the single status policy in
5.16: `/syllabihub/authorize` returns `404`, and the token and introspection endpoints return
`503`. No code is issued and no context is marked active.

### 5.3 Routes - SyllabiHub (all new)

| Method | Path | Middleware | Purpose |
|---|---|---|---|
| `GET` | `/auth/frrs/redirect` | `web` | Create the transaction (`state`, `nonce_digest`, PKCE) and redirect to FRRS `authorize`; used by both entries |
| `GET` | `/auth/frrs/callback` | `web` | Validate `state` and `nonce_digest`, redeem the code, create the SyllabiHub session |
| `GET` | `/auth/frrs/back` | `web` | `Go back to FRRS` - navigation only, no revocation |
| `POST` | `/api/frrs/revocations` | `api` + signature check | Receive an authenticated revocation notice |

When `services.frrs.enabled` is false, the policy in 5.16 applies: `/auth/frrs/redirect` and
`/auth/frrs/callback` return a safe `404` status page and no session can be created, the
revocation receiver keeps accepting valid late notices, and the navigation-only back route keeps
working. Neither exception can grant access.

### 5.4 Authorization request (SyllabiHub -> FRRS)

`GET http://localhost:8000/syllabihub/authorize`

| Parameter | Required | Rule |
|---|---|---|
| `response_type` | yes | Must be `code` |
| `client_id` | yes | Must equal the configured `syllabihub.client_id` |
| `redirect_uri` | yes | Must equal the configured callback exactly (no prefix matching, no user input) |
| `state` | yes | 32+ random bytes, base64url; stored hashed server-side at SyllabiHub |
| `nonce_digest` | yes | base64url SHA-256 of a 32-byte random nonce generated at SyllabiHub; the digest is the only nonce-derived value that may enter a URL; stored at SyllabiHub, bound to the code and returned only in the server-to-server token response (5.4.1) |
| `code_challenge` | yes | Base64url SHA-256 of the verifier |
| `code_challenge_method` | yes | Must be `S256`; `plain` is rejected |
| `entry` | yes | `homepage` or `workspace` (audit only; no behavioural difference) |

Rejections return a safe error to the registered callback or a plain 400 page - never an open
redirect. No parameter is ever treated as a redirect target.

#### 5.4.1 Nonce commitment (`D-26`, corrected in revision 4 by `D-35`)

`state`, the PKCE pair and the nonce commitment are three separate values with three different
jobs. None is derived from another and none is reused as another.

| Value | Purpose | Where it travels | What it protects against |
|---|---|---|---|
| `state` | Correlates the browser redirect with the transaction that started it | Query string, echoed back to the callback | Forged or mismatched authorization responses, and cross-site request injection into the callback |
| PKCE verifier/challenge | Proves the party redeeming the code is the party that started the transaction | Challenge in the query string; verifier only in the server-to-server token call | Authorization-code interception and injection |
| `nonce_digest` (commitment) | Binds the issued context assertion to this exact transaction and detects assertion substitution or replay | Digest in the query string and in the token response; **raw nonce nowhere** | Response/assertion substitution and replay across transactions |

**Protocol choice.** A standard OIDC nonce is normally carried as raw plaintext in the
authorization request and returned verbatim in the identity token. That pattern would put reusable
nonce material in a browser URL, referrer and proxy log. No stronger raw-nonce protocol feature is
available in this local Stage 2 design, so the contract uses a **commitment**: the browser and FRRS
handle only `nonce_digest = base64url(SHA-256(raw_nonce))`. There is no requirement for FRRS to
recover the raw nonce: it only has to carry and return the same digest. This preserves the
binding property without putting the secret in browser-visible locations. It is a local design
choice, not a claim of OIDC conformance.

Definitions used consistently across this contract and both architecture documents:

- **Raw nonce** - 32 cryptographically random bytes (`random_bytes`) produced by SyllabiHub and
  base64url-encoded **in memory only**. It is never stored, sent, logged or returned.
- **`nonce_digest`** - `base64url(hash('sha256', $rawNonceBinary, true))`. This is the commitment,
  the request parameter, the FRRS stored value and the token-response value.

Lifecycle:

1. **Generation.** SyllabiHub generates the raw nonce at transaction creation, independently of
   `state` and the PKCE verifier, and immediately reduces it to `nonce_digest`.
2. **SyllabiHub storage.** Only `auth_transactions.nonce_digest` (unique) is persisted. The raw
   nonce is held only for the in-memory computation and then discarded; it is never written to the
   database, the Laravel session, a log or an audit record.
3. **Browser request.** The authorization request carries `nonce_digest` as a query parameter
   (5.4). This is a one-way commitment: observing it does not reveal the raw nonce and does not by
   itself authorize anything.
4. **FRRS validation and storage.** FRRS checks that `nonce_digest` is present and is a valid
   base64url-encoded 32-byte SHA-256 value, then stores **the digest** in the pending record (5.5)
   and in `frrs_syllabihub_authorization_codes.nonce_digest`. FRRS never receives or stores the raw
   nonce.
5. **Token exchange.** FRRS returns the same `nonce_digest` in the server-to-server token response
   (5.8). This response is not browser-visible.
6. **Commitment comparison.** SyllabiHub compares the returned digest with the digest stored for
   the transaction resolved from `state`, using a constant-time comparison (`hash_equals`). A
   mismatch fails the whole handoff even when `state` and PKCE are valid.
7. **One-time consumption.** `nonce_consumed_at` is set atomically with the transaction's
   `consumed_at`. A second use of the same commitment is rejected.
8. **Expiry and replay.** The commitment inherits the transaction lifetime (10 minutes, `D-04`).
   An expired transaction fails; a replayed commitment fails because it is already consumed and
   because the transaction is no longer live. FRRS's code-level single-use rule provides the second
   layer.
9. **No raw exposure.** The raw nonce never appears in a browser URL, redirect, referrer, error
   message, log line, audit payload, database column or test evidence. A failure reports only that
   the transaction is invalid. The digest may appear only in the authorization request, the two
   server-side records and the token response.

If a future design decision replaces the commitment with another mechanism, that decision must be
recorded explicitly with its rationale. Silently dropping the nonce commitment is not permitted.

### 5.5 Pending-transaction initiation for unauthenticated Entry A (Q-02)

The SyllabiHub-initiated handoff must work for a user who has **no FRRS session**. The approved
direction is a public pending-authorization initiation, proposed as follows.

1. SyllabiHub creates the transaction (`state` hash, `nonce_digest`, PKCE verifier, exact callback, `entry`, expiry, browser-session binding) before any FRRS session exists.
2. The browser is sent to `GET /syllabihub/authorize` with the validated parameter set.
3. The FRRS handler validates every parameter, then checks authentication:
   - **Authenticated and an explicit role is present** -> continue at 5.6 and issue a code.
   - **Authenticated but no explicit role** -> store `syllabihub.pending` in the FRRS session and redirect to `/access-control`.
   - **Not authenticated** -> store `syllabihub.pending` in the FRRS session and redirect to `GET /login`.
4. The pending record stores only: the validated parameter set (including `nonce_digest`, never a raw nonce), a creation timestamp, an expiry (proposed 10 minutes, `D-04`), and the initiating `entry`. It never stores a caller-supplied return URL.
5. On successful local login, `frrsLogin` regenerates the session id. Laravel's `regenerate()` preserves the session payload, so `syllabihub.pending` survives. The handler then re-evaluates the role paths in 5.6.
6. If local login is disabled (`SystemSetting::isLocalLoginEnabled()` false), no handoff occurs: the user receives FRRS's existing disabled-login behaviour and the pending transaction expires unused (`TEST-062`).
7. If the pending transaction has expired, is malformed or does not match a live SyllabiHub transaction, no code is issued and a safe error is shown.

This is a proposed design, not an implemented route. It must not be described as existing.

### 5.6 Role-selection interlock across all four paths (Q-03)

A pending SyllabiHub-initiated handoff may resume only when the transaction originated from
SyllabiHub and every eligibility, state, role and context check succeeds. Ordinary direct FRRS
login is unaffected and continues to land on the FRRS dashboard.

| Path | Location | Current behaviour | Proposed behaviour when `syllabihub.pending` is live |
|---|---|---|---|
| Single-role login shortcut | `frrsLogin` 99-107 | sets `active_role_id`, redirects `/dashboard` | resume `/syllabihub/authorize` with the stored validated parameters |
| Access-control one-role shortcut | `showAccessControl` 128-131 | sets `active_role_id`, redirects `/dashboard` | resume `/syllabihub/authorize` |
| Role selection | `selectRole` 160-168 | sets `active_role_id`, `redirect('/dashboard')` | resume `/syllabihub/authorize` |
| Role switching | `switchRole` 189-197 | sets `active_role_id`, `Inertia::location('/dashboard')` | revoke contexts bound to this FRRS session (5.13), then resume `/syllabihub/authorize` |

Both response mechanisms must be handled: `selectRole` returns a plain `redirect()` while
`switchRole` returns an `Inertia::location()`. The resume target is always the stored, validated
`/syllabihub/authorize` parameter set - never a URL taken from the request.

At resume, the issuer re-validates:

1. The pending record is unexpired and was created by a SyllabiHub-initiated transaction.
2. `active_role_id` is explicitly present in the FRRS session.
3. The referenced role row is currently assigned to the authenticated user through the `role_user` pivot.
4. The user row exists and is not soft-deleted.
5. The role-specific eligibility rule in 5.9 passes. `faculty` uses the academic-term rule (5.9.1); `admin`, `director` and `superadmin` are **denied** while `D-25` is unresolved (5.9.2).
6. A **live binding for the current, post-regeneration FRRS session** has been resolved in this request before the code row is inserted (6.4.8). An absent, stale or pre-regeneration binding is a hard refusal.

If any check fails, no code is issued. `User::getActiveRoleAttribute()`'s first-role fallback is
never used anywhere in this path.

**Ordering guarantee.** The single-role login shortcut (F30) sets `active_role_id` and returns its
redirect in the same request as `regenerate()`. The binding registration must therefore run
**before** the resume handler issues a code; it must not be deferred to a middleware that runs only
on the next request. The exact ordering is specified in 6.4.8.

### 5.7 Code issuance (FRRS -> browser -> SyllabiHub)

FRRS stores only `hash('sha256', $code)` plus binding data, then redirects:

```
302 http://localhost:8001/auth/frrs/callback?code=<43-char-base64url>&state=<unchanged>
```

No token, password, cookie, role list or profile data travels in the URL. The code is bound to
the authenticated subject, the selected role, the client, the exact callback, the state
transaction, the PKCE challenge, `nonce_digest` and the selected FRRS session reference (6.4).
Lifetime is **180 seconds** (`DEC-089`, superseding the contract's original 60 s proposal).

### 5.8 Token redemption (SyllabiHub -> FRRS)

`POST http://localhost:8000/api/syllabihub/token`

```json
{
  "grant_type": "authorization_code",
  "code": "<code>",
  "redirect_uri": "http://localhost:8001/auth/frrs/callback",
  "client_id": "syllabihub-local",
  "code_verifier": "<43-127 char base64url>"
}
```

Client authentication: HTTP Basic `client_id:client_secret` (`D-02`, subject to validation; a
body secret is the alternative). Validation order: client credentials -> code exists and
unexpired -> not consumed -> `redirect_uri` matches -> `S256(verifier)` equals the stored
challenge -> user exists and is not soft-deleted -> role still assigned -> role-specific
eligibility passes (`faculty` per 5.9.1; `admin`, `director` and `superadmin` denied while `D-25`
is unresolved) -> atomically mark consumed **within the FRRS database** (5.8.1).

Single use is enforced by a conditional update, not a read-then-write:

```sql
UPDATE frrs_syllabihub_authorization_codes
SET consumed_at = UTC_TIMESTAMP()
WHERE code_hash = ? AND consumed_at IS NULL AND expires_at > UTC_TIMESTAMP();
-- exactly one affected row, otherwise invalid_grant
```

Success (200):

```json
{
  "iss": "http://localhost:8000",
  "aud": "syllabihub-local",
  "sub": "12",
  "role": "faculty",
  "context_id": "b7f1c0e0a9d34e0f9d0f6f0a1c2b3d4e",
  "nonce_digest": "<the same nonce_digest supplied in the authorization request>",
  "iat": 1796000000,
  "exp": 1796000060
}
```

`nonce_digest` is returned only over this server-to-server channel. SyllabiHub compares it with
`auth_transactions.nonce_digest` using `hash_equals`; a mismatch rejects the handoff even when
`state` and PKCE are valid (5.4.1). The raw nonce is never placed in a browser redirect, a URL, a
referrer or a log; the digest appears only in the authorization request, the two server-side
records and this response.

Failure: `400 invalid_request`, `401 invalid_client`, `400 invalid_grant` (single generic code
for unknown/expired/consumed/mismatched - no oracle), `429` when throttled, `503` when the
integration is disabled. Nothing is logged except a correlation id, the client id and the
outcome. Authorization headers and bodies are never logged.

#### 5.8.1 Cross-database atomicity and token-response recovery (`D-41`, revision 5)

FRRS and SyllabiHub are separate Laravel applications with separate databases. There is **no
shared database transaction and no distributed atomicity**. Two local atomic operations are joined
by an HTTP response that can be lost:

| Local atomic operation | Database | Mechanism |
|---|---|---|
| Mark the authorization code consumed exactly once | FRRS | Conditional `UPDATE ... WHERE consumed_at IS NULL` (5.8); commit inside the FRRS database only |
| Consume the transaction, `state` hash, `nonce_digest` and PKCE verifier, then commit the SyllabiHub authentication context | SyllabiHub | One transaction inside the SyllabiHub database only (5.10) |

The complete cross-application exchange is **not** an ordinary local database transaction. Any
wording that suggests consuming the code and the SyllabiHub state "atomically" as one operation is
withdrawn. Neither exactly-once delivery nor a two-phase commit is claimed.

The second row is a **database transaction boundary only**. It does **not** assert that Laravel's
session persistence is part of that transaction. Laravel's standard `StartSession` middleware
ordinarily saves the session after the downstream request handler returns, so a controller-level
database transaction does not automatically include the session write. The separate persistence
boundary, the two proposed approaches and their failure handling are specified in 5.10.1. No
approach is selected, and no authenticated session cookie may be treated as safely created before
the selected mechanism's commit/compensation rules are verified.

Failure cases and required handling:

1. **FRRS rejects the code before consuming it.** No FRRS state change. SyllabiHub receives an
   error, creates no session and may present a safe retry message; the code remains unused until it
   expires.
2. **FRRS consumes the code but the token response is lost before reaching SyllabiHub.** The code
   stays consumed. **It must never be made reusable to compensate for a lost response.** Because
   SyllabiHub cannot complete verification without the response, it creates no session and the
   user must start a fresh SyllabiHub-initiated transaction and handoff.
3. **FRRS returns the token response but SyllabiHub fails before committing its local
   authentication context transaction.** No usable authenticated session may be delivered. The
   consumed code is not restored. Recovery is a fresh handoff transaction; a replayed callback
   cannot produce a partial or second session.
4. **A callback or token exchange is replayed.** FRRS rejects a second redemption of the consumed
   code atomically; SyllabiHub rejects a consumed `state`/`nonce_digest` and does not create a
   second session. Replay is harmless in both databases.
5. **SyllabiHub cannot establish whether its local authentication-context transaction
   completed.** Treat the outcome as **uncertain**, deny access and require a fresh handoff. Do not
   guess, do not re-use the code and do not create a session from an incomplete exchange.
6. **The authentication context is committed but Laravel session persistence fails or is not yet
   confirmed.** This is a distinct local failure, not proof that the handoff succeeded. Under the
   recommended Approach B (5.10.1) the context is committed in a non-authorizing
   `pending_session_persistence` state and is never activated, so neither an authenticated session
   nor a usable context results. Under Approach A the selected design must keep the session write
   inside the committed transaction and reconcile the later middleware save. In both cases no
   authenticated session cookie may be delivered or retained for an unpersisted session, and an
   unrecoverable failure requires a fresh handoff. `TEST-130`.

Recovery rules: preserve single-use code behaviour above all; never create or deliver a SyllabiHub
authenticated session from an incomplete or uncertain exchange; when the code is already consumed
and the exchange cannot be completed safely, require a fresh SyllabiHub-initiated transaction.
Idempotency and database atomicity apply **within each application's own database** only;
session persistence is a separate boundary until explicitly verified under 5.10.1. `TEST-127`,
`TEST-130`.

### 5.9 Identity, role and eligibility claims (Q-01)

| Claim | Source | Note |
|---|---|---|
| `iss` | FRRS `APP_URL` | Corrected to include port `8000` before implementation (`D-10`) |
| `aud` | configured `client_id` | SyllabiHub rejects any other value |
| `sub` | `users.id` | Stable local subject; **not** email, **not** `idp_user_id` (null locally) |
| `role` | `session('active_role_id')` -> `roles.name` | One of the four verified keys only |
| `context_id` | random 16 bytes hex | Opaque reference for introspection/revocation |
| `iat` / `exp` | UTC | `exp` = `iat` + 60s |

Email and display name are deliberately **not** claims. Academic assignments beyond the Faculty
eligibility rule are out of scope for Stage 2; they need their own approved contract in Stage 6/9.

#### 5.9.1 Faculty eligibility (approved)

For `faculty`, eligibility requires an **explicit `Active`** value in the
`user_academic_terms` row for the currently active academic term:

1. Resolve the active term as `academic_terms.is_active = true`.
2. Require **exactly one** active term. Zero active terms, or more than one, is ambiguous and fails closed. This matters because most existing call sites use `->value('id')` or `->first()` and silently accept the first row (F21).
3. Require a `user_academic_terms` row for `(user_id, active_term_id)` whose `status` is exactly `Active`.
4. A missing row, a missing term, an `Inactive` value or an unavailable status source fails closed.

The `HandleInertiaRequests` fallback of `'Active'` when no row exists is a **display** convenience
and is never authorization evidence (F20). This rule is evaluated both at code issuance and at
introspection, so losing eligibility invalidates an existing context.

#### 5.9.2 Non-Faculty eligibility - fail closed (UNRESOLVED, `D-25`, `D-30`)

The owner directed that the Faculty academic-term rule must **not** be automatically imposed on
`admin`, `director` or `superadmin`, and that no global account-status field may be invented.

There is no authoritative non-Faculty eligibility source in the reviewed source:

- `users.status` was dropped (F8).
- `user_academic_terms.status` is term-scoped and models academic-term participation, not administrative account validity.
- The only verified signals for a non-Faculty account are: the user row exists, it is not soft-deleted, the role is currently assigned in `role_user`, and the FRRS session is valid.

**Approved interim policy: deny.** While `D-25` is unresolved, role assignment plus session
validity is **not** sufficient. The earlier revision-2 interim rule that would have allowed these
handoffs is withdrawn and must not be implemented.

| Role | Handoff while `D-25` unresolved | Introspection while `D-25` unresolved |
|---|---|---|
| `faculty` | Allowed, subject to 5.9.1 | `active` only while 5.9.1 passes |
| `admin` | **Denied** - no authorization code issued | Context never reported `active`; reason `non_faculty_policy_unresolved` |
| `director` | **Denied** - no authorization code issued | Context never reported `active`; reason `non_faculty_policy_unresolved` |
| `superadmin` | **Denied** - no authorization code issued | Context never reported `active`; reason `non_faculty_policy_unresolved` |

Rules:

1. A missing eligibility policy must never mean "eligible". Absence of a rule is a denial.
2. The denial is enforced at code issuance **and** at introspection, so a context that somehow exists cannot become active.
3. The launcher remains hidden for these roles, consistent with the denied handoff (5.13).
4. The denial must be a positive, logged decision (`non_faculty_policy_unresolved`) rather than a silent failure, so the state is diagnosable without exposing account data.
5. `D-01` contract approval does **not** resolve `D-25`. Full multi-role Stage 2 acceptance stays blocked until the owner records an explicit policy.

**Evidence or decision required to resolve this:** either (a) an authoritative FRRS-side
account-status source for non-Faculty roles, which does not exist today and would require an
approved FRRS schema change outside this sequence; or (b) an explicit owner decision that
role assignment plus session validity is sufficient for those three roles. Until one is recorded,
the non-Faculty gate remains `UNRESOLVED` and must not be described as complete.

### 5.10 SyllabiHub session creation

1. Verify `state` against the stored hash, unexpired, unconsumed, bound to this browser session.
2. Redeem the code server-to-server with the stored verifier.
3. Verify the returned `nonce_digest` against `auth_transactions.nonce_digest` for this transaction with `hash_equals` (5.4.1); a mismatch rejects the handoff.
4. Verify `iss`, `aud`, `sub` format, `role` in the four keys, `exp` not passed.
5. Apply the role-specific eligibility result. `faculty` proceeds on 5.9.1 success; `admin`, `director` and `superadmin` are denied while `D-25` is unresolved (5.9.2).
6. Upsert `external_identities` by `(issuer, subject)` - never by email.
7. Create an `auth_contexts` row for `(external_identity, role_key, context_id)`. No FRRS session
   reference is transferred to or stored in SyllabiHub: FRRS resolves the context to its own
   session reference internally during introspection (6.4.4, 5.11).
8. Prepare the authenticated session values (`auth_context_id`, `external_identity_id`, `role_key`,
   `last_checked_at`) and `session()->regenerate()`. **Do not assume** Laravel's normal
   end-of-request session save is part of the database transaction in step 7; the persistence
   boundary and failure handling are specified in 5.10.1 (Approach B, `D-49`).
9. Clear the transaction (verifier, `state` hash, `nonce_digest`) atomically **within the
   SyllabiHub database** as part of the local authentication-context transaction, then follow the
   selected persistence approach before redirecting to the workspace. Under the recommended
   Approach B (5.10.1) the context remains non-authorizing until it is activated after confirmed
   session persistence. This is a local database operation, not a cross-application transaction
   (5.8.1).

`last_checked_at` is observability metadata only. With `introspection_ttl = 0` (`D-05`) it never
authorizes a request; every protected request performs a fresh check (5.11).

The role maps deterministically: `faculty` -> Faculty, `admin` -> Admin, `director` -> Director,
`superadmin` -> Super Admin. No role picker, no title/email inference. The effective permission
checklist and eligible context-scoped overrides are applied after the mapping; a missing or
unresolvable `launch.access` result denies the session.

#### 5.10.1 SyllabiHub session persistence and transaction boundaries (`D-44`, `D-49`, `S03-OPEN-10` resolved - Approach B)

Revision 5 described SyllabiHub transaction/`state`/`nonce_digest` consumption and "creation of the
authenticated session" as one local atomic operation. That wording overstated what the documented
flow establishes. Revision 7 added the verified framework lifecycle; revision 8 records the
owner's approval of **Approach B** together with a **mandatory authoritative read-after-write
persistence verification** before activation. The following operations are **separate** and must
not be described as one atomic step:

| # | Operation | Boundary |
|---|---|---|
| 1 | Consume the pending authentication transaction, `state` hash, `nonce_digest` and PKCE verifier | SyllabiHub database transaction |
| 2 | Create the authentication context | Same transaction, in a **non-authorizing** `pending_session_persistence` state |
| 3 | Regenerate the SyllabiHub session id and write the authenticated session payload | Laravel session store |
| 4 | Verify the persisted session by an authoritative read-after-write check | Authoritative write connection, not a replica |
| 5 | Activate the authentication context | Only after step 4 succeeds |
| 6 | Return the browser response | Only after activation succeeds |

**Verified middleware lifecycle (Laravel 13.44.1, read-only source review).**
`Illuminate\Session\Middleware\StartSession::handleStatefulRequest()` performs these steps in this
order: start the session; call the downstream request handler (`$next($request)`); add the session
cookie to the in-memory response; call `saveSession()`; return the response. Consequences the
contract must respect:

1. The session is persisted **after** the downstream handler returns, outside any controller-level
   database transaction.
2. The session cookie is attached to the response **before** `saveSession()` runs, so cookie presence
   is not evidence that persistence succeeded.
3. A manual session save performed inside the controller's database transaction does **not** remove
   the subsequent standard `StartSession` save. Two writes occur, and the later middleware write is
   the one that produces the final persisted session, so a rolled-back "first" write cannot be
   assumed to control the outcome.
4. Session-persistence exceptions are converted into responses by the framework/handler stack. The
   exact behaviour of the installed version and the application's exception configuration must be
   verified during implementation. A persistence failure must never activate the context.

**Approach A - explicit in-transaction persistence (not selected).** Superseded by the owner's
approval of Approach B on 2026-11-30 and retained for the record only. It must not be presented as
the default. It was rejected because the later `StartSession` save cannot be cancelled by a
controller-level manual save, so the following conditions would all have been mandatory:

1. Session persistence explicitly invoked inside the relevant database transaction; relying on
   normal middleware ordering is insufficient.
2. Verified session driver, store and database connection, with the write using the **same
   transactional database connection** and driver operations that honour that transaction.
3. An explicit, verified answer to the subsequent `StartSession` save: whether it is suppressed,
   made idempotent, or accepted as a second write. Two writes must not be assumed to preserve the
   intended rollback and cookie-delivery guarantees.
4. No authenticated session cookie delivered or treated as valid before the required commit.
5. Rollback on failure, with no usable context and no authenticated session, and a fresh handoff.
6. `TEST-130`, `TEST-127` and a review of the exact driver/connection code path before implementation.

**Approach B with a pending-to-active context lifecycle (SELECTED - owner approved 2026-11-30).**
The approved sequence is:

1. Within one SyllabiHub database transaction, validate and consume the pending authentication
   transaction, `state`, PKCE verifier and `nonce_digest` (5.8.1, 5.10).
2. Create the authentication context in a non-authorizing state, `pending_session_persistence`.
3. Regenerate the SyllabiHub Laravel session id and associate the pending context reference with the
   session.
4. Let the standard `StartSession` middleware perform its normal session persistence; do not
   duplicate that write.
5. **Authoritative read-after-write persistence verification (mandatory).** The context must not
   become active merely because `StartSession` returned successfully or a session cookie was
   attached. Before activation the implementation must perform a driver-aware, authoritative
   read-after-write verification of the newly generated SyllabiHub session:
   - The read must use the **authoritative write database connection**, never a potentially stale
     read replica.
   - For the `database` session driver, verify the **actual `sessions` row** for the newly generated
     session id exists and is **valid and unexpired** at verification time.
   - Cookie presence, a successful middleware return, an in-memory session object or a cached
     value are **not** sufficient evidence.
   - The verification must be implemented so that a driver without an equivalent authoritative read
     path fails closed rather than silently skipping the check.
6. After `StartSession` returns, run an explicitly verified finalization mechanism **outside and
   after** that middleware on the response path, while the response is still under application
   control, to activate the pending context.
7. The authenticated browser response must not leave the complete middleware stack until
   finalization succeeds.
8. Protected-request authorization accepts **only** an active context. A pending, failed, missing or
   revoked context never authorizes access.
9. If session persistence, the read-after-write verification or context activation fails, the
   context stays non-authorizing, authenticated access is denied, any cookie in the response is
   handled safely, and a fresh handoff is required when recovery is not safe.
10. An expired pending context may be cleaned up under a documented retention policy.

**Middleware-ordering verification (implementation prerequisite).** The actual SyllabiHub middleware
order must be verified during implementation, not inferred from `web`-group registration. In the
reviewed tree, `bootstrap/app.php` registers no custom middleware and `config/session.php` defaults
to the `database` driver, so the finalization mechanism does not exist yet and its position is
unverified. Verification must confirm that finalization executes after `StartSession` on the response
path, that the read-after-write check reaches the authoritative connection, and how
session-persistence exceptions become responses under the installed framework version.

**Decision.** Approach B is selected and is the implementation baseline (`D-49`). Approach A is not
selected. The remaining work is implementation verification of the finalization position, the
authoritative connection and the exception behaviour, plus `TEST-130`.

### 5.11 Introspection (SyllabiHub -> FRRS)

`POST http://localhost:8000/api/syllabihub/introspect` with client credentials and
`{"context_id": "..."}`.

Response 200:

```json
{"active": true,  "sub": "12", "role": "faculty", "checked_at": "2026-11-30T10:00:00Z"}
{"active": false, "reason": "logout|role_changed|session_expired|account_inactive|term_ineligible|non_faculty_policy_unresolved|unknown_context|integration_disabled"}
```

`active` requires all of: the context row exists and is not revoked; the **selected FRRS session
reference** still satisfies the chosen option's validity rule - Option 1 requires an unterminated
binding seen within `SESSION_LIFETIME`, while Options 2 and 3 require an actual matching current
`sessions` row with non-expired `last_activity` (6.4, 6.4.4); the user exists and is not
soft-deleted; the user still has the recorded role assigned; `active_role_id` still equals the
recorded role; and the role-specific eligibility rule passes - 5.9.1 for `faculty`, and the
`DEC-072` eligibility rule for `admin`, `director` and `superadmin` (user exists, is not
soft-deleted, explicitly selected role is assigned, FRRS session valid).
No positive result is cached (5.11.1), and no raw session id is returned in the response.

#### 5.11.1 Zero positive cache (`D-05`, corrected in revision 3)

`services.frrs.introspection_ttl` is **`0`**. Revision 2's 60-second positive cache is withdrawn
and must not be implemented.

1. Initial positive introspection cache TTL is `0`.
2. Each protected request performs a fresh FRRS context validation. No previously computed positive answer is reused for any period.
3. A revocation must never be delayed by a cached positive result, so the next protected request after a revocation is denied.
4. FRRS unavailability fails closed: the request is denied with a safe message. There is no grace window and no stale-positive fallback.
5. `last_checked_at` on the SyllabiHub context is written for observability only and is never consulted as an authorization decision.
6. Any future positive caching requires a separate security review and explicit owner approval. It must not be enabled by changing an environment value alone, and the default stays `0` regardless.

Negative results are also never cached as an authorization input. The only permitted reuse is a
**denial** already recorded locally in `frrs_revocations` for the same `context_id`, which can
only deny access and never grant it.

### 5.12 Revocation (Q-04)

#### 5.12.1 Delivery and signing (`D-28`, corrected in revision 3)

`POST http://localhost:8001/api/frrs/revocations`

Headers: `X-FRRS-Event-Id`, `X-FRRS-Timestamp`, `X-FRRS-Signature`.

Canonical signing format - the signature covers the timestamp, the **event id** and the exact body
bytes:

```
signing_string = timestamp + "." + event_id + "." + rawBody
signature      = base64url(HMAC-SHA256(revocation_secret, signing_string))
```

Verification rules:

- `rawBody` is the **exact request-body bytes as received**. The receiver must verify against the
  raw stream it received, never against a re-encoded, re-ordered or pretty-printed JSON document.
  Re-serialising parsed JSON before verification is prohibited because it can change bytes.
- `event_id` and `timestamp` are the exact header values, compared as byte strings.
- Comparison uses a constant-time function (`hash_equals` in PHP). `==`, `===` and `strcmp` are not
  acceptable for signature comparison.
- Because the event id is inside the signed material, modifying `X-FRRS-Event-Id` alone cannot
  pass verification even when the body is untouched.

Body:

```json
{"context_id": "...", "reason": "logout", "occurred_at": "2026-11-30T10:00:00Z"}
```

Rejection and idempotency matrix - every rejection is fail-closed with no state change:

| Condition | Result | State change |
|---|---|---|
| Missing any of the three headers | `401` | None |
| Malformed signature encoding | `401` | None |
| **Invalid signature** | `401` | None; audit entry with no payload |
| **Modified `X-FRRS-Event-Id`** | `401` | None - the event id is signed |
| **Modified body** | `401` | None - the raw bytes are signed |
| Non-numeric or unparseable timestamp | `401` | None |
| **Stale timestamp** (outside +/-300 s) | `401` | None |
| **Duplicate event id** already recorded | `204` | None - idempotent |
| **Replayed identical request** inside the window | `204` after the first success | None |
| Valid signature, unknown `context_id` | `204` | Recorded as a no-op for audit |

On success the context is marked revoked and every SyllabiHub session bound to it is invalidated on
its next protected request. FRRS writes the notice to a durable outbox **before** attempting
delivery and retries from a scheduled command (`routes/console.php` already runs a scheduler, F22),
so a SyllabiHub outage cannot lose a revocation. The signing secret is the shared value in 5.1 and
is distinct from the client secret and from the single selected FRRS-only session-reference key
(fingerprint key for Option 1/2 or encryption key for Option 3).

#### 5.12.2 Termination paths in scope

All verified session-termination paths must queue the durable revocation event:

| Path | Location | Note |
|---|---|---|
| Normal logout | `AuthController::logout()` 213-332 | resolve the session binding (6.4) before `invalidate()`; never read or log the raw session id |
| Unauthorized logout | `AuthController::logoutUnauthorized()` 334-408 | previously unaddressed (`C-05`); same binding resolution |
| Forced termination | `CheckUserStatus` 44-50 | pre-existing stale check (F15); in scope for revocation when it does fire |
| Role switching | `selectRole` / `switchRole` | revoke only the contexts bound to the switching FRRS session (5.13) before writing the new role |

#### 5.12.3 Ordering and failure isolation

The durable event is written **before** the session terminates, and delivery failure must never
prevent FRRS from completing its own logout or session termination. Proposed order:

1. Resolve the FRRS session **reference** for the current session (6.4) and read the context ids
   attached to it. The raw session id is used in memory only to compute the selected option's
   reference value; it is never persisted or logged.
2. Write the outbox row(s) in the same database transaction as any revocation bookkeeping.
3. Complete `Auth::logout()`, `invalidate()`, `regenerateToken()` and cookie clearing exactly as today.
4. Attempt delivery asynchronously; failures are retried by the scheduled command (5.12.5).

A thrown or slow SyllabiHub response must not be able to abort step 3. Per-request introspection
on the SyllabiHub side remains the backstop when delivery is delayed, and because the positive
cache is `0` (`D-05`) a revocation takes effect on the very next protected request.

#### 5.12.4 Diagnostics redaction (D-20)

The future authorized FRRS patch removes, from the logout diagnostics:

- `session_id` - a raw session identifier;
- `cookies` - `$request->cookies->all()`, which on the shared host includes SyllabiHub cookies;
- `user` - the raw email address.

Replacement: a correlation id, the event name, the outcome and non-sensitive metadata. This is a
documentation decision only; no FRRS logging code is modified in this phase.

#### 5.12.5 Outbox retry, back-off and dead-letter handling (`D-31`)

The outbox row is the durable record; delivery is an asynchronous attempt against it. An
undelivered revocation event is **never** silently discarded.

| Field | Purpose |
|---|---|
| `event_id` | Stable idempotency key, generated once and unchanged across every retry |
| `attempts` | Number of delivery attempts made |
| `next_attempt_at` | Earliest time the retry command may attempt again |
| `delivered_at` | Set once, only after the acknowledgment defined in 5.12.6 is received |
| `dead_lettered_at` | Set when the maximum attempt count is reached without success |
| `last_error` | Sanitised failure description (see below) |

**Attempt accounting (`D-37`, reconciled in revision 4).** The initial delivery attempt counts as
**attempt 1** and is made immediately when the outbox row is created. There are **six** further
retry attempts, so the **maximum is 7 attempts in total**. Revision 3's "six delays with a maximum
of 8 attempts" was inconsistent; no seventh delay is invented to preserve the number 8.

| Attempt | When | Kind |
|---|---|---|
| 1 | Immediately on outbox write | Initial delivery |
| 2 | +1 minute after attempt 1 | Retry 1 |
| 3 | +5 minutes after attempt 2 | Retry 2 |
| 4 | +15 minutes after attempt 3 | Retry 3 |
| 5 | +1 hour after attempt 4 | Retry 4 |
| 6 | +6 hours after attempt 5 | Retry 5 |
| 7 | +24 hours after attempt 6 | Retry 6 (final) |

Cumulative earliest times are therefore 0, +1 min, +6 min, +21 min, +1 h 21 min, +7 h 21 min and
+31 h 21 min. `next_attempt_at` records the earliest permitted time for the next attempt; a retry
command that runs later than the scheduled time still attempts once and recomputes the next delay
from the actual attempt time.

The entire schedule and maximum are `PROPOSED`, not institutional policy. They remain subject to
owner confirmation under `S03-OPEN-06`; no duration is invented as a requirement.

**Dead-letter transition.** If attempt 7 fails, `dead_lettered_at` is set and no further automatic
attempt is made. The row is retained, not deleted. A permanent failure (4xx other than `429`,
including a signature rejection) may dead-letter earlier with a distinct `last_error` class,
because retrying a configuration defect does not repair it; manual replay after correction remains
available.

Rules:

- **Never silently discard.** A row is never deleted and never marked delivered without the
  acknowledgment defined in 5.12.6.
- **Dead letter, not deletion.** On reaching the maximum attempt count the row is marked
  `dead_lettered_at` and stops being retried automatically, but remains in the table.
- **Operator visibility.** A proposed read-only command lists dead-lettered events (event id,
  context id, reason, attempts, first and last attempt time, sanitised error). It prints no secret
  and no session identifier.
- **Manual safe replay.** A proposed command re-queues one dead-lettered event by clearing
  `dead_lettered_at` and resetting the back-off. Replay re-signs with a **fresh timestamp** while
  preserving the original `event_id`, so the receiver's idempotency rule makes a repeated delivery
  harmless. Replay is an explicit operator action, never automatic.
- **Idempotency on retry.** A previously delivered event retried for any reason receives `204` with
  no side effects, because the receiver already recorded that `event_id`.
- **Sanitised errors.** `last_error` records only the failure class (transport error, HTTP status
  code, signature rejection, timeout). It never records a response body, response header,
  credential or document content.
- **Body stability.** The exact serialised body bytes are stored once and re-sent unchanged on
  every attempt, so the signature input stays byte-identical across retries.
- **Retention.** Dead-lettered rows are retained indefinitely until an approved retention policy
  exists (`OPEN-013`). No pruning duration is invented here.
- **Ordering.** Delivery order is not significant; each event is independently idempotent.

#### 5.12.6 Delivery acknowledgment (`D-36`, new in revision 4)

Revision 3 referred to a "signature-verified success response", which implied a response signature
that the protocol does not define. **There is no response signature.** The sender verifies the
request signature it constructs; the receiver verifies the request signature it receives. Nothing
is signed on the return path.

Success is defined as:

> The receiver returns **HTTP 204** only after it has verified the incoming request signature
> (5.12.1) **and durably recorded** the `event_id` and its effect. Receipt of that `204` by FRRS
> is the sole acknowledgment that sets `delivered_at`.

Transport requirements: the server-to-server call uses HTTP Basic client credentials over TLS in
any non-local deployment, with the callback URL allow-listed; local staging uses the verified
`localhost:8000`/`:8001` arrangement with no external network. Only the configured receiver URL is
accepted. The `204` body is ignored; no response field is parsed as evidence.

Status handling:

| Receiver result | Sender action |
|---|---|
| `204` | Set `delivered_at`; stop retrying |
| `429` (with `Retry-After`) or `5xx` | Retryable; apply the next back-off delay |
| Transport error or timeout | Retryable; apply the next back-off delay |
| `400`, `401`, `403` | Permanent failure; dead-letter with a distinct error class, no automatic retry |

**Lost acknowledgment.** If the receiver commits the event but the `204` is lost in transit, FRRS
sees a transport error and retries with the same `event_id`, the same stored `payload_raw` bytes and
a fresh timestamp. The receiver's idempotency rule returns `204` again with **no second state
change** (5.12.1). This is safe by construction: the event id is stable, the effect is recorded once,
and a duplicate can only deny access, never grant it. A retry that receives `204` sets
`delivered_at` even if the first delivery was in fact committed.

### 5.13 Role-switch invalidation and launcher visibility

A role switch is a **session-level** event, not an account-level event (`D-29`, corrected in
revision 3). Revision 2's "revoke every active context for that user" was too broad and is
withdrawn.

1. `selectRole`/`switchRole` invalidate the SyllabiHub authorization contexts bound to the **affected FRRS browser session** - the session performing the switch - with reason `role_changed`.
2. Contexts belonging to the same user in other, independent FRRS browser sessions are **not** invalidated by this switch. One browser switching to Director must not sign the same user out of SyllabiHub in a different browser.
3. The new role is verified from the explicit `active_role_id` in that session and from the assigned-role pivot. The first-role fallback is never used.
4. A fresh authorization context is required after the switch; the previous role-bound context is unusable on its next protected request. A Faculty context must never survive a switch to Director in the same session.
5. Account-level changes - removal of an assigned role, or deactivation from an authoritative source - must invalidate **every** affected context across all sessions. That is a separate policy with a separate trigger and is `S03-OPEN-05`; it must not be conflated with session-level role switching.
6. The scoping is enforced by revoking through the **selected session reference** (6.4), so the rule is expressible without storing a raw session identifier.

Launcher visibility (`D-08`, corrected per `C-09`) follows the **effective `launch.access`**
permission of the mapped SyllabiHub profile derived from the currently selected FRRS role, in
line with `DEC-063` and `DEC-069`. The sidebar item is not unconditionally shown to all four
roles: it is shown only when that profile's effective `launch.access` resolves to allowed, and it
is never shown for a role whose handoff is denied under 5.9.2. Sidebar visibility is a
convenience, not a security boundary; SyllabiHub independently enforces the same permission
server-side before creating a session, and denies when the result is missing, stale or
unverifiable.

Implementation note, 2026-11-30 (step 03.11 follow-up): the current FRRS checkout shares
`syllabihub.launch_url` and `syllabihub.launch_access` through `HandleInertiaRequests`. The
latter is computed by `SyllabiHubHandoffService::canLaunchFromSidebar()` from the explicit
`active_role_id`, assigned-role pivot and the same Faculty/term eligibility used by issuance;
it is not a second authorization implementation. The four role-specific sidebars render
`Enter to SyllabiHub` as a plain same-tab anchor only when that shared flag is true. A bare
`/syllabihub/authorize` click round-trips through SyllabiHub's existing
`/auth/frrs/redirect?entry=workspace` so `state` and PKCE remain client-side. Configurable
SyllabiHub role-default/effective checklists remain unresolved under `OPEN-030`/`OPEN-031`
and are not claimed as implemented by this launcher work.

### 5.14 `Go back to FRRS` and FRRS logout

- `Go back to FRRS` -> `GET http://localhost:8000/dashboard` (navigation only; no revocation, no session change on either side).
- FRRS logout -> queue the durable revocation event(s) as described in 5.12.3, then clear the session as today.

### 5.15 CSRF and cookie isolation (prerequisite, not optional)

Cookie names must be stated at three different statuses. They are not interchangeable.

| Cookie | Application | Status | Evidence / effect |
|---|---|---|---|
| `frrs-session` | FRRS | **Current observed local value** | `SESSION_COOKIE` is unset in the local FRRS `.env`; `config/session.php` 130-133 derives the name as `Str::slug(APP_NAME).'-session'` (F18). This is what the browser actually receives today. |
| `SYLLABIHUB_SESSION` | SyllabiHub | **Explicit target for implementation** (`DEC-048`) | Must be set with a unique session-cookie name; it is not a claim about the current bare scaffold. |
| `FRRS_SESSION` | FRRS | **Proposed future override only - `UNVERIFIED`, not approved and not applied** (`DEC-048`) | Would require an explicit `SESSION_COOKIE` value in the FRRS `.env`; no such change is permitted or made in this sequence. It is not the current cookie name. |

Because `frrs-session` and `SYLLABIHUB_SESSION` already differ, `DEC-048` is satisfied at the
session-cookie level **by the observed and target names**, with no runtime change to either
application. Do not describe `FRRS_SESSION` as active, and do not edit either `.env`.

The shared `XSRF-TOKEN` cookie is the one confirmed collision
(`11_SESSION_AND_COOKIE_ISOLATION_BASELINE.md`). Proposed approach, in order of preference:

1. **Distinct CSRF cookie name per app.** SyllabiHub replaces the framework default with an app-owned name (for example `SYLLABIHUB_XSRF`), so FRRS logout cannot delete it and the two apps stop overwriting each other. CSRF stays enabled and token validation is unchanged.
2. If a custom cookie name proves impractical, use distinct local hostnames (`frrs.localhost` / `syllabihub.localhost`) - but that changes the user-confirmed `localhost` arrangement and needs a new decision.

**Complete implementation inventory (revision 5, `D-42`).** Read-only inspection of the current
SyllabiHub tree shows Laravel framework `13.44.1` and a bare frontend: `resources/js/app.js` is
empty, `package.json` has no axios, and `resources/views/welcome.blade.php` has a `csrf-token`
meta tag. There is **no** existing JavaScript XSRF-cookie reader or `X-XSRF-TOKEN` sender. CSRF is
**never disabled**; the following are all proposed responsibilities, none implemented.

| # | Responsibility | Concrete scope |
|---|---|---|
| 1 | Override the CSRF cookie name | In `v13.44.1`, `Illuminate\Foundation\Http\Middleware\PreventRequestForgery::newCookie()` hard-codes `'XSRF-TOKEN'` (line 242). Add `app/Http/Middleware/SyllabiHubRequestForgery.php` extending `PreventRequestForgery` and overriding `newCookie()` to emit an app-owned name (for example `SYLLABIHUB_XSRF`). Also override/review `PreventRequestForgery::serialized()` (line 307). |
| 2 | Register the middleware in the web group | In `bootstrap/app.php`, replace the framework class with the subclass via `$middleware->web(replace: [...])` (or `replaceInGroup`). `validateCsrfTokens()` is deprecated in favour of `preventRequestForgery()`; do not add a second CSRF guard. |
| 3 | Cookie encryption and serialization | `EncryptCookies::encrypt()` encrypts every cookie not in its `except` list, so a JS-readable CSRF cookie must be excluded via `$middleware->encryptCookies(except: ['SYLLABIHUB_XSRF'])`. In `v13.44.1`, `EncryptCookies::serialized($name)` ignores the name and returns the global `$serialize` flag (line 240-243); there is no per-name serialized list to edit. Verify that encryption exclusion and serialization semantics still let the app validate the token; do not assume older Laravel behaviour. |
| 4 | Frontend token transport | Blade `@csrf` hidden `_token` fields work independently of the cookie name. Any future JS client must send a token from the app-owned cookie or the `csrf-token` meta tag and use the matching header (`X-XSRF-TOKEN` vs `X-CSRF-TOKEN`). `resources/js/app.js` and any added frontend code must be updated and verified; adding axios is not required by this sequence. |
| 5 | FRRS logout interaction | FRRS logout expires the literal `XSRF-TOKEN` cookie. With a distinct app-owned name it cannot clear SyllabiHub's CSRF cookie, but this must be browser-verified rather than assumed. Neither app may delete or overwrite the other's CSRF cookie. |
| 6 | Cookie attributes | Verify `path`, `domain`, `SameSite`, `Secure` and `HttpOnly` for both session and CSRF cookies in both apps. The CSRF cookie must remain readable by the app's own frontend while the session cookie stays `HttpOnly`. |
| 7 | Verification | `TEST-096` (SyllabiHub form submission after FRRS logout), `TEST-097` (same-host cookie separation) and `TEST-129` (full cookie-attribute and token-transport inventory). `OPEN-029` stays `CONFIRMED` with browser reproduction `NOT_EXECUTED` until these run. |

This is a code-level override, not a configuration toggle. `OPEN-029` and `TEST-129` were
subsequently resolved by implementing option 1 exactly as inventoried: see
`20_SEQUENCE_03_CSRF_COOKIE_ISOLATION_REPORT.md`. The CSRF cookie is kept encrypted by the standard
`EncryptCookies` middleware so the inherited `X-XSRF-TOKEN` decryption path remains intact; no
JavaScript reader exists in the current frontend. The historical status table above is retained
to show the pre-correction evidence.

### 5.16 Integration enable/disable controls and status policy (C-07, `D-32`)

Both sides gain an explicit, documented integration switch. These controls **do not exist today**
and are proposed here.

| Side | Configuration | Default |
|---|---|---|
| FRRS | `services.syllabihub.enabled` from `SYLLABIHUB_ENABLED` | `false` |
| SyllabiHub | `services.frrs.enabled` from `FRRS_INTEGRATION_ENABLED` | `false` |

Only an explicit `true` or `1` enables the integration. A missing, empty, unparseable or
unexpected value resolves to disabled. Both switches are read through `config()`.

**Single status policy when disabled** - one table, applied identically in 5.2, 5.3 and the tests:

| Endpoint | Owner | Disabled behaviour | Rationale |
|---|---|---|---|
| `GET /syllabihub/authorize` | FRRS | `404` | Browser-facing; do not advertise the surface |
| `POST /api/syllabihub/token` | FRRS | `503` with `error: integration_disabled` | Machine-facing; explicit, retryable, distinguishable from a credential failure |
| `POST /api/syllabihub/introspect` | FRRS | `503` with `{"active": false, "reason": "integration_disabled"}` | Must be distinguishable so SyllabiHub denies rather than treating it as transport noise |
| `GET /auth/frrs/redirect` | SyllabiHub | `404` with a safe status page; no transaction created, no redirect | No new handoff can start |
| `GET /auth/frrs/callback` | SyllabiHub | `404` with a safe status page; no session created; any presented code is ignored | Cannot create access |
| `POST /api/frrs/revocations` | SyllabiHub | **Still accepted**: signature verified, a valid late notice is recorded, `204` returned | Recording a revocation can only deny access, never grant it |
| `GET /auth/frrs/back` | SyllabiHub | **Still functional**: `302` to the FRRS base URL | Navigation only; creates no session and extends no access |

Design rules:

- Defaulting to `false` means a fresh or misconfigured environment cannot silently enable cross-application authentication.
- Disabling prevents new handoffs and denies protected SyllabiHub access. The introspection middleware denies **before** any session is trusted, so a pre-existing session row cannot be used while disabled.
- Disabling never re-enables access and never removes an existing revocation. It cannot be used to bypass revocation.
- The public catalogue is unaffected and remains available, subject only to SyllabiHub's own Public Catalogue Maintenance state.
- The revocation receiver and the navigation-only back route are the only endpoints that stay functional, and neither can grant access.
- Disabling is not a substitute for revocation: existing contexts are denied because introspection fails closed, not because they are marked revoked.

### 5.17 Failure, retry, replay and outage behaviour

| Situation | Required behaviour |
|---|---|
| `state` missing/mismatched/replayed | Reject, no session, safe error page, audit entry |
| Transaction expired (10 min) | Reject, offer a fresh start link |
| Code expired (60 s) | `invalid_grant`, no session |
| Code replayed | Second redemption fails atomically; first session is unaffected |
| Wrong `client_id` / audience | `invalid_client`, no session |
| Wrong `redirect_uri` | Rejected before any redirect; no open redirect |
| Role missing/unassigned/stale | No code issued; safe message; no fallback role |
| `admin`, `director` or `superadmin` while `D-25` unresolved | Denied at issuance and at introspection; reason `non_faculty_policy_unresolved` (5.9.2) |
| Faculty eligibility missing or `Inactive` | No code issued; safe message; no fallback |
| Ambiguous active academic term (0 or >1) | Fail closed; no code issued |
| `nonce_digest` missing or mismatched | Handoff rejected even when `state` and PKCE are valid (5.4.1) |
| `nonce_digest` replayed or already consumed | Rejected; no session |
| Commitment or transaction expired (10 min) | Rejected; offer a fresh start link |
| Integration disabled on either side | New handoffs refused; protected access denied; public catalogue unaffected; revocation receiver still records valid notices (5.16) |
| FRRS unavailable during callback | Safe error page; no session; retryable |
| Code consumed but token response lost | No reusable code, no SyllabiHub session; a fresh handoff is required (5.8.1, `TEST-127`) |
| SyllabiHub authentication-context commit fails after a valid token response | No authenticated session created from an uncertain outcome; a fresh handoff is required (5.8.1) |
| SyllabiHub session persistence fails or is uncertain | Apply the selected approach in 5.10.1: no authenticated cookie, pending context never activated, compensation/revocation of any committed context, no orphaned valid context, fresh handoff if unrecoverable (`S03-OPEN-10`, `TEST-130`) |
| Restored older FRRS database backup | Both switches disabled; restored sessions invalidated and contexts revoked; revocation obligations reviewed; fresh handoff after verification (6.4.11, `TEST-128`) |
| FRRS unavailable during a protected request | Deny (fail closed), safe message, no grace window, no cached positive result |
| FRRS logout while SyllabiHub is down | Outbox retains the notice; retry and dead-letter handling apply; per-request introspection still denies |
| Duplicate revocation notice | Idempotent 204, no side effects |
| Revocation signature invalid, or event id/body modified | `401`, no side effects, fail closed (5.12.1) |
| Revocation timestamp stale (outside +/-300 s) | `401`, no side effects |
| Revocation delivery exhausted | Row dead-lettered, retained, visible to operators, replayable manually (5.12.5) |
| Throttling | 429 with `Retry-After`; UI shows a retry message |

## 6. Proposed storage

### 6.1 Ownership rule

Two distinct ownership domains, stated explicitly to avoid the `DEC-044` ambiguity (`P-05`):

- **FRRS database:** FRRS-owned integration records only - authorization codes, authentication contexts with their selected **non-plaintext** FRRS session reference (6.4; the mechanism is not yet selected) and the revocation outbox. Metadata supporting the chosen reference is added only where that option requires it. These support the FRRS side of the handoff and revocation. They are named with the `frrs_syllabihub_*` prefix to make their ownership unambiguous.
- **SyllabiHub database:** all SyllabiHub application and workspace data, including the external identity mapping, authentication transactions and contexts, and received revocations. No SyllabiHub domain table is created in the FRRS database, and no FRRS institutional table is copied into SyllabiHub.

`DEC-044` forbids creating SyllabiHub tables in the FRRS database. The `frrs_syllabihub_*` tables
are **FRRS integration tables** that happen to be SyllabiHub-related by purpose, not SyllabiHub
persistence. This distinction must be restated whenever the schema is approved.

**Table count is conditional on `S03-OPEN-03`** (`D-13`, corrected in revision 5):

| Option | FRRS integration tables | Additional change outside integration tables |
|---|---|---|
| Option 1 - registry | **4**: codes, session bindings, contexts, outbox | None |
| Option 2 - indexed fingerprint | **3**: codes, contexts, outbox | Nullable indexed `session_fingerprint` column on the existing `sessions` table |
| Option 3 - encryption | **3**: codes, contexts, outbox | `session_id_enc` column on the integration context row |

Four FRRS integration tables are **not** required under every option; only Option 1 has the
`frrs_syllabihub_session_bindings` table. No option places a SyllabiHub domain table in the FRRS
database.

### 6.2 FRRS tables (one migration; Option 3 composition)

| Table | Columns (proposed) | Applies to |
|---|---|---|
| `frrs_syllabihub_authorization_codes` | `id`, `code_hash` (unique), `nonce_digest` (unique), `user_id`, `role_id`, `client_id`, `redirect_uri`, `code_challenge`, `context_id`, `session_binding_id` (Option 1) or `session_fingerprint` (Option 2) or `session_id_enc` (Option 3), `expires_at`, `consumed_at`, `created_at` | All options |
| `frrs_syllabihub_session_bindings` | `id`, `binding_id` (unique, opaque random), `session_fingerprint` (unique, keyed HMAC - **not** the session id), `user_id`, `first_seen_at`, `last_seen_at`, `terminated_at`, `terminated_reason` | **Option 1 only** |
| `frrs_syllabihub_auth_contexts` | `id`, `context_id` (unique), `user_id`, `role_id`, `session_binding_id` (Option 1) / `session_fingerprint` (Option 2) / `session_id_enc` (Option 3) - **never** a raw session id, `created_at`, `revoked_at`, `revoked_reason` | All options |
| `frrs_syllabihub_revocation_outbox` | `id`, `event_id` (unique), `context_id`, `reason`, `payload_raw` (exact signed body bytes), `attempts`, `next_attempt_at`, `delivered_at`, `dead_lettered_at`, `last_error`, `created_at` | All options |

Option 3 is selected (`D-47`): the code and context rows store the authenticated ciphertext
`session_id_enc`; there is no session-binding table and no `session_fingerprint` column. The Option 1
and Option 2 columns above are retained only as comparison history. No column in any of these tables
holds a raw FRRS session identifier (6.4). The existing `sessions` table already holds raw session ids
and is outside this invariant (6.4.10).

**Direct correlation under Option 2.** The identical `session_fingerprint` value in
`sessions.session_fingerprint`, the authorization-code row and the FRRS-hosted integration context
row lets a reader with access to those tables join a handoff context directly to a `sessions` row.
That join does not require the HMAC key or the raw session id. It is a serious correlation risk and
is distinct from Option 1's registry-only design and Option 3's key-dependent decryption (6.4.10).
The fingerprint remains a keyed pseudo-identifier, not plaintext session-ID storage.

### 6.3 SyllabiHub tables (one migration)

| Table | Columns (proposed) |
|---|---|
| `external_identities` | `id`, `issuer`, `subject`, `first_seen_at`, `last_seen_at`, unique(`issuer`,`subject`) |
| `auth_transactions` | `id`, `state_hash` (unique), `nonce_digest` (unique), `code_verifier` (encrypted), `redirect_uri`, `entry`, `session_id_hash`, `expires_at`, `consumed_at`, `nonce_consumed_at`, `created_at` |
| `auth_contexts` | `id`, `external_identity_id`, `role_key`, `context_id` (unique), `status` (`pending_session_persistence` \| `active` \| `revoked`), `issued_at`, `activated_at`, `last_checked_at`, `revoked_at`, `revoked_reason` - no FRRS session reference is stored in SyllabiHub |
| `frrs_revocations` | `id`, `event_id` (unique), `context_id`, `reason`, `received_at` |

`auth_transactions.session_id_hash` is a hash of **SyllabiHub's own** session id, used only to bind
the transaction to the initiating browser session. Unlike the FRRS cross-application case, this
works because SyllabiHub holds its own raw session id at comparison time and recomputes the hash
from it; no lookup into a session table keyed by the raw value is required.

`auth_contexts.status` implements the approved Approach B lifecycle (`D-49`, 5.10.1). A row is
created as `pending_session_persistence` inside the authentication transaction and is only updated to
`active` (with `activated_at`) after the authoritative read-after-write persistence verification
succeeds. Only `active` contexts authorize access. `revoked` replaces both the previous terminal
state and the earlier implicit revocation flags; `revoked_at`/`revoked_reason` are still recorded.

`auth_transactions.nonce_digest` is the SHA-256 commitment defined in 5.4.1. The raw nonce exists
only in memory between generation and digest computation; it is never a column value. The stored
digest is compared with the FRRS-returned digest with `hash_equals`.

### 6.4 FRRS session reference - three options compared; Option 3 selected (`D-27`, `D-38`, `D-47`)

Revision 2 proposed storing a raw `frrs_session_id`. **That is withdrawn** (`D-27`). No raw FRRS
session identifier may be stored in the FRRS integration database, in SyllabiHub, in a log or in
test evidence. That invariant is not under review.

The owner has **not** accepted revision 3's residual limitation (recent activity rather than exact
session-row existence) as sufficient for the final authentication contract. This section compares
three mechanisms grounded in a read-only inspection of FRRS and its installed Laravel source.
**Option 3 is selected** (`S03-OPEN-03` resolved, `D-47`); Options 1 and 2 are retained only as
comparison history and must not be implemented.

#### 6.4.1 Why a plain hash is not sufficient on its own

FRRS uses the `database` session driver, and the `sessions` table is keyed by `id` - the **raw
session id** (F25). A stored `sha256(session_id)` is therefore write-only: there is no index over
any hash of the session id, and the raw value cannot be recovered from the hash, so it cannot be
used to look the session row up. Any claim that "hashing the session id solves the lookup problem"
would be false. All three options below avoid that mistake.

#### 6.4.2 Verified FRRS session implementation (Phase 2.2, read-only)

| Verified fact | Evidence | Consequence for this decision |
|---|---|---|
| No custom session handler exists; Laravel `v12.49.0` `DatabaseSessionHandler` is constructed directly | `SessionManager.php` 88-98; no `SessionHandler` subclass, `Session::extend()` or provider override in `app`/`config`/`bootstrap` | Any fingerprint column or handler change needs a new FRRS class and registration point |
| `read()` = `find($sessionId)` on the primary key; `write()` inserts or updates by `id`; `destroy()` deletes by `id`; `gc()` deletes `last_activity <= now - lifetime` | `DatabaseSessionHandler.php` 94-111, 130-173, 266-281 | The row's existence is meaningful and GC removes it exactly; an indexed column on this row would inherit that lifecycle |
| The row is written only at the end of the request, after `$next($request)` and after the cookie is set | `StartSession.php` 109-131, 221-249; `Store.php` 181-191 | **No newly generated session id has a row during the request that generated it** (F28) |
| `regenerate()` defaults to `migrate(false)`: old row survives, `exists` reset, new id generated | `Store.php` 618-641; `AuthController.php` 95 | A stale pre-regeneration binding stays "recent" after login unless explicitly terminated (F29) |
| `Auth::login()` calls `SessionGuard::updateSession()`, which calls `regenerate(true)` (old row destroyed) | `SessionGuard.php` `updateSession()` | Local login can destroy an old row before the explicit controller `regenerate()`; the two paths differ |
| `invalidate()` = `flush()` + `migrate(true)` | `Store.php` 605-616 | Both logout paths destroy the old row immediately (F12, F14, F15) |
| Explicit replacement/termination call sites | `AuthController.php` 95 (local login), 282 (logout), 358 (unauthorized logout); `IDPController.php` 301 (IDP login); `CheckUserStatus.php` 46 (forced termination) | Every one must terminate or invalidate the binding used by the handoff (6.4.8) |
| Session `lifetime` 480 min; GC lottery `[2, 100]`; `SESSION_ENCRYPT` defaults false | `config/session.php` 35, 50, 117 | Stale-positive windows are bounded by 480 min; GC timing is probabilistic, not exact |
| Framework cipher is `AES-256-CBC`; `APP_PREVIOUS_KEYS` supports rotation | `config/app.php` 98-104 (F31) | Any dedicated encryption key must be separate; no AEAD cipher is configured today |

#### 6.4.3 Option 1 — keyed fingerprint plus independent binding registry (revision 3 proposal)

**Mechanism.** `session_fingerprint = base64url(HMAC-SHA256(session_fingerprint_key, raw_session_id))`
using a FRRS-only key; `frrs_syllabihub_session_bindings` stores `binding_id` (opaque random),
`session_fingerprint` (unique), `user_id`, `first_seen_at`, `last_seen_at`, `terminated_at`.
Middleware upserts the row on authenticated FRRS requests; contexts and codes reference
`session_binding_id`, never a session id.

- **Security properties of the new integration records only.** Deterministic, one-way and keyed:
  no plaintext, no recovery from the registry alone, no useful precomputation without the key.
  Disclosure of the integration tables alone yields no session ids. The proposed registry has no
  fingerprint column on `sessions`, so the registry alone provides no direct equality crosswalk to
  a session row. **This is not risk-free:** the existing `sessions` table already stores raw session
  ids; a full-database compromise exposes them under every option; a missed termination hook leaves
  a stale-positive window; and a key compromise permits guessed-id correlation against the registry
  (6.4.10). Contexts are scoped by an opaque handle.
- **Exact guarantee.** Proves that a session with that fingerprint was **seen recently** and has
  not been explicitly terminated. It does **not** prove that a `sessions` row currently exists.
- **Maximum stale-positive exposure.** Up to `SESSION_LIFETIME` (480 min default) after the row is
  removed or the session is silently replaced, unless a termination hook sets `terminated_at`.
  Because `regenerate()` defaults to `false` and GC is probabilistic (`[2, 100]`), a pre-login
  binding can survive as "recent" for that whole window even though a new id is in use.
- **Termination / replacement paths to hook.** All five explicit call sites in 6.4.2, plus
  framework-driven `regenerate(true)` inside `Auth::login()`, plus GC expiry and any external row
  deletion (the latter cannot be hooked by application code).
- **Failure modes.** Registry loss or truncation fails closed (re-handoff) but cannot detect exact
  row removal. Key rotation invalidates all bindings. A missed hook leaves a stale-positive.
- **Files affected.** New binding model/migration/middleware and the fourth integration table; no
  change to `sessions` or the framework handler.
- **Complexity.** Low: one new table, one middleware, no framework extension point.
- **Risk to existing FRRS behaviour.** Very low; no existing session path is touched.
- **Required tests.** `TEST-120` (fingerprint, no raw id, stale binding fails closed), `TEST-122`,
  `TEST-125`, `TEST-126`, plus a test that externally removed rows eventually fail closed.
- **Rollback.** Drop the new table and revert the middleware; no session-store recovery needed.

#### 6.4.4 Option 2 — indexed fingerprint on the existing FRRS `sessions` row

**Mechanism.** Add a nullable **indexed** `session_fingerprint` column to `sessions` and have a
custom session handler write `base64url(HMAC-SHA256(session_fingerprint_key, raw_session_id))`
into that column whenever the session is saved. Because Laravel's
`SessionManager::createDatabaseDriver()` constructs `DatabaseSessionHandler` directly, this
requires either a `SessionManager` subclass overriding `createDatabaseDriver()` or a registered
driver name via `Session::extend()` with a config change. The handler subclass overrides
`getDefaultPayload()` to add the fingerprint key; `performInsert`, `performUpdate`, `destroy` and
`gc()` can remain framework implementations. `gc()` removes the fingerprint together with the
row, so no separate registry can outlive the session.

**Complete fingerprint data flow (revision 5).** The exact field at each step is listed; there is
**no** `session_binding_id` in this option and no implied mapping from an opaque id to a
fingerprint.

| Step | Field / value | Where it lives | Notes |
|---|---|---|---|
| 1 | raw session id (`$request->session()->getId()`) | Memory only | Read after `regenerate()` in the same request (6.4.8) |
| 2 | `session_fingerprint = base64url(HMAC-SHA256(session_fingerprint_key, raw_session_id))` | Memory, then written by the custom handler | Deterministic and keyed; the key is FRRS-only |
| 3 | `sessions.session_fingerprint` | Existing FRRS `sessions` row | Nullable, indexed; written on every session save; removed with the row by `destroy()`/`gc()` |
| 4 | `frrs_syllabihub_authorization_codes.session_fingerprint` | New integration code row | The **fingerprint value itself**, copied from step 2 at issuance; no binding table and no opaque handle |
| 5 | `frrs_syllabihub_auth_contexts.session_fingerprint` | New integration context row | Copied from the consumed code row during token redemption; the code row is consumed but the context keeps the value |
| 6 | Introspection: `context_id` -> context row -> `session_fingerprint`, then `SELECT id, last_activity FROM sessions WHERE session_fingerprint = ?` | FRRS | Require exactly one matching row with non-expired `last_activity`; then apply user/role/eligibility checks |
| 7 | `logout`, `invalidate()`, `regenerate(true)`, `gc()` | `sessions` row deleted | The indexed lookup then finds no row, so `active` becomes `false` immediately |
| 8 | `regenerate(false)` | Old `sessions` row **survives** with the old fingerprint | The old fingerprint could still resolve, so the old context must be explicitly revoked (`revoked_at`, reason `session_replaced`) before a new code is issued (6.4.8) |
| 9 | Fingerprint-key rotation | All stored fingerprints | New lookups use the new key, so previously stored values no longer match and every in-flight context fails closed until a fresh handoff; an optional bounded overlap is `S03-OPEN-02` |

**Same-request constraint.** Step 3 is not automatically satisfied for a freshly regenerated id:
Laravel writes the session row only at the end of the request (F28). The option-2 hook must force
the handler write (or explicitly create the row with its fingerprint) **before** step 4 inserts the
code row. The ordinary end-of-request `saveSession()` is too late. The mandatory ordering in 6.4.8
still applies and `S03-OPEN-07` remains open.

**Direct database correlation risk.** Because the **same fingerprint value** is written to
`sessions.session_fingerprint`, `frrs_syllabihub_authorization_codes.session_fingerprint` and
`frrs_syllabihub_auth_contexts.session_fingerprint`, a reader with access to the relevant FRRS
tables can resolve `context_id` → integration fingerprint → matching `sessions` row by equality.
The HMAC key is not needed for that join, and the raw session id need not be recovered: the joined
`sessions.id` is already present in the table. This does **not** make the fingerprint a plaintext
session identifier, and it does not by itself forge a browser cookie, but it is a material
correlation risk that must not be described as unique to Option 3.

**Minimal schema alternatives.**

- **Preferred candidate if Option 2 is later selected: store the fingerprint value directly** in
  both integration rows (no new table). Consequences: no extra join, O(1) indexed lookup, one
  43-character column per row, and the fingerprint becomes a persistent correlate that must be
  protected like the other pseudo-identifiers. It also creates the direct context-to-session join
  described above. No uniqueness constraint is required on `sessions.session_fingerprint`; a
  normal index is sufficient and is more tolerant of legacy rows. This is a subalternative within
  an unselected option, not an implementation decision.
- **Rejected alternative: carry `session_binding_id` and add a mapping table.** This is the option-1
  registry in disguise: it adds a fourth table, a second liveness store that can go stale and a
  join that the exact-row check does not need. Do not describe an opaque `session_binding_id` as if
  it identified a fingerprint unless that mapping actually exists.
- **Rejected alternative: store the raw session id in the integration rows.** Violates the
  non-negotiable invariant (`D-27`) regardless of how the lookup is performed.

- **Security properties of the new integration records only.** Non-reversible and keyed; exact
  row existence is verifiable with an indexed lookup; no additional liveness registry to keep in
  sync. The equality crosswalk between integration rows and `sessions` is available to a database
  reader **without** the key, which is the distinguishing risk of this option. As under every
  option, the existing `sessions` table still contains raw session ids, so a full-database
  compromise exposes them; key compromise is not required for the direct context-to-session join
  and does not by itself grant browser-cookie forgery (6.4.10).
- **Exact guarantee.** `active` requires an actual current row with the matching fingerprint and
  non-expired `last_activity`. Once GC or logout deletes the row, the context cannot be active.
- **Maximum stale-positive exposure.** Bounded by the framework's own `last_activity` expiry
  (480 min default) and by immediate deletion on `invalidate()`. There is no independent registry
  window beyond the session's own validity.
- **Termination / replacement paths.** Inherited from Laravel: `invalidate()`, `regenerate(true)`
  and `gc()` all delete the row carrying the fingerprint. `regenerate(false)` still leaves the old
  row, so 6.4.8 must terminate the old binding explicitly. No per-path hook is needed for row
  deletion itself.
- **Failure modes.** A handler registration mistake can affect **all** FRRS sessions, not just
  handoff sessions; a missing column breaks every session write; key rotation makes stored
  fingerprints unverifiable; and within the regenerating request the new row does not exist yet
  (F28, 6.4.8).
- **Files affected.** `config/session.php` (possibly the driver name), `config/app.php` or a new
  provider, a new handler/manager class, a new migration on the existing `sessions` table, and
  the integration controller. This is the only option that alters existing session storage.
- **Complexity.** Medium-high: custom framework extension point plus a migration on a live,
  security-critical table.
- **Risk to existing FRRS behaviour.** Highest of the three. Local login, session regeneration,
  role switching, logout, IDP login and every other session-backed feature share this handler.
  Mitigation: additive nullable column, unchanged insert/update/destroy/gc logic, staged review and
  rehearsed migration rollback (section 10).
- **Required tests.** All of `TEST-120`, `TEST-122`, `TEST-125`, `TEST-126`, plus regression tests
  for local login, role selection/switching, both logout paths, IDP login path, session
  regeneration and GC; and a migration up/down rehearsal on the isolated copy.
- **Rollback.** Revert the provider/handler, drop the column with a migration-specific rollback;
  requires the twelve safety gates in section 10 because it touches an existing table.

#### 6.4.5 Option 3 — authenticated encryption of the raw session id at rest (SELECTED)

**Owner decision (2026-11-30).** Option 3 is selected (`S03-OPEN-03` resolved), and
**AES-256-GCM** with a dedicated FRRS-only encryption key is selected as the primitive
(`S03-OPEN-08` resolved, `D-47`/`D-48`). The selection is subject to successful implementation
validation, secure key handling and testing; the requirements below are binding:

1. A **dedicated FRRS-only encryption key**; `APP_KEY` is never reused for this purpose.
2. A **fresh cryptographically secure random nonce/IV** for every encryption operation; nonce reuse
   is a defect.
3. Correct **authentication-tag handling**: the tag is stored with the ciphertext, verified on every
   decryption, and a tag mismatch fails closed.
4. **Associated data** that binds the ciphertext to its intended purpose and record, for example the
   `context_id`, client and purpose, so a ciphertext cannot be moved between rows.
5. A **versioned ciphertext representation** that identifies the scheme and key version.
6. **Key-version identification** plus an explicit rotation and retirement policy, including
   fail-closed behaviour for contexts encrypted under a retired or unavailable key.
7. **Fail-closed behaviour** on tampered ciphertext, wrong key, missing key or unavailable key
   service: no session, no active context, no partial authorization.
8. The raw session id exists **only in application memory** during encryption, decryption and lookup.
9. Raw session ids are **never logged or persisted** outside the existing FRRS `sessions` table.
10. Introspection must check the **actual FRRS `sessions` row and its expiry**, not merely the
    presence of an integration record.
11. **No custom session handler and no modification to the existing `sessions` table** are needed for
    this option.

**Mechanism (requirements, not a selected implementation).** Store `session_id_enc` in the FRRS
integration code row and context row (not in `sessions`): a ciphertext of the raw session id
produced with a dedicated `SYLLABIHUB_SESSION_ENC_KEY`. At introspection, decrypt to obtain the raw
id and query `sessions.id = ?`; this is an O(1) primary-key lookup. The ciphertext need not be
indexed or deterministic because the lookup occurs after decryption. The phrase
"`HMAC-verified authenticated ciphertext`" used in revision 4 is **withdrawn as an implementation
description**: an HMAC is not an encryption mode and appending one to unauthenticated ciphertext
does not by itself constitute authenticated encryption.

The following are **security requirements to validate before implementation**, not verified facts
about a chosen primitive (`S03-OPEN-08`):

- An **authenticated-encryption construction**, or an explicitly validated encrypt-then-MAC
  construction, that provides confidentiality and integrity together. The primitive, mode, nonce/
  IV handling and versioning are **unselected** and require technical validation.
- **Tamper detection:** any modification to ciphertext, associated metadata or key must cause
  decryption/verification to fail closed with no session created and no context marked active.
- **Dedicated key separation:** a FRRS-only key distinct from `APP_KEY`, the client secret, the
  revocation HMAC secret and the fingerprint key. Do **not** assume the existing FRRS `APP_KEY`
  can simply be reused; the framework cipher is `AES-256-CBC` (F31), which does not by itself
  supply authenticated encryption.
- **Key encoding and storage:** length, format, source and Git-ignored `.env` handling must be
  defined; no key value may be logged or committed.
- **Rotation and retirement:** a fail-closed default for in-flight contexts, an optional bounded
  overlap procedure (`S03-OPEN-02`), and a destruction procedure on confirmed compromise.
- **Associated data / context binding:** where the primitive supports it, bind the ciphertext to
  stable context data (for example `context_id`, client and purpose) so a value cannot be moved
  between records; the exact associated-data set must be validated.
- **No plaintext exposure:** the raw session id must appear only in memory during issuance and
  introspection, never in a column, log, audit record, URL or test evidence.

- **Security properties required of the implementation.** No plaintext at rest; integrity/tamper
  detection; exact row existence verifiable without any change to the session table or handler.
  These are requirements, not claims that an implementation exists or has been verified.
- **Exact guarantee (if implemented correctly).** The same as Option 2: the current `sessions`
  row must exist and be unexpired. The row's own `last_activity` and deletion semantics remain
  authoritative.
- **Failure modes and qualified exposure.** Database access plus the dedicated session-encryption
  key can decrypt `session_id_enc`, recover a raw session id, and associate a specific handoff
  context with that id. This is a **serious confidentiality and correlation risk** and is the
  decisive downside of Option 3. It must **not** be described by itself as browser-cookie forgery or
  confirmed session hijacking: a full FRRS database compromise already exposes raw ids in
  `sessions`, and normal FRRS browser cookies are ordinarily encrypted and signed by Laravel's
  cookie-encryption middleware (6.4.10). Cookie forgery requires the application's
  cookie-encryption/signing key or an application-server compromise, plus construction of a valid
  encrypted/signed cookie; actual impersonation additionally requires an unexpired session row and
  successful passage through the application's middleware. A database-plus-key compromise of the
  dedicated session key is therefore materially less severe than possession of the cookie key or
  control of the application server, but it remains a major exposure. Rotation without overlap
  breaks in-flight contexts; wrong key or tampered ciphertext fails closed. Re-encryption on every
  write must be avoided by storing the ciphertext once. The regenerating-request timing problem
  (F28) still applies: the decrypted id has no row until the end of that request.
- **Files affected.** Integration model/migration and key configuration only; **no** change to
  `sessions`, the handler or the provider. A dedicated key and rotation policy must be defined.
- **Complexity.** Low-to-medium: encryption, decryption, key management and rotation, but no
  session-store modification.
- **Risk to existing FRRS behaviour.** Low for login/regeneration/role switching/logout because
  no existing path is altered; high for confidentiality if the key is mishandled.
- **Required tests.** `TEST-122`, `TEST-125`, `TEST-126`, exact-row lookup success and after row
  deletion, tampered ciphertext rejection, key rotation with and without overlap, and a check that
  no plaintext appears in storage, logs or responses.
- **Rollback.** Drop the integration column/table and remove the key; no session-store recovery,
  but destroy the key material on a confirmed compromise.

**Local runtime status (read-only probe, revision 7; selection recorded in revision 8).** The
installed runtime reports PHP `8.5.12` with `OpenSSL 3.5.9`, and `aes-256-gcm` is present in
`openssl_get_cipher_methods()`. This is a capability probe only: no cipher operation was executed,
no key material was read or generated, and no implementation test was performed. Correct usage, key
handling and version pinning remain **implementation validations** required by the approved
selection (`D-48`), not assumptions.

#### 6.4.6 Comparison

| Criterion | Option 1: registry | Option 2: indexed column | Option 3: encryption |
|---|---|---|---|
| Plaintext in the **new integration records** | No | No | No (reversible with key) |
| Plaintext in the **existing `sessions` table** | Yes, under every option | Yes, under every option | Yes, under every option |
| Exact current-row existence | **No** - recent activity only | **Yes** | **Yes** |
| Direct context-to-session join by database reader | **No** via proposed registry alone (`sessions` has no matching fingerprint field); not risk-free | **Yes** - identical fingerprint joins integration context to `sessions` row without key or raw id | **Only after decryption** with the dedicated key |
| Maximum stale window | up to 480 min if hook missed | session's own TTL | session's own TTL |
| Session-store change | None | Yes, existing live table | None |
| Integration tables only compromised | No session ids; guessed-id oracle only | Fingerprints only; direct crosswalk requires `sessions` access | Ciphertext only |
| Full FRRS database read | Raw session ids from `sessions`; no registry-row equality crosswalk | **Raw ids plus direct fingerprint crosswalk** | Raw ids from `sessions`; ciphertext map requires key to decrypt |
| Database + relevant key | No new session ids from registry; guessed-id oracle only | Direct crosswalk already existed without key; key enables guessed-id testing only | Recovers a specific raw id and context association; **not browser-cookie forgery by itself** |
| Cookie forgery / impersonation implication | No new cookie capability | No new cookie capability from fingerprint crosswalk | Raw-id recovery alone is insufficient; cookie-encryption/signing key or app-server control is a materially different threat level |
| Change blast radius | Integration only | All FRRS sessions | Integration only |
| Complexity / rollback | Low / simple | Medium-high / gated migration | Primitive unselected / key handling |
| Works in regeneration request | Needs in-request registration | Needs forced in-request write | Needs in-request registration |

The scenario-by-scenario threat model and backup implications are in 6.4.10 and 6.4.11.

#### 6.4.7 Recommendation and status (`S03-OPEN-03` resolved)

**Owner decision (2026-11-30). Option 3 is selected** - authenticated encryption of the raw FRRS
session id at rest - with **AES-256-GCM** and a dedicated FRRS-only key as the primitive
(`D-47`, `D-48`; `S03-OPEN-03` and `S03-OPEN-08` resolved). The selection is subject to the
implementation validations in 6.4.5, secure key handling and testing.

Rationale recorded at selection: Option 3 gives exact current-session-row validation without a custom
session handler or any change to the live `sessions` table, which is the highest regression risk to
the working FRRS application. Option 1 does not prove that the underlying `sessions` row still
exists and keeps a stale-positive window. Option 2 gives an exact indexed lookup but requires a
custom session handler and a migration on the live `sessions` table. Option 3's accepted residual
risk is the documented database-plus-dedicated-key correlation and raw-id recovery exposure, which is
not browser-cookie forgery by itself (6.4.10, `D-45`).

Option 1 and Option 2 are **not selected** and must not be implemented. Whichever option is in force
must still satisfy 6.4.8.

#### 6.4.8 Session regeneration and handoff binding ordering (all options)

The verified sequence is: `frrsLogin()` calls `regenerate()` (F29); the single-role shortcut then
sets `active_role_id` and returns its redirect **in that same request** (F30, F28). Laravel writes
the new session row only after the response is built (F28). The following ordering is therefore
mandatory and applies to any option selected in 6.4.7.

1. **Pre-login binding.** A binding may exist for the anonymous pre-login session. It is recorded
   as temporary, is never eligible for a SyllabiHub authorization code, and is terminated or
   marked unusable when the session is regenerated. It is not carried forward as the handoff
   binding.
2. **Regenerated session.** The replacement session id is obtained in memory from
   `$request->session()->getId()` immediately after `regenerate()`. The keyed fingerprint (or the
   encryption input or the indexed column value, according to the selected option) is computed from
   **that** id, not from the id captured before login.
3. **Same-request registration.** The binding for the regenerated session is created/upserted
   **inside the same request**, before the resume handler issues a code. For Option 2 this means
   the session-handler write must be forced or the row created explicitly before issuance; the
   ordinary end-of-request `saveSession()` is too late. For Option 1 the registry upsert is an
   explicit call; for Option 3 the ciphertext row is written explicitly. No registration may be
   left to a middleware that runs only on the *next* request.
4. **Resolution in the same request.** The issuer resolves the active reference by the regenerated
   in-memory session value and writes the **selected** reference into the authorization-code row:
   `session_binding_id` under Option 1, `session_fingerprint` under Option 2 or `session_id_enc`
   under Option 3 (6.2, 6.4.4). Re-reading the cookie or the old reference is prohibited.
5. **Refusal.** If that binding is absent, belongs to the pre-regeneration id, is marked
   terminated, is stale beyond `SESSION_LIFETIME`, or cannot be resolved unambiguously, code
   issuance **refuses** with a safe error. No context is created and no partial session is left.
6. **Old bindings.** On the relevant replacement/termination paths (6.4.2) the previous binding is
   terminated with reason `session_replaced` or `logout` before the new context is issued. This
   covers both `regenerate(false)` (old row survives) and `regenerate(true)`/`invalidate()` (old row
   destroyed).
7. **Multi-role and selection paths.** The multi-role login shortcut forgets `active_role_id` and
   redirects to `/access-control`; no code is issued and no binding is promoted there. The
   access-control one-role shortcut, `selectRole` and `switchRole` do not regenerate, so the
   existing post-login binding is reused **only if** it is current and unexpired; `switchRole`
   additionally revokes role-bound contexts for that session (5.13) before any new code is issued.
   Each path must independently pass the same binding check.

`TEST-122` covers the single-role regeneration race, `TEST-125` covers the multi-role/selection
paths, and `TEST-126` covers the stale pre-regeneration binding refusal.

#### 6.4.9 Rotation, exposure and residual limits

- **Fingerprint key rotation (Options 1 and 2):** default is fail-closed re-handoff; an optional
  bounded `_PREVIOUS` overlap is `S03-OPEN-02`. No unverifiable value is ever treated as active.
- **Encryption key rotation (Option 3):** same fail-closed default; overlap requires a second key
  entry and a retired-key procedure, also `S03-OPEN-02`. The primitive itself is unselected
  (`S03-OPEN-08`).
- **Exposure:** the new integration records contain no plaintext under any option, but the existing
  `sessions` table contains raw session ids. A full FRRS database read therefore exposes live
  session ids regardless of the option; do not describe any option as protecting against that.
  Option 2 additionally permits a direct fingerprint crosswalk without the key; Option 1's registry
  has no matching `sessions` field; Option 3's ciphertext requires the dedicated key to recover or
  map a specific id. None of these facts alone constitutes browser-cookie forgery. Scenario
  distinctions are in 6.4.10.
- **Backup and recovery:** loss of the registry (Option 1), of the integration encryption data
  (Option 3) or of the fingerprint column (Option 2) fails closed. However, a full FRRS database
  backup **does** contain session rows with raw ids and is sensitive authentication material.
  Restoring an older full backup can revive pre-revocation state and must follow 6.4.11.
- **Operational consequence:** a user idle in FRRS loses SyllabiHub access when `SESSION_LIFETIME`
  elapses. That is intended, since FRRS is the authority, but it must be stated in operator notes.
- **Common rule:** no option may cache a positive session-validity result (5.11.1).

#### 6.4.10 Threat model by access or compromise scenario (`D-39`, revision 5)

Revision 4 overstated the protection of Options 1 and 2 by referring generically to a
"database-only compromise". The FRRS `sessions` table is part of the FRRS database and its `id`
column holds the **raw session id** (F25). The scenarios must be separated:

| # | Scenario | What is exposed | What each option changes |
|---|---|---|---|
| 1 | Access limited to the new `frrs_syllabihub_*` integration tables | Option 1: fingerprints, opaque binding ids, user/role ids, outbox bodies. Option 2: fingerprints and context ids. Option 3: ciphertext and context ids. | No plaintext session id is added to these tables under any option. Option 3's ciphertext is useless without its key. No option's new records alone grant a usable session. |
| 2 | Read access to the existing FRRS `sessions` table | Raw session ids, payloads and `last_activity` for every stored session. | **No protection from any option.** The raw ids already exist here; this is a pre-existing property of FRRS, not a defect introduced by SyllabiHub work. |
| 3 | Full read access to the FRRS database (integration tables **and** `sessions`) | Raw session ids from `sessions` plus the option's fingerprints/ciphertext. | All options expose raw ids from `sessions`. **Option 2 additionally allows a direct equality join**: the identical fingerprint in the context/code rows and `sessions.session_fingerprint` links a handoff context to a session row without the HMAC key or raw-id recovery. Option 1's registry has no matching `sessions` field, so its proposed schema provides no such equality crosswalk; it is still exposed to the raw ids in `sessions`, stale-positive risk and key-assisted guessed-id correlation. Option 3's ciphertext cannot be joined by equality and needs the dedicated key to map a context to an id. Do not claim database-only safety for any option. |
| 4 | Database backup disclosure | A full backup includes `sessions` rows with raw ids plus integration records. | Treat full FRRS database backups as **sensitive authentication material**. Fingerprints or ciphertext in the new tables do not make such a backup safe. Under Option 2 the backup also preserves the direct fingerprint crosswalk. |
| 5 | Database plus relevant application key | Options 1/2: fingerprints permit guessed-id testing; under Option 2 the direct crosswalk was already available without the key. Option 3: ciphertext can be decrypted to a specific raw session id and directly tied to a context. | The dedicated session-encryption key makes Option 3's relationship directly recoverable, but a recovered raw id is **not** a valid browser cookie. Normal FRRS cookies are ordinarily encrypted and signed by Laravel's cookie-encryption middleware; cookie forgery needs the cookie-encryption/signing key or application-server control and construction of a valid cookie. Actual impersonation additionally needs an unexpired session row and successful middleware validation. Treat Option 3 as a serious confidentiality/correlation compromise without inflating it to automatic hijacking. |
| 6 | Database plus cookie-encryption/signing key, or application-server compromise | Attacker can construct or alter valid encrypted/signed browser cookies, read configuration keys and memory, access the database, and may act as the application. | This is a materially more severe threat level than possession of the dedicated session-reference key. No session-reference option protects against it; it is handled by host security, key management and incident response, not by choosing Option 1/2/3. |

**Cookie-forgery boundary (revision 6).** A raw session id, a keyed fingerprint or the ability to
join an integration context to a `sessions` row is not, by itself, a valid encrypted and signed
browser session cookie. Under the reviewed FRRS Laravel web middleware configuration, browser
cookies are ordinarily encrypted and signed through the cookie-encryption middleware. Actual
session impersonation would require additional capability: a valid encrypted/signed cookie (or
application-server control able to produce one), an unexpired session row, and successful
middleware validation on a request. This boundary qualifies Option 3's raw-ID recovery; it does
not minimize the confidentiality/correlation exposure or the already-raw ids in `sessions`.

Non-negotiable invariant (unchanged): **no plaintext FRRS session identifier may be added to the
new integration records, SyllabiHub records, logs, audit records or test evidence.** This is a
constraint on what this work *adds*; it is not a claim that the pre-existing `sessions` table is
free of plaintext ids. All three options satisfy the invariant; they differ in what a broader
compromise reveals and in how exactly they determine current session validity.

#### 6.4.11 Backup restoration and disaster recovery (`D-40`, revision 5; `S03-OPEN-09` approved 2026-11-30)

An older full FRRS database backup may restore `sessions` rows and integration records that existed
**before** a later logout, session replacement, revocation or role switch. The restored state must
**never** be assumed to represent current authentication validity. A revived `sessions` row plus a
revived context could otherwise let a stale browser cookie appear valid again.

Approved fail-closed recovery procedure. The first execution was a rehearsal on an isolated disposable
MySQL instance on 2026-11-30; the active working database was not recovered or invalidated:

1. Keep both integration switches disabled throughout recovery: `SYLLABIHUB_ENABLED=false` in FRRS
   and `FRRS_INTEGRATION_ENABLED=false` in SyllabiHub. No new handoff and no protected SyllabiHub
   access is possible while the restore is being reconciled (5.16).
2. **Invalidate all restored FRRS session rows** before permitting any new authentication context.
   This is evaluated as the **safest common procedure**: it is simple, does not depend on
   identifying which sessions were revoked after the backup, and fails closed. Its operational
   consequence is that **all FRRS users must authenticate again**. A less disruptive selective
   reconciliation would require trustworthy post-backup revocation evidence, which a restored older
   database cannot supply; it is therefore not proposed as the default.
3. Invalidate or safely reconcile restored authorization codes, session bindings and authentication
   contexts: mark unconsumed codes expired/consumed with a recovery reason, revoke all restored
   contexts, and clear or terminate restored binding rows. No restored code may become redeemable.
4. Review pending, delivered and dead-lettered revocation events. A restore can silently lose
   revocation obligations recorded after the backup. Any event whose effect is not reflected in the
   restored state must be re-queued or re-applied before re-enabling; dead-letter rows must not be
   discarded.
5. Require **fresh FRRS authentication and a fresh SyllabiHub handoff** for every user after the
   procedure. Do not accept a pre-restore cookie, code, state or context.
6. Verify the result with read-only checks: switches disabled, restored sessions invalidated,
   contexts revoked, no redeemable code, revocation obligations accounted for, and a deliberate
   negative test showing a stale context is denied. Record the evidence.
7. Only after verification, re-enable either switch deliberately and monitor. Re-enabling both at
   once is not required; the order remains an operational decision.

Owner approval of the wholesale restored-session invalidation and its user-impact was recorded on
2026-11-30 (`S03-OPEN-09`). The owner also confirmed that users must authenticate again after an actual
recovery. The exact operator tooling and evidence format, and whether a selective reconciliation is ever
acceptable, remain open non-blocking refinements. The rehearsal used a protected backup restored into a
disposable database on a separate MySQL instance; no login/logout was performed in the working FRRS
application and normal FRRS login behaviour is unchanged by the additive integration.

### 6.5 Remaining unvalidated schema and retention details

The following remain proposals requiring validation before migration authoring:

- Whether `code_verifier` encryption uses the application `APP_KEY` or a dedicated key, and how rotation affects in-flight transactions.
- Index and column widths for `code_hash`, `state_hash`, `nonce_digest`, `context_id`, `session_fingerprint` and `event_id`.
- If Option 2 is selected: the exact migration on the existing `sessions` table, the handler registration mechanism, the backfill for existing rows and the interaction with GC. Nothing may be authored until `S03-OPEN-03` is decided.
- If Option 3 is selected: the **unselected** authenticated-encryption primitive and mode, nonce/IV
  handling, integrity/tamper behaviour, associated-data binding, dedicated key format/source, key
  rotation with bounded overlap, and the destruction procedure. None of these is verified;
  `S03-OPEN-08` must be closed before Option 3 can be implemented. The existing `APP_KEY` must not
  be assumed suitable because the configured framework cipher is `AES-256-CBC` (F31). Any recovered
  raw session id must be classified as serious confidentiality/correlation material, not as
  automatic browser-cookie forgery or proven impersonation (6.4.10).
- Whether `payload_raw` is stored as a binary/text column and how byte-exactness is preserved across database collations and connection encodings. This matters because the signature covers the exact bytes (5.12.1).
- Retention and pruning for consumed codes, revoked contexts, delivered outbox rows, dead-lettered rows and received revocations. No retention duration is invented here; institutional policy is `OPEN-013`.

### 6.6 Data classification

| Data item | Classification | Handling rule |
|---|---|---|
| `code_hash`, `state_hash` | Non-reversible secret-derived | One-way hashes only; plaintext code and state are never stored |
| `nonce_digest` | One-way commitment, not a secret | SHA-256 of the raw nonce; may travel in the browser request but never reveals the raw nonce and never authorizes anything by itself |
| `session_fingerprint` | Keyed pseudo-identifier | One-way and keyed; never logged; never treated as a credential (Options 1/2). Under Option 2 the identical value in `sessions` and integration rows lets a database reader correlate context to session row without the key or raw id; under Option 1 the registry has no matching `sessions` field |
| `session_id_enc` | Reversible secret at rest (Option 3 only) | Dedicated key; never logged; database plus key exposes a raw id and a direct context association. This is a serious confidentiality/correlation risk, **not** browser-cookie forgery by itself; cookie/signing key or app-server compromise is a materially different threat level. Primitive unselected (`S03-OPEN-08`) |
| `binding_id`, `context_id`, `event_id` | Opaque identifier | Not secret, but never logged together with account data |
| `code_verifier` | Secret | Encrypted at rest; never logged; cleared after consumption |
| `payload_raw` | Operational metadata | Contains only context id, reason and timestamp - no account data, no document content |
| `last_error` | Operational metadata | Sanitised failure class only (5.12.5) |
| `user_id`, `role_id` | Institutional reference | Identifier only; no name, email or profile data |
| Session ids, cookies, tokens, secrets | **Prohibited in new records** | No plaintext session identifier or secret may be added to the integration tables, SyllabiHub tables, logs, audit records or test evidence (`D-27`) |
| Existing `sessions.id` and FRRS session rows | **Pre-existing sensitive authentication material** | Not created by this work; already raw ids. Full database read or backup disclosure exposes them (6.4.10) |
| Full FRRS database backups | **Sensitive authentication material** | Include `sessions` rows; protect accordingly and apply the fail-closed restore procedure (6.4.11) |

## 7. Proposed files

### 7.1 FRRS (minimal, individually justified)

| File | Change | Why |
|---|---|---|
| `routes/web.php` | 1 public route `/syllabihub/authorize`; pending-handoff resume in the four role paths | Entry point and role interlock |
| `routes/api.php` | **new**: token + introspect routes | Stateless server-to-server endpoints |
| `bootstrap/app.php` | register `api` routing (one line) | Needed for `routes/api.php` |
| `app/Http/Controllers/SyllabiHubAuthController.php` | **new**: authorize, token, introspect | Core issuer |
| `app/Http/Controllers/AuthController.php` | logout: queue outbox; `logoutUnauthorized`: queue outbox; role switch: revoke; remove session-id/cookie/email logging; pending-handoff resume | Revocation, role paths, `D-20` |
| `app/Http/Middleware/CheckUserStatus.php` | queue outbox before forced termination (revocation only) | `Q-04`; the stale status check itself is **not** repaired here |
| `app/Http/Middleware/HandleInertiaRequests.php` | share `syllabihub.launch_url` and the current role/eligibility launcher result | Sidebar link |
| `app/Services/SyllabiHub/SyllabiHubHandoffService.php` | `canLaunchFromSidebar()` and `beginSidebarLaunch()` | Reused eligibility gate; bare Entry B start |
| `app/Http/Controllers/SyllabiHub/SyllabiHubAuthorizeController.php` | delegate a query-less `/syllabihub/authorize` request to the sidebar launch start | Existing route reuse |
| `resources/js/components/faculty-components/faculty-sidebar.tsx` | add `Enter to SyllabiHub` | `DEC-057` |
| `resources/js/components/admin-components/admin-sidebar.tsx` | same | `DEC-057` |
| `resources/js/components/director-components/director-sidebar.tsx` | same | `DEC-057` |
| `resources/js/components/superadmin-components/superadmin-sidebar.tsx` | same | `DEC-057` |
| `app/Http/Middleware/RegisterSyllabiHubSessionBinding.php` | **new, Option 1 only**: upsert the keyed session fingerprint and `last_seen_at` | Session binding without a stored session id (6.4) |
| `config/services.php` | `syllabihub` block; exactly one session-reference key | Client config (5.1) |
| `routes/console.php` | schedule the revocation retry command | Durable retry (F22) |
| `database/migrations/*_create_frrs_syllabihub_auth_tables.php` | **new**: 3 common tables (Option 3 adds `session_id_enc` to the code and context tables; no binding table) | Codes, contexts, outbox (6.1, `D-13`, `D-47`) |
| `app/Models/FrrsSyllabiHubAuthorizationCode.php`, `FrrsSyllabiHubAuthContext.php`, `FrrsSyllabiHubRevocationOutbox.php` | **new**: common to all options | Persistence for codes, contexts and outbox |
| `app/Models/FrrsSyllabiHubSessionBinding.php` | **new, Option 1 only** | Registry model; not required under Option 2 or Option 3 |
| `app/Console/Commands/RetrySyllabiHubRevocations.php` | **new**: retry, back-off, dead-letter transition | 5.12.5 |
| `app/Console/Commands/ListDeadLetteredSyllabiHubRevocations.php` | **new**: read-only operator view | 5.12.5 |
| `app/Console/Commands/ReplaySyllabiHubRevocation.php` | **new**: explicit manual replay | 5.12.5 |
| Session binding files | **RESOLVED - Option 3 (`D-47`)**: an AES-256-GCM encryption service with a dedicated FRRS-only key, plus the `session_id_enc` column on the integration code/context rows. Options 1 and 2 (registry middleware, custom session handler/`SessionManager`) are **not authorized** and must not be authored | 6.4; `D-47`, `D-48` |
| `.env` (local only) | `SYLLABIHUB_*` values, `APP_URL=http://localhost:8000`; no `SESSION_COOKIE` override | Local config; 5.15 |

**Explicitly excluded:** `resources/js/components/app-sidebar.tsx` is imported by no layout and
is unused legacy code (F19). It does not receive the launcher and is not modified.

Estimated FRRS diff: ~9 new files, 9 edited files, 1 new integration migration, **plus one
additional migration and a session-handler/provider change only if Option 2 is selected**. No
existing module, middleware chain, dashboard or OpenAI code is refactored. The stale `users.status`
reads are documented, not changed. Under Option 1, `RegisterSyllabiHubSessionBinding` is appended
to the `web` group after session start, is a no-op while the integration is disabled, **and has a
same-request registration call before code issuance** (6.4.8). Under Options 2 and 3 the
registration hook is implemented in the selected mechanism instead.

### 7.2 SyllabiHub

| File | Change |
|---|---|
| `routes/web.php` | 3 auth routes |
| `routes/api.php` | **new**: revocation receiver |
| `bootstrap/app.php` | register `api` routing; **replace** `PreventRequestForgery` in the `web` group with the SyllabiHub subclass; exclude the app-owned CSRF cookie from encryption via `encryptCookies(except: ...)`. Do not disable CSRF (5.15 items 2-3) |
| `app/Http/Controllers/Auth/FrrsHandoffController.php` | **new**: redirect, callback, back |
| `app/Http/Controllers/Api/FrrsRevocationController.php` | **new** |
| `app/Http/Middleware/EnsureFrrsContextIsValid.php` | **new**: per-request introspection |
| `app/Http/Middleware/SyllabiHubRequestForgery.php` | **new**: extends framework `PreventRequestForgery`; override `newCookie()` to emit the app-owned CSRF cookie name and review `serialized()` (5.15 item 1) |
| `app/Models/ExternalIdentity.php`, `AuthTransaction.php`, `AuthContext.php`, `FrrsRevocation.php` | **new** |
| `config/services.php` | `frrs` block |
| `database/migrations/*_create_frrs_auth_tables.php` | **new**: 4 SyllabiHub tables |
| `resources/js/app.js` and any added frontend code | currently empty; configure the token transport that reads the app-owned cookie or the `csrf-token` meta tag and sends the matching header (5.15 item 4). No axios dependency is assumed |
| `resources/views/auth/*.blade.php` | minimal safe status/error pages (temporary until Stage 3); use `@csrf` for forms |
| `.env` (local only) | `FRRS_*` values; `SYLLABIHUB_SESSION` only if needed to make the existing target explicit |
| `tests/Feature/Auth/*` | new test suite including `TEST-096`, `TEST-097`, `TEST-129` |

## 8. Implementation sub-steps (each ends with a reviewable diff)

| Step | Work | Gate |
|---|---|---|
| 03.1 | **Complete** - the owner approved this contract (`D-01`) and the decisions in section 11 on 2026-11-30. `D-25` and `S03-OPEN-05` remain unresolved; `S03-OPEN-09` was approved separately later on 2026-11-30 | **User approval recorded** |
| 03.2 | **Complete.** Local config and exactly three active local secrets in git-ignored `.env` files; both switches disabled. Verified FRRS target `frrs_staging_copy` before every operation, took a protected backup (report 17), restored it into a fully isolated disposable MySQL instance and rehearsed recovery. `S03-OPEN-09` approved; `TEST-128` executed on the isolated copy | User action + verification |
| 03.3 | **Complete** - the owner selected **Option 3** (`S03-OPEN-03`, `D-47`) and **AES-256-GCM** (`S03-OPEN-08`, `D-48`). Options 1 and 2 must not be implemented | **User approval recorded** |
| 03.4 | **Implemented and rehearsed.** Migration `2026_11_30_000100_create_frrs_syllabihub_integration_tables.php`, three models, versioned AES-256-GCM cipher, key configuration and durable outbox. Applied first to the isolated rehearsal copy (including specific rollback and re-apply), then additively to `frrs_staging_copy` after backup-hash recheck; sessions unchanged. `TEST-120` unit evidence 10 passed; feature evidence 7 passed | Review diff + `TEST-120` |
| 03.5 | **Implemented, locally tested with HTTP fakes.** `/syllabihub/authorize`, `/api/syllabihub/token`, `/api/syllabihub/introspect`; exact redirect allow-list, PKCE S256, single-use conditional consume, 60-second token expiry, `nonce_digest` round-trip, Faculty active-term eligibility, non-Faculty fail-closed reasons, persisted `active_role_id` check and actual session-row introspection. No live cross-application call was made | Review + `TEST-089`-`TEST-091`, `TEST-115`-`TEST-117`, `TEST-123` |
| 03.6 | **Implemented.** Launch intent is remembered for unauthenticated launch and resumed after single-role login, one-role access-control, explicit role selection and role switch. Rollback to an inferred role is prohibited; non-Faculty remains denied. Full browser matrix (`TEST-122`, `TEST-125`, `TEST-126`) remains `NOT_EXECUTED` | Review + `TEST-086`-`TEST-088`, `TEST-113`, `TEST-122`, `TEST-125`, `TEST-126` |
| 03.7 | **Implemented, locally tested.** Logout, unauthorized logout and session-scoped role switch revoke matching contexts; the forced-termination hook is attached to the existing `CheckUserStatus` branch but is not exercised because no authoritative account-status source exists (`S03-OPEN-05`). Contract-conformant `X-FRRS-*` signing over `timestamp.event_id.rawBody`, 204-only acknowledgment, seven-attempt back-off, dead-letter listing and explicit replay; logout diagnostics no longer log session ids, cookies or email. HTTP transport verified with fakes only; browser acknowledgment tests remain `NOT_EXECUTED` | Review + `TEST-092`, `TEST-103`, `TEST-104`, `TEST-108`, `TEST-109`, `TEST-111`, `TEST-112`, `TEST-118`, `TEST-124` |
| 03.8 | **Implemented with automated fault-path evidence.** SyllabiHub storage, start/callback/back routes, `nonce_digest` comparison, pending context creation, authoritative read-after-write verification, post-`StartSession` finalization and per-request context authorization are in place. `TEST-130` passed for the automated persistence/activation matrix; browser end-to-end remains outstanding | Review + `TEST-084`, `TEST-098`, `TEST-130` |
| 03.9 | **Revocation receiver implemented and integration-tested.** Introspection middleware with zero cache remains in place; durable signed receiver persists valid events and returns `204` only after commit. **App-owned CSRF cookie isolation implemented and browser-verified** (`SYLLABIHUB_XSRF`); no CSRF protection was disabled | Review + `19_SEQUENCE_03_REVOCATION_DELIVERY_REPORT.md`, `20_SEQUENCE_03_CSRF_COOKIE_ISOLATION_REPORT.md`, `TEST-096`, `TEST-106`, `TEST-107`, `TEST-129` |
| 03.10 | Integration switches on both sides + status-policy and default-disabled verification | Review + `TEST-099`, `TEST-105`, `TEST-119` |
| 03.11 | **Implemented and focused browser-verified for the current role/eligibility gate.** Shared props `syllabihub.launch_url` and `syllabihub.launch_access`; `canLaunchFromSidebar()` reuses explicit active-role and Faculty/term eligibility; all four role-specific sidebars render `Enter to SyllabiHub` as a same-tab anchor only when the flag is true; bare `/syllabihub/authorize` delegates to the existing SyllabiHub transaction start. Automated: focused handoff suite PASS (12 tests), FRRS full suite PASS (35 tests / 222 assertions; 14 pre-existing deprecations), `npm run build` PASS, TypeScript check found no errors in changed sidebars (8 pre-existing `preserveScroll` errors elsewhere). Real Chrome: 13/13 focused checks passed, including Faculty click-to-handoff, non-Faculty absence/manual denial, role navigation preservation and protected-route outcomes. Configurable `launch.access` checklists remain unresolved under `OPEN-030`/`OPEN-031` and are not claimed complete | Review + `TEST-085`, `TEST-114`; `21_SEQUENCE_03_FINAL_INTEGRATED_REGRESSION_REPORT.md` section 8 |
| 03.12 | **Executed; no Sequence 03 blocker remains from these tasks.** `TEST-128`, automated `TEST-130`, both browser entries, Faculty access, non-Faculty denial, protected-route denial, replay, fail-closed logout/outage and restore passed. Durable revocation delivery was subsequently corrected and integration-tested. CSRF/XSRF isolation and `TEST-129` were subsequently implemented and browser-verified (46/46 checks). Final consolidated integrated regression: 38/38 browser checks for all 15 requested scenarios; step 03.11 sidebar UI was subsequently implemented and closed by a focused 13/13 browser pass | `18_SEQUENCE_03_BROWSER_INTEGRATION_REPORT.md`, `19_SEQUENCE_03_REVOCATION_DELIVERY_REPORT.md`, `20_SEQUENCE_03_CSRF_COOKIE_ISOLATION_REPORT.md`, `21_SEQUENCE_03_FINAL_INTEGRATED_REGRESSION_REPORT.md`, `21_SEQUENCE_03_FINAL_INTEGRATED_REGRESSION_BROWSER_RESULTS.json` + `TEST-110`, `TEST-123`, `TEST-124`, `TEST-127`, `TEST-128`, `TEST-129`, `TEST-130` |
| 03.13 | Record results, update milestone log, prepare Stage 3 | Handover |

## 9. Test plan

### 9.1 Existing canonical cases this sequence must satisfy

`TEST-002` (local login and handoff), `TEST-005` (invalid/replayed handoff), `TEST-041`
(session/cookie isolation), `TEST-060` (same host, two ports), `TEST-062` (FRRS local login
disabled), `TEST-063` (FRRS submission-tracker regression), `TEST-064` (role matrix), `TEST-065`
(no SyllabiHub Logout), `TEST-066` (role switch), `TEST-067` (FRRS logout revokes), `TEST-068`
(cross-app CSRF), `TEST-069` (FRRS sidebar direct launch), `TEST-070` (ordinary direct FRRS
login return), `TEST-071` (deterministic selected-role mapping), `TEST-072` (Go back to FRRS),
`TEST-073` (configurable role checklists).

### 9.2 Identifier policy

`TEST-069` through `TEST-077` already exist in
`08_TESTING_AND_QUALITY/02_TEST_CASES_AND_ACCEPTANCE_MATRIX.md` with fixed meanings. Revision 1
of this contract wrongly reused `TEST-070`-`TEST-077`. Those canonical meanings are preserved
unchanged, and every new Sequence 03 case now starts at **`TEST-084`**. The canonical testing
documents are not modified in this phase; this section is the authoritative mapping until a
separate approved documentation change records the new cases there.

Where a new case overlaps a canonical case, the canonical identifier governs the acceptance
definition and the new identifier records the Sequence 03 execution instance.

### 9.3 Old-to-new mapping (revision 1 -> revision 2)

| Revision 1 ID | Revision 2 ID | Case |
|---|---|---|
| TEST-070 | **TEST-084** | Valid Entry A end-to-end |
| TEST-071 | **TEST-085** | Valid Entry B from FRRS sidebar |
| TEST-072 | **TEST-086** | Direct FRRS login without a pending handoff (cross-reference canonical `TEST-070`) |
| TEST-073 | **TEST-087** | Multi-role account, role selected in FRRS (cross-reference canonical `TEST-071`) |
| TEST-074 | **TEST-088** | Multi-role account, selection abandoned |
| TEST-075 | **TEST-089** | Tampered/expired/replayed code; wrong verifier; wrong client; wrong redirect |
| TEST-076 | **TEST-090** | State missing/mismatched/replayed; transaction expired |
| TEST-077 | **TEST-091** | Role removed or eligibility lost between authorize and introspect |
| TEST-078 | **TEST-092** | FRRS logout revokes the context |
| TEST-079 | **TEST-093** | Role switch invalidates the old context |
| TEST-080 | **TEST-094** | FRRS unreachable during callback and during a protected request |
| TEST-081 | **TEST-095** | Duplicate revocation and duplicate redemption are idempotent |
| TEST-082 | **TEST-096** | FRRS logout then SyllabiHub form submit (no 419) |
| TEST-083 | **TEST-097** | Both apps on `localhost:8000`/`:8001`; cookies distinct, no cross-read |

### 9.4 New cases added by revision 2 (all `NOT_EXECUTED`)

| ID | Case | Expected |
|---|---|---|
| TEST-098 | Unauthenticated Entry A | Pending transaction created before any FRRS session; user sent to FRRS login; handoff resumes after login and role selection; no arbitrary return URL accepted |
| TEST-099 | Integration disabled on either side | No new handoff can start; protected SyllabiHub requests denied; public catalogue still served |
| TEST-100 | Faculty eligibility missing or `Inactive` | No code issued; safe message; no fallback to the display default |
| TEST-101 | Ambiguous active academic term (0 or more than 1) | Fail closed; no code issued |
| TEST-102 | Revocation signature verification | Wrong key rejected with no side effects; previous key accepted only during the rotation window |
| TEST-103 | `logoutUnauthorized` termination | Durable revocation event queued and delivered; linked context denied afterwards |
| TEST-104 | Logout diagnostics content | No raw session id, no request cookie map, no raw email address recorded |
| TEST-105 | Fresh-environment defaults | Both integration switches default to disabled; no handoff is possible until explicitly enabled |

### 9.5 New cases added by revisions 3, 4, 5, 6 and 7 (all `NOT_EXECUTED`)

| ID | Case | Expected |
|---|---|---|
| TEST-106 | Zero positive introspection cache | Every protected request performs a fresh FRRS validation; `introspection_ttl = 0`; no positive result is reused for any period |
| TEST-107 | Revocation honored on the next protected request | After a revocation, the very next protected request is denied with no cached-positive delay |
| TEST-108 | Role switch revokes contexts from the current FRRS session only | Contexts bound to the switching session become unusable; reason `role_changed` |
| TEST-109 | Independent FRRS browser session unaffected by a role switch elsewhere | A second browser session belonging to the same user keeps its SyllabiHub context |
| TEST-110 | Event-id modification fails HMAC verification | Changing `X-FRRS-Event-Id` after signing returns `401` with no side effects |
| TEST-111 | Outbox attempt accounting and dead-letter transition | Attempt 1 is immediate; retries 2-7 occur at +1 min, +5 min, +15 min, +1 h, +6 h and +24 h; `dead_lettered_at` is set only after attempt 7 fails (or on a permanent 4xx); the row is never deleted |
| TEST-112 | Dead-letter operator visibility and safe manual replay | The list command shows sanitised detail; manual replay clears `dead_lettered_at`, preserves the event id and re-signs with a fresh timestamp |
| TEST-113 | All four FRRS role-setting paths covered independently | Single-role login shortcut, access-control one-role shortcut, `selectRole` and `switchRole` each resume a pending handoff correctly |
| TEST-114 | Non-Faculty handoff fails closed while `D-25` is unresolved | `admin`, `director` and `superadmin` receive no code and are never reported active; reason `non_faculty_policy_unresolved` |
| TEST-115 | Nonce commitment mismatch | A returned `nonce_digest` that does not equal the stored digest under `hash_equals` rejects the handoff even when `state` and PKCE are valid |
| TEST-116 | Nonce commitment replay | Reusing a consumed `nonce_digest` is rejected; no second session |
| TEST-117 | Nonce commitment expiry | A commitment beyond the transaction lifetime is rejected; no session |
| TEST-118 | Forced-termination revocation ordering | The durable event is written before termination; the test does not assume the stale `CheckUserStatus` condition fires, and exercises the hook directly |
| TEST-119 | Integration-disabled endpoint matrix | Every endpoint returns the status defined in 5.16; the revocation receiver still records valid late notices; the back route still navigates; no protected access is granted |
| TEST-120 | Selected session-reference mechanism | Runs only after `S03-OPEN-03` is approved. No raw session id is stored or logged; a stale reference fails closed; the reference cannot be used as a credential. Options 2/3 additionally prove that deleting the exact `sessions` row immediately makes introspection return `active: false`; Option 1 documents the bounded stale window |
| TEST-121 | Account-level invalidation across sessions | `BLOCKED_ON_POLICY` - cannot be executed until the separate account-level policy (`S03-OPEN-05`) is approved |
| TEST-122 | Single-role login, session regeneration and binding registration | `frrsLogin()` regenerates the id; the binding is computed from the **new** id and registered **before** code issuance in the same request; no pre-login binding is carried forward (`6.4.8`) |
| TEST-123 | Nonce commitment binding and no raw nonce exposure | Only `nonce_digest` appears in the authorization URL, pending record, code row and token response; the raw nonce appears in no URL, redirect, referrer, log, audit record or database value; constant-time digest comparison succeeds on match and rejects on mismatch |
| TEST-124 | Delivery acknowledgment, lost response and idempotency | `delivered_at` is set only on `204`; a lost `204` causes one retry with the same event id and stored body bytes; the receiver records the event once and returns `204` again with no second state change; no response signature is assumed |
| TEST-125 | Multi-role and selection paths binding registration | Access-control one-role shortcut, `selectRole` and `switchRole` each reuse only a current binding, revoke role-bound contexts for the switching session, and issue no code from a stale binding |
| TEST-126 | Stale pre-regeneration binding refusal | An absent, terminated or pre-regeneration binding causes code issuance to refuse with a safe error and no context row |
| TEST-127 | Cross-database partial failure and lost token response | FRRS may consume the code while SyllabiHub sees no response; the consumed code is never reusable, no session is created from an uncertain exchange, and a fresh handoff is required (5.8.1) |
| TEST-128 | Restored-backup containment | **`TESTED_PASS` 2026-11-30** on an isolated disposable MySQL 8.0.46 instance (port 3307, `frrs_staging_copy_s03_rehearsal_20261130_1700`), not on the working database. Both switches disabled; 16 restored sessions invalidated; 2 seeded codes consumed and expired; 2 contexts revoked (1 unrevoked before); 3 outbox rows preserved (1 pending, 1 dead-lettered, 1 delivered); stale context introspection returned `active=false, reason=revoked`; 0 redeemable codes. Evidence: report 17. Working `frrs_staging_copy` still had 16 sessions after the additive migration |
| TEST-129 | CSRF cookie inventory and token transport | App-owned CSRF cookie is emitted, excluded from encryption, readable by the app's frontend, carries correct path/domain/SameSite/Secure/HttpOnly, is not deleted by FRRS logout, and a SyllabiHub form submits without 419 (5.15) |
| TEST-130 | SyllabiHub session persistence, read-after-write verification and context activation boundary | **`TESTED_PASS` 2026-11-30 for automated fault paths** (29 focused tests / 127 assertions; 45 full SyllabiHub tests / 174 assertions). Verified: real post-`StartSession` `sessions` row before activation; missing and expired rows fail closed; authoritative read errors, unsupported drivers, unavailable context rows and failed activation leave no active context; interrupted finalization leaves the context pending and denied; revoked contexts cannot be reactivated by repeated finalization or repeated callback; repeated finalization creates no duplicate authorization; pending, missing, expired and revoked contexts are rejected by the actual protected-request gate with fresh introspection and no positive cache. Browser end-to-end remains `NOT_EXECUTED` (5.10.1, `D-49`) |

`TEST-084` through `TEST-105` are unchanged from revision 2. `TEST-106` through `TEST-121` keep
their revision-3 identifiers; `TEST-111`, `TEST-112`, `TEST-115`, `TEST-116`, `TEST-117` and
`TEST-120` were clarified in revision 4 without renumbering. `TEST-122` through `TEST-126` are new
in revision 4; `TEST-127` through `TEST-129` are new in revision 5; `TEST-130` is new in revision 6 and
was refined in revision 7 and extended in revision 8 without renumbering.
No existing identifier was changed or renumbered. `TEST-069` through `TEST-077` remain the canonical
identifiers with their existing meanings. All cases remain `NOT_EXECUTED`.

### 9.6 Acceptance criteria for the stage

All positive and negative cases executed with recorded evidence; no FRRS regression; no secret in
URL, log or audit; no raw nonce in any browser-visible location; FRRS diff reviewed line by line;
every new case recorded as `NOT_EXECUTED` until an actual run produces evidence. `TEST-120` cannot
run before `S03-OPEN-03` is decided, `TEST-121` cannot pass before `S03-OPEN-05` is approved,
`TEST-128` is unblocked and passed on an isolated copy after `S03-OPEN-09` was approved; `S03-OPEN-10` selected Approach B and `TEST-130` passed for automated persistence/activation fault paths, but browser end-to-end persistence and cookie isolation cannot be declared resolved before browser
verification (`OPEN-029`, `TEST-129`), and multi-role acceptance cannot complete while `D-25` is
unresolved. Stage 2 must not be declared fully accepted while any of those decisions or
verifications remains open.

## 10. FRRS regression and rollback

**Regression set (must pass before and after):** local login (`GET`/`POST /login`), access
control and role selection, role switching, dashboard for all four roles, one representative
admin module, `/submission-tracker/{id}/status` for Admin and Director, announcements, and the
existing OpenAI integration left untouched.

**Rollback plan (`D-33`, corrected in revision 3).**

Revision 2's blanket `php artisan migrate:rollback --step=1` is **withdrawn**. Batch rollback is
not a universal recovery operation: it acts on whatever happens to share the last batch, and on a
database that has received unrelated migrations it can remove objects this sequence never created.
Recovery must target the specific migration.

**Stage 1 - stop new access immediately (reversible, no schema change):**

1. `SYLLABIHUB_ENABLED=false` in FRRS `.env` - the launcher is hidden, `/syllabihub/authorize` returns 404, token and introspection return 503 (5.16). New handoffs stop.
2. `FRRS_INTEGRATION_ENABLED=false` in SyllabiHub `.env` - redirect and callback return a safe page, protected requests are denied, the revocation receiver still records valid notices, the public catalogue is unaffected.
3. Revert the FRRS code commit (`git revert <sha>`) to restore the previous `AuthController`, `bootstrap/app.php`, `config/services.php`, routes and sidebars. Revert the SyllabiHub code commit likewise.

**Stage 2 - schema removal, only after every gate below passes:**

| # | Gate | Requirement |
|---|---|---|
| 1 | Target confirmation | Verify the intended database name immediately before any backup, from the live connection, not from memory or documentation |
| 2 | Full protected backup | Take a full backup of the exact target database before any schema change |
| 3 | FRRS target | `frrs_staging_copy` **only**. Never target `frrs_local` |
| 4 | SyllabiHub target | `syllabihub_local` |
| 5 | Test database | Protect `syllabihub_test` separately before any test-database schema change |
| 6 | Backup integrity | Verify the backup's integrity record before relying on it |
| 7 | Restore rehearsal | Restore each backup into an isolated database and prove the restoration works |
| 8 | Exact migration identification | Identify the exact migration file and its batch/record before any rollback |
| 9 | Rehearsed procedure | Rehearse the exact rollback on the isolated restored copy first |
| 10 | Scope verification | Verify the rollback affects only the intended `frrs_syllabihub_*` tables and the SyllabiHub tables, and nothing else |
| 11 | Code and `down()` review | Review the code diff and the migration `down()` implementation before authorisation |
| 12 | Stop condition | Stop if the targeted migration cannot be safely isolated from unrelated migrations |

Only after all twelve gates: run the **migration-specific** rollback (targeting the named
migration, not a batch step), then verify the intended tables are gone and no unrelated object was
removed.

4. Delete the local `SYLLABIHUB_*` / `FRRS_*` env values, including the **active** secrets: the
   client authentication secret, the revocation HMAC secret and the single session-reference key
   selected under `S03-OPEN-03` (fingerprint key for Option 1/2 or encryption key for Option 3).
   Both potential key names should be checked so the unused one is not left behind, but only one is
   ever an active secret (5.1).

**Before starting:** confirm the active connection and the exact database name, and confirm
`syllabihub_local` is untouched by this sequence. No FRRS data migration is proposed. No backup,
migration or rollback command is executed during this documentation phase.

## 11. Contract decision register

Contract-scoped decisions. Promotion into the governance decision register as a `DEC-###`
requires a separate approved documentation change; these identifiers must not be mistaken for
existing `DEC-` records.

| ID | Decision | Status |
|---|---|---|
| D-01 | Approve this revised contract as a whole | **APPROVED 2026-11-30** - implementation baseline; implementation proceeds through section 8 |
| D-02 | Token endpoint uses HTTP Basic client authentication | Accepted direction, validation pending |
| D-03 | Authorization code lifetime 60 s, separate from session lifetime | Accepted direction |
| D-04 | Transaction lifetime 10 minutes | Accepted direction |
| D-05 | Introspection caching: **zero** positive cache (`introspection_ttl = 0`), fresh FRRS validation on every protected request, negatives never cached, future caching needs a separate security review and owner approval | **Corrected in revision 3** - revision 2's 60 s positive cache is withdrawn |
| D-06 | Signed HMAC revocation + durable outbox + scheduled retry | Accepted direction |
| D-07 | App-owned CSRF cookie name; CSRF never disabled | Accepted direction, cost acknowledged |
| D-08 | Launcher visible only when the selected mapped profile's effective `launch.access` allows it | Accepted, corrected per `C-09` |
| D-09 | Subject identifier `users.id`, issuer-scoped; email never the key | Accepted |
| D-10 | FRRS `APP_URL` corrected to `http://localhost:8000` (local config) | Accepted |
| D-11 | Remove logout cookie logging | Accepted, expanded per `C-06` |
| D-12 | Entry B round-trips through the SyllabiHub start route so PKCE stays client-side | Accepted |
| D-13 | FRRS ownership of `frrs_syllabihub_*` integration records and SyllabiHub ownership of its own tables; no plaintext session identifier added and no SyllabiHub domain table in the FRRS database | **Ownership and naming intent accepted** (`P-05`, `D-22`, `D-27`); the physical table count is **conditional on `S03-OPEN-03`** (revision 5): 3 common tables, 4 only under Option 1. See 6.1/6.2 |
| D-14 | Faculty eligibility requires explicit `Active` in `user_academic_terms` for the single active academic term; fail closed on missing/ambiguous/unavailable | **Owner decision applied** |
| D-15 | Public pending-authorization initiation for unauthenticated Entry A, server-side and state/PKCE-bound, no open redirect | **Owner decision applied** |
| D-16 | Pending handoff resumes from all four role-setting paths, handling `redirect()` and `Inertia::location()`; ordinary direct login unaffected | **Owner decision applied** |
| D-17 | Revocation covers `logout`, `logoutUnauthorized`, forced termination and role switching; event queued before termination; delivery never blocks logout | **Owner decision applied** |
| D-18 | Explicit integration-enabled control on both sides, defaulting to disabled | **Owner decision applied** |
| D-19 | Shared HMAC revocation signing secret, distinct from the client secret, with rotation and fail-closed verification | **Owner decision applied** |
| D-20 | Logout diagnostics drop session id, cookie map and raw email; use correlation ids | **Owner decision applied** |
| D-21 | Launcher visibility follows effective `launch.access`; backend enforces independently | **Owner decision applied** |
| D-22 | FRRS integration tables use the `frrs_syllabihub_*` prefix; no SyllabiHub domain tables in the FRRS database | **Owner decision applied** |
| D-23 | `app-sidebar.tsx` is unused legacy code and is excluded from the implementation scope | **Owner decision applied** |
| D-24 | New Sequence 03 test identifiers start at `TEST-084`; existing `TEST-069`-`TEST-077` keep their meanings | **Owner decision applied** |
| D-25 | Non-Faculty eligibility rule | **UNRESOLVED** - handoff for `admin`, `director` and `superadmin` is denied until resolved; see 5.9.2 and section 12 |
| D-26 | Nonce lifecycle: SyllabiHub-generated, hash-only server-side storage, bound to the transaction and the code, returned only in the server-to-server token response, one-time consumption, expiry and replay rejection, never logged | **Owner decision applied** (revision 3); raw-nonce carriage corrected in revision 4 by `D-35` |
| D-27 | No plaintext FRRS session identifier anywhere (invariant) | **Invariant retained.** Option 3 is selected (`D-47`); integration records store authenticated ciphertext only, never a raw session id (`D-38`) |
| D-28 | Revocation signature covers `timestamp + "." + event_id + "." + rawBody`, verified over the exact received bytes with a constant-time comparison; modified event id cannot verify | **Owner decision applied** (revision 3) |
| D-29 | Role switch invalidates only contexts bound to the affected FRRS browser session; account-level invalidation is a separate unresolved policy | **Owner decision applied** (revision 3) |
| D-30 | Non-Faculty handoff is denied while `D-25` is unresolved; missing policy never means eligible; `D-01` approval does not resolve `D-25` | **Owner decision applied** (revision 3) |
| D-31 | Outbox retry, back-off, maximum attempts, dead-letter state, operator visibility, safe manual replay, idempotency and sanitised errors; undelivered events are never discarded | **Owner decision applied** (revision 3); acknowledgment clarified by `D-36`, attempt count by `D-37`; schedule `PROPOSED` |
| D-32 | One integration-disabled status policy across every endpoint, with the revocation receiver and the navigation-only back route as the only exceptions | **Owner decision applied** (revision 3) |
| D-33 | Migration-specific, rehearsed, backup-verified recovery replaces blanket batch rollback; twelve mandatory safety gates | **Owner decision applied** (revision 3) |
| D-34 | New revision-3 test identifiers start at `TEST-106`; `TEST-084`-`TEST-105` and canonical `TEST-069`-`TEST-077` keep their meanings | **Owner decision applied** (revision 3) |
| D-35 | Nonce commitment: the browser carries `nonce_digest` (SHA-256 of the raw nonce), not the raw nonce; FRRS stores and returns the digest; SyllabiHub compares digests with `hash_equals`; the raw nonce never enters a URL, redirect, referrer, log, audit or database | **Owner decision applied** (revision 4) |
| D-36 | Delivery acknowledgment is HTTP `204` returned only after request-signature verification and durable recording; no response signature exists; lost `204` is safe because retry is idempotent | **Owner decision applied** (revision 4) |
| D-37 | Retry accounting: 7 attempts total (1 immediate + 6 retries at +1 min, +5 min, +15 min, +1 h, +6 h, +24 h); dead-letter after attempt 7 fails or on a permanent 4xx | **Owner decision applied** (revision 4); values `PROPOSED` under `S03-OPEN-06` |
| D-38 | Three session-reference options documented against the verified FRRS session implementation; exact-row validity preferred over the recent-activity limitation | **RESOLVED 2026-11-30** - Option 3 selected (`D-47`); Options 1 and 2 not implemented |
| D-39 | Threat model distinguishes integration-table, `sessions`-table, full-database, backup, database-plus-key and application-server compromise; raw ids in existing `sessions` are exposed under every option; invariant on **new** records retained | **Owner correction applied** (revision 5) |
| D-40 | Fail-closed backup-restoration procedure: both switches disabled, restored FRRS sessions invalidated, integration records reconciled, revocation obligations reviewed, fresh handoff required, verified before re-enable | **Owner correction applied** (revision 5); operational approval recorded 2026-11-30 (`S03-OPEN-09`); rehearsed on an isolated disposable copy with `TEST-128` evidence |
| D-41 | Cross-database exchange is not one transaction; code consumption is atomic in FRRS and transaction/nonce consumption in SyllabiHub; a lost token response never makes a consumed code reusable and requires a fresh handoff | **Owner correction applied** (revision 5) |
| D-42 | Complete CSRF scope: middleware subclass, web-group replacement, cookie-encryption exclusion, frontend token transport, FRRS logout interaction, cookie attributes and browser verification; CSRF stays enabled | **Owner correction applied** (revision 5); `OPEN-029` not resolved until verified |
| D-43 | Option 1 has no proposed registry-to-`sessions` equality crosswalk; Option 2 has a direct fingerprint crosswalk without key or raw-id recovery; Option 3's crosswalk requires decryption with the dedicated key | **Owner correction applied** (revision 6); Option 3 selected in revision 8 (`D-47`) |
| D-44 | SyllabiHub database transaction atomicity is distinct from Laravel session persistence; the verified `StartSession` save occurs after the downstream handler and cannot be cancelled by a controller-level manual save; no authenticated cookie or active context before persistence is verified | **Owner correction applied** (revision 6); **resolved** (revision 8): Approach B selected with mandatory authoritative read-after-write verification (`D-49`); `TEST-130` automated fault paths `TESTED_PASS`, browser end-to-end `NOT_EXECUTED` |
| D-47 | Session-reference mechanism: Option 3 - authenticated encryption of the raw FRRS session id at rest | **Owner decision applied** (revision 8); `S03-OPEN-03` resolved; Options 1 and 2 not authorized |
| D-48 | Option 3 primitive: AES-256-GCM with a dedicated FRRS-only encryption key, fresh nonce per encryption, tag verification, associated-data binding, versioned ciphertext, key-version rotation and fail-closed behaviour; subject to implementation validation, secure key handling and testing | **Owner decision applied** (revision 8); `S03-OPEN-08` resolved; `APP_KEY` never reused |
| D-49 | SyllabiHub session persistence: Approach B pending-to-active context lifecycle, with a mandatory driver-aware authoritative read-after-write verification (authoritative write connection; actual `sessions` row and expiry for the `database` driver; never cookie presence or a read replica) before activation; failure keeps the context non-authorizing and requires a fresh handoff when recovery is unsafe | **Owner decision applied** (revision 8); `S03-OPEN-10` resolved; `TEST-130` extended |
| D-45 | Option 3 database plus dedicated session key is a serious confidentiality/correlation compromise; raw-ID recovery is not browser-cookie forgery or proven impersonation by itself; cookie/signing key or app-server control is a materially different threat level | **Owner correction applied** (revision 6) |
| D-46 | Revision-history, CSRF step (03.9), Option 1-only model naming, `TEST-128` placement and "Preferred candidate if Option 2 is later selected" wording reconciled without changing approval status | **Owner correction applied** (revision 6) |

## 12. Open-question register

| ID | Item | Status | Required action |
|---|---|---|---|
| OPEN-004 | Exact handoff route/schema/client-auth contract | `PARTIALLY_RESOLVED` | This revised contract is the proposed answer; `D-01` approval required |
| OPEN-011 | Exact SyllabiHub PHP/Laravel/Node/npm/package versions and compatibility | `UNVERIFIED` - deliberately retained | Complete an actual compatibility verification; manifest and lock facts are not sufficient |
| OPEN-013 | Retention and deletion schedule for codes, contexts, outbox rows, revocations and audit events | `UNRESOLVED` | Institutional policy; do not invent durations (6.4) |
| OPEN-014 | Exact timeouts, code lifetime, introspection cadence | `PARTIALLY_RESOLVED` | `D-03`-`D-05` values remain proposals until validated in implementation; introspection cadence is settled at "every protected request, no positive cache" (`D-05`) |
| OPEN-026 | Runtime cookie names, `APP_URL` values, cookie attributes | `PARTIALLY_RESOLVED` | Browser verification still pending |
| OPEN-027 | Revocation contract, durable retry, recovery | `PARTIALLY_RESOLVED` | Design proposed in 5.12; delivery implementation pending |
| OPEN-029 | CSRF/XSRF isolation | `CONFIRMED` defect, design proposed, **not resolved** | `D-07`/`D-42` implementation cost acknowledged; full inventory in 5.15/7.2; browser reproduction and `TEST-096`, `TEST-097`, `TEST-129` still `NOT_EXECUTED` |
| OPEN-032 | Introspection/revocation delivery and recovery | `PARTIALLY_RESOLVED` | Design proposed in 5.11/5.12 |
| S03-OPEN-01 | Non-Faculty (`admin`, `director`, `superadmin`) eligibility rule | `RESOLVED` (`DEC-072`) - eligible when the FRRS user exists, is not soft-deleted, the explicitly selected role is assigned, and the FRRS session is valid. Faculty retains the active-term rule. | `DEC-072` resolves this without an FRRS account-status schema change. Local implementation `TESTED_PASS` 2026-11-30: FRRS 38/320, browser four-role handoffs. |
| S03-OPEN-02 | Secret rotation overlap duration and previous-key handling | `PROPOSED` | Owner confirmation at implementation; 24 hours proposed. Applies to the revocation secret, and to the fingerprint/encryption key of whichever session-reference option is selected (6.4.9) |
| S03-OPEN-03 | FRRS session reference mechanism | **`RESOLVED` 2026-11-30 - Option 3 selected** (`D-47`) | Authenticated encryption of the raw FRRS session id at rest (6.4.5, 6.4.7). Options 1 and 2 are not authorized. Selection includes the 6.4.8 regeneration ordering and the conditional schema/rollback implications (6.1, 6.2) |
| S03-OPEN-04 | Stale `users.status` reads in `AuthController`, `IDPController`, `CheckUserStatus` | `CONFIRMED` pre-existing FRRS defect | Requires a separate approved FRRS change; explicitly out of scope here |
| S03-OPEN-05 | Account-level invalidation policy (assigned role removed, authoritative deactivation) across all sessions | `UNRESOLVED` | Needs its own trigger definition and owner approval; must not be conflated with session-level role switching (`D-29`). `TEST-121` is blocked on this |
| S03-OPEN-06 | Outbox back-off schedule, maximum attempt count and dead-letter threshold | `PROPOSED` | Owner confirmation at implementation; 7 total attempts (1 immediate + 6 retries) in 5.12.5 is a proposal, not institutional policy |
| S03-OPEN-07 | Same-request session registration mechanism after `regenerate()` | `PROPOSED` | Ordering is mandatory (6.4.8), but the concrete hook depends on the option selected under `S03-OPEN-03`; verify with `TEST-122`, `TEST-125`, `TEST-126` |
| S03-OPEN-08 | Option 3 authenticated-encryption primitive, mode, associated data, key encoding, rotation and retirement | **`RESOLVED` 2026-11-30 - AES-256-GCM selected** (`D-48`) | Dedicated FRRS-only key, fresh random nonce per encryption, tag verification, associated-data binding, versioned ciphertext, key-version rotation and fail-closed behaviour (6.4.5). Subject to implementation validation, secure key handling and testing. `APP_KEY` is never reused. The installed PHP `8.5.12` / OpenSSL `3.5.9` runtime lists `aes-256-gcm`; correct usage remains to be implemented and tested |
| S03-OPEN-09 | Approval of wholesale invalidation of restored FRRS sessions after a database restore, including the user-impact of re-authentication | **`RESOLVED` - owner approval 2026-11-30** | Wholesale invalidation approved as the fail-closed default (6.4.11). Users must authenticate again after an actual recovery. Executed only on an isolated restored rehearsal copy; the active `frrs_staging_copy` sessions were not invalidated. `TEST-128` evidence recorded |
| S03-OPEN-10 | SyllabiHub session-persistence approach and transaction boundary | **`RESOLVED` 2026-11-30 - Approach B selected** (`D-49`) | Pending-to-active context lifecycle: pending context in the authentication transaction, standard `StartSession` persistence, mandatory authoritative driver-aware read-after-write verification, then activation from a verified post-middleware finalization point (5.10.1). `TEST-130` automated fault paths `TESTED_PASS`; browser end-to-end `NOT_EXECUTED` |
| S03-OPEN-11 | Read-after-write persistence verification implementation detail: authoritative connection accessor and session-store read method | **`RESOLVED` - implemented in the SyllabiHub receiver** | `SessionPersistenceVerifier` resolves `session.connection` or `database.default`, forces the primary via `Query\Builder::useWritePdo()`, reads the actual `sessions` row and checks `last_activity` against `session.lifetime`; any other driver throws and fails closed. `AuthContextActivator` conditionally moves a pending context to `active` and now fails closed on verification errors or unavailable context rows. Automated `TEST-130` fault paths pass; browser end-to-end remains `NOT_EXECUTED` |

## 13. Risks

| Risk | Mitigation |
|---|---|
| Implementing against an assumed FRRS API | Contract derived from commit `8fe46d7`; no invented FRRS endpoint is claimed to exist |
| Eligibility gate built on a dropped column | Role-specific rule in 5.9; stale reads documented, not reused |
| Non-Faculty accounts gated by an unapproved rule | `D-25`/`S03-OPEN-01` remain open; handoff is **denied** for those roles in the meantime (`D-30`) |
| Revocation delayed by a cached positive result | Zero positive cache (`D-05`); every protected request revalidates; `TEST-106`, `TEST-107` |
| Adding a raw session identifier to new records | No plaintext session reference in integration records, SyllabiHub records, logs, audit or test evidence (`D-27`); mechanism selected only through `S03-OPEN-03`; `TEST-120` |
| Assuming full-database or backup disclosure is safe | Raw session ids already exist in `sessions` under every option; scenario model in 6.4.10 and backup classification/recovery in 6.4.11 (`D-39`) |
| Restoring an older backup revives revoked state | Approved fail-closed restore procedure with switches disabled, session invalidation, record reconciliation and verification (`D-40`, `S03-OPEN-09`); rehearsed on an isolated disposable copy with `TEST-128` evidence; working database never recovered |
| Accepting a stale session as current | Exact current-row validity preferred (`S03-OPEN-03`); if Option 1 is chosen the up-to-480-minute residual window must be explicitly accepted by the owner |
| Assuming cross-application atomicity | Code consumption and SyllabiHub transaction consumption are local transactions only; lost response requires a fresh handoff, never a reusable code (`D-41`, `TEST-127`) |
| Code issued before the regenerated binding exists | Mandatory same-request registration and refusal on an absent/stale binding (6.4.8); `TEST-122`, `TEST-125`, `TEST-126` |
| Raw nonce exposed in browser URL or logs | `nonce_digest` commitment only; raw nonce never stored or transmitted (`D-35`); `TEST-123` |
| Claimed response-signature verification that does not exist | `204` after request verification and durable recording is the sole acknowledgment (`D-36`); `TEST-124` |
| Unverified encryption primitive under Option 3 | AES-256-GCM selected (`D-48`) subject to implementation validation, secure key handling and testing; authenticated encryption, dedicated key, integrity, rotation and associated data remain binding requirements (`S03-OPEN-08` resolved; `TEST-120`); no implementation claimed |
| Option 2 direct fingerprint crosswalk overlooked | Identical fingerprint in `sessions` and integration rows is explicitly documented as a key-free database correlation path in 6.4.4/6.4.10/6.6 (`D-43`); Option 2 not selected |
| Option 3 raw-ID recovery overstated as hijacking | Database plus dedicated key is a serious confidentiality/correlation risk, not cookie forgery by itself; cookie/signing key or app-server control is a distinct threat level (`D-45`, 6.4.10) |
| Session persistence assumed atomic with controller transaction | Verified `StartSession` order documented in 5.8.1/5.10.1: the save occurs after the downstream handler and a manual in-transaction save does not cancel it; Approach B approved with a mandatory authoritative read-after-write verification before activation (`D-49`); `TEST-130` automated fault paths `TESTED_PASS`, browser end-to-end `NOT_EXECUTED` |
| CSRF collision treated as fixed by a config change | Full middleware/encryption/frontend scope in 5.15/7.2 (`D-42`); CSRF never disabled; `OPEN-029` remains until browser verification |
| Retry schedule inconsistency | 7 attempts (1 + 6) explicitly defined (`D-37`); `TEST-111`, `TEST-112` |
| Modified event id accepted by the revocation receiver | Event id is inside the signed material (`D-28`); `TEST-110` |
| Role switch signing the user out of an unrelated browser | Revocation scoped to the affected FRRS session (`D-29`); `TEST-108`, `TEST-109` |
| Undelivered revocation silently lost | Outbox retry with dead-letter state, never deleted (`D-31`); `TEST-111`, `TEST-112` |
| Blind batch rollback removing unrelated objects | Migration-specific, rehearsed recovery with twelve gates (`D-33`) |
| Integration-disabled behaviour drifting between documents | One status policy table (5.16); `TEST-119` |
| CSRF collision breaks SyllabiHub forms | CSRF cookie isolation is **planned/required in 03.9**, not "Fixed in 03.8"; `TEST-096`, `TEST-129`; `OPEN-029` remains unresolved until browser verification |
| Cross-app cookie and session-id logging leaks identifiers | `D-20` removal before any handoff is exercised; `TEST-104` |
| Code replay or double session | Atomic conditional update; `TEST-089`, `TEST-095` |
| Open redirect via the pending transaction | Only the stored validated parameter set is resumed; `TEST-098` |
| Integration silently enabled in a misconfigured environment | Both switches default to disabled; `TEST-105` |
| Revocation delivery blocks logout | Event queued before termination; delivery asynchronous; introspection is the backstop |
| FRRS regression from the logout hook | Kill switch, small diff, explicit regression set, rollback |
| Role escalation via stale context | Per-request introspection, role-switch revocation, no first-role fallback |
| Ambiguous active academic term | Explicit single-term requirement; `TEST-101` |
| Scope creep into Stage 3 UI | Only the minimum handoff views in this sequence |

## 14. Exit gate

Sequence 03 is complete only when: this contract's approved implementation is delivered (`D-01` is
approved); **and** the non-Faculty eligibility policy (`D-25`) and the account-level invalidation policy
(`S03-OPEN-05`) are decided (the restore-recovery approval `S03-OPEN-09` was granted 2026-11-30); the approved Option 3
AES-256-GCM encryption is implemented, validated and tested (`D-47`, `D-48`); the approved Approach B
persistence design with its authoritative read-after-write verification is implemented and verified
(`D-49`); the approved backup-restoration procedure is rehearsed on an isolated copy (`TEST-128` passed); both entries
work in the same tab; every negative case above is executed with evidence, including `TEST-128` and
`TEST-130` after their blockers close; the FRRS regression set passes; cookie and CSRF isolation is
browser-verified; no secret appears in a URL, log or audit record; no raw nonce or raw session
identifier is **added** to new records, logs or test evidence; and the milestone log records the
result. Until then the stage remains `IN_PROGRESS` and not `TESTED_PASS`.

Approving this contract (`D-01`) did **not** resolve `D-25` or `S03-OPEN-05`; `S03-OPEN-09` was
approved separately on 2026-11-30. Contract approval alone does not make multi-role Stage 2
acceptance complete.

## 15. Contract revision notes after revision 8

Revision 8 remains the **approved security contract**; the notes below add implementation facts and do
not change any approved cryptographic or lifecycle decision.

### 15.1 Revision 10 note - launch gate runtime dependency (2026-12-01)

Section 5.13 makes sidebar visibility and code issuance depend on the live SyllabiHub
`GET /api/syllabihub/launch-access` answer. This is intentionally fail-closed, which means the launcher
is hidden for **every** role when any of the following is true:

1. `services.syllabihub.enabled` is false in the FRRS serving process;
2. `services.frrs.enabled` is false in the SyllabiHub serving process (endpoint returns `404`
   `active:false`);
3. the SyllabiHub database has not received `2026_11_30_000100_create_rbac_governance_tables` (the
   evaluator cannot read `role_permission_defaults`, so the request fails and the launcher hides);
4. transport, signature or clock-skew validation fails.

This was the observed cause of the missing Faculty launcher on 2026-12-01 and it affected all four
roles. The repair enabled the local integration flags, applied the additive SyllabiHub migrations and
restarted both development servers. The gate itself was **not** weakened. Operational check before a
demo: both flags true in the serving process, `php artisan migrate:status` shows all SyllabiHub
migrations `Ran`, and the signed endpoint returns `{"active":true,"allow":true}`.

### 15.2 Evidence

- `09_DEVELOPMENT_OPERATIONS/23_SEQUENCE_03_RBAC_MODULE_ENFORCEMENT_REPORT.md`
- `09_DEVELOPMENT_OPERATIONS/23_SEQUENCE_03_RBAC_MODULE_ENFORCEMENT_BROWSER_RESULTS.json`
- Live probe output for Faculty (1), Director (10), Admin/Super Admin (86): `launcher_visible=true`.