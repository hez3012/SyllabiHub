---
title: "Sequence 02 Installation Record - Laravel Application and Local Environment"
status: "CONFIRMED"
phase: "FoR foundation"
reviewed: "2026-11-30"
sources:
  - "User authorization for Sequence 02, 2026-11-30"
  - "01_LOCAL_DEVELOPMENT_SETUP.md"
  - "05_TECHNICAL_DESIGN/01_TECH_STACK_AND_VERSION_POLICY.md"
  - "05_TECHNICAL_DESIGN/05_DATABASE_AND_MIGRATION_STRATEGY.md"
  - "05_TECHNICAL_DESIGN/09_CONFIGURATION_AND_LOCAL_ENVIRONMENT.md"
related:
  - "07_PROJECT_BOOTSTRAP_AND_REPOSITORY_SETUP.md"
  - "../../AGENTS.md"
  - "../../05_TECHNICAL_DESIGN/03_FRONTEND_ARCHITECTURE.md"
  - "../../04_SYSTEM_ARCHITECTURE/06_SESSION_LOGOUT_AND_REVOCATION.md"
---

# Sequence 02 Installation Record

> **Historical record (`DEC-126`).** This documents the AI-built baseline scaffold. Binding environment facts (versions, database name, cookie, ports) are carried in the current technical documents; the rest is reference only.

This record captures the executed Sequence 02 installation, the verified runtime
inventory, the technical decisions taken inside already-approved direction, and the
items that remain open. It adds facts; it does not change any approved decision.

## 1. Verified runtime inventory

Verified locally on 2026-11-30 on the development workstation.

| Component | Verified value |
|---|---|
| PHP | 8.5.12 (cli), NTS, Visual C++ 2022 x64 |
| Loaded php.ini | `C:\PHP\php.ini` |
| PHP extensions present | `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `intl`, `json`, `mbstring`, `openssl`, `pcre`, `PDO`, `pdo_mysql`, `Phar`, `session`, `SimpleXML`, `tokenizer`, `xml`, `zip`, `zlib` |
| Composer | 2.11.1 (latest stable is 2.11.3; not updated - no approval requested) |
| Node.js | v26.13.0 |
| npm | 11.20.0 |
| MySQL Server | 8.0.46, service `MySQL80` running, `127.0.0.1:3306` |
| MySQL client | `C:\Program Files\MySQL\MySQL Server 8.0\bin\mysql.exe` (not on `PATH`) |

`pdo_sqlite` is **not** loaded. PHPUnit therefore runs without database access; the
default scaffold tests do not touch a database.

## 2. Compatibility finding

`05_TECHNICAL_DESIGN/01_TECH_STACK_AND_VERSION_POLICY.md` does not pin a Laravel
release; it requires verification against the current environment. Latest stable at
installation time was Laravel 13.44.1, requiring PHP `^8.3`. PHP 8.5.12 satisfies
that constraint, so no approved decision was contradicted.

**Decision:** Laravel 13.44.1 with the Laravel 13 application skeleton
(`laravel/laravel` v13.11.0). Tinker 3 is included. The version is recorded here so a
later upgrade is a deliberate act, not a silent drift.

## 3. Installation method

`composer create-project laravel/laravel` was executed in a temporary directory and
its output copied into the existing project root, so that `README.md`, `AGENTS.md`,
`.gitignore`, the 106 Handoff v2 Markdown documents and the Sequence 01 commit history
were not overwritten. The scaffold's `.env` and `database/database.sqlite` were
excluded, and its generated `CLAUDE.md` was removed.

Result: `git diff` against the committed documentation tree showed **no documentation
changes**.

## 4. Deliberate deviations from the stock skeleton

| Change | Reason |
|---|---|
| Removed Tailwind (`resources/css/app.css`, `package.json`) | `AGENTS.md` §6 forbids Tailwind for SyllabiHub without new approval; approved UI direction is Blade + Bootstrap + vanilla CSS + Alpine.js + Livewire |
| Replaced the stock welcome page | Removed Tailwind-dependent markup and framework marketing content; replaced with a minimal environment status page. No product UI, navigation, login or dashboard is implemented |
| `composer.json` name/description | `syllabihub/app`, "SyllabiHub - centralized syllabus management system for PUP-Taguig." |
| `APP_URL=http://localhost:8001` | User-confirmed local run arrangement (`AGENTS.md` §4) |
| `SESSION_COOKIE=SYLLABIHUB_SESSION` | Distinct cookie name required because FRRS and SyllabiHub share the `localhost` cookie host (`AGENTS.md` §4) |

## 5. Local environment configuration

`.env` exists locally only and is ignored by Git. `.env.example` is tracked and
contains no secret values.

| Setting | Value |
|---|---|
| `APP_NAME` | `SyllabiHub` |
| `APP_ENV` / `APP_DEBUG` | `local` / `true` |
| `APP_URL` | `http://localhost:8001` |
| `APP_KEY` | Generated uniquely for SyllabiHub |
| `DB_CONNECTION` | `mysql` |
| `DB_HOST` / `DB_PORT` | `127.0.0.1` / `3306` |
| `DB_DATABASE` | `syllabihub_local` |
| `DB_USERNAME` | `syllabihub` |
| `DB_PASSWORD` | Randomly generated; stored only in the ignored `.env` |
| `SESSION_DRIVER` | `database` |
| `SESSION_COOKIE` | `SYLLABIHUB_SESSION` |
| `CACHE_STORE` / `QUEUE_CONNECTION` | `database` / `database` |
| `MAIL_MAILER` | `log` (no external SMTP) |
| `FILESYSTEM_DISK` | `local` |

No AWS, Redis, IDP, FRRS or production credential was configured or contacted.

## 6. Database bootstrap

The dedicated database was created with a one-time script executed by the project
owner as a MySQL administrator in MySQL Workbench (`MySQL80 - Local`, user `root`):

- Database `syllabihub_local`, `utf8mb4` / `utf8mb4_unicode_ci`.
- Application user `syllabihub` at `localhost` and `127.0.0.1`, least privilege limited
  to `syllabihub_local.*`.
- The FRRS databases `frrs_staging_copy` and `frrs_local` were not created, altered or
  queried. The `FRRS Local` Workbench connection was not used.

Migrations executed: `0001_01_01_000000_create_users_table`,
`0001_01_01_000001_create_cache_table`, `0001_01_01_000002_create_jobs_table`
(all batch 1). Resulting tables: `users`, `password_reset_tokens`, `sessions`,
`cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `migrations`.

The stock `users` table is the framework default. No SyllabiHub identity, RBAC,
maintenance, audit or syllabus schema has been designed or created; those belong to
later approved sequences.

## 7. Verification evidence (executed 2026-11-30)

| Check | Command | Result |
|---|---|---|
| Frontend build | `npm run build` | `TESTED_PASS` - Vite 8.4.0, manifest and assets emitted |
| Automated tests | `php artisan test` | `TESTED_PASS` - 2 tests, 2 assertions |
| Code style | `vendor\bin\pint --test` | `TESTED_PASS` |
| Composer manifest | `composer validate` | `TESTED_PASS` |
| Dependency advisories | `composer audit` | No advisories reported |
| Migrations | `php artisan migrate --force` | `TESTED_PASS` - 3 migrations, all `Ran` |
| Migration state | `php artisan migrate:status` | All three `Ran` in batch 1 |
| HTTP health | `php artisan serve --port=8001` then `GET /up` | `TESTED_PASS` - HTTP 200 |
| Homepage render | `GET /` | `TESTED_PASS` - HTTP 200, expected title and version |
| Database session driver | `GET /` then `sessions` row count | `TESTED_PASS` - 1 row written |
| Route inventory | `php artisan route:list` | 4 routes: `/`, storage read/write, `/up` |
| Ports | 8000 / 8001 before start | Both free |
| Ignore rules | `git check-ignore` | `.env`, `vendor/`, `node_modules/`, `public/build/` ignored |

## 8. Remaining open items and limits

- `OPEN-004/027/029/030/031/032/034/035` remain open as recorded elsewhere; none block
  a scaffold.
- CSRF/cookie isolation verification for SyllabiHub (`OPEN-029`, `TEST-068`) is not yet
  performed. The session cookie name is set; CSRF token transport behavior is
  unverified until the authentication sequence.
- Composer 2.11.1 is one patch release behind. Updating Composer is an environment
  change, not a project change, and was not performed.
- `pdo_sqlite` is absent, so database-backed tests must use MySQL. A testing database
  and test-database policy are not yet decided.
- The FRRS-to-SyllabiHub handoff, RBAC, maintenance, audit trail, Umo Editor and
  syllabus features are **not** implemented in this sequence and remain pending
  approval of their own technical contracts.
- Local mail uses the `log` transport only; no mail delivery was tested.
