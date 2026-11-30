---
title: "Sequence 03 — Durable FRRS-to-SyllabiHub Revocation Delivery Report"
status: "TESTED_PASS"
phase: "FoR / Sequence 03 Stage 2"
reviewed: "2026-11-30"
---

# Durable revocation delivery verification

## 1. Root cause of the HTTP 404

The configured sender URL and HTTP method were correct:

- FRRS `services.syllabihub.base_url` + `/api/frrs/revocations`
- `POST`
- headers `X-FRRS-Event-Id`, `X-FRRS-Timestamp`, `X-FRRS-Signature`

The 404 was a genuine receiver registration omission, not a prefix mismatch, middleware rejection,
integration switch or signature failure. Before the correction:

- `routes/api.php` did not exist.
- `bootstrap/app.php` called `withRouting()` without an `api` route file.
- `php artisan route:list --path=api --except-vendor` reported no matching routes.
- No revocation controller or receiver route existed; only the four web routes were registered.

The FRRS outbox therefore received `404`, classified it as a permanent 4xx and dead-lettered the
event. The approved contract already specifies `POST /api/frrs/revocations`, an `api` middleware
route, a new `FrrsRevocationController`, raw-byte HMAC verification and a `204` acknowledgment
(contract sections 5.12.1, 5.12.5, 5.12.6 and 7.2).

## 2. Minimum correction made

No FRRS production code was changed. SyllabiHub changes:

| File | Change |
|---|---|
| `bootstrap/app.php` | Register `routes/api.php` through `withRouting(api: ...)`. |
| `routes/api.php` | New `POST /frrs/revocations` route (served as `/api/frrs/revocations`). |
| `app/Http/Controllers/Api/FrrsRevocationController.php` | New signed receiver with raw-body verification, ±300 s timestamp window, constant-time `hash_equals`, body validation, unique-event idempotency, local context revocation and `204` only after transaction commit. |
| `tests/Feature/Auth/FrrsRevocationReceiverTest.php` | New focused receiver acceptance tests. |

The receiver still accepts valid notices when `FRRS_INTEGRATION_ENABLED=false`, as required by
contract section 5.16. It rejects missing headers, malformed signatures, modified event ids,
modified bodies, non-numeric or stale timestamps and malformed/incomplete events without state
change. Duplicate event ids return `204` without a second record or second state change.

## 3. Isolated test environment

Both applications ran simultaneously with process-scoped environment overrides. Repository `.env`
files were not changed.

| Role | URL | Database | Identity |
|---|---|---|---|
| Sender (FRRS) | `http://localhost:8000` CLI HTTP client | `frrs_revtest` | `root@localhost`, `127.0.0.1:3307` |
| Receiver (SyllabiHub) | `http://localhost:8001` | `syllabihub_revtest` | `root@localhost`, `127.0.0.1:3307` |

The disposable schemas were created from schema-only copies of the protected databases; no personal
rows were copied. A synthetic `revtest-context-valid` SyllabiHub auth context was seeded as `active`.
A fresh test-only revocation secret was generated outside the repositories and supplied only through
process environment variables. No secret, token, cookie or session identifier is recorded here.

## 4. Execution results

| # | Scenario | Actual result |
|---|---|---|
| 1 | Valid revocation reaches the correct route and is persisted | `valid_deliver=true`; receiver returned `204`; `revocation_valid=1`; `valid_context_status=revoked`; `valid_context_revoked=true` |
| 2 | Expected signature is validated | Invalid signature `401`; missing signature `401`; modified event id `401`; modified body `401`; all corresponding receiver counts `0` |
| 3 | Durable `frrs_revocations` record and `204` after persistence | `frrs_revocations_total=1`; `outbox_valid_delivered=true`; `outbox_valid_attempts=1` |
| 4 | FRRS acknowledges only after `204` | Wrong shared secret through the real FRRS service: `wrong_secret_deliver=false`; receiver count `0`; `outbox_wrong_secret_delivered=false`; `outbox_wrong_secret_dead_lettered=true`; `outbox_wrong_secret_error=http_401` |
| 5 | Duplicate delivery is idempotent | Duplicate signed replay returned `204`; `revocation_valid` remained `1`; total receiver rows remained `1` |
| 6 | Malformed/incomplete events are rejected | `400`; `revocation_malformed=0`; no state change |
| 7 | Temporary receiver failure follows retry rules | Receiver unavailable at port 8999: `retry_initial_deliver=false`; `outbox_retry_attempts=1`; `outbox_retry_delivered=false`; `outbox_retry_dead_lettered=false`; `outbox_retry_error=transport_error`; receiver count `0` |
| 8 | Dead-letter rules remain intact | Seven failed attempts: `dead_attempts=7`; `dead_lettered=true`; `dead_delivered=false`; receiver count `0` |
| 9 | Successful delivery after retry | URL restored to port 8001 and retry made due: `retry_deliver=true`; `outbox_retry_attempts=2`; `outbox_retry_delivered=true`; `revocation_retry=1`; `frrs_revocations_total=2` |
| 10 | Integration disabled on receiver | Receiver was run with `FRRS_INTEGRATION_ENABLED=false`; valid notices were still accepted and recorded |

The outbox identities at final verification were `sender_database=frrs_revtest`, `sender_port=3307`,
and the receiver identities were `receiver_database=syllabihub_revtest`, `receiver_port=3307`.

## 5. Automated tests

Focused receiver suite:

```text
php artisan test --filter=FrrsRevocationReceiverTest
3 passed, 13 assertions
```

Full SyllabiHub suite after the correction:

```text
php artisan test
48 passed, 187 assertions
```

The earlier browser checkpoint remains separate evidence; no browser matrix was rerun in this task.

## 6. Safety and cleanup

Protected database baselines were read before and after testing and remained unchanged:

- `frrs_staging_copy`: 16 sessions, 85 users, 0 authorization codes, 0 contexts, 0 outbox rows.
- `frrs_local`: 7 sessions.
- `syllabihub_local`: 4 sessions.

Cleanup completed:

- The SyllabiHub test server was stopped.
- `frrs_revtest` and `syllabihub_revtest` were dropped.
- Isolated MySQL on port 3307 was shut down.
- Temporary scripts and the test-only secret file were removed.
- `.env` switches remain `SYLLABIHUB_ENABLED=false` and `FRRS_INTEGRATION_ENABLED=false`.
- No staging, commit, push, reset, stash or clean was performed.

## 7. Remaining scope

No durable revocation delivery blocker remains. `S03-OPEN-06` retry timing and maximum-attempt policy
were not changed. The separate CSRF/XSRF isolation issue (`OPEN-029`, `TEST-129`) remains unresolved
and outside this task.
