---
title: "Sequence 02.1 Verification Record - Foundation and Roadmap Gate"
status: "CONFIRMED"
phase: "FoR foundation"
reviewed: "2026-11-30"
sources:
  - "User authorization for Sequence 02.1, 2026-11-30"
  - "Executed MySQL testing-database setup and test-suite verification by the project owner, 2026-11-30"
  - "08_SEQUENCE_02_INSTALLATION_RECORD.md"
  - "10_TESTING_DATABASE_SETUP.md"
  - "11_SESSION_AND_COOKIE_ISOLATION_BASELINE.md"
  - "12_SEQUENCE_03_STAGE_2_HANDOFF_CONTRACT.md"
related:
  - "../../AGENTS.md"
  - "../../00_START_HERE.md"
  - "../../10_ROADMAP_AND_HANDOVER/01_IMPLEMENTATION_ROADMAP.md"
  - "../../02_GOVERNANCE_AND_DECISIONS/04_OPEN_QUESTIONS_RISKS_AND_UNVERIFIED_ITEMS.md"
---

# Sequence 02.1 Verification Record

> **Historical record (`DEC-126`).** Documents the AI-baseline verification. Binding facts (MySQL-only testing, `syllabihub_test` isolation, CSRF collision, FRRS cookie-logging leak) are carried into current documents and the rebuild plan.

Sequence 02.1 was a verification and preparation task. It changed **no** FRRS file, ran no
destructive database operation, updated no approved decision, and implemented no authentication
integration. This record captures what was actually executed and what remains open.

The testing database, its dedicated account and the local `.env.testing` were subsequently
created and verified by the project owner on the same date. Sections 4, 5, 7, 12 and 13 record
those executed results and keep the earlier pre-setup state as history.

## 1. Documents reviewed before acting

`AGENTS.md`, `00_START_HERE.md`, `02_GOVERNANCE_AND_DECISIONS/02_APPROVED_DECISION_BASELINE.md`,
`10_ROADMAP_AND_HANDOVER/01_IMPLEMENTATION_ROADMAP.md`,
`10_ROADMAP_AND_HANDOVER/02_FUNDAMENTALS_OF_RESEARCH_DELIVERY_PLAN.md`,
`03_REQUIREMENTS_AND_WORKFLOWS/06_PHASE_ACCEPTANCE_CRITERIA.md`,
`09_DEVELOPMENT_OPERATIONS/01_LOCAL_DEVELOPMENT_SETUP.md`,
`05_TECHNICAL_DESIGN/09_CONFIGURATION_AND_LOCAL_ENVIRONMENT.md`,
`08_TESTING_AND_QUALITY/01_TEST_STRATEGY.md`,
`08_TESTING_AND_QUALITY/03_AUTHENTICATION_AND_FRRS_INTEGRATION_TESTS.md`,
`02_GOVERNANCE_AND_DECISIONS/04_OPEN_QUESTIONS_RISKS_AND_UNVERIFIED_ITEMS.md`, plus
`04_SYSTEM_ARCHITECTURE/05_AUTHENTICATION_HANDOFF_DESIGN.md`,
`06_SESSION_LOGOUT_AND_REVOCATION.md`, `09_DEVELOPMENT_OPERATIONS/03_OPENCODE_WORKFLOW_AND_REPORTING.md`,
`08_SEQUENCE_02_INSTALLATION_RECORD.md` and `10_ROADMAP_AND_HANDOVER/05_RELEASE_AND_MILESTONE_LOG.md`.

## 2. Verified runtime inventory (executed 2026-11-30)

| Component | Verified value | Status |
|---|---|---|
| PHP | 8.5.12 CLI, NTS, VC++ 2022 x64, `C:\PHP\php.exe` | `TESTED_PASS` |
| PHP extensions | `curl`, `fileinfo`, `gd`, `intl`, `mbstring`, `mysqlnd`, `openssl`, `PDO`, `pdo_mysql`, `zip` present; **`pdo_sqlite` absent** | `TESTED_PASS` |
| PDO drivers | `PDO::getAvailableDrivers()` returns only `mysql` | `TESTED_PASS` |
| Composer | 2.11.1 (not updated - section 5 of the instruction) | `TESTED_PASS` |
| Node.js / npm | v26.13.0 / 11.20.0 | `TESTED_PASS` |
| Laravel | 13.44.1 (`php artisan --version`) | `TESTED_PASS` |
| MySQL | 8.0.46 on `127.0.0.1:3306` | `TESTED_PASS` |
| Vite | 8.4.0 | `TESTED_PASS` |

## 3. Laravel project verification

| Check | Result |
|---|---|
| `composer.json` constraints | `php ^8.3`, `laravel/framework ^13.17`, `laravel/tinker ^3.0`; dev: `phpunit ^12.5.12`, `laravel/pint ^1.27`, `laravel/pao`, `mockery/mockery`, `fakerphp/faker` |
| `package.json` | `vite ^8.0.0`, `laravel-vite-plugin ^3.1`, `concurrently ^10.0.3`; no Tailwind |
| `.npmrc` | `ignore-scripts=true`, `audit=true` |
| `vite.config.js` | Standard Laravel plugin, inputs `resources/css/app.css`, `resources/js/app.js` |
| Frontend build | `npm run build` → `TESTED_PASS` (3 modules, manifest + 2 assets in 86 ms) |
| Routes | `routes/web.php` contains a single `GET /` returning `view('welcome')` |
| Middleware | `bootstrap/app.php` `withMiddleware()` is empty - framework defaults only |
| Migrations | 3 scaffold migrations, all `Ran` in batch 1 |
| Migrated tables | `users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `migrations` |
| Test suite (after the testing database was created) | `php artisan test` → 9 passed, 23 assertions; see section 7 |
| Code style | `vendor\bin\pint --test` → `TESTED_PASS` |

## 4. Database verification

### 4.1 Development database (unchanged)

| Check | Result |
|---|---|
| Default connection | `mysql` |
| Connected database | `syllabihub_local` |
| Server version | 8.0.46 |
| Schemas visible to the application account before the testing schema existed | `syllabihub_local`, `information_schema`, `performance_schema` |
| Application account grants | `USAGE ON *.*` + `ALL PRIVILEGES ON syllabihub_local.*` only |
| FRRS schemas visible | **No** - correctly isolated from the SyllabiHub account |
| Scaffold migrations after the testing setup | The three original migrations remained `Ran` in Batch 1: `create_users_table`, `create_cache_table`, `create_jobs_table` |
| Migration-related commands on `syllabihub_local` | Only the read-only `php artisan migrate:status` command was executed. No schema-changing migration operation, `migrate:fresh`, `db:wipe`, truncation, or other destructive operation was executed |

### 4.2 Testing database (created and verified 2026-11-30)

The testing schema and account were created by the project owner in MySQL Workbench through the
local administrative connection, following `10_TESTING_DATABASE_SETUP.md` section 4.

| Check | Verified result |
|---|---|
| Schema `syllabihub_test` | Created; character set `utf8mb4`, collation `utf8mb4_unicode_ci` |
| Account `syllabihub_test`@`127.0.0.1` | Created successfully |
| Privileges | `SELECT`, `INSERT`, `UPDATE`, `DELETE`, `CREATE`, `DROP`, `ALTER`, `INDEX`, `REFERENCES` - exclusively on `syllabihub_test` |
| `partial_revokes` | `OFF` (`0`) |
| Grant escaping | The `GRANT` statement used the escaped database underscore |
| `SHOW GRANTS` | Confirmed `USAGE ON *.*` plus the intended scoped grant only |
| Grants on `syllabihub_local` | None |
| Grants on `frrs_local` / `frrs_staging_copy` | None |
| Pre-setup state (historical) | Before the administrative script, `syllabihub_test` did not exist and the application account held no `CREATE` privilege on `*.*` |

SyllabiHub database isolation is confirmed in both directions: the application account cannot see
or touch an FRRS database, and the testing account holds privileges on `syllabihub_test` only.

## 5. `.env` and `.env.example` handling

| Check | Result |
|---|---|
| `.env` tracked by Git | No - ignored by `.gitignore:7` |
| `.env.example` tracked | Yes, no secret values |
| `.env` values | Not displayed. Key names and non-secret values were read; `APP_KEY`, `DB_USERNAME`, `DB_PASSWORD` and other secrets were redacted |
| `APP_NAME` / `APP_ENV` / `APP_URL` | `SyllabiHub` / `local` / `http://localhost:8001` |
| `DB_CONNECTION` / `DB_DATABASE` | `mysql` / `syllabihub_local` |
| `SESSION_DRIVER` / `SESSION_COOKIE` | `database` / `SYLLABIHUB_SESSION` |
| `MAIL_MAILER` | `log` |
| `FILESYSTEM_DISK` | `local` |
| AWS / Redis / IDP values | Not configured (empty or defaults) |
| `.env.testing` | Created locally from `.env.testing.example`; `php artisan key:generate --env=testing` completed; confirmed ignored by the `.env.*` rule; no password or `APP_KEY` value is recorded |

## 6. Session and CSRF configuration

Session cookie names are correctly distinct (`frrs-session` vs `SYLLABIHUB_SESSION`), but the
framework default `XSRF-TOKEN` cookie collides across both applications on `localhost`.
Full evidence and consequences: `11_SESSION_AND_COOKIE_ISOLATION_BASELINE.md`. This is
`OPEN-029` and is a Stage 2 prerequisite.

## 7. Testing database strategy

`phpunit.xml` shipped with SQLite defaults that cannot work here. It now forces
`DB_CONNECTION=mysql` and `DB_DATABASE=syllabihub_test`; `tests/TestCase.php` fails closed before
any database-refreshing trait runs; `tests/Feature/TestingDatabaseSafetyTest.php` proves the live
connection identity and account isolation. Setup steps and the administrative SQL are in
`10_TESTING_DATABASE_SETUP.md`.

**Executed run 1 - before the testing schema existed (historical).** `php artisan test` →
6 passed, 3 errors. The three errors were the `TestingDatabaseSafetyTest` connection cases
(`SQLSTATE[HY000] [1044] Access denied ... to database 'syllabihub_test'`), which was the intended
fail-closed behaviour while the schema did not exist. The four guard cases
(`syllabihub_local`, `frrs_staging_copy`, an arbitrary name, and a SQLite driver) rejected as
designed. Recorded at the time as `TESTED_FAIL` with a known cause, not a defect.

**Executed run 2 - after the schema, account and `.env.testing` were created (2026-11-30).**

| Command | Executed result |
|---|---|
| `php artisan test --filter=TestingDatabaseSafetyTest` | **7 passed, 21 assertions**, zero failures, zero errors |
| `php artisan test` | **9 passed, 23 assertions**, zero failures, zero errors |

Full suite breakdown: Unit `ExampleTest` 1 passed, Feature `ExampleTest` 1 passed,
`TestingDatabaseSafetyTest` 7 passed.

The seven safety cases, all executed: the suite uses the dedicated testing database; the testing
account cannot read the development database; the testing account cannot read an FRRS database;
the guard rejects the development database; the guard rejects any unapproved database; the guard
rejects an FRRS database; the guard rejects a SQLite driver.

**Executed verification - development migrations.** The three original scaffold migrations were
still `Ran` in Batch 1 (`create_users_table`, `create_cache_table`, `create_jobs_table`), as
reported by `php artisan migrate:status` against the normal development environment. Only those
three migrations were verified. No full table-set comparison against a pre-setup snapshot was
performed. Only the read-only `php artisan migrate:status` command was executed. No
schema-changing migration operation, `migrate:fresh`, `db:wipe`, truncation, or other destructive
operation was executed against `syllabihub_local`.

## 8. Git state

| Item | Value |
|---|---|
| Branch | `main`, tracking `origin/main` |
| Commit before this sequence | `ce0c5f4` - `chore: scaffold Laravel application and configure local environment` |
| Previous commit | `ceff680` - `docs: initialize SyllabiHub handoff and project baseline` |
| Remote | `origin` → `https://github.com/hez3012/SyllabiHub.git` |
| Ahead / behind | 0 / 0 |
| Working tree before this sequence | Clean |
| `gh` CLI | Not installed on `PATH`; the remote is already configured and in sync, so no remote action was needed |

## 9. FRRS read-only re-verification

| Check | Result |
|---|---|
| Path | `C:\Laravel-Projects\FRRS` |
| Branch / commit | `syllabihub-integration` / `8fe46d7` - identical to the reviewed snapshot |
| Working tree | Clean |
| Remote | `origin` → `https://github.com/hez3012/FRRS.git` only |
| Handoff route/controller/config | **Absent** (zero `syllabihub` matches in `app`, `routes`, `resources`, `config`) |
| `APP_URL` | `http://localhost` - no port |
| Session cookie | `frrs-session` (derived) |
| Role keys | `superadmin`, `admin`, `director`, `faculty` |
| Logout cookie handling | Clears `XSRF-TOKEN`, `just_logged_out`, `op_access_token`, `op_refresh_token`, `oauth_state` |
| Logout logging | Logs `$request->cookies->all()` - cross-app cookie leak |

No FRRS file was modified and no FRRS database was queried.

## 10. Roadmap reconciliation

Sequence 01, 01.1 and 02 correspond to roadmap Stages 0-1. The next major sequence must be
**Stage 2 (FRRS source inspection and secure local authentication handoff)**, not Stage 3.
Stage 3 UI work (homepage, navigation, shell) stays blocked until Stage 2 is accepted. Sequence
03 is therefore the Stage 2 delivery batch, planned in
`12_SEQUENCE_03_STAGE_2_HANDOFF_CONTRACT.md`.

## 11. Files created or changed in this sequence

| File | Type |
|---|---|
| `phpunit.xml` | changed - MySQL/`syllabihub_test`, forced |
| `tests/TestCase.php` | changed - fail-closed database guard |
| `tests/Feature/TestingDatabaseSafetyTest.php` | new |
| `.env.testing.example` | new - repository template, not ignored (`.env.testing` stays ignored) |
| `.gitignore` | changed - allow the testing template |
| `09_DEVELOPMENT_OPERATIONS/10_TESTING_DATABASE_SETUP.md` | new |
| `09_DEVELOPMENT_OPERATIONS/11_SESSION_AND_COOKIE_ISOLATION_BASELINE.md` | new |
| `09_DEVELOPMENT_OPERATIONS/12_SEQUENCE_03_STAGE_2_HANDOFF_CONTRACT.md` | new |
| `09_DEVELOPMENT_OPERATIONS/09_SEQUENCE_02_1_VERIFICATION_RECORD.md` | new - this record |
| `10_ROADMAP_AND_HANDOVER/05_RELEASE_AND_MILESTONE_LOG.md` | changed - MILESTONE-002/003 status and evidence only |

No approved decision, requirement, architecture or traceability document was edited.

## 12. Status summary

| Item | Status |
|---|---|
| Sequence 02 setup re-verified (PHP, Composer, Node, Laravel, MySQL, Vite, Pint, Git) | `TESTED_PASS` |
| SyllabiHub database isolation | `TESTED_PASS` |
| `.env` handling and secret hygiene | `TESTED_PASS` |
| Session cookie name separation | `TESTED_PASS` |
| `XSRF-TOKEN` collision across apps | `CONFIRMED` - unresolved (`OPEN-029`) |
| FRRS cookie logging leak | `CONFIRMED` - unresolved, needs approval to fix |
| FRRS `APP_URL` port | `CONFIRMED` - unresolved (`DEC-047`) |
| SQLite test defaults replaced | `TESTED_PASS` - the suite executes against `syllabihub_test` |
| Test database guard and safety test | `TESTED_PASS` - 7 passed, 21 assertions, zero failures/errors |
| Full automated suite | `TESTED_PASS` - 9 passed, 23 assertions, zero failures/errors |
| `syllabihub_test` schema and account | `TESTED_PASS` - created and verified: `utf8mb4` / `utf8mb4_unicode_ci`, scoped grants only, `partial_revokes` `OFF` |
| Local `.env.testing` | `TESTED_PASS` - created, key generated, password set locally, ignored by Git |
| Development migrations after testing setup | `TESTED_PASS` - three scaffold migrations remained `Ran` in Batch 1; only the read-only `php artisan migrate:status` command was executed, with no schema-changing or destructive operation |
| FRRS authentication handoff | `BLOCKED_ON_CONTRACT_APPROVAL` - nothing implemented |
| Composer update | `NOT_EXECUTED` by instruction |
| Browser cookie/CSRF reproduction | `NOT_EXECUTED` - manual steps supplied |
| FRRS runtime `Set-Cookie` observation | `NOT_EXECUTED` deliberately, to protect the active session |

## 13. User actions

Completed on 2026-11-30:

1. The administrative SQL in `10_TESTING_DATABASE_SETUP.md` section 4 was executed in MySQL
   Workbench through the local `root` connection, not the FRRS connection.
2. `.env.testing` was created from `.env.testing.example`, its key was generated, and the testing
   password was entered locally.
3. `php artisan test` was re-run: 9 passed, 23 assertions, zero failures and zero errors.

Still outstanding:

4. Review and answer decisions `D-01`-`D-13` in
   `12_SEQUENCE_03_STAGE_2_HANDOFF_CONTRACT.md` section 10.
5. Optionally perform the manual cookie reproduction steps in
   `11_SESSION_AND_COOKIE_ISOLATION_BASELINE.md` section 6 (this ends the active FRRS session).
