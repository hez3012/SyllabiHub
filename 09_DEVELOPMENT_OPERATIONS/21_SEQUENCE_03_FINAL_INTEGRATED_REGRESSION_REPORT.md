---
title: "Sequence 03 — Final Integrated Regression and Milestone Assessment"
status: "TESTED_PASS"
phase: "FoR / Sequence 03 Stage 2"
reviewed: "2026-11-30"
related:
  - "12_SEQUENCE_03_STAGE_2_HANDOFF_CONTRACT.md"
  - "18_SEQUENCE_03_BROWSER_INTEGRATION_REPORT.md"
  - "19_SEQUENCE_03_REVOCATION_DELIVERY_REPORT.md"
  - "20_SEQUENCE_03_CSRF_COOKIE_ISOLATION_REPORT.md"
  - "21_SEQUENCE_03_FINAL_INTEGRATED_REGRESSION_BROWSER_RESULTS.json"
  - "10_ROADMAP_AND_HANDOVER/05_RELEASE_AND_MILESTONE_LOG.md"
---

# Final integrated regression

## 1. Result

The requested final integrated browser regression was executed against the real FRRS and
SyllabiHub applications. **38/38 browser checks passed, 0 failed**:

| Phase | Checks | Passed | Failed |
|---|---:|---:|---:|
| Main (CSRF, both entries, roles, logout) | 34 | 34 | 0 |
| Revoked-session denial | 1 | 1 | 0 |
| FRRS outage | 1 | 1 | 0 |
| Fresh handoff after restore | 2 | 2 | 0 |
| **Total** | **38** | **38** | **0** |

Raw sanitized evidence: `21_SEQUENCE_03_FINAL_INTEGRATED_REGRESSION_BROWSER_RESULTS.json`.
No password, cookie value, CSRF token, authorization code, raw session ID or unredacted
`state` query value is recorded.

This is an integrated runtime result, not an automated-test-only claim. The earlier
`TEST-129` and receiver suites remain supporting evidence; full SyllabiHub suite was rerun
after temporary routes were removed: **52 passed, 203 assertions**.

## 2. Environment and isolation

| Side | URL | Process database | Switch override |
|---|---|---|---|
| FRRS | `http://localhost:8000` | `frrs_final` on isolated `127.0.0.1:3307` | `SYLLABIHUB_ENABLED=true` |
| SyllabiHub | `http://localhost:8001` | `syllabihub_final` on isolated `127.0.0.1:3307` | `FRRS_INTEGRATION_ENABLED=true` |

- Both schemas were fresh schema-only copies; SyllabiHub's handoff tables were added with the
  repository migration. No working database was written.
- Switches were enabled only in the two `php artisan serve` processes. Repository `.env` files
  remained `SYLLABIHUB_ENABLED=false` and `FRRS_INTEGRATION_ENABLED=false`.
- Browser: installed Chrome 158.0.8127.38 driven through the DevTools Protocol with Node
  built-ins. No dependency, adapter or framework was added.
- Temporary `POST /__csrf-probe` and `GET /__frrs-protected-probe` routes were added only to
  provide real browser targets and were removed before final tests and reporting.
- An intentionally generated test password was kept only in the temporary harness and was
  deleted with it; it is not in this repository or the evidence JSON.

## 3. Requested scenario matrix

| # | Scenario | Evidence | Result |
|---:|---|---|---|
| 1 | Entry A: SyllabiHub homepage launch, FRRS login, callback | `entry_a_faculty_callback_reached` | PASS |
| 2 | Entry B: authenticated FRRS `/syllabihub/authorize` launch intent (`entry=workspace`), callback | `entry_b_faculty_callback_reached` | PASS |
| 3 | Faculty access: protected SyllabiHub request after each entry | `entry_a_faculty_protected_access`, `entry_b_faculty_protected_access` (HTTP 200) | PASS |
| 4 | Non-Faculty denial and protected-route denial | `non_faculty_handoff_denied`, `non_faculty_protected_access_denied` (HTTP 403) | PASS |
| 5 | Session/CSRF cookie separation | FRRS `XSRF-TOKEN`/`FRRS_SESSION` and SyllabiHub `SYLLABIHUB_XSRF`/`SYLLABIHUB_SESSION` coexist; distinct names and values; correct `HttpOnly`, path, `SameSite`, `Secure` | PASS |
| 6 | Valid CSRF accepted | `csrf_valid_sh_token_accepted`, `csrf_valid_frrs_token_accepted` | PASS |
| 7 | Cross-application CSRF rejected | `csrf_cross_frrs_token_rejected_by_sh`, `csrf_cross_sh_token_rejected_by_frrs` (HTTP 419 `Page Expired`) | PASS |
| 8 | Missing CSRF rejected | `csrf_missing_token_rejected_by_sh`, `csrf_missing_token_rejected_by_frrs` | PASS |
| 9 | Invalid CSRF rejected | `csrf_invalid_token_rejected_by_sh`, `csrf_invalid_token_rejected_by_frrs` | PASS |
| 10 | Durable revocation delivery | After logout: `frrs_outbox_delivered=1`, `frrs_contexts_revoked=1`, `sh_revocations_total=1`, `sh_contexts_revoked=1`, `sh_contexts_revoked_at_set=1` | PASS |
| 11 | `204`-only acknowledgement | Receiver writes the event and context revocation before `response()->noContent()`; FRRS outbox is marked delivered only on HTTP 204; replay response was HTTP 204 | PASS |
| 12 | Replay idempotency | Signed duplicate replay returned `204`; before/after counts were identical (`sh_revocations_total=1`, no extra outbox row or attempt) | PASS |
| 13 | Revoked access denial | `revoked_user_protected_access_denied` (HTTP 403) | PASS |
| 14 | FRRS outage fail-closed | `frrs_outage_fail_closed` with FRRS process stopped (HTTP 403) | PASS |
| 15 | Restore handoff | FRRS restarted with the same process overrides; `restore_*_callback_reached` and `restore_*_protected_access` (HTTP 200) | PASS |

CSRF invalid/missing/cross-application cases were submitted as real top-level browser form
POSTs from the other application's page (same-site but cross-origin), so token comparison was
exercised rather than only the framework's same-origin origin check. This matches the method
recorded in report 20.

## 4. Database snapshots

Sanitized aggregate snapshots were taken from the disposable schemas:

| Snapshot | Outbox total / delivered / dead | FRRS contexts revoked | SH revocations | SH contexts active / revoked | Max attempts |
|---|---:|---:|---:|---:|---:|
| After FRRS logout | 1 / 1 / 0 | 1 | 1 | 2 / 1 | 1 |
| After signed replay | 1 / 1 / 0 | 1 | 1 | 2 / 1 | 1 |
| Final after restore handoff | 1 / 1 / 0 | 1 | 1 | 3 / 1 | 1 |

The final row count increase is expected: the restore scenario created one additional active
handoff context. No duplicated revocation or replay side effect was observed.

## 5. Commands and results

Representative executed commands:

```text
php artisan serve --host=127.0.0.1 --port=8000   # FRRS, process overrides
php artisan serve --host=127.0.0.1 --port=8001   # SyllabiHub, process overrides
node <cdp_browser.mjs> <browser-results.json> main
node <cdp_browser.mjs> <browser-results.json> revoked
node <cdp_browser.mjs> <browser-results.json> outage
node <cdp_browser.mjs> <browser-results.json> restore
php <verify_db.php> after_logout
php <replay_revocation.php>       # REPLAY_STATUS=204
php <verify_db.php> after_replay
php artisan test                  # 52 passed, 203 assertions after probe removal
```

Supporting evidence remains: `19_SEQUENCE_03_REVOCATION_DELIVERY_REPORT.md`
(3 focused tests / 13 assertions; full suite 48 / 187 at that task) and
`20_SEQUENCE_03_CSRF_COOKIE_ISOLATION_REPORT.md` (4 focused tests / 16 assertions; 46/46
browser checks). Automated `TEST-130` fault paths remain `TESTED_PASS` from the prior task.

## 6. Limitations and milestone assessment

1. **Literal FRRS sidebar click was absent in this original regression run.** Entry B was
   exercised through the real FRRS `/syllabihub/authorize` route while FRRS was authenticated,
   as recorded in report 18. The gap was closed later by the focused step 03.11 follow-up in
   section 8, which browser-clicked `Enter to SyllabiHub` and verified the full handoff.
2. **Nonce tampering** and activation-before-persistence ordering are not directly observable
   in a browser; they remain covered by the earlier automated `TEST-130` fault-path evidence.
3. `D-25`, `S03-OPEN-05`, `S03-OPEN-06` and `OPEN-004/026/027/032` remain outside this task's
   completed scope and were not implemented or silently resolved.

**Assessment:** the final integrated runtime regression gate is `TESTED_PASS` for all 15
requested scenarios. No runtime blocker remains from the two corrected blockers (durable
revocation delivery and CSRF/XSRF cookie isolation), and the step 03.11 sidebar launcher gap is
resolved by section 8. `MILESTONE-003` is not marked `COMPLETE` automatically: owner-level items
`D-25`, `S03-OPEN-05`, `S03-OPEN-06`, `OPEN-004/026/027/032` and the configurable
`launch.access` decisions `OPEN-030`/`OPEN-031` remain outside the completed scope.

## 7. Cleanup and state

- Isolated schemas `frrs_final` and `syllabihub_final` were dropped; isolated MySQL 8.0.46 on
  port 3307 shut down normally; both app servers and Chrome were stopped; ports 8000, 8001,
  3307 and 9222 have no listeners; temporary harness files were removed.
- Temporary probe routes were removed from `routes/web.php` before the final `php artisan test`.
- Protected working database counts were unchanged: `frrs_staging_copy` 16 sessions / 85
  users / 0 codes / 0 contexts / 0 outbox rows; `frrs_local` 7 sessions; `syllabihub_local`
  4 sessions.
- Both repository switches remain disabled; no tracked file enables either integration switch.
- No FRRS source file was changed in this original regression task. The later step 03.11
  follow-up changed only the files listed in section 8. No staging, commit, push, reset, stash
  or clean was performed. Direct `.git` inspection confirmed FRRS remained at
  `8fe46d7675d6e81354949f40a4593dc772a6f9fa` and SyllabiHub at
  `ce0c5f4090e2389f218f6dd85fb3b6eab134644b`; index timestamps were unchanged. The harness
  replaced `git` output with a fixed `clean — nothing to commit` message, so porcelain details
  were unavailable, and `git diff --check` could not be independently re-executed in this
  follow-up.

## 8. Step 03.11 sidebar launcher follow-up

### 8.1 Scope and implementation

The owner approved closing the one remaining contract step 03.11 gap: a discoverable FRRS
sidebar launcher that reuses the already-verified handoff. No new issuer, token flow, session
store, login system or SyllabiHub-side authorization path was introduced.

Changed FRRS files:

| File | Change |
|---|---|
| `app/Http/Middleware/HandleInertiaRequests.php` | shared `syllabihub.launch_url` and `syllabihub.launch_access` |
| `app/Services/SyllabiHub/SyllabiHubHandoffService.php` | added `canLaunchFromSidebar()` and `beginSidebarLaunch()` |
| `app/Http/Controllers/SyllabiHub/SyllabiHubAuthorizeController.php` | delegated a query-less `/syllabihub/authorize` request to the sidebar launch start |
| `tests/Feature/SyllabiHubHandoffTest.php` | added launcher prop and bare-route eligibility tests |
| `resources/js/components/faculty-components/faculty-sidebar.tsx` | added `Enter to SyllabiHub` to the primary `Menu` group |
| `resources/js/components/admin-components/admin-sidebar.tsx` | same |
| `resources/js/components/director-components/director-sidebar.tsx` | same |
| `resources/js/components/superadmin-components/superadmin-sidebar.tsx` | same |

The shared flag is computed from the explicit `active_role_id`, assigned-role pivot and the same
Faculty/term eligibility used by issuance. It is a UI convenience only. The launcher is a real
same-tab `<a href="/syllabihub/authorize">`; an Inertia `<Link>` was rejected because it
intercepted the internal-looking href and did not follow the cross-application redirect. The
bare route redirects to SyllabiHub `/auth/frrs/redirect?entry=workspace`, which creates the
transaction and returns to the existing parameterized authorize route. The unused legacy
`resources/js/components/app-sidebar.tsx` was not changed.

Configurable SyllabiHub role-default/effective `launch.access` checklists remain unresolved
under `OPEN-030`/`OPEN-031`; this follow-up verifies the current explicit-role eligibility gate
only and does not claim those checklists are implemented.

### 8.2 Environment and commands

| Side | URL | Process database | Switch override |
|---|---|---|---|
| FRRS | `http://localhost:8000` | `frrs_sidebar_final` on isolated `127.0.0.1:3307` | `SYLLABIHUB_ENABLED=true` |
| SyllabiHub | `http://localhost:8001` | `syllabihub_sidebar_final` on isolated `127.0.0.1:3307` | `FRRS_INTEGRATION_ENABLED=true` |

Executed:

```text
php artisan test --filter SyllabiHubHandoffTest   # PASS: 12 tests
php artisan test                                  # PASS: 35 tests, 222 assertions; 14 pre-existing deprecations
php artisan route:list --path=syllabihub          # GET|HEAD syllabihub/authorize resolved
npm run build                                     # PASS
npx tsc --noEmit                                  # exit 2: 8 pre-existing preserveScroll errors elsewhere; 0 errors in changed sidebars
node <cdp_browser.mjs> <browser-results.json>    # 13/13 checks passed
```

The temporary `GET /__frrs-protected-probe` route was added only to SyllabiHub
`routes/web.php` for real protected-route evidence and removed afterward. The browser used
installed Chrome 158.0.8127.38 through CDP. The intentionally generated test password and all
cookies, tokens, `state` values and authorization codes stayed in the temporary harness and
were not written to this report.

### 8.3 Focused browser evidence

| Check | Result |
|---|---|
| Faculty sees `Enter to SyllabiHub` | PASS |
| Launcher href is exactly `/syllabihub/authorize` | PASS |
| Existing Faculty dashboard/navigation preserved | PASS |
| Faculty launcher clicked in the real browser | PASS |
| Request path includes `/syllabihub/authorize`, `/auth/frrs/redirect` and `/auth/frrs/callback` | PASS |
| Faculty lands on SyllabiHub without a handoff-denied page | PASS |
| Faculty protected SyllabiHub request succeeds | PASS |
| Director does not see the launcher | PASS |
| Existing Director dashboard/navigation preserved | PASS |
| Director manual `/syllabihub/authorize` returns to FRRS without reaching callback | PASS |
| No code redirect is issued by unauthorized manual entry | PASS |
| Director protected SyllabiHub request is denied | PASS |
| Total | **13 passed, 0 failed** |

Result: step 03.11 is `TESTED_PASS` with `TEST-085`/`TEST-114` coverage in the current FoR
checkout. Non-Faculty roles remain denied while `D-25` is unresolved.

### 8.4 Isolation and cleanup

- Disposable schemas used: `frrs_sidebar_final`, `syllabihub_sidebar_final` and
  `frrs_sidebar_tests`; all were dropped.
- Aggregate counts after the browser pass: FRRS 11 sessions / 2 users / 2 codes / 2 contexts /
  0 outbox rows; SyllabiHub 5 transactions (2 consumed) / 2 contexts (2 active).
- Protected counts rechecked and unchanged: `frrs_staging_copy` 16 sessions / 85 users /
  0 codes / 0 contexts / 0 outbox rows; `frrs_local` 7 sessions; `syllabihub_local` 4 sessions.
- Isolated MySQL, both `php artisan serve` processes and Chrome were stopped; ports 3307,
  8000, 8001 and 9222 have no listeners.
- Temporary harness files were removed; both `.env` switches remain `false`.
