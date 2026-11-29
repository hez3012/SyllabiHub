---
title: "Technology Stack and Version Policy"
status: "APPROVED_DIRECTION"
phase: "FoR + Capstone"
reviewed: "2026-11-29"
sources:
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §3.7"
  - "SyllabiHub New Conversation Pack, 01_PROJECT_CONTEXT_AND_APPROVED_DECISION_BASELINE.md"
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md and 04_APPROVED_TECHNICAL_DECISIONS_AND_DEFERRED_ITEMS.md"
related:
  - "02_LARAVEL_MVC_AND_CODE_ORGANIZATION.md"
  - "03_FRONTEND_ARCHITECTURE.md"
  - "04_UMO_EDITOR_PROOF_OF_CONCEPT.md"
  - "08_API_AND_INTEGRATION_CONTRACTS.md"
  - "09_CONFIGURATION_AND_LOCAL_ENVIRONMENT.md"
---

# Technology Stack and Version Policy

## Current approved direction

| Layer | Direction | Status / restriction |
|---|---|---|
| Backend | Laravel / PHP | `APPROVED_DIRECTION`; exact release and PHP version to verify against current SyllabiHub environment |
| Database | MySQL | `APPROVED_DIRECTION`; use a dedicated SyllabiHub database |
| Views | Laravel Blade | `APPROVED_DIRECTION` |
| CSS/UI | Bootstrap + Vanilla CSS | `APPROVED_DIRECTION`; no Tailwind without a new explicit decision |
| Browser interaction | Alpine.js + Livewire | `APPROVED_DIRECTION`; compatible versions must be verified |
| Rich editor | Umo Editor | Primary candidate, isolated Vue iframe POC required; not proven integrated |
| DOCX generation/export | PHPWord | Primary approach; fidelity testing required |
| DOCX import | PHPWord Word2007 Reader, first; Mammoth.js, second | Ordered candidates, not final implementation selection |
| PDF engine | Not selected | `UNRESOLVED` (`OPEN-017`) |
| File/object storage | Not selected | `UNRESOLVED` (`OPEN-010`) |
| Dashboard chart library | Not selected | Capstone only (`OPEN` item after Capstone requirements) |
| SyllabiHub AI provider/model | Not selected | Capstone only; `OPEN` pending provider/privacy/cost review |
| Font | Manrope or Poppins | Candidate options, not locked (`OPEN-019`) |
| Icons | Lucide | Preferred direction |

## Do not inherit FRRS frontend choices

FRRS uses a separate frontend stack described in historic/current local inspection notes (React/Inertia/Tailwind). That is not the SyllabiHub direction. Do not copy FRRS dependencies or configuration just because the applications integrate.

## Version selection policy

Before selecting exact versions:

1. Inspect the actual SyllabiHub repository manifests and lockfiles, if they exist.
2. Record installed PHP, Composer, Node.js, npm, MySQL, Apache/runtime and PHP extensions.
3. Check official upstream release/support compatibility for Laravel, Livewire, Alpine, Bootstrap, Umo, PHPWord and any candidate import/PDF library.
4. Select a compatible, supported set and commit lockfiles.
5. Document license, maintenance status, upgrade path and security advisory process.
6. Obtain approval for dependencies that add meaningful attack surface, licensing obligations or external services.

Do not copy the user's FRRS PHP/Laravel/Node version into SyllabiHub without checking actual manifests and compatibility. The previous notes mention FRRS Laravel 12 / PHP `^8.2`; that is a historical FRRS source finding, not a SyllabiHub version lock.

## Dependency restraint

Use the smallest set of libraries that fulfils approved requirements. Avoid unnecessary service/repository/helper/DTO packages and avoid installing Dashboard or AI libraries during FoR. Do not introduce a PDF engine, storage SDK, scanner, analytics, telemetry or AI provider before its decision is approved and documented.
