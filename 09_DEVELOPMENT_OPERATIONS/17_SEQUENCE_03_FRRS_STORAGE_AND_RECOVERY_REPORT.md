---
title: "SyllabiHub Sequence 03 - FRRS Storage, Issuer and Recovery Rehearsal Report"
date: "2026-11-30"
phase: "FoR M1 - Roadmap Stage 2"
status: "IMPLEMENTED_UNVERIFIED for cross-application flow; TESTED_PASS for local storage, issuer and isolated recovery evidence"
scope: "FRRS integration storage, Option 3 encryption, issuer/token/introspection, role-path resume, revocation outbox and an isolated backup-recovery rehearsal. Both integration switches remained disabled."
---

# Sequence 03 FRRS Storage and Recovery Report

## 1. Scope and approvals

This report records contract steps 03.2 and 03.4-03.7 from
`09_DEVELOPMENT_OPERATIONS/12_SEQUENCE_03_STAGE_2_HANDOFF_CONTRACT.md` revision 8, plus the separate
owner approval of `S03-OPEN-09` and execution of `TEST-128`.

Approved baseline:

- `D-01`: contract approved as the implementation baseline.
- `S03-OPEN-03` / `D-47`: Option 3, authenticated encryption of the raw FRRS session id at rest.
- `S03-OPEN-08` / `D-48`: AES-256-GCM with a dedicated FRRS-only key.
- `S03-OPEN-10` / `D-49`: Approach B with authoritative read-after-write verification on the
  SyllabiHub side.
- `S03-OPEN-09` / `D-40`: wholesale invalidation of restored FRRS sessions after recovery, including
  the operational consequence that users must authenticate again.

Not resolved by these approvals: `D-25` non-Faculty eligibility, `S03-OPEN-05` account-level
invalidation, `S03-OPEN-06` retry-schedule policy, `OPEN-013` retention, `OPEN-029` browser CSRF
verification and end-to-end Stage 2 acceptance.

## 2. Guardrails verified before every database operation

| Check | Result |
|---|---|
| FRRS branch / baseline | `syllabihub-integration` at `8fe46d7` before edits |
| Active FRRS database from `.env` | `frrs_staging_copy` on `127.0.0.1:3306`, `SESSION_DRIVER=database`, `MAIL_MAILER=log` |
| Baseline database | `frrs_local` unchanged; no migration, seed or destructive command run against it |
| FRRS switch | `SYLLABIHUB_ENABLED=false` throughout |
| SyllabiHub switch | `FRRS_INTEGRATION_ENABLED=false` throughout |
| Backup | `C:\Users\Administrator\Documents\SyllabiHub_Backups\2026-11-30_pre_frrs_s03_storage\frrs_staging_copy_2026-11-30_1530.sql` |
| Backup size / SHA-256 | 4,412,799 bytes; `81312C3A04E78673D934E24C91142CCF7A6BF8B3B6FDA2CB8E791D8377944D9D` |
| Backup ACL | Current user and SYSTEM only; outside both repositories; never committed; earlier backups not overwritten |
| Backup validation | 46 `CREATE TABLE` statements; completion trailer present; hash re-verified before the live migration |
| Source aggregates before backup | 46 tables, 16 sessions, 85 users, 4 roles, 91 role assignments, 14,432 audit rows, 72 migrations; no personal rows reported in this document |

## 3. Isolated rehearsal environment

Because both configured application MySQL accounts are database-scoped and cannot create a schema,
the rehearsal used a separate temporary MySQL 8.0.46 instance on `127.0.0.1:3307` with its own data
directory under the approved temporary folder. This is stronger isolation than a second database on
the working server: it cannot touch `frrs_staging_copy` or `frrs_local`.

- Restored database: `frrs_staging_copy_s03_rehearsal_20261130_1700`.
- Restore verification: 46 tables, 16 sessions, 85 users, 91 role assignments, 14,432 audit rows and
  72 migrations, matching the source aggregates exactly.
- Temporary credentials were confined to a restrictive option file outside both repositories; no
  credential value is reproduced here.
- A separate disposable database `frrs_s03_tests` on the same isolated instance was used for tests.
- The isolated instance was shut down after all evidence was captured; its data directory was retained
  for inspection and port 3307 is no longer listening. The working MySQL instance on port 3306 was
  not stopped.

## 4. Files added or changed in FRRS

| File | Change |
|---|---|
| `database/migrations/2026_11_30_000100_create_frrs_syllabihub_integration_tables.php` | **New**: three additive integration tables; no change to `sessions` |
| `app/Models/FrrsSyllabihubAuthorizationCode.php` | **New**: hashed code, digest, ciphertext and expiry model |
| `app/Models/FrrsSyllabihubAuthContext.php` | **New**: revocable context model |
| `app/Models/FrrsSyllabihubRevocationOutbox.php` | **New**: durable signed-outbox model |
| `app/Services/SyllabiHub/SessionReferenceCipher.php` | **New**: versioned AES-256-GCM with fresh nonce, tag, AAD and key-id rotation |
| `app/Services/SyllabiHub/SyllabiHubHandoffService.php` | **New**: authorize/token/introspect/revocation service |
| `app/Services/SyllabiHub/SyllabiHubRevocationService.php` | **New**: `X-FRRS-*` signing, 204 acknowledgment, back-off, dead-letter and replay |
| `app/Http/Controllers/SyllabiHub/SyllabiHubAuthorizeController.php` | **New**: public authorize route controller |
| `app/Http/Controllers/Api/SyllabiHubTokenController.php` | **New**: token endpoint |
| `app/Http/Controllers/Api/SyllabiHubIntrospectionController.php` | **New**: introspection endpoint |
| `routes/web.php` | Added `GET /syllabihub/authorize` |
| `routes/api.php` | **New**: `POST /api/syllabihub/token`, `POST /api/syllabihub/introspect` |
| `bootstrap/app.php` | Registered the API route file |
| `app/Providers/AppServiceProvider.php` | Registered the lazy `SessionReferenceCipher` singleton |
| `config/services.php` | Added the `syllabihub` configuration block |
| `app/Http/Controllers/AuthController.php` | Login/role-path resume, role-switch revocation, logout revocation, diagnostics redaction |
| `app/Http/Middleware/CheckUserStatus.php` | Forced-termination revocation hook and email redaction |
| `app/Console/Commands/DeliverSyllabiHubRevocations.php` | **New**: retry due outbox rows |
| `app/Console/Commands/ListSyllabiHubDeadLetters.php` | **New**: read-only dead-letter listing |
| `app/Console/Commands/ReplaySyllabiHubRevocation.php` | **New**: explicit operator replay |
| `app/Console/Commands/GenerateSyllabiHubSessionKey.php` | **New**: local-only key generation helper |
| `routes/console.php` | Scheduled retry while the FRRS integration is enabled |
| `.env.example` | Placeholder local configuration only; no secret values |
| `tests/Unit/SessionReferenceCipherTest.php` | **New**: 10 crypto unit tests |
| `tests/Feature/SyllabiHubHandoffTest.php` | **New**: 10 storage/issuer/revocation feature tests |

The three integration tables are:

- `frrs_syllabihub_authorization_codes`
- `frrs_syllabihub_auth_contexts`
- `frrs_syllabihub_revocation_outbox`

No `sessions` column, session handler, role table or institutional account field was changed.
No table stores a raw session id; the only reference column is authenticated ciphertext
(`session_id_enc`).

## 5. Storage and encryption evidence

Envelope format: `senc:v1:<key-id>:<b64url nonce>:<b64url tag>:<b64url ciphertext>`.

Associated data binds each ciphertext to `v1|<purpose>|<context_id>|<client_id>`. Decryption fails
closed on malformed envelopes, unknown or retired key ids, tampered tags, moved contexts, changed
purpose or unavailable keys. The primary key id is `v1`; rotation retains previous keys only when
explicitly configured.

Focused command:

```powershell
cd C:\Laravel-Projects\FRRS
php artisan test --filter='SessionReferenceCipherTest|SyllabiHubHandoffTest'
```

Result: **20 passed, 83 assertions**. The full FRRS suite on the disposable database was
**33 passed, 173 assertions** with 14 pre-existing deprecation notices.

## 6. Issuer, token and introspection behaviour implemented

- `GET /syllabihub/authorize`: exact client and redirect allow-list, `response_type=code`, PKCE
  `S256`, 43-character base64url `nonce_digest`, explicit selected role, no first-role fallback,
  Faculty active-term eligibility and fail-closed non-Faculty denial.
- Unauthenticated or role-less launches store only the validated query string in
  `syllabihub.pending_authorize` and resume after login, access-control selection or role switch.
- Code issuance stores only `hash('sha256', $code)`, the digest and Option 3 ciphertext. Lifetime is
  60 seconds.
- `POST /api/syllabihub/token`: HTTP Basic client credentials, single-use conditional update,
  exact redirect match, PKCE verification, user/role revalidation, 60-second `iat`/`exp`, and the
  same `nonce_digest` returned over the server-to-server channel only.
- `POST /api/syllabihub/introspect`: requires an unrevoked context, an existing unexpired actual
  `sessions` row, a persisted payload that still selects the recorded role, a valid user/role and
  the role-specific eligibility rule. No positive cache is used.
- Non-Faculty contexts return `non_faculty_policy_unresolved`; Faculty term failures return
  `term_ineligible`; missing expiry returns `session_expired`; role drift returns `role_changed`.

`php artisan route:list --path=syllabihub` showed exactly three routes: the authorize route and the
two API endpoints. No live cross-application request was made.

## 7. Revocation implementation

The FRRS outbox row is written in the same database transaction as the context revocation, before
the local session is terminated. The initial delivery attempt is attempt 1; retries use the
contract's proposed seven-attempt schedule (immediate, +1 min, +5 min, +15 min, +1 h, +6 h, +24 h).
The schedule remains `PROPOSED` under `S03-OPEN-06`; it was not represented as institutional policy.

Signed request:

- `POST http://localhost:8001/api/frrs/revocations`
- Headers: `X-FRRS-Event-Id`, `X-FRRS-Timestamp`, `X-FRRS-Signature`
- `signature = base64url(HMAC-SHA256(revocation_secret, timestamp + "." + event_id + "." + rawBody))`
- Body bytes are stored once in `payload_raw` and re-sent unchanged; retries sign a fresh timestamp.
- Only HTTP 204 sets `delivered_at`. 429/5xx retry; other 4xx dead-letter immediately; transport
  errors retry. No response signature is assumed.
- A signature rejection is a permanent, sanitised `http_401` class; no body, header or credential is
  stored in `last_error`.
- Dead-lettered rows are retained. `syllabihub:revocation-dead-letters` lists opaque metadata, and
  `syllabihub:replay-revocation {event_id}` performs an explicit replay with the original event id
  and body bytes.

Logout and unauthorized logout call revocation before `Auth::logout()`/`invalidate()`. Role switch
uses reason `role_changed` and is limited to contexts bound to the switching FRRS session. The
forced-termination hook is attached to the existing `CheckUserStatus` branch; it was not exercised
because no authoritative account-status source exists (`S03-OPEN-05`). Logout diagnostics no longer
log the raw session id, all cookies or the raw email address.

## 8. Migration rehearsal and live application

On the isolated restored copy:

1. `php artisan migrate --path=...` created the three tables.
2. `php artisan migrate:rollback --path=...` removed them and marked the migration `Pending`.
3. The migration was re-applied successfully and the three tables were present again.

An initial rehearsal failure (a derived MySQL index name longer than 64 characters) was corrected by
giving the outbox due index an explicit short name; the partial tables were removed only on the
disposable copy before re-running.

After re-verifying the backup hash, the disabled switches and the `frrs_staging_copy` connection,
the same additive migration was applied to the working staging database:

```powershell
php artisan migrate --path=database/migrations/2026_11_30_000100_create_frrs_syllabihub_integration_tables.php --force --no-interaction
```

Result: migration marked `Ran`; three integration tables present; integration rows 0; sessions still
16. Schema inspection confirmed no `session_id` or `session_fingerprint` column in the integration
tables, and an in-memory encryption round-trip succeeded. No `frrs_local` data was touched.

## 9. TEST-128 restored-backup containment

Executed only on `frrs_staging_copy_s03_rehearsal_20261130_1700` in the isolated instance, with both
switches disabled.

| Step | Evidence |
|---|---|
| Before recovery | 0 sessions (the original 16 had been invalidated earlier in the rehearsal), 2 unconsumed codes, 1 unrevoked context, 3 outbox rows (1 pending, 1 dead-lettered, 1 delivered) |
| Applied approved policy | Deleted all restored sessions; consumed and expired all redeemable codes; revoked all unrevoked contexts with reason `backup_restore`; preserved every outbox row |
| Read-only verification | `active=false, reason=revoked` for the stale context; 0 redeemable codes; 0 unrevoked contexts; 0 sessions; outbox still 3 rows with 1 pending and 1 dead-lettered |
| Working database | `frrs_staging_copy` still had 16 sessions; integration tables empty; `frrs_local` unchanged |

Status: `TESTED_PASS` for the isolated rehearsal. This is not a recovery of the working database and
does not imply that any live user was logged out.

## 10. Test evidence summary

| Suite | Environment | Result |
|---|---|---|
| `SessionReferenceCipherTest` | Unit, no database | 10 passed / 20 assertions |
| `SyllabiHubHandoffTest` | Disposable MySQL `frrs_s03_tests` | 10 passed / 63 assertions |
| Focused combined run | Disposable MySQL | 20 passed / 83 assertions |
| Full FRRS suite | Disposable MySQL | 33 passed / 173 assertions, 14 pre-existing deprecations |
| Full SyllabiHub suite | Protected `syllabihub_test` database | 32 passed / 108 assertions |
| `php -l` on 21 changed/new PHP files | Static syntax | 0 failures |
| `php artisan route:list --path=syllabihub` | FRRS local config | 3 expected routes |
| `php artisan list --raw` | FRRS local config | 4 `syllabihub:*` commands registered |

The FRRS default `phpunit.xml` uses SQLite in memory; the installed PHP lacks `pdo_sqlite`, so all
FRRS runs used explicit MySQL environment overrides against the isolated disposable database. This
does not alter the committed test configuration.

## 11. Residual limitations and not-executed work

- No end-to-end handoff was executed between the two running applications; both switches remain
  disabled.
- `TEST-130` automated persistence/activation fault paths subsequently passed (29 focused tests /
  127 assertions); browser end-to-end persistence, cookie/CSRF isolation (`OPEN-029`, `TEST-129`),
  both-entry browser matrix, replay/outage over real HTTP and acknowledgment tests remain
  `NOT_EXECUTED`.
- `D-25`: `admin`, `director` and `superadmin` handoffs are denied with
  `non_faculty_policy_unresolved`.
- `S03-OPEN-05`: account-level invalidation is unresolved; no global status field was invented.
- `S03-OPEN-06`: the seven-attempt schedule follows the contract's proposed values but remains
  unapproved as policy.
- `OPEN-013`: retention for dead-lettered rows remains unresolved; rows are retained.
- FRRS sidebar launcher visibility and effective `launch.access` gating (step 03.11) are not
  implemented in this report.
- No commit was made in either repository. All FRRS application changes are uncommitted on
  `syllabihub-integration`, with the new files currently untracked. SyllabiHub contract/report changes
  are also uncommitted on `main`, with new documentation files currently untracked.

## 12. Security note

During an earlier shell command, a PowerShell array-concatenation bug exposed the local SyllabiHub
database password in terminal output. No FRRS password, handoff secret, encryption key, raw session
id or backup content was exposed. The local SyllabiHub database password should be rotated as a
separate user-controlled maintenance action; no credential value is reproduced here.

## 13. Rollback

The application migration is additive and reversible on the specific path:

```powershell
php artisan migrate:rollback --path=database/migrations/2026_11_30_000100_create_frrs_syllabihub_integration_tables.php --force
```

This was rehearsed on the disposable copy before the working database migration. Rolling back on a
live database would remove integration history and must not be done without an approved data-impact
decision. Code changes can be reverted by restoring the pre-change FRRS working tree; no FRRS
migration other than the additive integration migration was applied.
