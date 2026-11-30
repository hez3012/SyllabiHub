---
title: "SyllabiHub Sequence 03 - Implementation Step 02 Report (SyllabiHub Receiver and Pending-to-Active Finalization)"
date: "2026-11-30"
phase: "FoR M1 - Roadmap Stage 2"
status: "COMPLETE - receiver implemented and focused tests pass; end-to-end TEST-130 NOT_EXECUTED until the FRRS issuer exists"
scope: "SyllabiHub-only routes, controller, finalization middleware and status view. No FRRS file, FRRS database or development database touched."
---

# Sequence 03 Implementation Step 02 Report

## 1. Scope and decision

Per the owner's direction, the SyllabiHub receiver was implemented before the FRRS side. This step
covers contract section 03.8 without changing FRRS: start/callback/back routes, the pending
authentication-context lifecycle and the mandatory driver-aware read-after-write verification
before activation.

No FRRS file was read for modification, no FRRS migration was authored or run, and no FRRS database
connection was opened.

## 2. Files added or changed

| File | Change |
|---|---|
| `routes/web.php` | Added `GET /auth/frrs/redirect`, `GET /auth/frrs/callback`, `GET /auth/frrs/back` |
| `app/Http/Controllers/Auth/FrrsHandoffController.php` | **New**: transaction creation, authorize redirect, code redemption, claim validation, pending context creation, session regeneration |
| `app/Http/Middleware/FinalizeFrrsHandoff.php` | **New**: response-path activation point after `StartSession`; fail-closed on verification error |
| `resources/views/auth/frrs-status.blade.php` | **New**: minimal safe status/error page |
| `bootstrap/app.php` | Prepends `FinalizeFrrsHandoff` to the `web` middleware group so it wraps `StartSession` |
| `config/services.php` | `frrs` block aligned to contract 5.1/5.16 (`FRRS_INTEGRATION_ENABLED`, `FRRS_CLIENT_ID`, `FRRS_CLIENT_SECRET`, `FRRS_REVOCATION_SECRET`, `FRRS_ISSUER`, `FRRS_REDIRECT`, `FRRS_INTROSPECTION_TTL`) |
| `config/syllabihub.php` | Handoff lifetime, state bytes, session verification switches |
| `.env.example` | Placeholder FRRS values only; integration disabled by default |
| `tests/Feature/Auth/FrrsHandoffFlowTest.php` | **New**: receiver acceptance tests |
| `tests/Feature/Auth/SessionPersistenceVerificationTest.php` | **New** (step 01): verifier/activator unit evidence |
| `09_DEVELOPMENT_OPERATIONS/12_SEQUENCE_03_STAGE_2_HANDOFF_CONTRACT.md` | Step 03.8 marked partly implemented; `S03-OPEN-11` resolved |

## 3. Middleware lifecycle handling

`bootstrap/app.php` prepends `FinalizeFrrsHandoff` to the `web` group. In Laravel `13.44.1` this
places it **outside** `StartSession`, so its post-handler code runs after `StartSession::saveSession()`
has written the regenerated session and attached the cookie. Activation therefore never relies on
cookie presence or on a controller-level manual save.

Verified by a runtime test that reads the registered `web` group after an HTTP request and asserts
the finalization middleware precedes `StartSession` in the stack. This is the implementation
verification required by contract 5.10.1 rather than an assumption from group membership.

## 4. Handoff behaviour implemented

### Start (`GET /auth/frrs/redirect`)

- Disabled integration returns a safe 404 and creates no transaction.
- Generates 32-byte base64url `state`, 32-byte nonce and 32-byte PKCE verifier.
- Stores `state_hash`, `nonce_digest`, encrypted verifier, callback URI, entry value and a hash of
  SyllabiHub's own session id; the raw state/nonce are never stored.
- Redirects to FRRS `/syllabihub/authorize` with `response_type=code`, `client_id`, exact
  `redirect_uri`, `state`, `nonce_digest`, `code_challenge`, `S256` and `entry`.

### Callback (`GET /auth/frrs/callback`)

- Disabled integration returns 404; an FRRS error returns 403; incomplete parameters return 400.
- Validates `state` by hash, expiry, single use and browser-session binding.
- Guards the server-to-server step with one-time `nonce_consumed_at`.
- Redeems the code at FRRS `/api/syllabihub/token` with HTTP Basic client authentication.
- Validates `iss`, `aud`, numeric `sub`, role, `exp`, `context_id` format and `hash_equals` on the
  returned `nonce_digest`; all mismatches fail closed.
- Non-Faculty roles are denied (`D-25` remains unresolved).
- In one local database transaction, upserts the external identity by `(issuer, subject)`, creates
  a `pending_session_persistence` context and clears the SyllabiHub transaction.
- Regenerates the session id, stores only the approved context values and marks the request for
  finalization.

### Finalization

After `StartSession` saves, `FinalizeFrrsHandoff` verifies the actual `sessions` row through the
write connection and only then conditionally updates the pending context to `active`. Any exception
or missing row produces a safe 403 and leaves the context non-authorizing.

### Back (`GET /auth/frrs/back`)

302 navigation to the FRRS base URL only: no revocation, no session change, no access change.

## 5. Tests executed

Command: `php artisan test --filter=FrrsHandoffFlowTest`

Result: **8 passed, 45 assertions**.

Cases: middleware ordering; disabled-integration statuses; transaction creation and authorize URL;
unknown state rejected; nonce mismatch rejected; non-Faculty denied; successful database-driver
callback activates only after the session row exists; unsupported session driver fails closed and
leaves the context pending.

Command: `php artisan test`

Result: **32 passed, 108 assertions, 0 failed**.

The suite ran against the dedicated `syllabihub_test` MySQL database under the existing safety
guard. No production, development or FRRS database was touched.

## 6. Status distinctions

- The receiver is **`IMPLEMENTED_UNVERIFIED`** end-to-end: FRRS has no authorize/token endpoint yet,
  so no real cross-application handoff has been exercised.
- Focused tests are `TESTED_PASS` for the local pieces only; `TEST-130` remains **`NOT_EXECUTED`**
  as the approved end-to-end case.
- `TEST-120` (FRRS Option 3 mechanism), `TEST-096`, `TEST-097`, `TEST-099`, `TEST-128` and the
  revocation cases remain unexecuted.
- No secret was printed, logged or committed; the HTTP fake in tests uses a dummy client secret.
- `D-25`, `S03-OPEN-05`, `S03-OPEN-09` and the remaining open items are still enforced.

## 7. Next step

FRRS storage and issuer work (steps 03.4-03.7) requires explicit confirmation of the FRRS working
database and a protected backup/rehearsal plan before any FRRS migration is written or run. After
that, steps 03.9 (introspection, revocation receiver and CSRF cookie isolation) and 03.10-03.12
complete the end-to-end verification.
