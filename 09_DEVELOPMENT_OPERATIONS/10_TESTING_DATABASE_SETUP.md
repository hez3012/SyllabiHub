---
title: "Testing Database Setup - MySQL Strategy"
status: "CONFIRMED"
phase: "FoR foundation"
reviewed: "2026-11-30"
sources:
  - "Sequence 02.1 instruction, 2026-11-30"
  - "Executed MySQL testing-database setup and verification by the project owner, 2026-11-30"
  - "08_SEQUENCE_02_INSTALLATION_RECORD.md"
  - "01_LOCAL_DEVELOPMENT_SETUP.md"
  - "05_TECHNICAL_DESIGN/09_CONFIGURATION_AND_LOCAL_ENVIRONMENT.md"
  - "08_TESTING_AND_QUALITY/01_TEST_STRATEGY.md"
related:
  - "02_GIT_BRANCHING_AND_CHANGE_WORKFLOW.md"
  - "06_BACKUP_RESTORE_AND_RECOVERY.md"
  - "../../07_SECURITY_AND_PRIVACY/03_SECRETS_AND_CREDENTIAL_HANDLING.md"
  - "../../02_GOVERNANCE_AND_DECISIONS/04_OPEN_QUESTIONS_RISKS_AND_UNVERIFIED_ITEMS.md"
---

# Testing Database Setup

> **Historical record (`DEC-126`).** Documents the AI-baseline testing setup. The rebuild uses `syllabihub_fresh_test` (`DEC-127`) with the same MySQL-only, fail-closed pattern.

## 1. Why MySQL and not SQLite

| Fact | Verified state |
|---|---|
| `pdo_sqlite` | **Not installed** on this workstation (`PDO::getAvailableDrivers()` returns only `mysql`) |
| Laravel scaffold `phpunit.xml` | Shipped with `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:` |
| Result before this sequence | Any database-backed test would abort with `PDOException: could not find driver`; the two stock tests passed only because they never query the database |

Automated tests therefore use a **separate MySQL database**, `syllabihub_test`, while normal
development keeps using `syllabihub_local`. SQLite is not used at all: it would also hide
database-isolation mistakes, because an in-memory database can never point at the wrong server.

## 2. Verified state on 2026-11-30 (before any change)

| Check | Result |
|---|---|
| MySQL server | 8.0.46 on `127.0.0.1:3306` |
| Application account | `syllabihub`@`127.0.0.1`, `USAGE` on `*.*` plus `ALL PRIVILEGES` on `syllabihub_local.*` only |
| Visible schemas for that account | `syllabihub_local` (plus `information_schema`, `performance_schema`) |
| `syllabihub_test` | **Does not exist** |
| Can the application account create it? | **No** - it holds no `CREATE` privilege on `*.*` |
| FRRS databases | Not visible to the SyllabiHub account (correctly isolated) |

Creating the database and its account required an administrative connection. That was a
**user action in MySQL Workbench**, completed by the project owner on 2026-11-30 (section 4.1).
The automated agent did not use `root`, did not use the FRRS Workbench connection and did not
touch any FRRS database.

## 3. What was changed in the repository

| File | Change |
|---|---|
| `phpunit.xml` | `DB_CONNECTION=mysql` and `DB_DATABASE=syllabihub_test` are now **forced** (`force="true"`), replacing the SQLite in-memory defaults; `DB_URL` is forced empty so a stray `DB_URL` cannot override them |
| `tests/TestCase.php` | Fail-closed guard that runs **before** `RefreshDatabase`/`DatabaseMigrations`/`DatabaseTruncation` can migrate or drop anything |
| `tests/Feature/TestingDatabaseSafetyTest.php` | Proves the live connection is `syllabihub_test` and that the account cannot read `syllabihub_local` or an FRRS database |
| `.env.testing.example` | Repository template for the local, ignored `.env.testing` |
| `.gitignore` | Added `!.env.testing.example`, which makes the template eligible to be tracked by Git; the template is not ignored but remains untracked in the current working tree, while `.env.testing` stays ignored |

The guard rejects a run when any of these is true:

- `APP_ENV` is not `testing`;
- the default driver is not `mysql`;
- the database name is not exactly `syllabihub_test`;
- the database name is `syllabihub_local`, `frrs_local`, `frrs_staging_copy`, or contains `frrs`.

Because `phpunit.xml` forces the database name, `.env`, `.env.testing` or the calling shell
cannot redirect the suite to the development or FRRS database.

## 4. SQL executed in MySQL Workbench (completed 2026-11-30)

The project owner executed these statements **separately, one at a time**, in MySQL Workbench
through the **administrative local connection** (`MySQL80 - Local`, user `root`) - not the
`FRRS Local` connection. They were not run as one combined script.

The password placeholder `REPLACE_WITH_A_LONG_RANDOM_TEST_PASSWORD` appeared **only** in the
`CREATE USER` statement. It was replaced locally with the generated password. That actual
password is stored in the local, Git-ignored `.env.testing` file, which supplies Laravel's
testing database connection; its value is not reproduced in this documentation or in any
tracked project file.

The password was generated locally, for example with:

```powershell
php -r "echo bin2hex(random_bytes(24)), PHP_EOL;"
```

It was never pasted into chat, documentation, Git or a terminal transcript.

The historical read-only pre-check, and the statements that were actually executed, follow.

**Historical pre-check (read-only).** Before creating anything, this confirmed the existing
schema names:

```sql
SELECT SCHEMA_NAME
FROM information_schema.SCHEMATA
WHERE SCHEMA_NAME IN ('syllabihub_local', 'syllabihub_test', 'frrs_local', 'frrs_staging_copy');
```

**1. Create the dedicated testing schema**, matching the application charset/collation:

```sql
CREATE DATABASE `syllabihub_test`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
```

**2. Create the dedicated least-privilege testing account**, using the same host form as the
application user:

```sql
CREATE USER 'syllabihub_test'@'127.0.0.1'
    IDENTIFIED BY 'REPLACE_WITH_A_LONG_RANDOM_TEST_PASSWORD';
```

**3. Grant privileges on the testing schema only.** DDL rights are required because migrations
and `RefreshDatabase` create, alter and drop tables inside `syllabihub_test`; no privilege was
granted on any other schema. The database name uses the escaped underscore exactly as executed:

```sql
GRANT SELECT, INSERT, UPDATE, DELETE,
      CREATE, DROP, ALTER, INDEX, REFERENCES
    ON `syllabihub\_test`.*
    TO 'syllabihub_test'@'127.0.0.1';
```

**Read-only verification, executed separately.** Schema inspection:

```sql
SELECT SCHEMA_NAME, DEFAULT_CHARACTER_SET_NAME, DEFAULT_COLLATION_NAME
FROM information_schema.SCHEMATA
WHERE SCHEMA_NAME IN ('syllabihub_local', 'syllabihub_test');
```

Grant inspection:

```sql
SHOW GRANTS FOR 'syllabihub_test'@'127.0.0.1';
```

`SHOW GRANTS` returned only `USAGE ON *.*` plus the `syllabihub_test.*` grant. No `frrs_*` or
`syllabihub_local` privilege appeared.

### 4.1 Executed result (verified)

| Item | Verified result |
|---|---|
| MySQL server | 8.0.46, local port 3306 |
| Schema | `syllabihub_test` created |
| Character set | `utf8mb4` |
| Collation | `utf8mb4_unicode_ci` |
| Account | `syllabihub_test`@`127.0.0.1` created successfully |
| Privileges granted | `SELECT`, `INSERT`, `UPDATE`, `DELETE`, `CREATE`, `DROP`, `ALTER`, `INDEX`, `REFERENCES` - exclusively on `syllabihub_test` |
| `partial_revokes` | `OFF` (`0`) |
| Grant escaping | The `GRANT` statement used the escaped database underscore |
| `SHOW GRANTS` | Confirmed `USAGE ON *.*` plus the intended scoped grant only |
| Grants on `syllabihub_local` | None |
| Grants on `frrs_local` / `frrs_staging_copy` | None |

The executed grant list matches the statements above. `CREATE TEMPORARY TABLES` and `LOCK TABLES`
were deliberately not granted: the scaffold migrations and the current test suite do not require
them. If a future test needs temporary tables or explicit table locks, the grant must be extended
deliberately and re-verified, not assumed.

## 5. Local `.env.testing` (completed, never committed)

Executed on 2026-11-30:

```powershell
Copy-Item .env.testing.example .env.testing
php artisan key:generate --env=testing
```

`.env.testing` was then edited locally to set:

- `DB_PASSWORD` to the password chosen in section 4 - configured locally in `.env.testing`, which
  is ignored by Git;
- `DB_DATABASE=syllabihub_test` and `DB_USERNAME=syllabihub_test` left unchanged.

| Check | Verified result |
|---|---|
| `php artisan key:generate --env=testing` | Completed successfully; the generated `APP_KEY` lives only in the local, ignored `.env.testing` |
| `git check-ignore -v .env.testing` | Confirmed ignored by the `.env.*` rule |
| `DB_PASSWORD` | Configured locally in `.env.testing`, which is ignored by Git; the actual password value is not reproduced in this document, in `.env.testing.example`, or in any tracked file |

No secret value (password, `APP_KEY` or otherwise) is reproduced in this record,
`.env.testing.example` or any tracked file.

## 6. Verification commands and executed results

All commands below were executed on 2026-11-30 after the schema, account and `.env.testing` were
in place.

| Check | Command | Executed result |
|---|---|---|
| Template is not ignored, real file is ignored | `git check-ignore -v .env.testing` | Ignored by the `.env.*` rule; `.env.testing.example` remains a normal, non-ignored but currently untracked file |
| Focused safety suite | `php artisan test --filter=TestingDatabaseSafetyTest` | **7 passed (21 assertions)**, zero failures, zero errors |
| Full suite | `php artisan test` | **9 passed (23 assertions)**, zero failures, zero errors |
| Development migrations | `php artisan migrate:status` (normal `.env`) | The three scaffold migrations remained `Ran` in Batch 1: `create_users_table`, `create_cache_table`, `create_jobs_table` |

Full suite breakdown: Unit `ExampleTest` 1 passed, Feature `ExampleTest` 1 passed,
`TestingDatabaseSafetyTest` 7 passed.

The seven executed safety cases:

1. The suite uses the dedicated testing database.
2. The testing account cannot read the development database.
3. The testing account cannot read an FRRS database.
4. The guard rejects the development database.
5. The guard rejects any unapproved database.
6. The guard rejects an FRRS database.
7. The guard rejects a SQLite driver.

For the development database, only the three scaffold migrations were verified as still `Ran` in
Batch 1. No full table-set comparison against a pre-setup snapshot was performed, so no such
claim is made here. Only the read-only `php artisan migrate:status` command was executed. No
schema-changing migration operation, `migrate:fresh`, `db:wipe`, truncation, or other destructive
operation was executed against `syllabihub_local`.

Never run `migrate:fresh`, `db:wipe`, `RefreshDatabase` or any truncation against
`syllabihub_local`. If a command's target database is not certain, stop and check
`config('database.connections.mysql.database')` first.

## 7. Rollback

1. Delete `.env.testing` (it is local and ignored).
2. Revert `phpunit.xml` to the scaffold values only if the whole MySQL strategy is abandoned.
3. As administrator, optionally remove the test schema and account:

```sql
DROP DATABASE IF EXISTS `syllabihub_test`;
DROP USER IF EXISTS 'syllabihub_test'@'127.0.0.1';
```

`syllabihub_local` and the `syllabihub` development account are never part of this rollback
and must be left intact.

## 8. Status of this work

Every item previously recorded as `BLOCKED` or `IMPLEMENTED_UNVERIFIED` in this section has now
been executed and verified by the project owner.

| Item | Status |
|---|---|
| `pdo_sqlite` absence confirmed | `TESTED_PASS` (executed 2026-11-30) |
| SQLite defaults in `phpunit.xml` identified | `CONFIRMED` |
| `phpunit.xml` switched to MySQL/`syllabihub_test` | `TESTED_PASS` - the suite executes against the testing schema |
| Fail-closed guard in `tests/TestCase.php` | `TESTED_PASS` - four rejection cases executed (development name, FRRS name, arbitrary name, SQLite driver) |
| `TestingDatabaseSafetyTest` | `TESTED_PASS` - 7 passed, 21 assertions, zero failures/errors |
| `.env.testing.example` + ignore rule | `TESTED_PASS` - `.env.testing` confirmed ignored by the `.env.*` rule |
| `syllabihub_test` schema | `TESTED_PASS` - created, `utf8mb4` / `utf8mb4_unicode_ci` |
| `syllabihub_test`@`127.0.0.1` account | `TESTED_PASS` - created; `SHOW GRANTS` shows `USAGE ON *.*` plus the scoped grant only |
| Least-privilege boundary | `TESTED_PASS` - no grants on `syllabihub_local`, `frrs_local` or `frrs_staging_copy`; `partial_revokes` is `OFF` |
| Local `.env.testing` | `TESTED_PASS` - copied, key generated, password set locally, file ignored by Git |
| Full automated suite | `TESTED_PASS` - 9 passed, 23 assertions, zero failures/errors |
| Development migrations after setup | `TESTED_PASS` - the three scaffold migrations remained `Ran` in Batch 1; only the read-only `php artisan migrate:status` command was executed, with no schema-changing or destructive operation |
