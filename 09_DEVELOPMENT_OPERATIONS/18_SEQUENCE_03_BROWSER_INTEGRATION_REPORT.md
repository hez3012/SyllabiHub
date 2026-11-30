---
title: "Sequence 03 — Local Two-Application Browser Integration Report"
status: "EXECUTED_WITH_BLOCKERS"
phase: "FoR / Sequence 03 Stage 2"
reviewed: "2026-11-30"
---

# Sequence 03 browser integration report

## 1. Scope and safety

Executed the approved local browser handoff between FRRS `http://localhost:8000` and SyllabiHub
`http://localhost:8001` against disposable database copies only. The switches were enabled with
process-scoped environment overrides; the repository `.env` files were not changed and remain:

- FRRS `SYLLABIHUB_ENABLED=false`
- SyllabiHub `FRRS_INTEGRATION_ENABLED=false`

Browser automation used the installed Chrome executable through its existing DevTools Protocol and
Node.js built-ins. No dependency, adapter, framework or architecture was added.

## 2. Isolated identities

| Application | URL | Database | Host/port | Account |
|---|---|---|---|---|
| FRRS | `http://localhost:8000` | `frrs_browser` | `127.0.0.1:3307` | `root@localhost` |
| SyllabiHub | `http://localhost:8001` | `syllabihub_browser` | `127.0.0.1:3307` | `root@localhost` |

The isolated MySQL 8.0.46 instance on port 3307 was started for this test and shut down afterwards.
Both disposable schemas were dropped. No secrets, codes, tokens or raw session identifiers are
recorded in this report.

## 3. Results summary

| Scenario | Result |
|---|---|
| A1 Entry A: SyllabiHub redirect → FRRS login → SyllabiHub callback | `PASS` |
| A1 Entry B: authenticated FRRS `/syllabihub/authorize` launch → callback | `PASS` |
| A3 Faculty authentication and protected-request access | `PASS` |
| A4 Superadmin, Admin and Director denial | `PASS` |
| A5 Direct protected request without an active context | `PASS` (`403`) |
| A6 Real browser sessions across redirects and later requests | `PASS` |
| B7 Activation before persisted session | `NOT_DIRECTLY_OBSERVABLE_IN_BROWSER`; covered by automated `TEST-130` |
| B8 Cookie names, domain, path, SameSite, Secure, HttpOnly | `PARTIAL` — see section 5 |
| B9 Session cookie separation | `PASS` |
| B10 Session behavior after redirect/subsequent request | `PASS` |
| C11 CSRF/callback inventory (`TEST-129`) | `FAIL` — blocker in section 6 |
| C12 Missing CSRF token on FRRS POST | `PASS` (`419`) |
| C13 Invalid state/code cannot authorize | `PASS` (`400`) |
| D14/D15 Consumed callback replay | `PASS` (`400`) |
| D16/D17 Logout and revoked-context denial | `PARTIAL` — fail-closed introspection passes; durable receiver absent |
| D18 FRRS outage fail-closed | `PASS` (`403`) |
| D19 Fresh handoff after restore | `PASS` |

Automated browser matrix: 16 checks, 16 passed. Outage phase: 1 passed. Restore phase: 2 passed.
These results supplement, and do not replace, the automated `TEST-130` evidence.

Both Faculty entries produced an active SyllabiHub context whose real persisted browser session
satisfied a later protected request through a temporary route guarded by
`EnsureFrrsContextIsValid` with fresh FRRS introspection. The temporary route was removed after
testing.

## 4. Cookie findings

Observed simultaneously in the same browser:

| Cookie | Domain | Path | SameSite | Secure | HttpOnly |
|---|---|---|---|---|---|
| `FRRS_SESSION` | `localhost` | `/` | `Lax` | `false` | `true` |
| `SYLLABIHUB_SESSION` | `localhost` | `/` | `Lax` | `false` | `true` |
| `XSRF-TOKEN` | `localhost` | `/` | `Lax` | `false` | `false` |

The two session cookies did not overwrite one another. `Secure=false` is appropriate for the local
HTTP arrangement. The single shared `XSRF-TOKEN` was a collision at this checkpoint and was
recorded as a blocker, not as a resolved isolation.

**Post-checkpoint correction (2026-11-30):** SyllabiHub now issues `SYLLABIHUB_XSRF` through an
app-owned middleware subclass while FRRS keeps `XSRF-TOKEN`. Both orders were browser-verified;
see `20_SEQUENCE_03_CSRF_COOKIE_ISOLATION_REPORT.md`. The cookie is deliberately still encrypted
by `EncryptCookies`, preserving Laravel's `X-XSRF-TOKEN` transport; the earlier suggestion to
exclude it from encryption was not required because the current frontend has no JS XSRF reader.

## 5. Revocation and outage findings

FRRS logout succeeded and revoked the issuer-side context. The protected SyllabiHub request was
then denied by fresh introspection (`403`), proving that a stale positive local context is not
trusted while FRRS reports the context inactive.

During FRRS outage, SyllabiHub returned `403` for the protected request. After FRRS was restored,
a fresh Faculty handoff succeeded and the protected request returned `200`.

The FRRS outbox recorded 3 revocation events; all 3 were dead-lettered and none was delivered.
SyllabiHub's `frrs_revocations` table remained empty. The live receiver endpoint
`POST /api/frrs/revocations` returned `404`. Therefore durable cross-application revocation was not
implemented at the time of this browser checkpoint; this was a genuine defect/blocker and
`TEST-096`/`TEST-129` could not be declared passed.

**Post-checkpoint correction (2026-11-30):** the missing API route registration and receiver were
subsequently added and verified against the real FRRS sender on disposable databases. See
`19_SEQUENCE_03_REVOCATION_DELIVERY_REPORT.md`. This historical section records the checkpoint
finding and is not rewritten as a pass.

## 6. Blockers and unverified items

1. **CSRF isolation (`OPEN-029`, `TEST-129`) was unresolved at checkpoint time.** Only one shared
   `XSRF-TOKEN` cookie existed. The app-owned middleware replacement was subsequently implemented
   and browser-verified (46/46 checks) in
   `20_SEQUENCE_03_CSRF_COOKIE_ISOLATION_REPORT.md`; this item is no longer a blocker. Missing CSRF
   on FRRS was rejected in the original checkpoint as well.
2. **Revocation receiver absent at checkpoint time.** `POST /api/frrs/revocations` was not
   registered; FRRS revocation delivery dead-lettered. Security failed closed via introspection,
   but the approved durable revocation path was not verified. This blocker was corrected
   afterwards in `19_SEQUENCE_03_REVOCATION_DELIVERY_REPORT.md`; the CSRF blocker is separate.
3. **Literal FRRS sidebar link not present in the current UI.** Entry B was exercised through
   the real FRRS `/syllabihub/authorize` route while FRRS was authenticated. No sidebar/UI click
   test was possible.
4. **Nonce tampering was not directly exercised in the browser.** Invalid state and callback code
   were rejected; nonce-binding fault paths remain covered only by the earlier automated tests.
5. **Activation-before-persistence cannot be directly observed from a browser.** Post-callback
   state and `TEST-130` automated fault-path evidence confirm the implemented ordering.

No unresolved owner-level decision was implemented. No production source change was retained.

## 7. Database and cleanup verification

Protected working databases were unchanged:

- `frrs_staging_copy`: 16 sessions, 85 users, 0 authorization codes, 0 contexts, 0 outbox rows.
- `frrs_local`: 7 sessions.
- `syllabihub_local`: 4 sessions; FRRS auth tables absent.

Cleanup completed:

- Both `php artisan serve` processes stopped.
- Chrome stopped.
- Isolated MySQL instance shut down; port 3307 no longer listening.
- Disposable schemas and temporary browser artifacts removed.
- Temporary protected route removed from `routes/web.php`.
- Switches remain disabled in both `.env` files.
- No staging, commit, push, reset, stash or clean was performed.
