---
title: "SyllabiHub Sequence 03 - Phase 2.4a Middleware Lifecycle and Security Wording Clarification Report"
date: "2026-11-30"
phase: "FoR M1 - Roadmap Stage 2"
status: "COMPLETE - revision 7 produced; awaiting explicit owner approvals; D-01 remains OPEN"
scope: "Documentation only. Three authorized SyllabiHub Markdown files clarified; one authorized report created; FRRS read-only."
---

# Sequence 03 Phase 2.4a Clarification Report

## 1. Date and phase

**Phase 2.4a - Final Middleware Lifecycle and Security Wording Clarification.** Date: **2026-11-30**.

Documentation-only closure pass. No implementation, approval, migration, database operation,
server action, login/logout, session manipulation or dependency change occurred.

## 2. Exact files changed

| File | Change |
|---|---|
| `09_DEVELOPMENT_OPERATIONS/12_SEQUENCE_03_STAGE_2_HANDOFF_CONTRACT.md` | Revision 6 → **revision 7** (clarification entry only, not regenerated) |
| `04_SYSTEM_ARCHITECTURE/05_AUTHENTICATION_HANDOFF_DESIGN.md` | Lifecycle, Approach A/B and Option 3 recommendation reconciled |
| `04_SYSTEM_ARCHITECTURE/06_SESSION_LOGOUT_AND_REVOCATION.md` | Persistence boundary and application-server-compromise wording corrected |
| `09_DEVELOPMENT_OPERATIONS/14_SEQUENCE_03_PHASE_2_4A_CLARIFICATION_REPORT.md` | New (this report) |

No other repository file was created, modified, deleted or renamed.

## 3. Laravel middleware lifecycle clarification

Reviewed read-only in the installed tree:
`vendor/laravel/framework/src/Illuminate/Session/Middleware/StartSession.php`, framework version
`13.44.1` (`Illuminate\Foundation\Application::VERSION`). `handleStatefulRequest()` performs, in
order: start the session; call the downstream handler (`$next($request)`); add the session cookie to
the in-memory response (`addCookieToResponse`); call `saveSession($request)`; return the response.

Consequences now recorded in the contract (5.10.1) and both architecture documents:

1. The session is persisted **after** the downstream handler returns, so it is outside any
   controller-level database transaction.
2. The session cookie is attached to the response **before** `saveSession()` runs; cookie presence is
   not evidence that persistence succeeded.
3. A manual session save inside the controller transaction does **not** remove the later standard
   `StartSession` save. Two writes occur, and the later middleware write produces the final persisted
   session, so a rolled-back first write cannot be assumed to control the outcome.
4. Session-persistence exceptions are converted into responses by the framework/handler stack; the
   exact behaviour under the installed version and application exception configuration is an
   implementation verification, and a persistence failure must never activate the context.

The contract no longer treats the middleware save as an implicit part of the controller transaction,
and no section describes session creation as a single atomic local operation.

## 4. Updated Approach A and Approach B comparison

| Aspect | Approach A - explicit in-transaction persistence | Approach B - pending-to-active context |
|---|---|---|
| Status | Retained alternative, **not recommended** | **Preferred engineering recommendation** for owner review; not selected |
| Session write | Manual, inside the transaction | Normal `StartSession` write, unmodified |
| Transaction scope | Attempts to include the session write | Authentication context only |
| Unresolved question | Second middleware save: suppressed, idempotent or accepted? Driver/connection participation? | Finalization point after `StartSession` on the response path |
| Cookie timing | Must be withheld until commit | Cookie is standard; access requires an active context |
| Failure result | Rollback, no usable context/session, fresh handoff | Context stays pending/failed and never authorizes; fresh handoff if unrecoverable |
| Coupling to session internals | High | None |

Approach A's requirements now explicitly include item 3: an explicit, verified answer to the
subsequent `StartSession` save, because two writes must not be assumed to preserve rollback and
cookie-delivery guarantees. Approach A is explicitly marked as not the default.

## 5. Pending-to-active Approach B sequence and failure behaviour

1. In one SyllabiHub database transaction, validate and consume the pending authentication
   transaction, `state`, PKCE verifier and `nonce_digest`.
2. Create the authentication context in a non-authorizing state (`pending_session_persistence`).
3. Regenerate the SyllabiHub session id and associate the pending context reference with the session.
4. Let the standard `StartSession` middleware persist the session normally.
5. After `StartSession` returns, an explicitly verified finalization mechanism running outside and
   after that middleware activates the pending context while the response remains under application
   control.
6. The authenticated browser response must not leave the complete middleware stack until activation
   succeeds.
7. Protected-request authorization accepts only an active context; pending, failed, missing or
   revoked contexts never authorize.
8. If persistence or activation fails, the context stays non-authorizing, authenticated access is
   denied, any cookie in the response is handled safely, and a fresh handoff is required when
   recovery is not safe.
9. Expired pending contexts are cleaned up under a documented retention policy.

The five operations - consume transaction, create pending context, persist session, activate
context, return response - are recorded as **separate** operations, not one atomic step.

**Middleware ordering is an implementation prerequisite, not a verified fact.** The reviewed
`bootstrap/app.php` registers no custom middleware (`withMiddleware` is empty) and
`config/session.php` defaults to the `database` driver, so the finalization mechanism does not exist
yet. Its position must be verified against the actual stack and framework behaviour; `web`-group
registration alone is explicitly insufficient.

## 6. Recommended Option 3 / AES-256-GCM rationale

Recorded as a **preferred engineering recommendation for owner review**, not a selection:
Option 3, authenticated encryption of the raw FRRS session id at rest, with **AES-256-GCM** as the
primitive candidate.

Rationale, balancing correctness, security, complexity and regression risk:

- **Option 1** does not prove the underlying `sessions` row still exists and keeps the stale-positive
  window.
- **Option 2** gives exact indexed lookup but needs a custom session handler/provider and a migration
  on the live `sessions` table shared by all FRRS features - the highest regression risk.
- **Option 3** gives exact session-row validation without modifying the session handler or table, at
  the cost of dedicated-key management and the documented database-plus-key correlation exposure.

Requirements recorded in contract 6.4.5: dedicated FRRS-only key (never `APP_KEY`); fresh
cryptographically secure random nonce/IV per encryption; correct tag handling and verification;
associated data binding ciphertext to purpose/context; versioned ciphertext; key-version
identification with rotation and retirement policy; fail-closed on tamper, wrong or unavailable key;
raw id only in memory; no logging or persistence of raw ids; introspection checks the actual
`sessions` row and expiry; no custom handler or `sessions` change.

**Local environment observation (read-only probe).** PHP `8.5.12`, `OpenSSL 3.5.9`, and
`aes-256-gcm` present in `openssl_get_cipher_methods()`. The probe only listed available cipher
methods; no encryption was performed, no key material was read or generated, and no implementation
test occurred. Correct usage remains unverified, so `S03-OPEN-08` stays `UNRESOLVED` and AES-256-GCM
is not claimed as tested.

## 7. Application-server compromise wording correction

`06_SESSION_LOGOUT_AND_REVOCATION.md` previously ended the scenario list with "and ordinary
application-server compromise (outside this model)", which conflicted with the contract's treatment
of that scenario as materially more severe. It now states:

- the three session-reference options do not independently protect against a fully compromised
  application server;
- such compromise may expose process memory, decrypted session references, application
  configuration, credentials and application keys;
- it is distinct from database-only access or database-plus-session-reference-key compromise;
- no session-reference option defeats it; host security, key management and incident response apply.

The surrounding scenario list now reads "database plus cookie-encryption/signing key (materially more
severe); and application-server compromise", matching contract 6.4.10 and the other architecture
document. No new threat category or audit was introduced.

## 8. Updated TEST-130 requirements

`TEST-130` is renamed from "session-persistence failure boundary" to "session persistence and context
activation boundary" and now requires verification that:

- successful session persistence is followed by context activation;
- failed session persistence leaves the context non-authorizing;
- failed context activation leaves no usable authenticated context;
- a pending context cannot pass protected-request authorization;
- an unpersisted or failed session cannot gain authenticated access;
- a fresh handoff is required after an unrecoverable failure.

Status unchanged: **`PROPOSED`**, `BLOCKED_ON_DECISION`, **`NOT_EXECUTED`**. No test ID was
renumbered; the register still has 47 unique definition rows.

## 9. Remaining explicit owner approvals

| Item | Status |
|---|---|
| Contract as a whole (`D-01`) | **OPEN** |
| `S03-OPEN-10` Approach B / pending-to-active design | **UNRESOLVED** (recommended only) |
| `S03-OPEN-03` session-reference mechanism (Option 3) | **UNRESOLVED** (recommended only) |
| `S03-OPEN-08` AES-256-GCM primitive and key handling | **UNRESOLVED** (candidate only) |
| `D-25` / non-Faculty eligibility | **UNRESOLVED** |
| `S03-OPEN-05` account-level invalidation | **UNRESOLVED** |
| `S03-OPEN-09` restored-session invalidation | **UNRESOLVED** |
| `MILESTONE-003` | `BLOCKED_ON_CONTRACT_APPROVAL` |
| Implementation | **NOT AUTHORIZED** |

No decision was approved on the owner's behalf, and `D-01` approval would not resolve the others.

## 10. Verification results and hashes

| File | Before (bytes / lines / SHA-256) | After (bytes / lines / SHA-256) |
|---|---|---|
| `09_DEVELOPMENT_OPERATIONS/12_SEQUENCE_03_STAGE_2_HANDOFF_CONTRACT.md` | 184,568 / 2,027 / `324933CD6AA62EC63BD57DEEAD48230D6E9C5EE616476F2D3A9BD0B7CD9D01A9` | 194,022 / 2,125 / `25A196F326FBF7B6858074B2A0CD2C8410E63C7780CF35D9B73D7D24306763EE` |
| `04_SYSTEM_ARCHITECTURE/05_AUTHENTICATION_HANDOFF_DESIGN.md` | 35,044 / 424 / `ABB9441728816F74B2670F80EB5530E90D76FF9BA1CCA69B0DA0DC10E2A3E55A` | 37,239 / 451 / `29513DDB989DB7D5B417A82450F718AF97607884CAA7A682DFC8650913697C8F` |
| `04_SYSTEM_ARCHITECTURE/06_SESSION_LOGOUT_AND_REVOCATION.md` | 28,220 / 321 / `C500FFB86425268ACE80E826405EE7D1A3DD9476CC2D777ED537EEC9822EF47E` | 29,955 / 338 / `1CE1FBFBE3EFAD7C8547791CEE7188F76E0E9AA99B963FFB36FBC3FC0B1A87DA` |

Checks performed: revision 7 frontmatter and single revision-control entry; one `5.10.1` and one
`6.4.5` heading (no duplicated sections); `TEST-130` defined once and not renumbered; 47 unique test
definition rows; no residual "outside this model", "Chosen candidate", "separate persistence with
compensation" (outside the historical revision-6 note) or atomic-session claims; no `U+FFFD`
corruption. This report's own byte count, line count and whole-file SHA-256 are reported in the
completion output because a file cannot embed its own final hash. Its stable self-hash-excluded
digest is recorded below.

REPORT_HASH_EXCLUDING_LINE=F35A76CF682BFE3B5AF65F05834946DDF3E2576136316A03969A2C88C8BF8AE1

The digest above covers the complete report bytes except that declaration line; changing only the
declaration line does not change the hashed content.

## 11. Final Git status

- SyllabiHub: `main` @ `ce0c5f4090e2389f218f6dd85fb3b6eab134644b`.
- Staged: **0**. Modified: **6** (unchanged set; the two architecture documents carry the revision-7
  text). Untracked: **8** (the previous seven plus this report).
- Commits, branches, remotes, index and Git configuration: unchanged. No staging, stash, reset or
  cleanup.

FRRS: `syllabihub-integration` @ `8fe46d7675d6e81354949f40a4593dc772a6f9fa`; 0 modified, 0
untracked, 0 staged, before and after.

## 12. No implementation, database or FRRS modification

- No application source, route, controller, middleware, model, migration, seeder, test, Blade,
  JavaScript, CSS, config or environment file was created or modified.
- No Artisan, Composer, npm, build, migration, test-runner or database command was executed.
- No query, backup, restore, migration or rollback ran; no server started or stopped.
- No login, logout, role switch or session manipulation occurred; no session was created or read.
- No secret value was read, generated, logged or written. The read-only PHP probe ran from a
  temporary file outside the repository and only listed available cipher methods.
- Read-only reads of framework source and `bootstrap/app.php`/`config/session.php`, plus Markdown
  edits, hashes and Git status/diff checks, were the only operations.

## Findings classification

- **Blocking before implementation:** none identified. The middleware lifecycle correction and the
  wording corrections are documentation fixes, not code defects.
- **Required implementation verification:** finalization middleware position and exception-to-response
  behaviour after `StartSession`; actual session driver/connection and second-save behaviour; correct
  AES-256-GCM usage, key handling and rotation; pending-context retention/cleanup; the `TEST-130` and
  `TEST-120`/`TEST-122`/`TEST-125`/`TEST-126` set.
- **Deferred hardening:** explicit retention duration for expired pending contexts (subject to
  `OPEN-013`); no duration invented here.

**Stopping here.** Revision 7 awaits the owner's explicit decisions on `D-01`, `S03-OPEN-10`,
`S03-OPEN-03` and `S03-OPEN-08`. No implementation was started and no further review phase is
proposed.
