# FRRS Project Instructions for OpenCode

These instructions apply to this FRRS repository and all work performed by OpenCode within it.

## 1. Project Purpose and Working Environment

- This repository is the user's local development fork of the PUP-Taguig Faculty Records and Reservation System (FRRS).
- Local project directory: `C:\Laravel-Projects\FRRS`.
- Current development branch: `syllabihub-integration`.
- Git remote `origin` points to the user's personal fork: `https://github.com/hez3012/FRRS`.
- The original FRRS repository and hosted environments are not development targets.
- Preserve the existing application architecture, coding conventions, folder structure, and working functionality.
- Work only on the specific task requested. Avoid unrelated refactoring, cleanup, or feature additions.
- Inspect existing implementations before proposing or changing code.

## 2. Non-Negotiable Safety Boundaries

The following rules apply to all development activities:

1. Never modify the live/hosted FRRS application, its database, files, infrastructure, deployment configuration, or user accounts.
2. Never send write, update, or delete requests to FLSS. FLSS is an external read-only data source.
3. Never access or modify AWS/S3 storage.
4. Never send real SMTP emails.
5. Never add or configure IDP credentials or integrations without explicit authorization.
6. Never assume an operation is safe merely because it originates from the local application. Verify its actual target and side effects.
7. If a command, script, package, test, migration, seeder, or configuration might cross these boundaries, stop and explain the risk before proceeding.
8. Do not make changes to external systems without explicit user authorization.

## 3. Environment File and Secrets Protection

The actual `.env` file is strictly protected.

- Do not read, print, display, summarize, copy, move, rename, overwrite, regenerate, append to, or otherwise modify the actual `.env` file.
- Do not expose environment variable values, API keys, passwords, tokens, signatures, or other secrets.
- Never place credentials or environment values in source code, documentation, test fixtures, shell commands, Git commits, or logs.
- Do not create additional `.env` backups inside the repository.
- Do not modify `.gitignore` to allow `.env` or secret files to be tracked.
- Do not run commands that reveal the complete environment or Laravel configuration, including `phpinfo()`, `printenv`, or equivalent commands.
- The user has already verified that `.env` is ignored by Git and is not tracked. Preserve this protection.
- `.env.example` may be inspected for non-secret configuration structure, but never populate it with actual credentials.

If an environment change is necessary:

1. Explain the exact configuration key involved.
2. Explain why the change is necessary.
3. Explain its potential effects.
4. Present the proposed change.
5. Wait for explicit user approval.

The user will normally make `.env` modifications manually.

### Approved local environment configuration

Preserve the following settings:

| Setting | Required configuration |
|---|---|
| APP_ENV | local |
| Database connection | MySQL |
| Database host | 127.0.0.1 |
| Database port | 3306 |
| Database name | frrs_staging_copy |
| Filesystem | local |
| Mailer | log |

Preserve the existing local `APP_KEY`, `APP_URL`, database username, database password, and other local-only values.

The only approved external service configurations are:

- FLSS API
- OpenAI API

Their actual secret values must never be displayed or exposed.

The following configurations are intentionally excluded:

- AWS credentials and all AWS/S3 configuration.
- SMTP credentials and real SMTP delivery settings.
- All IDP configuration.
- `FACULTY_DEFAULT_PASSWORD`.

Do not introduce S3 storage operations or change the local filesystem configuration without explicit approval.

## 4. Database Protection

There are two local MySQL databases.

### Primary development database

`frrs_staging_copy`

- This is the primary database for local FRRS and SyllabiHub development.
- It contains an imported copy of authorized staging data.
- All normal development and approved local synchronization must use this database.

### Preserved fallback database

`frrs_local`

- This database must remain preserved.
- Never drop, overwrite, restore, migrate, seed, or otherwise modify it without explicit authorization.

### Mandatory database verification

Before performing any operation that writes to a database:

1. Verify the active connection is `mysql`.
2. Verify `DB::connection()->getDatabaseName()` returns exactly `frrs_staging_copy`.
3. Verify the host is `127.0.0.1`.
4. Verify the port is `3306`.
5. Abort if any verification fails.

Never automatically switch databases to make an operation succeed.

### Operations requiring explicit approval

Do not execute these without approval for the specific operation:

- `php artisan migrate`
- `php artisan migrate:fresh`
- `php artisan migrate:refresh`
- `php artisan migrate:rollback`
- `php artisan db:wipe`
- `php artisan db:seed`
- Individual seeders or factory bulk creation.
- Database restoration or SQL imports.
- SQL `UPDATE`, `DELETE`, `TRUNCATE`, or `DROP`.
- Bulk account, role, profile, or password modifications.
- `FlssSyncService::syncAll()`.
- `FlssSyncService::syncSingleUser()`.

**Important:** Never run `FacultySeeder` without reviewing it and obtaining explicit approval. The existing implementation can reset passwords for faculty accounts in the selected database.

Do not use seeders or password-reset operations as a shortcut for authentication problems.

Do not repeat a failed synchronization without inspecting the transaction outcome and current local database state.

### Data privacy

Imported staging data may contain confidential institutional and personal information.

- Prefer aggregate counts and masked examples.
- Do not display complete user or faculty records.
- Do not dump entire database tables into the conversation.
- Do not include real user information in test data unless necessary and authorized.

## 5. FLSS API — Read-Only External Integration

The user has confirmed the following authorized local-development API endpoint:

`https://static-flss.alquatrilixbsit2027.com`

The existing service is:

`App\Services\Flss\FlssApiService`

Its currently implemented endpoints are:

| Endpoint | Operation |
|---|---|
| `/api/v1/faculties` | GET |
| `/api/v1/course-schedules` | GET |
| `/api/v1/course-files` | GET |
| `/api/v1/rooms` | GET |

The service uses HMAC authentication.

### FLSS restrictions

- Use the existing authenticated GET integration.
- Never implement or execute FLSS POST, PUT, PATCH, DELETE, or other write operations.
- Never modify FLSS records, users, schedules, files, database, configuration, or hosting.
- Never expose FLSS API keys, HMAC signatures, authentication headers, or secret values.
- Do not print complete API responses containing personal or institutional information.
- Report record counts and appropriately masked summaries instead.
- Make only external requests necessary for the requested task.

Remember that external GET requests still contact FLSS and may appear in its server access logs.

### Existing synchronization behavior

`FlssSyncService::syncAll()` performs local database synchronization inside a transaction.

It processes:

1. Academic-term information.
2. Faculty profiles and role assignments.
3. Rooms.
4. Course schedules.

It can insert or update local FRRS database records.

`syncSingleUser()` also performs local database writes, including faculty profile and schedule-related information.

The existing faculty synchronization can update an existing user's email, name, faculty code, IDP user ID, and program information when a matching FLSS record is found.

It can also attach a faculty role to a matched account.

The reviewed existing-user update logic does not update that user's password.

**Important:** Synchronization is not a read-only local operation. It is only read-only with respect to the external FLSS system.

The course-files endpoint is retrieved for academic-term information and schedule mapping. Do not assume that every retrieved course-file record is independently imported into FRRS.

A successful API connectivity test does not automatically authorize synchronization. Obtain explicit approval before running synchronization methods.

## 6. OpenAI API and Cost Control

The user has authorized the existing OpenAI API configuration for local development.

Rules:

- Never expose the OpenAI API key.
- Use the API only when the requested feature or task requires it.
- Avoid unnecessary API calls, automated loops, and repeated retries.
- Report when a proposed test or feature may incur API charges.
- Do not send complete database records, personal information, credentials, or confidential institutional data to an AI service without explicit approval of the proposed data flow.

## 7. Local File Storage and Email

### File storage

- Use local filesystem storage for local development.
- Do not introduce AWS/S3 credentials or storage operations.
- Do not test file uploads or deletions against a shared remote bucket.
- Before destructive local file operations, identify the exact target path and explain what will be affected.

### Email

- Preserve `MAIL_MAILER=log`.
- Never configure SMTP credentials.
- Never send actual emails through external mail servers.
- Use Laravel's local logging behavior for email testing.

## 8. Git and Deployment Protection

- Work on the existing `syllabihub-integration` branch unless instructed otherwise.
- `origin` is the user's personal fork.
- Do not change Git remotes or add the original repository as an upstream remote without approval.
- Do not push, create pull requests, deploy, trigger remote workflows, or modify hosted environments without explicit approval.
- Do not execute destructive Git operations, including:
  - `git reset --hard`
  - `git clean`
  - Force pushes
  - Branch deletion
  - History rewriting
- Never create commits automatically.
- Before creating a commit, show the user the staged files and change summary and obtain approval.
- Inspect the Git working tree before editing.
- Never overwrite unrelated user changes.
- Never stage or commit `.env`, backups, SQL dumps, logs, local uploads, credentials, or private data.
- Preserve the existing removal of deployment workflows in this development fork.
- Do not restore automatic deployment workflows or introduce automatic deployment behavior.

## 9. Dependencies and System Configuration

- Do not run broad dependency upgrades without explicit authorization.
- Avoid running `composer update`, `npm update`, or `npm audit fix` as part of unrelated development tasks.
- Do not modify dependency lockfiles unless the requested task requires it.
- Do not overwrite machine-wide PHP or MySQL configuration.
- Do not modify protected configuration files, including:
  - `.env`
  - `config/database.php`
  - `config/filesystems.php`
  - Deployment workflows
  - Authentication and seeding configurations

Explain any necessary changes and obtain approval whenever they affect the protected boundaries.

Prefer minimal, focused changes over broad architectural refactoring.

## 10. Required Development Workflow

For every development task, follow this workflow:

1. Understand the requested outcome.
2. Identify the relevant source files, components, services, routes, models, and tests.
3. Inspect existing code and project conventions before making changes.
4. Inspect the Git working tree and preserve unrelated modifications.
5. Identify whether the task touches protected areas such as `.env`, databases, FLSS, OpenAI, storage, mail, authentication, dependencies, Git remotes, or deployment.
6. Explain potential side effects and obtain approval before protected or destructive operations.
7. Implement only the requested scope.
8. Preserve existing functionality and avoid unnecessary code changes.
9. Run the narrowest relevant tests or checks.
10. Do not run migrations, seeders, synchronization, remote writes, or destructive tests without approval.
11. Review the final diff.
12. Report modified files, tests performed, results, limitations, and any remaining risks.

Never claim that an operation succeeded unless its actual command output confirms success.

## 11. Communication and Accuracy

- Clearly distinguish verified facts from assumptions.
- Never invent routes, database columns, API contracts, credentials, or business rules.
- Inspect existing source code before suggesting implementation changes.
- Explain the purpose of diagnostic commands and whether they are read-only or write operations.
- Prefer one focused diagnostic step at a time.
- Do not repeat commands without explaining what new information they will establish.
- If a task conflicts with the safety boundaries in this document, stop and ask the user which boundary they intend to change.

## 12. Final Principle

**Local FRRS development must remain isolated from live FRRS and must not modify FLSS.**

The primary local database is `frrs_staging_copy`. Local file storage and local mail logging must remain in use. External FLSS access is restricted to the approved read-only API integration, while OpenAI usage must remain controlled and authorized.

Protect the user's local environment, imported data, credentials, and working application before prioritizing implementation speed.
