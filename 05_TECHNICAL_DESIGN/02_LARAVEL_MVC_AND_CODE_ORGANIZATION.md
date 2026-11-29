---
title: "Laravel MVC and Code Organization"
status: "APPROVED_DIRECTION"
phase: "FoR M1/M2"
reviewed: "2026-11-29"
sources:
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §3.7"
  - "SyllabiHub New Conversation Pack, 01_PROJECT_CONTEXT_AND_APPROVED_DECISION_BASELINE.md"
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md"
related:
  - "01_TECH_STACK_AND_VERSION_POLICY.md"
  - "03_FRONTEND_ARCHITECTURE.md"
  - "05_DATABASE_AND_MIGRATION_STRATEGY.md"
---

# Laravel MVC and Code Organization

## Design intent

Use conventional Laravel MVC as the default. Keep request handling, authorization, validation, persistence and domain behavior clearly separated without creating abstractions mechanically.

## Responsibilities

- **Routes:** map explicit URIs/methods to controllers/Livewire components and middleware; protect every non-public path.
- **Controllers:** accept/validate request shape, invoke authorization and the relevant use case, return a response. Avoid giant controllers.
- **Form requests / validation:** centralize complex request validation where useful; ensure server-side constraints are not dependent on client/editor validation.
- **Models:** represent SyllabiHub-owned data and relationships. Do not model FRRS database tables as if SyllabiHub owns them.
- **Policies/Gates:** enforce application permission and per-record ownership/academic scope.
- **Action/service classes:** introduce only where there is a real multi-step orchestration (e.g. verify handoff code, create immutable revision, generate DOCX, orchestrate FRRS handoff). Keep one clear responsibility per class.
- **Jobs/queues:** consider only if actual processing time/volume requires asynchronous execution; no speculative queue infrastructure before measuring.
- **Livewire/Alpine:** use for approved UI interactions and form/workspace state; server-side validation/authorization remains authoritative.
- **Blade:** server-render stable page structure and components; keep design tokens/components consistent.
- **Integrations:** isolate FRRS calls behind a narrowly scoped client only after the exact protocol is verified; it must be real local integration, not a mock adapter.

## Code style guardrails

- Avoid one huge controller with document/template/auth/business rules mixed together.
- Avoid needless repository interfaces for straightforward Eloquent operations.
- Do not create generic “manager” or “helper” layers that merely forward method calls.
- Do not introduce Request/Response DTOs for every endpoint unless there is a concrete boundary need.
- Keep state transitions explicit and testable.
- Handle files and generated outputs through dedicated responsibility boundaries with authorization.
- Use transactions for coherent local state changes; external calls cannot be made atomic with local DB, so use durable attempt state and idempotency/reconciliation.
- Keep logs safe and correlated; no secret or full-document dumps.

## Suggested organization (proposal, adapt to actual repo)

```text
app/
  Http/Controllers/
  Http/Requests/
  Livewire/
  Models/
  Policies/
  Actions/           # only multi-step domain actions that justify it
  Integrations/      # FRRS client after contract verification
  Support/           # narrow shared utilities with clear purpose
resources/views/
  layouts/
  components/
  auth/
  public/
  workspace/
  maintenance/
  audit/
```

This is a suggested organization, not proof that the current repository has this tree. Inspect before scaffolding or restructuring.
