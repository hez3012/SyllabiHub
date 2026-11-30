---
title: "Rebuild Database Setup"
status: "PROPOSED"
phase: "FoR foundation"
created: "2026-12-01"
related:
  - "REBUILD_PLAN.md"
  - "09_DEVELOPMENT_OPERATIONS/10_TESTING_DATABASE_SETUP.md"
  - "05_TECHNICAL_DESIGN/09_CONFIGURATION_AND_LOCAL_ENVIRONMENT.md"
---

# Rebuild Database Setup

The rebuild uses two new schemas. The AI-baseline databases remain untouched.

| Purpose | Schema | Account |
|---|---|---|
| Development | `syllabihub_fresh` | `syllabihub_fresh`@`127.0.0.1` |
| Automated tests | `syllabihub_fresh_test` | `syllabihub_fresh_test`@`127.0.0.1` |
| Reference (do not touch) | `syllabihub_local` | existing |
| FRRS (do not touch) | `frrs_staging_copy`, `frrs_local` | existing |

## 1. Generate two passwords locally

Run once and keep the output private:

```powershell
php -r "echo bin2hex(random_bytes(24)), PHP_EOL;"
php -r "echo bin2hex(random_bytes(24)), PHP_EOL;"
```

Use the first for the development account and the second for the testing account. Do not paste them into chat, documentation, Git or screenshots.

## 2. Execute in MySQL Workbench

Use the **administrative local connection** (`MySQL80 - Local`, user `root`), not the FRRS connection. Run the statements one at a time.

> **Replace the password placeholders before running.** If the accounts were already created with the literal placeholders, do not recreate them; run the two `ALTER USER` statements in section 2.1 instead. Re-running `CREATE DATABASE` produces a harmless `Error 1007: database exists`.

```sql
CREATE DATABASE `syllabihub_fresh`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

CREATE DATABASE `syllabihub_fresh_test`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

CREATE USER 'syllabihub_fresh'@'127.0.0.1'
    IDENTIFIED BY 'REPLACE_WITH_DEV_PASSWORD';

GRANT ALL PRIVILEGES
    ON `syllabihub\_fresh`.*
    TO 'syllabihub_fresh'@'127.0.0.1';

CREATE USER 'syllabihub_fresh_test'@'127.0.0.1'
    IDENTIFIED BY 'REPLACE_WITH_TEST_PASSWORD';

GRANT SELECT, INSERT, UPDATE, DELETE,
      CREATE, DROP, ALTER, INDEX, REFERENCES
    ON `syllabihub\_fresh_test`.*
    TO 'syllabihub_fresh_test'@'127.0.0.1';
```

### 2.1 If the accounts already exist with placeholder passwords

If the accounts were created with the literal placeholder text, correct them without recreating anything:

```sql
ALTER USER 'syllabihub_fresh'@'127.0.0.1'
    IDENTIFIED BY '<development password>';

ALTER USER 'syllabihub_fresh_test'@'127.0.0.1'
    IDENTIFIED BY '<testing password>';
```

The existing grants stay in place. Do not run `CREATE USER` again for these accounts.

## 3. Verify (read-only)

```sql
SELECT SCHEMA_NAME, DEFAULT_CHARACTER_SET_NAME, DEFAULT_COLLATION_NAME
FROM information_schema.SCHEMATA
WHERE SCHEMA_NAME IN ('syllabihub_fresh', 'syllabihub_fresh_test');

SHOW GRANTS FOR 'syllabihub_fresh'@'127.0.0.1';
SHOW GRANTS FOR 'syllabihub_fresh_test'@'127.0.0.1';
```

Expected:
- Both schemas are `utf8mb4` / `utf8mb4_unicode_ci`.
- The development account has privileges only on `syllabihub_fresh`.
- The testing account has privileges only on `syllabihub_fresh_test`.
- No privilege on `syllabihub_local`, `frrs_local` or `frrs_staging_copy`.

## 4. Local `.env` values (never committed)

```env
APP_NAME=SyllabiHub
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8001

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=syllabihub_fresh
DB_USERNAME=syllabihub_fresh
DB_PASSWORD=<development password>

SESSION_DRIVER=database
SESSION_COOKIE=SYLLABIHUB_SESSION
SESSION_LIFETIME=120

MAIL_MAILER=log
FILESYSTEM_DISK=local
```

`.env.testing` (ignored):

```env
APP_ENV=testing
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=syllabihub_fresh_test
DB_USERNAME=syllabihub_fresh_test
DB_PASSWORD=<testing password>
```

## 5. Safety rules

- Never run `migrate:fresh`, `db:wipe`, `RefreshDatabase` or truncation against `syllabihub_local`, `frrs_staging_copy` or `frrs_local`.
- Confirm the active database name before every migration.
- If the target database is not certain, stop and check `config('database.connections.mysql.database')`.
- The testing guard rejects any database that is not `syllabihub_fresh_test`.

## 6. Rollback

Only if the rebuild is abandoned:

```sql
DROP DATABASE IF EXISTS `syllabihub_fresh`;
DROP DATABASE IF EXISTS `syllabihub_fresh_test`;
DROP USER IF EXISTS 'syllabihub_fresh'@'127.0.0.1';
DROP USER IF EXISTS 'syllabihub_fresh_test'@'127.0.0.1';
```

Never drop `syllabihub_local`, `frrs_local` or `frrs_staging_copy` as part of this rollback.
