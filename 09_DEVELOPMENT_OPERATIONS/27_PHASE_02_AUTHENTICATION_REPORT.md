---
title: "Phase 02 Authentication Report"
status: "TESTED_PASS"
phase: "FoR M1"
date: "2026-12-01"
related:
  - "REBUILD_PLAN.md"
  - "04_SYSTEM_ARCHITECTURE/05_AUTHENTICATION_HANDOFF_DESIGN.md"
  - "09_DEVELOPMENT_OPERATIONS/12_SEQUENCE_03_STAGE_2_HANDOFF_CONTRACT.md"
---

# Phase 02 — Authentication Handoff Report

## Goal

Rebuild the SyllabiHub receiver for the approved FRRS authentication handoff,
session activation, revocation and CSRF isolation.

## FRRS audit

The existing FRRS implementation already provides the issuer, token and
introspection endpoints, the three integration tables, AES-256-GCM session
references, the revocation outbox, logout revocation and the four sidebar
launchers.

Fixes applied:

| Item | Before | After |
|---|---|---|
| FRRS `APP_URL` | `http://localhost` | `http://localhost:8000` |
| FRRS code TTL (env) | `60` | `180` |
| FRRS code TTL (config default) | `60` | `180` |

The logout diagnostics were already redacted (no cookies, session id or raw
email), satisfying `DEC-128`.

## SyllabiHub receiver

Created:

- Migration `2026_12_01_000100_create_frrs_auth_tables.php`
  (`external_identities`, `auth_transactions`, `auth_contexts`,
  `frrs_revocations`).
- Models `ExternalIdentity`, `AuthTransaction`, `AuthContext`,
  `FrrsRevocation`.
- `FrrsClient`, `SessionPersistenceVerifier`.
- `FrrsHandoffController` (redirect, callback, complete, back).
- `FrrsRevocationController`.
- `LaunchAccessController` (Phase 2 bootstrap: the four mapped roles).
- `EnsureFrrsContextIsValid`, `FinalizeFrrsHandoff`.
- `SyllabiHubRequestForgery` with `SYLLABIHUB_XSRF`.
- Routes and API routing registration.

### Security behaviour

- `state` is stored hashed; the raw value stays in the browser session.
- PKCE S256 verifier is encrypted at rest.
- `nonce_digest` is compared with `hash_equals`.
- The token exchange is server-to-server with HTTP Basic client auth.
- A transaction is consumed with a conditional update; replay is rejected.
- The context is created `pending_session_persistence` and activated only
  after an authoritative read-after-write session check.
- Introspection runs on every protected request with no positive cache.
- Revocation verifies the raw body, timestamp and event id with HMAC-SHA256
  and is idempotent.
- The CSRF cookie is app-owned (`SYLLABIHUB_XSRF`); CSRF is never disabled.

## Commands and results

| Check | Command | Result |
|---|---|---|
| Migrations | `php artisan migrate --force` | 4 tables created |
| Test suite | `php artisan test` | **25 passed, 73 assertions** |
| Code style | `vendor\bin\pint --test` | passed |
| Homepage | `GET /` | 200 |
| Health | `GET /up` | 200 |
| Session cookie | response header | `SYLLABIHUB_SESSION` |
| CSRF cookie | response header | `SYLLABIHUB_XSRF` |
| FRRS redirect | `GET /auth/frrs/redirect` | 302 to `http://localhost:8000/syllabihub/authorize` with state, nonce and PKCE S256 |

## Tests added

- `FrrsHandoffFlowTest` (5 tests): redirect, invalid state, nonce mismatch,
  valid activation, replay.
- `FrrsRevocationTest` (3 tests): valid revocation, invalid signature,
  idempotent replay.
- `LaunchAccessTest` (3 tests): four roles, invalid signature, unknown role.
- `CsrfCookieTest` (1 test): app-owned CSRF cookie, legacy cookie absent.

## Known limitations

- `LaunchAccessController` allows the four mapped roles in Phase 2; Phase 3
  replaces it with the RBAC evaluator.
- A full browser login against the live local FRRS has not been executed yet;
  the user must run it with the existing test accounts.
- The FRRS test suite was not run because FRRS has no disposable `.env.testing`;
  it will run against an isolated test database during Phase 2 verification.
- Expired `auth_transactions` are not pruned yet; a scheduled cleanup belongs
  to a later maintenance phase.

## Next gate

Phase 3 — RBAC. Requires the owner to confirm the Phase 2 demo (redirect to
FRRS and return) before implementation continues.
