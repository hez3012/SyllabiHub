---
title: "Session, Logout and Revocation"
status: "APPROVED_DIRECTION"
phase: "FoR M1"
reviewed: "2026-11-30"
sources:
  - "User-approved local FRRS-to-SyllabiHub authentication/logout discussion, 2026-11-29"
  - "FRRS(2).zip, reviewed local snapshot at commit `8fe46d7`"
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md"
  - "SyllabiHub_Sequence_03_Contract_Audit_Package_2026-11-30.txt, Parts 6-10 (read-only source evidence)"
  - "Owner decisions on the Sequence 03 contract audit, 2026-11-30 (Q-01 to Q-05)"
  - "Owner review of contract revision 4, Phase 2.3 final owner-review corrections, 2026-11-30"
  - "Owner review of contract revision 5, Phase 2.4 final security and transaction-consistency corrections, 2026-11-30"
  - "Owner review of contract revision 6, Phase 2.4a middleware-lifecycle and security-wording clarification, 2026-11-30"
related:
  - "05_AUTHENTICATION_HANDOFF_DESIGN.md"
  - "07_AUTHORIZATION_AND_RBAC_ARCHITECTURE.md"
  - "10_FRRS_ROLE_TO_SYLLABIHUB_ROLE_MAPPING.md"
  - "../07_SECURITY_AND_PRIVACY/02_DATA_CLASSIFICATION_PRIVACY_AND_RETENTION.md"
  - "../07_SECURITY_AND_PRIVACY/03_SECRETS_AND_CREDENTIAL_HANDLING.md"
---

# Session, Logout and Revocation

## Separate applications, linked authentication validity

FRRS and SyllabiHub remain separate Laravel applications and separate Git repositories/directories. Each has its own `APP_KEY`, database, `.env`, session store, session cookie and application lifecycle. Do not share Laravel session cookies, session storage tables, `APP_KEY`, user passwords or database credentials.

Local run arrangement: FRRS `http://localhost:8000` using `php artisan serve`; SyllabiHub `http://localhost:8001` using `php artisan serve --port=8001`. Verify actual ports and app URLs. Browser cookies are scoped by host/path/domain, not port, so both apps on `localhost` share host scope even though their ports differ. The **observed local** FRRS session cookie is `frrs-session` (derived from `APP_NAME` because `SESSION_COOKIE` is unset); `FRRS_SESSION` is only a proposed future override with `UNVERIFIED` status and is neither approved nor applied. `SYLLABIHUB_SESSION` is SyllabiHub's explicit implementation target. No `.env` or runtime cookie configuration is changed by this review. Also verify CSRF/XSRF and all other host-scoped cookies (`OPEN-026`, `OPEN-029`); the full status distinction is recorded under "Cookie and CSRF isolation" below.

Separate sessions do not mean that SyllabiHub authentication remains valid after the originating FRRS context is revoked. SyllabiHub owns its session mechanics, while FRRS remains the authority for the institutional authentication context on which that session depends.

## Session establishment and binding

After successful one-time code redemption that is protected by `state`, PKCE and the
`nonce_digest` commitment, SyllabiHub regenerates the Laravel session identifier and binds the
session to minimum necessary verified values:

- FRRS issuer/authority identifier.
- Stable FRRS external subject/user identifier (never email alone).
- Explicitly selected FRRS role key and corresponding mapped SyllabiHub role key.
- Opaque FRRS authentication-context reference suitable for server-side validity and revocation checks. Do not store or reuse the raw FRRS browser cookie, session secret or session identifier. **Option 3 is selected** (owner decision 2026-11-30, contract section 6.4): the integration records store an AES-256-GCM authenticated ciphertext of the raw session id under a dedicated FRRS-only key, never plaintext (`D-47`, `D-48`). Revision 3's binding registry proves only recent session activity; that limitation is not accepted for the final design.
- SyllabiHub session creation/last-check timestamps and any approved expiry metadata.
- Correlation reference for support/audit without exposing tokens.

Do not store the one-time authorization code, PKCE verifier, FRRS cookie, password or reusable token in the authenticated session after redemption.

### Session persistence boundary

The SyllabiHub authentication-context database transaction and Laravel session persistence are
distinct boundaries. In the reviewed Laravel `13.44.1` source,
`StartSession::handleStatefulRequest()` starts the session, calls the downstream handler, adds the
session cookie to the response, calls `saveSession()` and then returns the response. The save
therefore happens after the handler, the cookie is attached before the save, and a manual save
inside a controller transaction does **not** remove that later middleware save.

Contract section 5.10.1 resolves this: **Approach B is approved** (`D-49`) and **Approach A** is not
selected. Under Approach B the context is committed in a non-authorizing
`pending_session_persistence` state, `StartSession` persists normally, a **mandatory driver-aware
authoritative read-after-write verification** confirms the persisted session (authoritative write
connection; the actual `sessions` row and expiry for the `database` driver; never cookie presence or
a read replica), and only then does a verified finalization mechanism running after that middleware
activate the context while the response is still under application control. Pending, failed, missing
or revoked contexts never authorize access; the authenticated response does not leave the stack
before activation succeeds; and an unrecoverable failure requires a fresh handoff. `TEST-130` is
`PROPOSED` / `NOT_EXECUTED`; the finalization position is unverified because the reviewed
`bootstrap/app.php` registers no custom middleware.

## Approved user experience

- SyllabiHub does **not** show a normal user Logout action.
- The authenticated shell shows `Go back to FRRS`. This is navigation only; it must not end the FRRS session, end the SyllabiHub session, or revoke the linked authentication context.
- FRRS remains the user's only normal login/logout authority.
- **A normal FRRS logout returns the browser to the SyllabiHub homepage (`services.syllabihub.base_url`), for every role.** FRRS still completes its own logout, cookie clearing and back-channel revocation first, then redirects. When the SyllabiHub integration is not enabled, FRRS keeps its own landing page (`/`).
- A normal direct login to FRRS lands on the FRRS dashboard unless a valid SyllabiHub-initiated pending login transaction is present. The FRRS `Enter to SyllabiHub` sidebar action deliberately starts a new handoff and enters the SyllabiHub workspace directly.
- Public catalogue access remains independent and requires no FRRS/SyllabiHub authenticated session.

## In-app role switching (`DEC-178`)

HAP and Director accounts may also hold a faculty role. The SyllabiHub top bar can
switch between the roles assigned in FRRS without logging out:

- The role list always comes from FRRS; SyllabiHub never hardcodes or grants a role.
- FRRS rewrites `active_role_id` in its own session payload and moves the SyllabiHub
  context row to the new role. That context is **not** revoked, so the session continues.
- `Go back to FRRS` therefore lands on the role that was chosen inside SyllabiHub.
- A role without a SyllabiHub profile, or one the account does not hold, is refused and
  the current role is kept.

## FRRS-initiated logout and SyllabiHub revocation (approved direction)
When the user logs out of FRRS, FRRS must invalidate its own session and initiate an authenticated back-channel revocation notification to SyllabiHub for the associated authentication context(s). SyllabiHub must persist a durable revocation marker and invalidate all SyllabiHub sessions bound to that FRRS context. The SyllabiHub workspace must deny subsequent protected requests for the revoked context.

SyllabiHub must also verify the linked FRRS context's current validity server-side on every protected request (or an equally strong mechanism explicitly approved after verification). Do not depend solely on a best-effort browser callback or cached role claims. **No positive result is cached:** the initial introspection cache lifetime is zero, so a revocation takes effect on the very next protected request. If FRRS cannot be reached or validity cannot be established, fail closed for authenticated workspace requests, with no grace window. Public catalogue requests remain available except when SyllabiHub's own Public Catalogue Maintenance is active.

The back-channel notification must be authenticated, integrity-protected, replay-resistant and idempotent. It should include only an opaque context/revocation reference and minimal metadata. Do not include browser cookies, passwords, raw tokens or unnecessary profile data.

The signature must cover the timestamp, the **event id** and the exact request-body bytes:

```
signing_string = timestamp + "." + event_id + "." + rawBody
signature      = base64url(HMAC-SHA256(revocation_secret, signing_string))
```

Verification uses the raw bytes as received - never a re-serialised JSON document - and a
constant-time comparison. Because the event id is signed, a modified event id cannot pass
verification even when the body is unchanged. A missing or invalid signature, a modified event id,
a modified body or a stale timestamp is rejected with no state change; a duplicate event id is
accepted as an idempotent no-op. The signing secret is distinct from the client authentication
secret and from the single selected FRRS-only session-reference key (fingerprint key for Option 1/2
or encryption key for Option 3). Only one of those two keys is active at a time (contract 5.1).

There is **no response signature** on the return path. Success is HTTP `204` returned by the
receiver only after it verified the incoming signature and durably recorded the event. FRRS sets
`delivered_at` only on that `204`. A lost `204` is safe: the retry carries the same event id and
stored body bytes with a fresh timestamp, and the receiver answers idempotently with no second
state change.

FRRS writes the notice to a durable outbox **before** attempting delivery and retries safely. An
undelivered notice is never silently discarded. There are **7 attempts in total**: attempt 1 is
immediate, then retries at +1 minute, +5 minutes, +15 minutes, +1 hour, +6 hours and +24 hours.
After attempt 7 fails the row moves to a dead-letter state where it stays visible to operators and
can be replayed manually; a permanent 4xx may dead-letter earlier. SyllabiHub must treat duplicate
revocation notifications as harmless. If delivery fails, server-side validity checks still prevent
continued access while retry catches up. The schedule is `PROPOSED`, not institutional policy.

Exact endpoint names, request schemas, client-auth mechanism, retry schedule, dead-letter threshold
and introspection response are not yet implemented or finalized (`OPEN-027`, `OPEN-032`,
`S03-OPEN-06`).

## Role switching and account/role changes

Role switching is a **session-level** event. When a user changes the selected institutional role in
FRRS, the SyllabiHub contexts bound to that FRRS browser session must no longer be usable: FRRS
revokes the role-bound context for the switching session, or makes its introspection fail, and the
user initiates a new SyllabiHub handoff. SyllabiHub maps the newly selected FRRS role to its
corresponding role profile. Do not retain a Faculty context after the user switches to Director, or
vice versa.

A switch must **not** invalidate contexts belonging to the same user in other, independent FRRS
browser sessions. One browser changing role must not sign the same user out of SyllabiHub
elsewhere.

Account-level changes are a separate concern with a separate trigger. When FRRS removes an assigned
role or an authoritative source deactivates the account, every affected context across all sessions
must be invalidated. That policy is not yet defined and must not be conflated with session-level
role switching; it is tracked as `S03-OPEN-05` in the contract.

Eligibility is role-specific. `users.status` no longer exists in the reviewed schema; status is
recorded per (user, academic term) in `user_academic_terms`. For `faculty`, the handoff requires
an explicit `Active` value in that table for the currently active academic term, with exactly one
active term resolvable; a missing row, a missing term, an `Inactive` value, an ambiguous term
resolution or an unavailable status source fails closed. The display fallback of `'Active'` in
the shared Inertia props is not authorization evidence. For `admin`, `director` and `superadmin`,
`D-25` is resolved (`DEC-072`): those roles are eligible when the FRRS user exists, is not
soft-deleted, the explicitly selected role is currently assigned, and the FRRS session is valid. No
global account-status field is invented. Stale
`users.status` reads in `AuthController`, `IDPController` and `CheckUserStatus` are pre-existing
FRRS defects, documented rather than repaired by this work.

## Verified session-termination paths (source evidence)

Every path that terminates or replaces the FRRS session must participate in revocation. The
reviewed snapshot contains exactly these paths:

| Path | Location | Current behaviour | Revocation requirement |
|---|---|---|---|
| Normal logout | `AuthController::logout()` (213-332) | logs cookies and session id, then `Auth::logout()`, `invalidate()`, `regenerateToken()`, expires `frrs-session`, `just_logged_out`, `op_*`, `oauth_state` and `XSRF-TOKEN` | queue a durable event before termination |
| Unauthorized logout | `AuthController::logoutUnauthorized()` (334-408) | `Auth::logout()`, `invalidate()`, `regenerateToken()`, same cookie set, no cookie logging | queue a durable event before termination |
| Forced termination | `CheckUserStatus` (44-50) | logs out when the stale `users.status` reads `Inactive` | queue a durable event before termination |
| Role switching | `AuthController::selectRole()` / `switchRole()` | writes the new `active_role_id`; no context concept exists | revoke only the contexts bound to the switching FRRS session, before writing the new role |

`CheckUserStatus` reads a column that no longer exists, so it may never fire. That is a
pre-existing FRRS defect: it is documented here and is not repaired by this work. The session
replacement paths are broader than this table: `frrsLogin()` regenerates with the default
`destroy = false` (old row survives), `Auth::login()` regenerates with `destroy = true`, and
`IDPController.php` 301 also regenerates; all must terminate the old reference (contract 6.4.8).

### Session regeneration and binding registration

The single-role login path may resume a pending handoff in the same request as
`AuthController::frrsLogin()` regenerates the session id. Laravel writes the new session row only
after the response is built, so the binding must be registered explicitly before code issuance.

1. A pre-login binding is temporary and is never used to issue a code; it is terminated when the session is replaced (`session_replaced`).
2. The reference is computed from the **new** in-memory session id obtained immediately after regeneration, never from the pre-login value or the response cookie.
3. It is registered inside that same request, before the code row is inserted. Depending on the option selected under `S03-OPEN-03`, this is a registry upsert, a forced session-row write, or an explicit encrypted-reference write.
4. The issuer resolves that active reference in the same request. An absent, stale or pre-regeneration reference refuses issuance with a safe error and creates no context.
5. The multi-role shortcut sets no `active_role_id` and issues no code. The access-control one-role shortcut, `selectRole` and `switchRole` do not regenerate; they reuse only a current reference, and `switchRole` revokes role-bound contexts for that session first.

### Ordering and failure isolation

1. Resolve the FRRS session **reference** for the current session and read the context ids attached to it. The raw session id is used in memory only to compute the selected option's value; it is never persisted or logged.
2. Persist the revocation event(s) to the durable outbox.
3. Complete `Auth::logout()`, `invalidate()`, `regenerateToken()` and cookie clearing exactly as today.
4. Attempt delivery asynchronously; the scheduled retry command handles failures.

Revocation delivery must never prevent FRRS from completing its own logout or session
termination. A slow or failing SyllabiHub response cannot abort step 3. Per-request introspection
remains the backstop when a notice is delayed or lost.

### Diagnostics scope

The logout diagnostics must not record the raw FRRS session id, the request cookie map
(`$request->cookies->all()`, which on the shared host includes SyllabiHub cookies) or the raw
email address. Correlation identifiers and non-sensitive event metadata replace them. This is a
documentation decision; the FRRS logging code is unchanged until a separately approved patch.

### Outbox retry and dead-letter handling

A revocation notice that cannot be delivered is never silently discarded.

- The event id is generated once and never changes across retries; each attempt is signed with a
  fresh timestamp over the same stored body bytes.
- Attempt 1 is the immediate initial delivery; retries 2-7 follow at +1 min, +5 min, +15 min,
  +1 h, +6 h and +24 h. The schedule and the maximum (7 total) are `PROPOSED`, not institutional
  policy (`D-37`, `S03-OPEN-06`).
- `delivered_at` is set only on a received `204`; there is no response signature to verify. A
  permanent 4xx may dead-letter earlier than attempt 7.
- On exhausting the attempts the row enters a dead-letter state. It is retained, not deleted.
- A read-only operator command lists dead-lettered events with sanitised detail, and an explicit
  manual replay re-queues one event. Replay is never automatic.
- A retry of an already-delivered event is answered as an idempotent no-op by the receiver.
- Stored error text records only the failure class, never a response body, header, credential or
  document content.
- Retention of dead-lettered rows is subject to `OPEN-013`; no duration is invented here.

## Failure and recovery behavior

- Failed/missing logout notification: durable retry plus per-request validity verification; authenticated access fails closed if validity cannot be confirmed.
- FRRS unavailable: authenticated workspace requests are denied with a safe recoverable message; no stale context is trusted. No grace window is approved and none may be added without a separate decision.
- Revocation timing: because no positive introspection result is cached, a revocation takes effect on the next protected request rather than after a cache window.
- SyllabiHub unavailable during FRRS logout: FRRS records pending revocation delivery in a durable retry mechanism where feasible; on recovery, revocation is replayed. The next protected SyllabiHub request must still perform authoritative context validation.
- Expired/revoked SyllabiHub session: return the user to FRRS through the safe entry path; require FRRS authentication/role validation before a new SyllabiHub session.
- User selects `Go back to FRRS`: navigate only; do not revoke. The user can enter SyllabiHub again while the FRRS context remains valid.
- Public browsing: remains unauthenticated and is not invalidated by FRRS logout.
- Integration disabled on either side: no new handoff can start and protected SyllabiHub requests are denied, while the public catalogue remains available. Disabling is not a substitute for revocation; existing contexts are denied because introspection fails closed.

## Session-reference exposure and restored-backup recovery

No session-reference option protects the **existing** FRRS `sessions` table, whose `id` column
already contains raw session ids. Revision 4's broad claim that database-only disclosure was safe
under Options 1 and 2 is withdrawn. Contract section 6.4.10 distinguishes: integration tables only
(no added plaintext under any option); read access to `sessions` (raw ids exposed under every
option); full FRRS database read (raw ids exposed under every option, plus **Option 2's direct
equality join** from the identical fingerprint in the integration context/code rows to
`sessions.session_fingerprint`, without the key or raw-id recovery); database backup disclosure (a
full backup is sensitive authentication material); database plus relevant key (Option 3's dedicated
key can decrypt a specific id and tie it to a context); database plus cookie-encryption/signing key
(materially more severe); and application-server compromise.

**Application-server compromise (separate and more severe).** None of the three session-reference
options independently protects against a fully compromised application server. Such compromise may
expose process memory, decrypted session references, application configuration, credentials and
application keys, and an attacker may be able to act as the application. This is distinct from
database-only access or from database-plus-session-reference-key compromise, and it must not be
described as a scenario that any of the three options defeats; it requires host security, key
management and incident response instead.

**Cookie-forgery boundary.** Option 3's raw-ID recovery is a serious confidentiality/correlation
risk, but it is not automatically browser-cookie forgery or proven impersonation. Under the reviewed
FRRS Laravel web middleware configuration, browser cookies are ordinarily encrypted and signed.
Actual impersonation would additionally require a valid encrypted/signed cookie (or application-server
control able to produce one), an unexpired session row, and successful middleware validation.
Option 1's registry has no proposed direct equality field on `sessions` and is still not risk-free
because raw ids, stale-positive exposure and key-assisted guessed-id correlation remain.

The non-negotiable invariant is that **no plaintext FRRS session identifier may be added** to the new
integration records, SyllabiHub records, logs, audit records or test evidence. It does not claim
the pre-existing session store is free of plaintext ids.

Restoring an older full FRRS database backup can revive session rows and authentication contexts
that were later logged out, replaced or revoked. Restored state must never be treated as current
authentication validity. Contract section 6.4.11 proposes a fail-closed recovery: keep both
integration switches disabled; invalidate all restored FRRS sessions (the safest common procedure,
with the operational consequence that all FRRS users must authenticate again); invalidate or
reconcile restored codes, bindings and contexts; review pending, delivered and dead-lettered
revocation obligations; require fresh authentication and handoff; and verify before re-enabling
either switch. Owner approval of the wholesale invalidation was recorded on 2026-11-30
(`S03-OPEN-09`) and `TEST-128` passed on an isolated disposable copy. No recovery was executed on
the working `frrs_staging_copy` database and normal login behaviour is unchanged by the additive
integration. Evidence: `09_DEVELOPMENT_OPERATIONS/17_SEQUENCE_03_FRRS_STORAGE_AND_RECOVERY_REPORT.md`.

## Cookie and CSRF isolation

The reviewed FRRS logout controller expires a cookie named `XSRF-TOKEN`, among other FRRS-related cookies. Since both apps use `localhost`, OpenCode must inventory cookie names, paths, domains, SameSite/Secure/HttpOnly attributes and CSRF transport for both apps. Ensure FRRS logout cannot break SyllabiHub's CSRF mechanism or clear an app-owned cookie unexpectedly. Do not disable CSRF. If cookie-level isolation is not robust on shared `localhost`, propose a distinct local hostname arrangement for approval while preserving the two separate Laravel ports if practicable (`OPEN-029`).

Session cookies do not collide: SyllabiHub sets `SYLLABIHUB_SESSION` explicitly, while FRRS
derives its cookie name from `Str::slug(APP_NAME).'-session'` because `SESSION_COOKIE` is unset,
which yields `frrs-session` locally. That name is a configuration-derived observation for this
environment, not a hard-coded universal value, and it is not the `FRRS_SESSION` label recorded in
`DEC-048`: that override is `PROPOSED` / `UNVERIFIED`, is not approved and has not been applied to
either `.env`. The remaining and confirmed collision is the framework-literal
`XSRF-TOKEN` cookie shared by both apps on the same host and path. In SyllabiHub's current framework
`13.44.1`, the active middleware is `PreventRequestForgery` (`validateCsrfTokens()` is a deprecated
wrapper) and the name is a literal inside `newCookie()`; isolation requires a code-level override,
not a configuration toggle.

The full proposed scope is recorded in contract sections 5.15 and 7.2 (`D-42`): subclass
`PreventRequestForgery` to emit an app-owned cookie name; replace it in the `web` group; exclude
that cookie from encryption so the frontend can read it (in `13.44.1`,
`EncryptCookies::serialized($name)` ignores the name and the CSRF cookie is otherwise encrypted);
configure the frontend to send the matching header (the current `resources/js/app.js` is empty and
`package.json` has no axios); ensure FRRS logout cannot clear the app-owned cookie; verify path,
domain, SameSite, Secure and HttpOnly for both apps; and exercise a SyllabiHub form submission after
FRRS logout (`TEST-096`, `TEST-097`, `TEST-129`). CSRF is **never** disabled, and `OPEN-029` remains
`CONFIRMED` until browser verification occurs.

## Timeouts and expiry policy

- **Timeouts (`DEC-089`):** authorization-code lifetime **180 seconds**; SyllabiHub session idle timeout **120 minutes**; absolute session lifetime **8 hours**; autosave continues during authoring. The one-time code lifetime remains separate from the authenticated session lifetime.

## Required tests

See `TEST-002`, `TEST-005`, `TEST-060`–`TEST-068` and the new role-context tests in `08_TESTING_AND_QUALITY/03_AUTHENTICATION_AND_FRRS_INTEGRATION_TESTS.md`. Add cases for FRRS-initiated logout revocation, duplicate/missed callback, FRRS outage, role switch, account disablement, direct FRRS login, homepage-originated login and sidebar-originated direct launch. Tests remain `NOT_EXECUTED` until run with the actual local checkout.

Sequence 03 execution cases are reserved from `TEST-084`, revision-3 cases from `TEST-106`,
revision-4 cases from `TEST-122`, revision-5 cases from `TEST-127`, and revision-6 cases from
`TEST-130`, in the revised contract
(`09_DEVELOPMENT_OPERATIONS/12_SEQUENCE_03_STAGE_2_HANDOFF_CONTRACT.md`), which also carries the
mapping from the superseded revision-1 identifiers. No existing identifier was changed or
renumbered. The existing `TEST-069`–`TEST-077` retain their canonical meanings and are not
redefined. Cases specific to this document:

| ID | Case | Expected |
|---|---|---|
| `TEST-092` | FRRS logout revokes the linked context | Context revoked; next protected request denied; public catalogue unaffected |
| `TEST-093` | Role switch invalidates the old context | Old context unusable; fresh handoff required |
| `TEST-096` | FRRS logout then SyllabiHub form submit | No 419 after CSRF cookie isolation |
| `TEST-097` | Both apps on `localhost:8000`/`:8001` | Session cookies distinct; no cross-read |
| `TEST-103` | Unauthorized-logout termination | Durable event queued and delivered; linked context denied |
| `TEST-104` | Logout diagnostics content | No raw session id, request cookie map or raw email recorded |
| `TEST-099` | Integration disabled | No new handoff; protected access denied; public catalogue available |
| `TEST-106` | Zero positive introspection cache | Every protected request revalidates against FRRS |
| `TEST-107` | Revocation honored on the next protected request | Denied immediately, with no cached-positive delay |
| `TEST-108` | Role switch revokes only the current FRRS session's contexts | Switching session's contexts unusable; reason `role_changed` |
| `TEST-109` | Independent browser session of the same user | Unaffected by a role switch in another session |
| `TEST-110` | Modified event id | HMAC verification fails; `401`; no side effects |
| `TEST-111` | Outbox attempt accounting and dead-letter transition | Attempt 1 immediate, retries 2-7 at +1 min, +5 min, +15 min, +1 h, +6 h, +24 h; dead-letter after attempt 7; never deleted |
| `TEST-112` | Dead-letter visibility and manual replay | Sanitised listing; replay clears dead-letter, preserves the event id and re-signs the timestamp |
| `TEST-118` | Forced-termination revocation ordering | Event written before termination; does not assume the stale status check fires |
| `TEST-119` | Integration-disabled endpoint matrix | Status policy consistent; receiver and back route still functional; no access granted |
| `TEST-120` | Selected session-reference mechanism (Option 3, AES-256-GCM) | `TESTED_PASS` 2026-11-30 (report 17): 10 unit tests / 20 assertions plus integration storage feature tests; no raw session id stored or logged; tampered/moved/retired-key references fail closed |
| `TEST-122` | Single-role login regeneration and binding registration | Reference computed from the regenerated id and registered before code issuance in the same request |
| `TEST-124` | Delivery acknowledgment, lost response and idempotency | `delivered_at` only on `204`; lost `204` retries with the same event id and body; event recorded once; no response signature assumed |
| `TEST-125` | Multi-role and selection paths | One-role shortcut, `selectRole` and `switchRole` reuse only a current reference; switch revokes role-bound contexts |
| `TEST-126` | Stale pre-regeneration binding refusal | Absent, terminated or pre-regeneration reference refuses code issuance with no context row |
| `TEST-128` | Restored-backup containment | `TESTED_PASS` 2026-11-30 (report 17) on an isolated disposable copy after `S03-OPEN-09` approval; restored sessions invalidated, contexts revoked, codes consumed/expired and revocation obligations preserved; no working-database recovery |
| `TEST-129` | CSRF cookie inventory and token transport | App-owned cookie emitted, excluded from encryption, frontend-readable, correct attributes, not cleared by FRRS logout; SyllabiHub form submits without 419 |
| `TEST-130` | SyllabiHub session persistence, read-after-write verification and context activation boundary | **`TESTED_PASS` 2026-11-30 for automated fault paths** (29 focused tests / 127 assertions); real persisted row before activation; missing, expired, unreadable and unsupported paths fail closed; interrupted finalization, repeated finalization/callback and revocation cannot create active authorization; pending, missing, expired and revoked contexts are denied by the protected-request gate; browser end-to-end remains `NOT_EXECUTED` |

Cases remain `NOT_EXECUTED` unless evidence is cited in report 17 or the current contract status
table. `TEST-120`, `TEST-128` and `TEST-130` have local evidence. Browser cookie/CSRF and
two-application transport cases also remain unexecuted while both integration switches stay
disabled.
