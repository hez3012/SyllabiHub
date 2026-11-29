---
title: "Authentication Handoff Design"
status: "APPROVED_DIRECTION"
phase: "FoR M1"
reviewed: "2026-11-29"
sources:
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md"
  - "SyllabiHub New Conversation Pack, 01_PROJECT_CONTEXT_AND_APPROVED_DECISION_BASELINE.md and 02_FRRS_LOCAL_INSPECTION_AND_SECURITY_NOTES.md"
  - "SyllabiHub - Chapter 1 [Draft v5].pdf, pp. 1-2, 20-24"
related:
  - "06_SESSION_LOGOUT_AND_REVOCATION.md"
  - "07_AUTHORIZATION_AND_RBAC_ARCHITECTURE.md"
  - "../07_SECURITY_AND_PRIVACY/01_SECURITY_BASELINE_AND_THREAT_MODEL.md"
  - "../08_TESTING_AND_QUALITY/03_AUTHENTICATION_AND_FRRS_INTEGRATION_TESTS.md"
---

# Authentication Handoff Design

## Decision status

The system boundary and desired user experience are approved. A short-lived, single-use authorization-code handoff with OAuth-style `state` validation and PKCE protection is the approved design direction. **The actual FRRS protocol, route, callback, code format, token exchange, claims and endpoint are not implemented or finalized.** This document specifies required properties and a proposed protocol shape, not existing APIs.

## Homepage choices

- `Login Locally via FRRS` — active during FoR; same-tab navigation to local FRRS, followed by automatic same-tab return to SyllabiHub after local authentication and FRRS role selection where required.
- `Login SyllabiHub via FRRS (IDP)` — visible but static/inactive during FoR; it must make no navigation or network request. IDP configuration is intentionally absent from the local `.env` and is deferred to Capstone.
- `Public View Access` — no-login path to the public catalogue, limited to official approved and publicly eligible versions.

Do not add a SyllabiHub credential form or duplicate institutional account store.

## Approved entry paths and conditional return behavior

### Entry A — SyllabiHub homepage → local FRRS → SyllabiHub workspace

1. The user opens the SyllabiHub homepage and selects `Login Locally via FRRS`.
2. SyllabiHub starts an authentication transaction and stores random `state`, PKCE verifier, expected callback/client and a short-lived launch intent server-side.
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

1. SyllabiHub creates an unpredictable `state` and a PKCE verifier/challenge pair. Bind state and verifier server-side to the initiating browser session, exact registered callback, intended client and launch transaction; expire and consume state once.
2. The browser is redirected to a FRRS local route selected after current source inspection. No user-provided or open redirect URL is accepted.
3. FRRS completes local authentication and multi-role selection.
4. FRRS verifies the selected active role is explicitly present and still assigned to the authenticated account; do not use the first-assigned-role fallback.
5. FRRS creates a very short-lived, random, single-use code bound to the authenticated FRRS subject, selected role context, SyllabiHub client, exact callback/state transaction and PKCE challenge.
6. FRRS redirects to the pre-registered SyllabiHub callback with only the code and state (no password, cookie, reusable token or profile dump).
7. SyllabiHub verifies state, callback, client and transaction binding, then redeems the code server-to-server using the PKCE verifier and approved client-auth mechanism.
8. SyllabiHub validates issuer, audience/client, stable subject, selected role key, issuance/expiry, one-time use/replay identifier and required context.
9. SyllabiHub maps the verified role key to the corresponding profile using [`10_FRRS_ROLE_TO_SYLLABIHUB_ROLE_MAPPING.md`](10_FRRS_ROLE_TO_SYLLABIHUB_ROLE_MAPPING.md); email is not the stable identity key.
10. SyllabiHub regenerates its session identifier, stores minimum identity/role/session linkage and applies its role checklist plus eligible context-scoped overrides.
11. Consume the authorization code and state atomically; clear pending transaction material.

A candidate initial code lifetime of 60 seconds was discussed as an engineering starting point, not an institutional requirement. OpenCode must verify clock handling, storage/atomic-consumption and testability; do not silently treat this value as immutable if source/contract review shows it is unsuitable.

## FoR static IDP entry and future Capstone flow

During FoR, the SyllabiHub `Login SyllabiHub via FRRS (IDP)` button is a visible static/inactive control. It must not navigate to FRRS IDP routes, invoke an authorization handler, or make a request to the institutional provider. The user deliberately removed IDP API/configuration values from the local FRRS `.env` to avoid interacting with the live institutional IDP during local testing. Do not restore these values during FoR.

The future Capstone IDP path may be activated only after institutional authorization and source/protocol inspection. If FRRS delegates to an institutional IDP, FRRS still owns the application-level institutional role selection/context and returns a verified SyllabiHub handoff. Do not redirect SyllabiHub independently to an unknown provider or invent a direct IDP client.

## Mandatory security controls

- Exact pre-registered callback allow-list; no open redirect or user-provided callback.
- Unpredictable OAuth-style `state` bound to initiating browser/session, exact callback and launch transaction; verify once and expire it.
- PKCE S256 challenge/verifier binding (or the strongest supported equivalent); keep the verifier server-side and redeem the authorization code only with the matching verifier.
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

## Blockers / next work

`OPEN-004` exact local FRRS-to-SyllabiHub route, request/response schema and client-authentication contract remains to be proposed from the current source and approved before implementation. `OPEN-026` explicit local cookie names and app URLs must be verified. The desired logout and role-switch behavior is approved; the exact authenticated revocation/introspection endpoints, durable retry/reconciliation and outage details remain to be designed under `OPEN-027` and `OPEN-032`. `OPEN-029` covers CSRF/XSRF cookie isolation. `OPEN-005` institutional IDP remains Capstone-only. `OPEN-003` source availability is resolved for local discovery; recheck the user's current working checkout against snapshot commit `8fe46d7` before implementation.
