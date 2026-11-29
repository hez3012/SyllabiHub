# FRRS Local Inspection Findings and Security Notes

**Purpose:** Preserve the technical findings from the prior conversation so the next conversation does not treat old source-inspection results as production guarantees. This document is a record of prior inspection, not a substitute for re-inspecting the actual local source before implementation.

## 1. Scope of the prior inspection

The prior inspection was limited to supplied local files and ZIP contents. It did not:

- Run the FRRS application.
- Connect to MySQL.
- Import or modify a database.
- Run migrations, seeders, tests, or Artisan commands.
- Call FRRS, IDP, FLSS, SMTP, OpenAI, or any external services.
- Access the live FRRS production environment.

The user confirms that their local FRRS application and restored local database work. That confirmation is from the user, not from a fresh execution performed during the prior file inspection.

## 2. Local repository facts supplied by the user

- Private fork: `hez3012/FRRS` (forked from `arguelles-norlan/FRRS`).
- Local clone: `C:\Laravel-Projects\FRRS`.
- Working branch: `syllabihub-integration`.
- Only `origin` remote configured; `upstream` intentionally omitted.
- Local database in use: `frrs_staging_copy`.
- Preserve `frrs_local` as a baseline.
- Local MySQL restored data and working login/dashboard flows are confirmed by the user.
- Tested role contexts: Superadmin, Admin, Faculty, Director.
- No SyllabiHub application exists in the FRRS local repository. SyllabiHub has not yet been created and will be set up separately.
- The user does not possess the actual live FRRS source locally. The forked local code is not proof of production behavior.

## 3. Source findings recorded previously

The supplied `FRRS.zip` contained a Laravel project with:

- `composer.json` identifying Laravel 12 and PHP `^8.2`.
- `package.json` containing React, Inertia React, Tailwind CSS, and related frontend dependencies.
- `routes/web.php` and `bootstrap/app.php` route configuration; no `routes/api.php` was found.
- `app/` application source, including authentication controllers and middleware.

Relevant route/controller flow found in the local source:

| Route / area | Previously observed behavior |
|---|---|
| `GET /login` | Local login page, gated by `SystemSetting::isLocalLoginEnabled()` |
| `POST /login` | Handled by `AuthController::frrsLogin` |
| `POST /auth/direct-login` | Routes to `IDPController::directLogin` |
| `/auth/authorize`, `/auth/redirect`, `/auth/callback` | Existing IDP-related authorization/redirect/callback routes |
| `AuthController::attemptLogin()` | Validates credentials and account status, attempts authentication, regenerates the session, loads role context, and directs multiple-role users to `/access-control`; single-role users continue to `/dashboard` |
| `selectRole()` | Role selection later redirects to `/dashboard` |
| `IDPController` callback | Exchanges the incoming code, retrieves user information, establishes the FRRS session, regenerates the session, and handles role selection |

No SyllabiHub-specific app-to-app handoff was found in the inspected local-login path. Reinspect exact controller, route, middleware, session, and configuration code before implementation. Source may have changed since the previous inspection.

## 4. Environment file provenance and differences

The user clarified that the separate environment reference came from Kuya Norlan but was adjusted by the user for local use. It should not be treated as an untouched production configuration. The user used it as a reference while configuring the local setup.

The prior inspection observed different settings in:

- the separate uploaded environment reference, and
- `FRRS/.env` inside the uploaded `FRRS.zip`.

The local `.env` inside the ZIP used:

- `APP_ENV=local`
- `APP_URL=http://localhost`
- MySQL at `127.0.0.1:3306`
- `DB_DATABASE=frrs_staging_copy`
- `SESSION_DRIVER=database`
- `FILESYSTEM_DISK=local`
- `MAIL_MAILER=log`
- database-backed cache and queue settings.

The separate reference differed in database name, URL/port, and mail configuration, and included sensitive credentials. The exact secret values are intentionally not reproduced here.

**Rules:**
- Do not overwrite the user's working local `.env` with the separate reference.
- Do not assume the separate reference is a safe live or local production configuration.
- Keep local mail on `log` or a safe fake mailer unless explicitly authorized.
- Do not upload raw `.env` files into the new conversation or Handoff v2.
- Do not blindly rotate shared `APP_KEY`; coordinate first.

## 5. Credential exposure and rotation recommendation

The previously uploaded environment materials contained potentially active sensitive values. The prior recommendation was to coordinate rotation of these categories with Kuya Norlan and the relevant service owners/providers:

- IDP client secret.
- FLSS API key.
- OpenAI API key.
- SMTP password.

No actual secret values are included in this note. Do not repeat them in chat, code, documentation, terminal output, logs, or source control. Credential rotation is a separate security action; preserving FRRS's existing OpenAI integration does not require preserving an exposed key indefinitely.

## 6. Risks in the previously uploaded FRRS ZIP

The prior `FRRS.zip` had approximately 50,785 entries and was about 114 MB. It included:

- `FRRS/.env`.
- `FRRS/storage/logs/laravel.log`.
- `vendor/`.
- `node_modules/`.
- Actual application source and configuration.

It passed ZIP integrity testing, but it was not a safe code-only handoff archive. **Do not upload that ZIP again as-is.**

A separate filtered source export has now been generated as `FRRS_SOURCE_FOR_HANDOFF_SANITIZED.zip` from the previously supplied archive. The original ZIP and local repository were not modified. The export retained 472 source/project files and passed ZIP integrity testing. It excludes the real `.env`, runtime storage/logs, `vendor`, `node_modules`, `.git`, generated `public/build`, database data artifacts and seeders, and formal portrait images. Email and Philippine mobile-number literals in retained text files were replaced with placeholders. A scan for common high-confidence credential patterns returned no matches. This is a best-effort source-inspection snapshot, not a guarantee of complete sanitization or a deployable project copy.

The user does not need to manually create another sanitized archive. Attach the prepared `FRRS_SOURCE_FOR_HANDOFF_SANITIZED.zip` to the new conversation instead of the raw `FRRS.zip`.

For any future source export, include relevant source and project metadata, such as:

- `app/`
- `bootstrap/app.php`
- relevant `config/`
- `routes/`
- `resources/` where authentication/login views are relevant
- `database/migrations/` (not live data/backups)
- `tests/`
- `composer.json`, `composer.lock`
- `package.json` and package lockfile(s)
- build/tool configuration files needed to understand the project
- `.env.example` only if it contains placeholders and no real secrets
- FRRS `AGENTS.md` for read-only reference only

Exclude:

- `.env` and any secret-bearing env files.
- `storage/logs/` and all runtime logs.
- actual uploads, private files, sessions, caches, compiled views, and generated artifacts.
- `vendor/` and `node_modules/`.
- database dumps/backups or exports containing real records.
- `.git/` history and repository credentials.
- any hard-coded or embedded credentials discovered during a pre-share scan.

Keep FRRS's `AGENTS.md` as FRRS-specific guidance only. Do not copy it into SyllabiHub as `AGENTS.md`.

## 7. SQL backup and local database

A gzip-compressed SQL backup was previously uploaded. Its header identified an automated backup dated 24 November 2026 and a source database name `u810553028_test_frrs`. It contained real table/data inserts, including users, role mappings, logs, sessions, notifications, and other application records. The user later confirmed the backup's data had been restored to their local MySQL server and is working.

Do not include this SQL backup in Handoff v2 or upload it again for ordinary documentation. If schema analysis becomes necessary, prefer migrations or a specifically approved schema-only export without inserts or personal data. Verify database target before every data-changing operation.

## 8. Local development safety rules

- `frrs_staging_copy` is the active local working DB; `frrs_local` is preserved.
- Never connect to or modify live FRRS, FLSS, AWS/S3, institutional IDP, production SMTP, or real OpenAI services merely for local testing.
- Respect FRRS's existing local-only setup and local `MAIL_MAILER=log` configuration.
- No database migrations, seeders, resets, truncations, destructive SQL, or bulk data changes without explicit user approval.
- Confirm the database name and connection before any approved DB operation.
- Do not display secret values or real personal data in logs, screenshots, prompts, or docs.
- Any FRRS source modification for SyllabiHub integration requires explicit scope, file-by-file rationale, regression tests, and rollback notes.
- Do not claim local source findings prove live FRRS compatibility; production coordination/verification remains necessary.
