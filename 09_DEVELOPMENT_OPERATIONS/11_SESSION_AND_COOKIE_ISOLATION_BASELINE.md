---
title: "Session and Cookie Isolation Baseline - Preliminary Inspection"
status: "CONFIRMED"
phase: "FoR M1"
reviewed: "2026-11-30"
sources:
  - "Sequence 02.1 instruction, 2026-11-30"
  - "FRRS local checkout, branch syllabihub-integration, commit 8fe46d7 (read-only)"
  - "SyllabiHub working tree, commit ce0c5f4"
related:
  - "01_LOCAL_DEVELOPMENT_SETUP.md"
  - "../../04_SYSTEM_ARCHITECTURE/06_SESSION_LOGOUT_AND_REVOCATION.md"
  - "../../05_TECHNICAL_DESIGN/09_CONFIGURATION_AND_LOCAL_ENVIRONMENT.md"
  - "../../02_GOVERNANCE_AND_DECISIONS/04_OPEN_QUESTIONS_RISKS_AND_UNVERIFIED_ITEMS.md"
---

# Session and Cookie Isolation Baseline

> **Historical record (`DEC-126`).** Documents the AI-baseline inspection. The confirmed `XSRF-TOKEN` collision remains a binding security fact. The FRRS cross-app cookie logging leak is **approved for fix** (`DEC-128`), and the FRRS `APP_URL` port is **approved for correction** (`DEC-129`).

This is a **preliminary configuration and source inspection**. It is not the complete
authentication integration test suite, which belongs to Roadmap Stage 2 (`TEST-060`-`TEST-068`).
No cookie value was read, recorded or reported. No FRRS session was logged out, revoked or
invalidated.

## 1. What was inspected

| Application | Evidence used |
|---|---|
| SyllabiHub | Booted configuration, `config/session.php`, `bootstrap/app.php`, live `Set-Cookie` response headers from `GET http://localhost:8001/` |
| FRRS | Booted configuration, `config/session.php`, `app/Http/Controllers/AuthController.php` (`logout`, `logoutUnauthorized`), `bootstrap/app.php` |

FRRS runtime `Set-Cookie` headers were deliberately **not** requested: the workstation has an
active FRRS session, and even an anonymous request would write a new row into the FRRS session
table. The FRRS cookie name is deterministic from configuration (`APP_NAME=FRRS`,
`SESSION_COOKIE` unset), so it was read from the booted config instead.

## 2. Session cookies

| Attribute | FRRS | SyllabiHub |
|---|---|---|
| Cookie name | `frrs-session` (derived by `Str::slug(APP_NAME).'-session'`) | `SYLLABIHUB_SESSION` (explicit) |
| `SESSION_COOKIE` set in `.env` | No | Yes |
| Driver | `database` | `database` |
| Path | `/` | `/` |
| Domain | `null` (host-only) | `null` (host-only) |
| Secure | `null` → false locally (HTTP) | `null` → false locally (HTTP) |
| HttpOnly | `true` | `true` |
| SameSite | `lax` | `lax` |
| Lifetime | 120 minutes | 120 minutes |
| Runtime header observed | Not requested (see above) | `SYLLABIHUB_SESSION=<redacted>; path=/; httponly; samesite=lax` |

**Conclusion:** session cookies do not collide. Distinct names on the shared `localhost` host
mean one application cannot overwrite or read the other's session cookie. This satisfies
`DEC-048` at the session-cookie level. The remaining gap is CSRF, not session.

Both applications must use the same hostname (`localhost`, not `127.0.0.1`) or the cookies stop
being shared in the way this baseline assumes.

## 3. CSRF / XSRF cookies - the real collision

| Attribute | FRRS | SyllabiHub |
|---|---|---|
| Token cookie name | `XSRF-TOKEN` (Laravel framework default, hard-coded) | `XSRF-TOKEN` (same framework default) |
| Path | `/` (framework default) | `/` |
| Domain | host-only | host-only |
| HttpOnly | no (JavaScript must read it) | no |
| Runtime header observed | Not requested | `XSRF-TOKEN=<redacted>; path=/; samesite=lax` |

Both applications therefore write a cookie with the **same name, same host and same path**, and
cookies are not isolated by port.

Source evidence for the FRRS side, `app/Http/Controllers/AuthController.php`:

- `logout()` queues `Cookie::forget('XSRF-TOKEN')` (around line 321);
- `logoutUnauthorized()` does the same (around line 397);
- the same methods also expire `just_logged_out`, `op_access_token`, `op_refresh_token` and
  `oauth_state` at `config('session.path')` / `config('session.domain')`.

SyllabiHub has no CSRF customization: `bootstrap/app.php` has an empty `withMiddleware()`
closure, so Laravel 13's default request-forgery middleware is active and emits the default
`XSRF-TOKEN` cookie. CSRF protection is **not** disabled and must not be.

### Consequences (source-grounded, not yet browser-verified)

1. **FRRS logout deletes SyllabiHub's CSRF cookie.** After logging out of FRRS, the next
   state-changing request in an already-open SyllabiHub tab can fail with HTTP 419 until the
   page is reloaded and a fresh token is issued.
2. **Each application overwrites the other's token value.** Opening a page in one application
   replaces the shared `XSRF-TOKEN` value used by the other, so a form rendered earlier in the
   other tab can submit a stale token and be rejected. This is fail-closed (a 419, not a
   bypass), but it is a usability defect that will be attributed to "SyllabiHub being broken".
3. **FRRS logout also writes a `just_logged_out` cookie** at path `/`. SyllabiHub does not read
   it, so there is no direct effect, but it is another host-scoped name to keep in the
   inventory.

This confirms `OPEN-029` as a real defect, not a hypothetical one.

## 4. Additional FRRS finding: cross-application cookie logging

`AuthController::logout()` starts with:

```php
Log::info('Standard logout hit', [
    'is_auth'   => Auth::check(),
    'user'      => Auth::user() ? Auth::user()->email : null,
    'session_id'=> $request->session()->getId(),
    'cookies'   => $request->cookies->all(),
]);
```

`$request->cookies->all()` includes every cookie the browser sent to `localhost`, which on this
shared host includes **`SYLLABIHUB_SESSION`**. The value is not encrypted at rest in the log, so
an FRRS log entry can contain a usable SyllabiHub session identifier, and the log also records
the raw FRRS session id.

This is a cross-application credential-leak path that exists because both apps share a host.
It is an FRRS source change, so it requires explicit approval (`DEC-053` scope) before editing.
It is recorded here as a Stage 2 prerequisite, not fixed in this sequence.

## 5. FRRS URL configuration gap

FRRS `.env` still has `APP_URL=http://localhost` with no port (`DEC-047`). Any absolute URL
built by FRRS for a SyllabiHub redirect would drop the port. Correcting it to
`http://localhost:8000` is a local configuration change that must be approved and performed
before implementing redirects, because it also affects FRRS-generated links and mail.

## 6. Manual browser verification steps (not executed here)

These steps do not require sharing or recording cookie values.

1. Open `http://localhost:8001/` and `http://localhost:8000/login` in the same browser profile.
2. DevTools → Application → Cookies → `http://localhost:8001`. Record only **names**, domain,
   path, expiry, `SameSite`, `Secure`, `HttpOnly` for `SYLLABIHUB_SESSION` and `XSRF-TOKEN`.
3. Repeat for `http://localhost:8000`. Record `frrs-session`, `XSRF-TOKEN` and any `op_*` or
   `just_logged_out` cookie.
4. Confirm both `XSRF-TOKEN` entries sit on the same host and path (expected: yes).
5. In the SyllabiHub tab, keep a page with a form open. In the FRRS tab, perform a normal logout.
6. Return to the SyllabiHub tab and submit the form without reloading. Expected current
   behaviour: HTTP 419. Expected after the Stage 2 fix: the request succeeds.
7. Do not log out of FRRS merely to run this check unless you intend to end that session.

Step 5 must be performed by the user, because it ends the active FRRS session.

## 7. Status

| Item | Status |
|---|---|
| Distinct session cookie names on shared `localhost` | `TESTED_PASS` (SyllabiHub runtime header; FRRS from booted config) |
| Cookie attributes (`path`, `domain`, `HttpOnly`, `SameSite`, `Secure`) | `CONFIRMED` from configuration; FRRS runtime header `NOT_EXECUTED` |
| `XSRF-TOKEN` name/path collision between both apps | `CONFIRMED` (source + SyllabiHub runtime header) |
| FRRS logout clearing SyllabiHub's CSRF cookie | `CONFIRMED` at source level; browser reproduction `NOT_EXECUTED` |
| Independent SyllabiHub CSRF mechanism | `NOT_IMPLEMENTED` - SyllabiHub currently uses the framework default |
| Cross-app cookie logging in FRRS logout | `CONFIRMED` at source level; not fixed (needs approval) |
| FRRS `APP_URL` port | `CONFIRMED` missing (`http://localhost`) |
| Full cookie/CSRF integration tests | `NOT_EXECUTED` - Stage 2 (`OPEN-029`, `TEST-068`) |
