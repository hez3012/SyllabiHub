---
title: "SyllabiHub Sequence 03 - Implementation Step 01 Report (Approval Record, SyllabiHub Storage and Persistence Verification)"
date: "2026-11-30"
phase: "FoR M1 - Roadmap Stage 2"
status: "COMPLETE - step 03.1/03.3 recorded and SyllabiHub storage + read-after-write verification implemented and tested"
scope: "Documentation of owner approval plus new SyllabiHub migration, models, config and focused tests. No FRRS file, FRRS database or development database touched."
---

# Sequence 03 Implementation Step 01 Report

## 1. Owner approval recorded

The owner approved Sequence 03 Handoff Contract revision 7 as the implementation baseline
(`D-01`) on 2026-11-30 and authorized:

- `S03-OPEN-03` - **Option 3**, authenticated encryption of the raw FRRS session id at rest.
- `S03-OPEN-08` - **AES-256-GCM** with a dedicated FRRS-only key, subject to implementation
  validation, secure key handling and testing.
- `S03-OPEN-10` - **Approach B**, the pending-to-active SyllabiHub authentication-context lifecycle.

A mandatory safeguard was added to the approved design: before activation, a driver-aware
authoritative read-after-write verification must confirm the newly generated SyllabiHub session.
The contract was advanced to **revision 8** and marked `APPROVED`; decisions `D-47`-`D-49` and open
question `S03-OPEN-11` record the selections and the remaining implementation detail.

## 2. Documentation updated

| File | Change |
|---|---|
| `09_DEVELOPMENT_OPERATIONS/12_SEQUENCE_03_STAGE_2_HANDOFF_CONTRACT.md` | Revision 8; status `PROPOSED` → `APPROVED`; `D-01` approved; `S03-OPEN-03/08/10` resolved; `D-47`-`D-49` added; 5.10.1 Approach B selected with read-after-write verification; 6.4.5/6.4.7 Option 3 + AES-256-GCM selected; 6.3 `auth_contexts.status`; `TEST-130` extended; exit gate updated |
| `04_SYSTEM_ARCHITECTURE/05_AUTHENTICATION_HANDOFF_DESIGN.md` | Option 3/AES-256-GCM and Approach B recorded as approved with the read-after-write requirement |
| `04_SYSTEM_ARCHITECTURE/06_SESSION_LOGOUT_AND_REVOCATION.md` | Selected mechanism and persistence boundary updated; `TEST-120`/`TEST-130` status wording corrected |
| `10_ROADMAP_AND_HANDOVER/05_RELEASE_AND_MILESTONE_LOG.md` | `MILESTONE-003` moved from `BLOCKED_ON_CONTRACT_APPROVAL` to `IN_PROGRESS` with the approval evidence |

Unresolved items were explicitly preserved: `D-25`/`S03-OPEN-01` (non-Faculty handoff still denied),
`S03-OPEN-05`, `S03-OPEN-09`, `S03-OPEN-02`, `S03-OPEN-06`, `S03-OPEN-07`, `OPEN-013`, `OPEN-029`.

## 3. Implementation delivered (SyllabiHub only)

New storage layer for the approved contract section 6.3:

- `database/migrations/2026_11_30_000000_create_frrs_auth_tables.php` - creates
  `external_identities`, `auth_transactions`, `auth_contexts` and `frrs_revocations`.
  `auth_contexts.status` implements the pending/active/revoked lifecycle with a
  `pending_session_persistence` default.
- `app/Models/ExternalIdentity.php` - `(issuer, subject)` identity, never email.
- `app/Models/AuthTransaction.php` - `code_verifier` uses the `encrypted` cast and is hidden from
  serialization; `state_hash`/`nonce_digest` are commitments, never raw values.
- `app/Models/AuthContext.php` - `STATUS_PENDING`/`STATUS_ACTIVE`/`STATUS_REVOKED`, `active()` scope,
  `isActive()`/`isPending()`, pending-by-default attribute.
- `app/Models/FrrsRevocation.php` - unique `event_id` for idempotent revocation delivery.
- `app/Support/Frrs/SessionPersistenceVerifier.php` - driver-aware authoritative read-after-write
  check. For the `database` driver it reads the actual `sessions` row through
  `useWritePdo()` (primary, not a replica) and rejects missing or expired rows. Any other driver
  throws and therefore fails closed.
- `app/Support/Frrs/AuthContextActivator.php` - verifies persistence, then transitions
  `pending_session_persistence` → `active` with a conditional update that cannot overwrite a
  revoked or already-activated context.
- `config/services.php` - `frrs` block (`issuer`, `base_url`, client credentials, redirect URI,
  integration-disabled default, timeout).
- `config/syllabihub.php` - handoff lifetime and the session-verification switches.
- `.env.example` - placeholder FRRS values only; no secret was written to `.env`.

No route, controller, middleware or FRRS file was added in this step.

## 4. Tests executed

Command: `php artisan test --filter=FrrsAuthTablesTest`

Result: **7 passed, 23 assertions**.

Covers: all four tables exist; external identity uniqueness; `code_verifier` encryption at rest and
round-trip; unique `state_hash`/`nonce_digest`; pending-by-default context and active-only
authorization; revocation event-id uniqueness; FRRS config present and disabled by default.

Command: `php artisan test --filter=SessionPersistenceVerificationTest`

Result: **8 passed, 16 assertions**.

Covers: persisted unexpired session accepted; missing row rejected; expired row rejected;
verification-disabled rejected; unsupported driver throws (fail closed); activation only after
confirmation; context stays pending without a row; revoked context cannot be activated.

Command: `php artisan test`

Result: **24 passed, 62 assertions, 0 failed**.

The suite ran against the dedicated `syllabihub_test` MySQL database through the existing
`TestCase` safety guard. No development database and no FRRS database was read, migrated or
modified.

## 5. Security and scope notes

- No raw FRRS session id, authorization code, PKCE verifier, nonce or client secret was logged,
  stored in plaintext or written to an environment file.
- The `code_verifier` encryption uses the application's `APP_KEY`; the FRRS-only AES-256-GCM key
  belongs to the FRRS side and is not part of this step.
- The verifier never trusts cookie presence or a middleware return value; it reads the session
  store directly.
- `TEST-130` remains `NOT_EXECUTED` end-to-end because the full callback flow and the
  post-middleware finalization point do not exist yet. The two focused suites above are unit-level
  evidence only and are not claimed as `TEST-130` passing.
- `D-25`, `S03-OPEN-05`, `S03-OPEN-09` and the other open items remain in force.

## 6. Environment and repository state

- SyllabiHub `main` @ `ce0c5f4090e2389f218f6dd85fb3b6eab134644b`; 0 staged, no commit, no branch
  change.
- FRRS `syllabihub-integration` @ `8fe46d7675d6e81354949f40a4593dc772a6f9fa`; 0 modified,
  0 untracked, 0 staged - untouched.
- Contract after revision 8: 197,363 bytes, 2,150 lines.
- No server was started, no login/logout occurred, no FRRS migration was written or run.

## 7. Next step (requires explicit database confirmation)

Step 03.4 is the FRRS storage layer: the integration migration, models, the AES-256-GCM session
reference column, and the revocation outbox, with no behaviour change. Per the operating rules,
authoring and especially running an FRRS migration requires an explicit confirmation of the target
database and a protected backup first. Recommended next action: confirm the FRRS working database
(`frrs_staging_copy` is the known working copy) and approve the migration rehearsal on an isolated
copy.

Step 03.8 is the SyllabiHub receiver (start/callback/back routes, session creation of the
`pending_session_persistence` context, mandatory read-after-write verification, activation from a
verified post-middleware finalization point). Its middleware-ordering verification is still
outstanding and is tracked in 5.10.1 and `S03-OPEN-11`.
