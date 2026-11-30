---
title: "Phase 01 Foundation Report"
status: "TESTED_PASS"
phase: "FoR foundation"
date: "2026-12-01"
related:
  - "REBUILD_PLAN.md"
  - "09_DEVELOPMENT_OPERATIONS/25_REBUILD_DATABASE_SETUP.md"
---

# Phase 01 — Foundation Report

## Goal

Rebuild SyllabiHub on a clean Laravel foundation with the approved design system,
fresh databases and a fail-closed testing guard.

## What was done

1. Preserved the AI implementation on `reference/ai-baseline` and tagged it
   `ai-baseline-2026-12-01`.
2. Removed the AI application code from `main`.
3. Scaffolded Laravel 13.44.1 into the project while keeping the documentation.
4. Configured `.env` and `.env.testing` for `syllabihub_fresh` and
   `syllabihub_fresh_test` (values are local and ignored).
5. Migrated the three base migrations to `syllabihub_fresh`.
6. Replaced Tailwind with Bootstrap 5.3, Alpine.js and Lucide (curated icon set).
7. Installed PHPWord `^1.4` and mPDF `^8.3`.
8. Added design tokens and base components.
9. Added public and authenticated base layouts and a temporary foundation page.
10. Added a fail-closed testing database guard and safety tests.

## Files created or changed (high level)

- `vite.config.js`, `resources/css/app.css`, `resources/css/tokens.css`,
  `resources/css/components.css`, `resources/js/app.js`.
- `resources/views/layouts/public.blade.php`, `layouts/app.blade.php`,
  `home.blade.php`.
- `routes/web.php`.
- `app/Support/Testing/DatabaseSafety.php`.
- `tests/TestCase.php`, `tests/Feature/TestingDatabaseSafetyTest.php`.
- `phpunit.xml`, `.env.example`.
- `09_DEVELOPMENT_OPERATIONS/25_REBUILD_DATABASE_SETUP.md`.
- Removed AI controllers, models, middleware, migrations and tests.

## Commands and results

| Check | Command | Result |
|---|---|---|
| Laravel version | `php artisan --version` | Laravel Framework 13.44.1 |
| Base migrations | `php artisan migrate --force` | 3 migrations ran |
| Migration status | `php artisan migrate:status` | all `Ran` in batch 1 |
| Test suite | `php artisan test` | **13 passed, 16 assertions** |
| Code style | `vendor\bin\pint --test` | passed |
| Composer audit | `composer audit` | no advisories |
| npm audit | `npm audit --omit=dev` | 0 vulnerabilities |
| Frontend build | `npm run build` | passed; JS 144.26 kB (gzip 46.78 kB), CSS 242.45 kB |
| Homepage | `GET /` | 200; foundation content and Vite assets present |
| Health | `GET /up` | 200 |

## Database isolation

- Development: `syllabihub_fresh` only.
- Testing: `syllabihub_fresh_test` only.
- The test account cannot see `syllabihub_local`, `syllabihub_fresh`,
  `frrs_local` or `frrs_staging_copy`.
- The test guard rejects the development, reference, testing and FRRS databases,
  an arbitrary database, SQLite and a non-testing environment.

## Known limitations

- Poppins and Manrope are referenced but not self-hosted yet; the system font
  stack is the fallback until font assets are approved and added.
- The homepage is a temporary foundation status page.
- No authentication, RBAC, templates, workspace or public catalogue yet.
- The AI-baseline results do not carry over.

## Next gate

Phase 2 — authentication handoff. Requires review of this report and the
foundation demo.
