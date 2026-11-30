---
title: "Configuration and Local Environment"
status: "APPROVED_DIRECTION"
phase: "FoR M1/M2"
reviewed: "2026-11-29"
sources:
  - "SyllabiHub New Conversation Pack, 02_FRRS_LOCAL_INSPECTION_AND_SECURITY_NOTES.md"
  - "FRRS AGENTS read-only reference"
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md"
related:
  - "../09_DEVELOPMENT_OPERATIONS/01_LOCAL_DEVELOPMENT_SETUP.md"
  - "../07_SECURITY_AND_PRIVACY/03_SECRETS_AND_CREDENTIAL_HANDLING.md"
  - "../04_SYSTEM_ARCHITECTURE/06_SESSION_LOGOUT_AND_REVOCATION.md"
---

# Configuration and Local Environment

## Required separation

| Setting/resource | FRRS | SyllabiHub |
|---|---|---|
| App directory | Existing local checkout | Separate new app directory |
| `.env` | Own file; never copy values | Own file; independently configured |
| `APP_KEY` | Existing key stays local | Generate unique key for SyllabiHub |
| Database | `frrs_staging_copy` (working copy); preserve `frrs_local` baseline | Dedicated `syllabihub_local` database |
| Sessions | Existing FRRS session store/cookie (`frrs-session`, derived from `APP_NAME`) | Separate store/config + explicit `SYLLABIHUB_SESSION` |
| File storage | Existing local FRRS config | Separate private SyllabiHub storage |
| Mail | Historical local setup uses log transport | Use log/fake transport during local development |
| External services | No live FLSS/IDP/AWS/SMTP during local test without approval | No external integration unless explicitly approved |

## Recorded local FRRS context (source inspected; recheck working tree)

- Local FRRS path recorded by the user: `C:\Laravel-Projects\FRRS`.
- Supplied source snapshot: branch `syllabihub-integration`, commit `8fe46d7`; Laravel 12 / PHP `^8.2`.
- Safe `.env` settings observed: `APP_ENV=local`, `APP_URL=http://localhost`, `DB_DATABASE=frrs_staging_copy`, `SESSION_DRIVER=database`, `MAIL_MAILER=log`.
- **Runtime recheck 2026-12-01:** the local FRRS `.env` still has `APP_URL=http://localhost` **without a port**. Because the app runs on `localhost:8000`, any absolute redirect/callback built from `APP_URL` omits the port. Recommended minimal fix: set `APP_URL=http://localhost:8000` (owner approval required for an FRRS config change). Do **not** rename `SESSION_COOKIE`: `frrs-session` is already distinct from `SYLLABIHUB_SESSION`, and renaming it would invalidate existing sessions for no security benefit.
- `SESSION_COOKIE` is not explicitly set in that `.env`; Laravel derives a default from `APP_NAME`.
- The archive contains `.env` and is not safe to redistribute. Secret values were not read or reproduced.
- The user's active local run behavior and DB connection must be rechecked before commands that could mutate data.

## User-confirmed local run arrangement

- FRRS: `php artisan serve` at `http://localhost:8000` (provisional until runtime confirms).
- SyllabiHub: `php artisan serve --port=8001` at `http://localhost:8001` (provisional until runtime confirms).
- Run both projects independently in separate terminals/processes.
- Use the same browser tab and `localhost` hostname throughout. Do not mix `localhost` and `127.0.0.1`.
- Do not switch to Apache/vhosts for this local integration flow without a new user decision.

## Cookie and URL rules

Browser cookies are scoped by host/path/domain, not by port. Both ports on `localhost` can receive cookies for the same host. Set different session cookie names explicitly, proposed `FRRS_SESSION` and `SYLLABIHUB_SESSION`; verify effective `Set-Cookie` headers without recording cookie values. Also inventory CSRF/XSRF, OAuth-state, logout-marker and app-specific token cookies. The inspected FRRS `AuthController` explicitly expires `XSRF-TOKEN` on logout; if SyllabiHub uses the same default cookie name on the shared `localhost` host/path, FRRS logout may clear the token SyllabiHub uses for state-changing requests. OpenCode must verify the exact Laravel/Livewire CSRF mechanism and implement a distinct SyllabiHub CSRF token transport/cookie strategy or another proven isolation method, without disabling CSRF or modifying FRRS without approval (`OPEN-029`). Maintain separate APP_KEYs, session stores, `.env` files and databases. Set/verify each `APP_URL` with its correct port before constructing absolute callback/redirect URLs; the observed FRRS `.env` currently has `APP_URL=http://localhost` without an explicit port.

## Setup checklist

- Confirm current working branches/commits and clean/dirty state without overwriting user work.
- Verify PHP, extensions, Composer, Node.js, npm and MySQL versions.
- Inspect current Laravel project files before scaffolding.
- Confirm ports 8000/8001 are free and reachable on `localhost`.
- Create a separate SyllabiHub database and least-privilege account; verify it is not FRRS DB.
- Create SyllabiHub `.env` from a placeholder example; do not copy FRRS `.env` or secrets.
- Generate a unique SyllabiHub APP_KEY; set an explicit unique SyllabiHub session cookie name.
- Keep FRRS `APP_KEY`, database, session store and local user accounts unchanged.
- Keep local mail at log/fake; avoid external delivery.
- Use local/private storage and synthetic documents.
- Keep IDP static/inactive during FoR; do not restore IDP credentials or call the provider.
- No live FLSS/IDP/S3/SMTP or production endpoint calls without separate authorization.

## Non-negotiable exclusions

No XAMPP. Do not point SyllabiHub DB to FRRS. Do not duplicate `.env` or APP_KEY. Do not run destructive FRRS migrations/seeders/reset/bulk SQL. Do not copy the separate environment reference file from FRRS into SyllabiHub. Do not display or log any `.env` values. SyllabiHub versions are confirmed locally (`OPEN-011` resolved) and the database is `syllabihub_local`; browser verification of cookie attributes and CSRF transport remains (`OPEN-026`, `OPEN-029`).
