---
title: "Session, Logout and Revocation"
status: "APPROVED_DIRECTION"
phase: "FoR M1"
reviewed: "2026-11-29"
sources:
  - "User-approved local FRRS-to-SyllabiHub authentication/logout discussion, 2026-11-29"
  - "FRRS(2).zip, reviewed local snapshot at commit `8fe46d7`"
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md"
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

Local run arrangement: FRRS `http://localhost:8000` using `php artisan serve`; SyllabiHub `http://localhost:8001` using `php artisan serve --port=8001`. Verify actual ports and app URLs. Browser cookies are scoped by host/path/domain, not port, so both apps on `localhost` share host scope even though their ports differ. Proposed explicit session cookie names are `FRRS_SESSION` and `SYLLABIHUB_SESSION`; also verify CSRF/XSRF and all other host-scoped cookies (`OPEN-026`, `OPEN-029`).

Separate sessions do not mean that SyllabiHub authentication remains valid after the originating FRRS context is revoked. SyllabiHub owns its session mechanics, while FRRS remains the authority for the institutional authentication context on which that session depends.

## Session establishment and binding

After successful state/PKCE-protected one-time code redemption, SyllabiHub regenerates the Laravel session identifier and binds the session to minimum necessary verified values:

- FRRS issuer/authority identifier.
- Stable FRRS external subject/user identifier (never email alone).
- Explicitly selected FRRS role key and corresponding mapped SyllabiHub role key.
- Opaque FRRS authentication-context/session reference suitable for server-side validity/revocation checks (do not store or reuse the raw FRRS browser cookie/session secret).
- SyllabiHub session creation/last-check timestamps and any approved expiry metadata.
- Correlation reference for support/audit without exposing tokens.

Do not store the one-time authorization code, PKCE verifier, FRRS cookie, password or reusable token in the authenticated session after redemption.

## Approved user experience

- SyllabiHub does **not** show a normal user Logout action.
- The authenticated shell shows `Go back to FRRS`. This is navigation only; it must not end the FRRS session, end the SyllabiHub session, or revoke the linked authentication context.
- FRRS remains the user's only normal login/logout authority.
- A normal direct login to FRRS lands on the FRRS dashboard unless a valid SyllabiHub-initiated pending login transaction is present. The FRRS `Enter to SyllabiHub` sidebar action deliberately starts a new handoff and enters the SyllabiHub workspace directly.
- Public catalogue access remains independent and requires no FRRS/SyllabiHub authenticated session.

## FRRS-initiated logout and SyllabiHub revocation (approved direction)

When the user logs out of FRRS, FRRS must invalidate its own session and initiate an authenticated back-channel revocation notification to SyllabiHub for the associated authentication context(s). SyllabiHub must persist a durable revocation marker and invalidate all SyllabiHub sessions bound to that FRRS context. The SyllabiHub workspace must deny subsequent protected requests for the revoked context.

SyllabiHub must also verify the linked FRRS context's current validity server-side on every protected request (or an equally strong mechanism explicitly approved after verification). Do not depend solely on a best-effort browser callback or cached role claims. If FRRS cannot be reached or validity cannot be established, fail closed for authenticated workspace requests. Public catalogue requests remain available except when SyllabiHub's own Public Catalogue Maintenance is active.

The back-channel notification should be authenticated, integrity-protected, replay-resistant and idempotent. It should include only an opaque context/revocation reference and minimal metadata. Do not include browser cookies, passwords, raw tokens or unnecessary profile data. FRRS should retry delivery safely; SyllabiHub must treat duplicate revocation notifications as harmless. If delivery fails, server-side validity checks prevent continued access while durable retry/reconciliation catches up.

Exact endpoint names, request schemas, signing/client-auth mechanism, retries, timeouts, durable outbox and introspection response are not yet implemented or finalized (`OPEN-027`, `OPEN-032`).

## Role switching and account/role changes

If a user changes the selected institutional role in FRRS, the prior SyllabiHub session context must no longer be usable. FRRS should revoke the prior role-bound authentication context or make its introspection invalid; the user then initiates a new SyllabiHub handoff. SyllabiHub maps the newly selected FRRS role to its corresponding role profile. Do not retain a Faculty context after the user switches to Director, or vice versa.

The same revocation behavior is required when FRRS disables the account, removes the active institutional role or withdraws an authoritative academic assignment required for the workspace. Exact event hooks/verification semantics are subject to source review and approved contract.

## Failure and recovery behavior

- Failed/missing logout notification: durable retry plus per-request validity verification; authenticated access fails closed if validity cannot be confirmed.
- FRRS unavailable: authenticated workspace requests are denied with a safe recoverable message; no stale context is trusted. Do not silently grant a grace window unless explicitly approved.
- SyllabiHub unavailable during FRRS logout: FRRS records pending revocation delivery in a durable retry mechanism where feasible; on recovery, revocation is replayed. The next protected SyllabiHub request must still perform authoritative context validation.
- Expired/revoked SyllabiHub session: return the user to FRRS through the safe entry path; require FRRS authentication/role validation before a new SyllabiHub session.
- User selects `Go back to FRRS`: navigate only; do not revoke. The user can enter SyllabiHub again while the FRRS context remains valid.
- Public browsing: remains unauthenticated and is not invalidated by FRRS logout.

## Cookie and CSRF isolation

The reviewed FRRS logout controller expires a cookie named `XSRF-TOKEN`, among other FRRS-related cookies. Since both apps use `localhost`, OpenCode must inventory cookie names, paths, domains, SameSite/Secure/HttpOnly attributes and CSRF transport for both apps. Ensure FRRS logout cannot break SyllabiHub's CSRF mechanism or clear an app-owned cookie unexpectedly. Do not disable CSRF. If cookie-level isolation is not robust on shared `localhost`, propose a distinct local hostname arrangement for approval while preserving the two separate Laravel ports if practicable (`OPEN-029`).

## Timeouts and expiry policy

No final institutional idle timeout, absolute timeout or renewal interval has been approved. OpenCode must propose appropriate values with security rationale and test them, but must label them as proposed until approved. One-time authorization code target lifetime is short (60-second candidate) and separate from the SyllabiHub authenticated session lifetime. Do not confuse these.

## Required tests

See `TEST-002`, `TEST-005`, `TEST-060`–`TEST-068` and the new role-context tests in `08_TESTING_AND_QUALITY/03_AUTHENTICATION_AND_FRRS_INTEGRATION_TESTS.md`. Add cases for FRRS-initiated logout revocation, duplicate/missed callback, FRRS outage, role switch, account disablement, direct FRRS login, homepage-originated login and sidebar-originated direct launch. Tests remain `NOT_EXECUTED` until run with the actual local checkout.
