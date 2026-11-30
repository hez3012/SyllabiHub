---
title: "Authentication Handoff Design"
status: "APPROVED_DIRECTION"
phase: "FoR M1"
reviewed: "2026-11-30"
sources:
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md"
  - "SyllabiHub New Conversation Pack, 01_PROJECT_CONTEXT_AND_APPROVED_DECISION_BASELINE.md and 02_FRRS_LOCAL_INSPECTION_AND_SECURITY_NOTES.md"
  - "SyllabiHub - Chapter 1 [Draft v5].pdf, pp. 1-2, 20-24"
  - "SyllabiHub_Sequence_03_Contract_Audit_Package_2026-11-30.txt, Parts 6-10 (read-only source evidence)"
  - "Owner decisions on the Sequence 03 contract audit, 2026-11-30 (Q-01 to Q-05)"
  - "Owner review of contract revision 4, Phase 2.3 final owner-review corrections, 2026-11-30"
  - "Owner review of contract revision 5, Phase 2.4 final security and transaction-consistency corrections, 2026-11-30"
  - "Owner review of contract revision 6, Phase 2.4a middleware-lifecycle and security-wording clarification, 2026-11-30"
related:
  - "06_SESSION_LOGOUT_AND_REVOCATION.md"
  - "07_AUTHORIZATION_AND_RBAC_ARCHITECTURE.md"
  - "../07_SECURITY_AND_PRIVACY/01_SECURITY_BASELINE_AND_THREAT_MODEL.md"
  - "../08_TESTING_AND_QUALITY/03_AUTHENTICATION_AND_FRRS_INTEGRATION_TESTS.md"
---

# Authentication Handoff Design

## Decision status

The system boundary and desired user experience are approved. A short-lived, single-use authorization-code handoff with OAuth-style `state` validation and PKCE protection is the approved design direction. **The actual FRRS protocol, route, callback, code format, token exchange, claims and endpoint are not implemented or finalized.** This document specifies required properties and a proposed protocol shape, not existing APIs.

> **Status note (2026-12-01).** The protocol contract was subsequently approved as revision 8 and an implementation now exists locally (Sequence 03). The owner has directed a **redevelopment** of that implementation (`DEC-093`) because its quality is not accepted. Read the design properties below as the binding target. Treat "not implemented" statements inside historical sections as superseded; the code lifetime is **180 seconds** (`DEC-089`), and non-Faculty eligibility is resolved (`DEC-072`).

## Homepage choices

- `Login Locally via FRRS` — active during FoR; same-tab navigation to local FRRS, followed by automatic same-tab return to SyllabiHub after local authentication and FRRS role selection where required.
- `Login SyllabiHub via FRRS (IDP)` — visible but static/inactive during FoR; it must make no navigation or network request. IDP configuration is intentionally absent from the local `.env` and is deferred to Capstone.
- `Public View Access` — no-login path to the public catalogue, limited to versions with a recorded review approval that are not private and not withdrawn.

Do not add a SyllabiHub credential form or duplicate institutional account store.

## Approved entry paths and conditional return behavior

### Entry A — SyllabiHub homepage → local FRRS → SyllabiHub workspace

1. The user opens the SyllabiHub homepage and selects `Login Locally via FRRS`.
2. SyllabiHub starts an authentication transaction and stores random `state`, the PKCE verifier, the `nonce_digest` commitment (never the raw nonce), expected callback/client and a short-lived launch intent server-side.
3. The browser navigates in the same tab to the actual local FRRS authentication/authorization entry point.
4. FRRS authenticates the user and completes its own role selection when the account has multiple roles.
5. FRRS issues the one-time code only after verifying a currently assigned, explicitly selected FRRS role.
6. FRRS returns the browser in the same tab to the registered SyllabiHub callback with the short-lived code and original `state` only.
7. SyllabiHub validates state and redeems the code server-to-server with PKCE verifier and approved client authentication.
8. SyllabiHub validates the issuer, client/audience, stable subject, selected FRRS role, expiry and one-time use; maps the role; creates its own session; then redirects to the protected workspace.

If the user is already authenticated in FRRS when Entry A is initiated, the flow may complete without another credential prompt, but it must still validate the current FRRS session and role context.

### Entry B — authenticated FRRS sidebar → SyllabiHub workspace

The authenticated FRRS sidebar includes `Enter to SyllabiHub` when the current selected FRRS role maps to an enabled SyllabiHub profile and launch is allowed. Clicking it starts the same state/PKCE-protected handoff in the same browser tab and lands directly in the SyllabiHub authenticated workspace, bypassing the SyllabiHub public homepage. Internal redirects may pass through the SyllabiHub SSO start and FRRS authorization endpoints, but no popup/new tab or second login is shown. Exact route names remain unassigned until the technical contract is reviewed.

### Direct FRRS login must remain on FRRS

A user who opens FRRS directly and logs in normally must land on the ordinary FRRS dashboard. FRRS returns to SyllabiHub only when there is a valid, unexpired SyllabiHub-initiated pending authentication transaction (Entry A), or when the user explicitly clicks the FRRS `Enter to SyllabiHub` sidebar item (Entry B). Do not globally redirect every FRRS login to SyllabiHub.

### `Go back to FRRS`

The authenticated SyllabiHub shell has `Go back to FRRS` instead of a SyllabiHub Logout control. This is navigation to the FRRS application; it does not end either session, revoke the FRRS context or invalidate SyllabiHub access. The FRRS logout control remains the user's logout mechanism.

## Proposed local handoff mechanics (contract pending exact source design)

1. SyllabiHub creates an unpredictable `state`, a PKCE verifier/challenge pair and a nonce
   commitment. The raw nonce exists only long enough to compute
   `nonce_digest = base64url(SHA-256(raw nonce))` and is then discarded; it is **not** a stored or
   retained transaction value. The three values **bound to the transaction are `state`, the PKCE
   verifier/challenge pair and `nonce_digest`**. Bind them server-side to the initiating browser
   session, exact registered callback, intended client and launch transaction; expire and consume
   them once.
2. The browser is redirected to a FRRS local route selected after current source inspection. No user-provided or open redirect URL is accepted.
3. FRRS completes local authentication and multi-role selection.
4. FRRS verifies the selected active role is explicitly present and still assigned to the authenticated account; do not use the first-assigned-role fallback.
5. FRRS creates a very short-lived, random, single-use code bound to the authenticated FRRS subject, selected role context, SyllabiHub client, exact callback/state transaction, `nonce_digest`, the PKCE challenge and the selected FRRS session reference.
6. FRRS redirects to the pre-registered SyllabiHub callback with only the code and state (no password, cookie, reusable token or profile dump).
7. SyllabiHub verifies state, callback, client and transaction binding, then redeems the code server-to-server using the PKCE verifier and approved client-auth mechanism.
8. SyllabiHub validates issuer, audience/client, stable subject, selected role key, the returned `nonce_digest` against its stored commitment with a constant-time comparison, issuance/expiry, one-time use/replay identifier and required context.
9. SyllabiHub maps the verified role key to the corresponding profile using [`10_FRRS_ROLE_TO_SYLLABIHUB_ROLE_MAPPING.md`](10_FRRS_ROLE_TO_SYLLABIHUB_ROLE_MAPPING.md); email is not the stable identity key.
10. SyllabiHub regenerates its session identifier, stores minimum identity/role/session linkage and applies its role checklist plus eligible context-scoped overrides.
11. **Within the FRRS database**, consume the authorization code atomically with a conditional
    update. **Within the SyllabiHub database**, consume the transaction/`state`/`nonce_digest` and
    commit the authentication context atomically. These are two separate local transactions, not one
    cross-database transaction. Laravel session persistence is a **separate boundary** and is not
    claimed to be part of the controller transaction; see 5.10.1 of the contract and "Cross-database
    atomicity and recovery" below.

The authorization-code lifetime is **180 seconds** (`DEC-089`), replacing the earlier 60-second candidate. The transaction/`state` lifetime remains 10 minutes. Clock handling, atomic consumption and testability still require implementation validation.

## FoR static IDP entry and future Capstone flow

During FoR, the SyllabiHub `Login SyllabiHub via FRRS (IDP)` button is a visible static/inactive control. It must not navigate to FRRS IDP routes, invoke an authorization handler, or make a request to the institutional provider. The user deliberately removed IDP API/configuration values from the local FRRS `.env` to avoid interacting with the live institutional IDP during local testing. Do not restore these values during FoR.

The future Capstone IDP path may be activated only after institutional authorization and source/protocol inspection. If FRRS delegates to an institutional IDP, FRRS still owns the application-level institutional role selection/context and returns a verified SyllabiHub handoff. Do not redirect SyllabiHub independently to an unknown provider or invent a direct IDP client.

## Mandatory security controls

- Exact pre-registered callback allow-list; no open redirect or user-provided callback.
- Unpredictable OAuth-style `state` bound to initiating browser/session, exact callback and launch transaction; verify once and expire it.
- PKCE S256 challenge/verifier binding (or the strongest supported equivalent); keep the verifier server-side and redeem the authorization code only with the matching verifier.
- Independent single-use nonce **commitment** (`nonce_digest`) bound to the transaction and to the code, stored server-side, returned only over the server-to-server token exchange; the raw nonce is never stored or transmitted and never appears in a browser URL, referrer or log. Distinct in purpose from `state` and PKCE.
- Fresh FRRS context validation on every protected request with no positive cache and no grace window.
- Short-lived, single-use code; server-side redemption; replay protection.
- Issuer/client/audience/subject/context verification as defined by the approved contract.
- Credentials and long-lived tokens never in URL/query/referrer/log.
- TLS in any non-loopback environment; CSRF and session protections for app requests.
- Explicit account-linking policy; fail if identity cannot be mapped safely.
- Safe errors that do not reveal whether an account exists or expose protocol internals.
- Audit success/failure with correlation metadata only; never log code/token/claims wholesale.
- Separate FRRS/SyllabiHub keys, sessions, database and cookie names.

## Claims/context to agree (not names)

The handoff needs a stable subject, issuer/client context, completed role-selection indicator, the single selected active FRRS role key (not an unfiltered role list as a substitute for selection), any required academic assignments, issue/expiry, one-time identifier/correlation reference, PKCE binding and authorization status. Exact field names, signatures, endpoint paths and semantics remain to be approved after current FRRS source review.

## Verified current local FRRS behavior (snapshot 8fe46d7)

The supplied `FRRS(2).zip` has been inspected read-only. Relevant source paths include `routes/web.php`, `app/Http/Controllers/AuthController.php`, `app/Http/Controllers/IDPController.php`, `app/Http/Middleware/RoleMiddleware.php`, and `app/Models/User.php`.

- `GET /login` displays the FRRS local login page when local login is enabled; `POST /login` invokes `AuthController::frrsLogin`.
- Successful local login regenerates the FRRS session and reads role assignments.
- Multiple-role accounts are sent to `/access-control`; a role is selected through `POST /select-role`; `POST /switch-role` changes active institutional role.
- `active_role_id` is held in the FRRS session. The handoff issuer must verify that it is explicitly present and belongs to the authenticated user. Do not use `User::getActiveRoleAttribute()`'s first-assigned-role fallback to infer the intended selected role.
- No SyllabiHub-specific launcher or handoff issue/redemption route exists in the reviewed snapshot. This is new work for OpenCode.
- IDP route/controller code exists, but the user intentionally omitted `IDP_*` variables from the local `.env`; the SyllabiHub IDP button is static for FoR. Do not call it.

## Required same-tab local flow

SyllabiHub homepage (`http://localhost:8001`) → `Login Locally via FRRS` → local FRRS (`http://localhost:8000`) login → role selection in FRRS where required → FRRS securely issues a short-lived single-use code bound to SyllabiHub's OAuth-style state and PKCE challenge → same-tab return to the SyllabiHub callback → server-side code redemption → direct entry to the SyllabiHub workspace. The FRRS sidebar's `Enter to SyllabiHub` action uses the same verified handoff but skips the public homepage and lands directly in the workspace. A direct FRRS login that was not initiated by Entry A stays on the FRRS dashboard. No new tab or popup is allowed.

The homepage's `Login SyllabiHub via FRRS (IDP)` control is static/inactive during FoR and must cause no navigation or network request. `Public View Access` leads to the unauthenticated catalogue. The local homepage labels and behavior are user-confirmed; the handoff route names, payload fields and redemption protocol remain to be designed and approved.

## Reconciled constraints from the 2026-11-30 contract audit

The read-only audit of the proposed Stage 2 contract found nine documentation conflicts and five
open questions. The owner has ruled on them, and the constraints below now bind the proposed
design. A later owner review of contract revision 2 produced a further correction pass, recorded
as revision 3 of the contract: zero positive introspection cache, no plaintext FRRS session
identifier, an explicit nonce lifecycle, an event-id-covering revocation signature, session-scoped
role switching, fail-closed non-Faculty handoff, outbox dead-letter handling, and a single
integration-switch status policy. A final owner review produced revision 4 of that contract:
a three-option session-reference comparison with no option selected, mandatory binding
registration after session regeneration, a `nonce_digest` commitment in place of a raw nonce in
browser URLs, an explicit HTTP `204` acknowledgment for revocation delivery, and a reconciled
7-attempt retry schedule. A final owner review produced revision 5 of that contract: a corrected
session-reference threat model including full-database and backup disclosure, a proposed fail-closed
backup-restore procedure, the completed Option 2 fingerprint data flow, a conditional FRRS table
count, cross-database non-atomicity and lost-token-response recovery, digest-only nonce wording,
and the complete CSRF implementation inventory. A further owner review produced revision 6 of that
contract: Option 2's direct fingerprint-to-session crosswalk was made explicit, SyllabiHub database
transaction atomicity was separated from Laravel session persistence with two approaches left
unselected, and Option 3's raw-ID recovery was distinguished from browser-cookie forgery. Revision 7
follows the Phase 2.4a clarification: the verified `StartSession` save ordering is documented,
Approach A is demoted to a non-recommended alternative, Approach B with a pending-to-active context
lifecycle is recorded as the preferred engineering recommendation, and Option 3 with an
AES-256-GCM candidate is recorded as the preferred session-reference recommendation. Revision 8
records the owner's approval of the contract as the implementation baseline: Option 3 and
AES-256-GCM are selected, Approach B is selected with a mandatory authoritative read-after-write
persistence verification, and implementation proceeds one sub-step at a time. The exact
routes, payloads and storage are approved implementation targets in
[`../09_DEVELOPMENT_OPERATIONS/12_SEQUENCE_03_STAGE_2_HANDOFF_CONTRACT.md`](../09_DEVELOPMENT_OPERATIONS/12_SEQUENCE_03_STAGE_2_HANDOFF_CONTRACT.md),
which is `APPROVED`; the implementation validations listed there are still pending.

### Role-specific eligibility replaces the removed `users.status`

FRRS `users.status` was dropped by a later migration; status now lives in
`user_academic_terms.status` per (user, academic term). The handoff must not treat the removed
column as authoritative and must not invent a global account-status field.

- **Faculty:** eligibility requires an explicit `Active` value in the `user_academic_terms` row for the currently active academic term. Exactly one active term must resolve; zero terms or more than one is ambiguous and fails closed. A missing row, a missing term, an `Inactive` value or an unavailable status source fails closed.
- **Display fallback is not evidence:** the `HandleInertiaRequests` fallback of `'Active'` when no row exists is a presentation convenience and is never authorization evidence.
- **Admin, Director, Super Admin:** the Faculty academic-term rule is deliberately not imposed automatically. `D-25` is resolved (`DEC-072`): these roles are eligible when the FRRS user exists, is not soft-deleted, the explicitly selected role is currently assigned, and the FRRS session is valid. No global account-status field is invented. SyllabiHub still independently enforces effective `launch.access` and profile permissions.
- **Pre-existing stale reads:** `AuthController`, `IDPController` and `CheckUserStatus` still read the dropped `users.status` column. These are documented as pre-existing FRRS defects and are not repaired by this work.

### Unauthenticated Entry A must start before an FRRS session exists

A user arriving from the SyllabiHub homepage has no FRRS session, and the FRRS guest handler
aborts with 401 rather than redirecting to login. The authorize entry point therefore cannot be
behind the `auth` middleware. The approved direction is a public pending-authorization
initiation: SyllabiHub creates the transaction, FRRS stores a short-lived server-side pending
record bound to `state` and the PKCE challenge, the user is sent to FRRS login, and the handoff
resumes after authentication and role selection. The pending record stores only the validated
parameter set - never a caller-supplied return URL - so no open redirect is possible.

### The pending handoff must resume from every role-setting path

Four FRRS paths can set the active role: the single-role login shortcut, the access-control
one-role shortcut, `POST /select-role` and `POST /switch-role`. All four must resume a pending
SyllabiHub-initiated handoff, and both response mechanisms must be handled (`selectRole` returns
a plain redirect; `switchRole` returns an `Inertia::location`). Ordinary direct FRRS login remains
unaffected and continues to land on the FRRS dashboard.

### Launcher visibility follows the effective permission

The FRRS sidebar `Enter to SyllabiHub` item is not unconditionally visible to all four roles. It
is shown only when the effective `launch.access` permission of the mapped SyllabiHub profile
resolves to allowed, in line with `DEC-063` and `DEC-069`. Sidebar visibility is not a security
boundary: SyllabiHub independently enforces the same permission server-side.

### Every session-termination path participates in revocation

Revocation covers normal logout, the unauthorized-logout action, forced termination by the status
middleware and role switching. The durable revocation event is written before the session
terminates, and delivery failure must never prevent FRRS from completing its own logout. The
logout diagnostics must stop recording the raw session id, the request cookie map and the raw
email address; correlation identifiers replace them.

Delivery has **no response signature**. Success is HTTP `204` returned only after the receiver
verified the incoming HMAC and durably recorded the event; FRRS sets `delivered_at` only on that
`204`. A lost `204` causes a retry with the same event id and stored body bytes, which the receiver
answers idempotently with no second state change. Attempts are **7 in total** - the initial delivery
plus retries at +1 min, +5 min, +15 min, +1 h, +6 h and +24 h - after which the row is dead-lettered
and retained. The schedule is `PROPOSED` under `S03-OPEN-06`.

### Both sides need an explicit integration switch

Each application gains an integration-enabled configuration value that defaults to disabled. A
disabled integration prevents new handoffs and denies protected SyllabiHub access while leaving
the public catalogue available. These controls do not exist today and are proposed only. One
status policy governs every endpoint: the authorize entry returns 404, the machine-facing token and
introspection endpoints return 503, SyllabiHub's redirect and callback return a safe 404, while the
revocation receiver keeps recording valid late notices and the navigation-only back route keeps
working - neither of which can grant access.

### No positive introspection cache

The initial positive introspection cache lifetime is zero. Every protected SyllabiHub request
performs a fresh FRRS context validation, so a revocation takes effect on the next request and
FRRS unavailability fails closed with no grace window. A future cache requires a separate security
review and explicit owner approval; it must not be enabled by changing an environment value alone.

### The nonce commitment is a third, independent value

The transaction carries `state`, a PKCE verifier/challenge pair and a nonce commitment, each with a
different job and none derived from another. `state` correlates the browser redirect and defends the
callback against forged or mismatched responses; PKCE proves that the party redeeming the code is
the party that started the transaction; the commitment binds the issued context assertion to that
exact transaction and detects assertion substitution or replay.

SyllabiHub generates 32 random bytes, computes
`nonce_digest = base64url(SHA-256(raw nonce))`, stores only that digest and discards the raw value
from memory. The browser authorization request carries **`nonce_digest`**, never the raw nonce.
FRRS validates the digest format, stores it in the pending record and the authorization-code row,
and returns the same digest only over the server-to-server token exchange. SyllabiHub compares the
returned digest with its stored digest using `hash_equals`. The commitment is one-time, expires with
the 10-minute transaction and is replay-resistant. The raw nonce appears in no URL, redirect,
referrer, log, audit record or database value. The digest is a one-way commitment, not a bearer
credential.

### The FRRS session reference is not yet selected

The handoff must never store a raw FRRS session identifier. FRRS uses the `database` session driver
and its `sessions` table is keyed by the raw session id, so a plain one-way hash of that id cannot
be used to look the row up - it would be a write-only value. The owner has not accepted revision
3's residual limitation (recent activity, not exact row existence). Three options are compared
against the verified Laravel `v12.49.0` session implementation in contract section 6.4:

1. **Keyed fingerprint plus independent registry** - no plaintext and no proposed equality field
   on `sessions`, so the registry alone offers no direct crosswalk to a session row. It is still
   exposed to raw ids already in `sessions`, a stale-positive window bounded by the 480-minute
   `SESSION_LIFETIME`, and key-assisted guessed-id correlation.
2. **Indexed fingerprint on the existing `sessions` row** - non-reversible and gives exact
   current-row existence, but the **same fingerprint** in `sessions`, the code row and the FRRS
   integration context row lets a database reader join context to session row directly, without the
   HMAC key or raw-ID recovery. It also requires a custom session handler/provider and a migration
   on a table shared by all FRRS features, so it carries the highest regression risk.
3. **Authenticated encryption of the session id with a dedicated key** - exact row existence with
   no session-store change, but database plus dedicated key can recover a raw id and tie it to a
   context. This is a serious confidentiality/correlation risk, not browser-cookie forgery by
   itself.

**Owner decision (2026-11-30): Option 3 is selected**, with a dedicated FRRS-only key and
**AES-256-GCM** as the approved primitive (`D-47`, `D-48`; contract 6.4.5, 6.4.7). It gives exact
session-row validation without a custom session handler or any change to the live `sessions` table,
at the cost of dedicated-key management and the documented database-plus-key correlation exposure.
Option 2 is not authorized because it needs the session-handler change and carries the highest
regression risk to FRRS; Option 1 is not authorized because it does not prove the underlying row
still exists and keeps a stale-positive window. The primitive and key handling remain subject to
implementation validation, secure key handling and testing.

Whichever option is in force must satisfy the regeneration ordering below and the
migration/recovery gates in contract section 10.

### Binding must be registered after session regeneration

`AuthController::frrsLogin()` regenerates the FRRS session id, and the single-role shortcut may
resume a pending handoff in the **same request**. Laravel writes the new session row only at the
end of the request. Therefore:

- a pre-login binding is temporary and is never used for code issuance;
- the binding for the regenerated id is computed and registered **inside that request**, before a
  code is issued;
- an absent, stale or pre-regeneration binding refuses issuance;
- the old binding is terminated when the session is replaced;
- the multi-role selector path issues no code, and the later selection/one-role paths reuse only a
  current binding.

### Session-reference threat model and backup restoration

Revision 4 overstated the protection of Options 1 and 2 against "database-only" disclosure. The
existing FRRS `sessions` table is part of the FRRS database and its `id` column holds the **raw
session id**. The corrected scenario model is in contract section 6.4.10:

1. **Integration tables only:** under every option, no plaintext session id is added to the new
   `frrs_syllabihub_*` records. Option 1 exposes fingerprints/opaque handles, Option 2 fingerprints,
   Option 3 ciphertext.
2. **Read access to `sessions`:** raw session ids are exposed under **every** option. No option
   protects this pre-existing table.
3. **Full FRRS database read:** raw session ids from `sessions` are exposed regardless of the
   option. Do not claim that Options 1 or 2 make a full-database compromise safe.
4. **Database backup disclosure:** full backups contain `sessions` rows and are **sensitive
   authentication material** even though the new records use fingerprints or ciphertext.
5. **Database plus relevant key:** for Option 3 the dedicated key can decrypt a specific raw id and
   tie it to a context; this is a serious confidentiality/correlation risk. For Option 2 the direct
   fingerprint crosswalk was already available without the key; for Option 1 fingerprints permit
   only impractical guessed-id correlation. None of these facts alone forges a browser cookie.
6. **Database plus cookie-encryption/signing key, or application-server compromise:** this is a
   materially more severe threat level. An attacker can construct or alter valid encrypted/signed
   cookies, read keys and memory, and act as the application. No session-reference option protects
   against it; it is handled by host security, key management and incident response.

**Cookie-forgery boundary.** Under the reviewed FRRS Laravel web middleware configuration, browser
cookies are ordinarily encrypted and signed. A raw session id, keyed fingerprint or context-to-row
join is not automatically a valid browser session cookie. Actual impersonation additionally requires
a valid encrypted/signed cookie (or application-server control capable of producing one), an
unexpired session row, and successful middleware validation. This qualification limits Option 3's
hijacking language without minimizing its confidentiality/correlation exposure.

The invariant is unchanged and non-negotiable: **no plaintext FRRS session identifier may be added
to the new integration records, SyllabiHub records, logs, audit records or test evidence.** It
constrains what this work adds; it is not a claim about the existing `sessions` table.

An older full database restore may revive sessions and contexts that were later logged out,
replaced or revoked. Contract section 6.4.11 proposes a fail-closed procedure: keep both integration
switches disabled; invalidate all restored FRRS sessions (the safest common option, at the cost of
requiring all FRRS users to re-authenticate); invalidate or reconcile restored codes, bindings and
contexts; review pending, delivered and dead-lettered revocation obligations; require fresh
authentication and handoff; verify before re-enabling either switch. The wholesale session
invalidation and its operational impact need owner approval (`S03-OPEN-09`). No restore or
invalidation has been executed.

### Cross-database atomicity and session-persistence boundary

The two applications use separate databases. Code consumption is atomic **inside FRRS**;
SyllabiHub transaction/nonce consumption and authentication-context commit are atomic **inside
SyllabiHub**. The complete exchange is **not** one local database transaction, and no two-phase
commit or exactly-once delivery is claimed. Earlier wording that said "consume the authorization
code and state atomically" is withdrawn.

Laravel session persistence is **not part of the controller database transaction**. In the reviewed
Laravel `13.44.1` source, `StartSession::handleStatefulRequest()` starts the session, calls the
downstream handler, adds the session cookie to the response, calls `saveSession()` and only then
returns the response. The save therefore happens after the handler, and a manual save inside a
controller transaction does **not** remove that later middleware save. The contract separates the
operations accordingly (5.10.1):

- **Approach A - explicit in-transaction persistence (not selected):** would require verified
  driver/connection participation and an explicit answer to the subsequent `StartSession` save; two
  writes cannot be assumed to preserve rollback and cookie-delivery guarantees.
- **Approach B - pending-to-active context (approved, `D-49`):** commit the authentication transaction
  with the context in a non-authorizing `pending_session_persistence` state, let `StartSession`
  persist normally, then perform a **mandatory driver-aware authoritative read-after-write
  verification** of the persisted session (authoritative write connection; the actual `sessions` row
  and expiry for the `database` driver; never cookie presence or a read replica), and only then
  activate the context from a verified finalization mechanism that runs after that middleware while
  the response is still under application control. A pending, failed, missing or revoked context
  never authorizes access, and the authenticated response does not leave the stack before activation
  succeeds.

The finalization mechanism's position is unverified in the reviewed tree: `bootstrap/app.php`
registers no custom middleware, so it must be verified against the actual stack during
implementation rather than assumed from `web`-group registration.

- If FRRS rejects before consuming, no FRRS state changes and no SyllabiHub session is created.
- If FRRS consumes the code but the token response is lost, the code **stays consumed** and must
  never be made reusable. SyllabiHub creates no session and requires a fresh handoff.
- If SyllabiHub fails before committing its local context/session, no session exists and a fresh
  handoff is required.
- If the context is committed but session persistence fails or cannot be verified, the context must
  stay non-authorizing and must not leave an authenticated cookie that cannot be safely persisted;
  under the approved Approach B the context stays pending and is never activated (`TEST-130`).
- A replayed callback or token exchange is rejected by the consumed code and the consumed
  `state`/`nonce_digest`; it cannot create a second session.
- An uncertain local outcome is treated as denial, never as success.

See contract sections 5.8.1 and 5.10.1, `TEST-127` and `TEST-130`.

### CSRF implementation inventory

`OPEN-029` remains `CONFIRMED` and is **not** resolved by documentation. In the current SyllabiHub
tree (Laravel framework `13.44.1`) the CSRF cookie name is a literal in
`PreventRequestForgery::newCookie()`, the middleware must be replaced in the `web` group, the
app-owned cookie must be excluded from cookie encryption to stay frontend-readable, the bare
frontend has no XSRF reader today, FRRS logout must not clear the SyllabiHub cookie, cookie
attributes must be verified, and a form submission after FRRS logout must be tested. CSRF is never
disabled. The full responsibility table is in contract sections 5.15 and 7.2 (`D-42`, `TEST-129`).

### Role switching is a session-level event

A role switch invalidates the SyllabiHub contexts bound to the affected FRRS browser session only.
It must not invalidate contexts belonging to the same user in other, independent FRRS browser
sessions. Account-level changes - an assigned role removed, or authoritative deactivation - must
invalidate every affected context across sessions, and that is a separate policy that is still
unresolved. The two must not be conflated.

### Non-Faculty role eligibility (resolved 2026-11-30)

Faculty eligibility uses the current-active-term rule. For `admin`, `director` and `superadmin` the owner resolved `D-25` in `DEC-072`: handoff is eligible when the FRRS user exists, is not soft-deleted, the explicitly selected role is currently assigned, and the FRRS session is valid. No global account-status field is invented. SyllabiHub still independently enforces effective `launch.access` and profile permissions. This section previously recorded denial pending policy; that is superseded.

### Test identifiers

Revision-2 cases begin at `TEST-084`; revision-3 cases begin at `TEST-106`; revision-4 cases begin
at `TEST-122` (`TEST-122` regeneration binding, `TEST-123` nonce commitment, `TEST-124` delivery
acknowledgment, `TEST-125` multi-role paths, `TEST-126` stale binding refusal); revision-5 cases
begin at `TEST-127` (`TEST-127` cross-database recovery, `TEST-128` restored-backup containment,
`TEST-129` CSRF cookie inventory and token transport); revision-6 cases begin at `TEST-130`
(SyllabiHub session persistence and context activation boundary, refined in revision 7 without
renumbering). No existing identifier was changed or
renumbered. The existing `TEST-069` to `TEST-077` keep their canonical meanings and are not
redefined; the contract carries the full case list. Cases remain `NOT_EXECUTED` unless cited with
evidence in report 17 or the current contract status table: `TEST-120`, `TEST-128` and `TEST-130`
have local evidence. `TEST-130` passed for automated persistence/activation fault paths; browser
end-to-end persistence remains `NOT_EXECUTED`.

## Blockers / next work

`OPEN-004` exact local FRRS-to-SyllabiHub route, request/response schema and client-authentication
contract is answered by contract revision 7, which the owner approved as the implementation baseline
on 2026-11-30 (`D-01`). An implementation now exists (Sequence 03), and the owner has directed a
**redevelopment** of the handoff rather than a freeze (`DEC-093`), scheduled after the remaining
documentation folders are reviewed. Role-specific eligibility for `admin`, `director` and `superadmin`
is resolved (`DEC-072`) and implemented. `OPEN-026` explicit
local cookie names and app URLs still require browser verification. The **observed local** FRRS
session cookie is `frrs-session`, derived from `APP_NAME` while `SESSION_COOKIE` is unset, not a
hard-coded value; `FRRS_SESSION` is only a proposed future override and is neither approved nor
applied; SyllabiHub's explicit `SYLLABIHUB_SESSION` is the implementation target. Neither `.env` is
changed by this documentation work. The desired logout and role-switch behavior is approved; the
authenticated revocation/introspection endpoints, durable retry, dead-letter handling, delivery
acknowledgment and outage details are proposed under `OPEN-027` and `OPEN-032`. `OPEN-029` covers
CSRF/XSRF cookie isolation and is a confirmed collision, not a hypothesis. `OPEN-005` institutional
IDP remains Capstone-only. `OPEN-011` (exact SyllabiHub versions and compatibility) remains
`UNVERIFIED`. `OPEN-003` source availability is resolved for local discovery; recheck the user's
current working checkout against snapshot commit `8fe46d7` before implementation. `OPEN-029` stays
unresolved until browser verification of the full CSRF inventory. Decisions still open beyond the
contract itself: the non-Faculty eligibility policy (`D-25`), the account-level invalidation policy
(`S03-OPEN-05`) and the restored-session invalidation approval (`S03-OPEN-09`). `D-01` approval
resolves none of them. The direct Option 2 correlation and qualified Option 3 raw-ID risks remain
documented residual limits. The Option 3 / AES-256-GCM and Approach B selections are owner-approved
engineering decisions (`D-47`-`D-49`) whose implementation validation, finalization-middleware
position, correct PHP/OpenSSL usage and authoritative read-after-write verification remain to be
demonstrated. No FRRS integration tables, session-store changes, persistence implementation or
application code existed at the time of this documentation update.
