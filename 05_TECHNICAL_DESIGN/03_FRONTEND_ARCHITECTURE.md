---
title: "Frontend Architecture"
status: "APPROVED_DIRECTION"
phase: "FoR M1/M2"
reviewed: "2026-11-29"
sources:
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §3.7"
  - "SyllabiHub New Conversation Pack, 01_PROJECT_CONTEXT_AND_APPROVED_DECISION_BASELINE.md"
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md and 04_APPROVED_TECHNICAL_DECISIONS_AND_DEFERRED_ITEMS.md"
related:
  - "02_LARAVEL_MVC_AND_CODE_ORGANIZATION.md"
  - "04_UMO_EDITOR_PROOF_OF_CONCEPT.md"
  - "../06_UI_UX_AND_BRAND/03_INFORMATION_ARCHITECTURE_AND_NAVIGATION.md"
  - "../06_UI_UX_AND_BRAND/04_SCREEN_SPECIFICATIONS.md"
---

# Frontend Architecture

## Approved frontend direction

Laravel Blade for server-rendered structure, Bootstrap for baseline layout/components, Vanilla CSS for project-specific styling, Alpine.js for small browser interactions, and Livewire for server-backed interactive sections. This direction is distinct from FRRS's React/Inertia/Tailwind stack. Do not use Tailwind or move the app to React/Inertia without a new explicit approval.

## Page composition

- Use separate layouts for unauthenticated homepage/public catalogue and authenticated workspace/admin areas where their navigation and privacy needs differ.
- Keep page navigation purposeful: Faculty workspace, Template/Readiness as authorized, Revisions, Document Outputs/Handoff, Maintenance and Audit as role-granted.
- Do not build a full Dashboard in FoR. The homepage and a minimal post-login landing/workspace list required to enter the workflow are permitted.
- Do not turn every page into a grid of cards or fake metrics; prioritize tables, filters, editor surfaces, forms and status timelines where appropriate.

## State and interaction

- Show saved/unsaved/saving/error status in the editor.
- Keep modal dialogs for destructive/meaningful confirmation only; never hide an important workflow state behind ambiguous icons.
- Do not optimistically tell users that a save, generated file, handoff, approval or sync succeeded until the server/source reports it.
- Expose disabled-action reasons (e.g., DOCX not yet generated/stored) where safe.
- Ensure all protected actions call server-side authorization.

## Umo Editor boundary

Umo is Vue-based and intended to be hosted in an isolated iframe POC rather than importing a second framework into every Blade page. The host page should communicate through a narrow, versioned message contract; no raw identity or permission decisions are delegated to the iframe. See the POC specification.

## Frontend testing needs

Test role-specific visibility and server rejection separately, no-login public browsing, responsive widths, keyboard/focus, loading/empty/error/disabled states, session-expiry behavior, editor postMessage origin rejection and no private content leaks. See `06_UI_UX_AND_BRAND/` and `08_TESTING_AND_QUALITY/`.
