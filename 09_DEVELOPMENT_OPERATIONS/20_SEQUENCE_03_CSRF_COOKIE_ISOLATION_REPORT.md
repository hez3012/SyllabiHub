---
title: "Sequence 03 — CSRF/XSRF Cookie Isolation and TEST-129 Report"
status: "TESTED_PASS"
phase: "FoR / Sequence 03 Stage 2"
reviewed: "2026-11-30"
---

# CSRF/XSRF cookie isolation (`OPEN-029`, `TEST-129`)

## 1. Root cause

Laravel `13.44.1` hard-codes the readable CSRF cookie name `XSRF-TOKEN` in
`Illuminate\Foundation\Http\Middleware\PreventRequestForgery::newCookie()`. FRRS and SyllabiHub
both run on `localhost` and therefore share the browser's cookie host scope; ports do not isolate
cookies. Whichever application responded last could overwrite the single token cookie, and the
reviewed FRRS logout explicitly expires the literal `XSRF-TOKEN` cookie. This was the cookie
collision recorded in the browser checkpoint, not a failure of Laravel's token comparison.

The approved contract section 5.15 (`D-42`) preferred option was a distinct app-owned CSRF cookie
name for SyllabiHub. No owner-level decision beyond that preference was required, and the
alternative of separate hostnames was not used.

## 2. Correction

SyllabiHub only; no FRRS source, configuration or schema was changed.

| File | Change | Reason |
|---|---|---|
| `app/Http/Middleware/SyllabiHubRequestForgery.php` | New subclass of `PreventRequestForgery` overriding only `newCookie()` to emit `SYLLABIHUB_XSRF`. | Gives SyllabiHub its own cookie identity without altering any validation step. |
| `bootstrap/app.php` | `web(replace: [PreventRequestForgery::class => SyllabiHubRequestForgery::class])`. | Replaces the framework guard in the web group; does not add a second CSRF guard and preserves middleware order. |
| `tests/Feature/Auth/CsrfCookieIsolationTest.php` | New focused acceptance tests for cookie name, attributes, session-token value and middleware registration. | Executable regression coverage. |
| `09_DEVELOPMENT_OPERATIONS/20_SEQUENCE_03_CSRF_COOKIE_ISOLATION_BROWSER_RESULTS.json` | Raw browser result inventory. | Evidence; contains no token or session values. |

### Actual cookie identity and validation behaviour

- SyllabiHub CSRF cookie: `SYLLABIHUB_XSRF`, domain `localhost`, path `/`, `SameSite=Lax`,
  `Secure=false`, `HttpOnly=false`, lifetime from the standard session config.
- FRRS CSRF cookie remains its existing framework default: `XSRF-TOKEN`.
- Session cookies remain distinct: `FRRS_SESSION` and `SYLLABIHUB_SESSION`, both `HttpOnly=true`.
- The cookie value is still encrypted by Laravel's `EncryptCookies` exactly as before. This is
  deliberate: the inherited `X-XSRF-TOKEN` path decrypts the value server-side. Excluding the
  cookie from encryption would break that standard transport unless additional custom code were
  added. Blade `@csrf` fields and `X-CSRF-TOKEN` compare the session token directly and are
  unaffected. There is no JavaScript XSRF reader in the current SyllabiHub frontend; any later JS
  client must send the raw `SYLLABIHUB_XSRF` cookie value as `X-XSRF-TOKEN`, as with Laravel's
  default scheme.
- No CSRF exemption, origin bypass change, signature change, authentication change or session
  change was introduced.

## 3. Isolated environment

| Side | URL | Process database | Identity |
|---|---|---|---|
| FRRS | `http://localhost:8000` | `frrs_csrf` | `root@localhost`, `127.0.0.1:3307` |
| SyllabiHub | `http://localhost:8001` | `syllabihub_csrf` | `root@localhost`, `127.0.0.1:3307` |

Both schemas were schema-only copies on the disposable MySQL 8.0.46 instance. FRRS used a
process-scoped `SESSION_COOKIE=FRRS_SESSION`; SyllabiHub used its repository value
`SYLLABIHUB_SESSION`. Repository `.env` files were not modified.

Browser testing used the installed Chrome executable through its existing DevTools Protocol and
Node.js built-ins. No dependency, framework or adapter was added. A temporary
`POST /__csrf-probe` route was added only to give SyllabiHub a CSRF-protected POST target; it was
removed after evidence capture and is not present in the final tree.

## 4. Browser results

Automated browser checks: **46 passed, 0 failed**. Raw results are in
`20_SEQUENCE_03_CSRF_COOKIE_ISOLATION_BROWSER_RESULTS.json`.

| Requirement | Result |
|---|---|
| FRRS issues `XSRF-TOKEN`; SyllabiHub issues `SYLLABIHUB_XSRF` | PASS |
| Both CSRF cookies and both session cookies coexist on `localhost` | PASS |
| FRRS → SyllabiHub order preserves both tokens and both sessions | PASS |
| SyllabiHub → FRRS order preserves both tokens and both sessions | PASS |
| Cookies have expected path, `SameSite=Lax`, `Secure=false`, and correct `HttpOnly` flags | PASS |
| Valid FRRS token accepted by a CSRF-protected FRRS POST | PASS |
| Valid SyllabiHub token accepted by a CSRF-protected SyllabiHub POST | PASS |
| FRRS token submitted to SyllabiHub rejected with `Page Expired` (HTTP 419) | PASS |
| SyllabiHub token submitted to FRRS rejected with `Page Expired` (HTTP 419) | PASS |
| Missing token rejected by both applications | PASS |
| Arbitrary invalid token rejected by both applications | PASS |
| FRRS logout does not clear or overwrite `SYLLABIHUB_XSRF` | PASS |
| Both applications still function after alternating requests | PASS |

The cross-application and invalid-token cases were submitted as real top-level browser form POSTs
from the other application's page (same-site but cross-origin), so token comparison was exercised
rather than only the framework's same-origin origin check. No token, cookie or session value is
recorded in this report or the JSON evidence.

`TEST-129` is `TESTED_PASS` on the date above in the described local Chrome environment.

## 5. Automated tests

```text
php artisan test --filter=CsrfCookieIsolationTest
4 passed, 16 assertions

php artisan test
52 passed, 203 assertions
```

The full suite was rerun after the temporary probe route was removed.

## 6. Safety, cleanup and state

Protected database counts were unchanged:

- `frrs_staging_copy`: 16 sessions, 85 users, 0 authorization codes, 0 contexts, 0 outbox rows.
- `frrs_local`: 7 sessions.
- `syllabihub_local`: 4 sessions.

Both repository switches remain disabled:

- FRRS `SYLLABIHUB_ENABLED=false`
- SyllabiHub `FRRS_INTEGRATION_ENABLED=false`

Disposable schemas were dropped, the isolated MySQL instance and the test servers were stopped,
the temporary probe route and all temporary harness files were removed, and no staging, commit,
push, reset, stash or clean was performed. `git diff --check` is clean, and no tracked file enables
either integration switch.

Final uncommitted Git state: SyllabiHub has 10 modified tracked files and 35 untracked entries
(HEAD `ce0c5f4`); FRRS is unchanged from the task-start checkout with 8 modified tracked files,
17 untracked entries and HEAD `8fe46d7675d6e81354949f40a4593dc772a6f9fa`. Nothing was staged in
either repository.

## 7. Remaining decisions and blockers

No owner-level decision is outstanding for `OPEN-029`; the approved preferred option 1 was
implemented. `TEST-129` no longer blocks Sequence 03. Other previously recorded open items
(`D-25`, `S03-OPEN-05`, `S03-OPEN-06`, `OPEN-004/026/027/032`) are outside this task and remain as
previously documented. Authentication and durable revocation behaviour were not modified; the
focused receiver tests and full suite remained green.
