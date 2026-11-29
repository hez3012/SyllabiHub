---
title: "Dependency and Version Management"
status: "APPROVED_DIRECTION"
phase: "FoR + Capstone"
reviewed: "2026-11-29"
sources:
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md and 04_APPROVED_TECHNICAL_DECISIONS_AND_DEFERRED_ITEMS.md"
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §3.7"
related:
  - "../../05_TECHNICAL_DESIGN/01_TECH_STACK_AND_VERSION_POLICY.md"
  - "../../05_TECHNICAL_DESIGN/04_UMO_EDITOR_PROOF_OF_CONCEPT.md"
  - "../../05_TECHNICAL_DESIGN/07_DOCUMENT_PROCESSING_AND_VERSIONING.md"
---

# Dependency and Version Management

## Before adding a dependency

- Identify the exact requirement and ID it serves.
- Check whether Laravel/Blade/Bootstrap/Alpine/Livewire or native PHP can already satisfy it.
- Verify maintained status, release compatibility, security history, license and transitive dependency footprint from official upstream sources.
- Check compatibility against actual installed PHP/Laravel/Node/npm versions.
- Record package version and lockfile change; run tests and document rollback.
- Seek explicit approval for major editors, PDF engines, cloud SDKs, AI providers, scanners and telemetry.

## Current dependency decisions

- Umo Editor: primary candidate, isolated iframe POC first.
- PHPWord: primary DOCX generator.
- PHPWord Word2007 Reader: first DOCX import candidate.
- Mammoth.js: second DOCX import candidate.
- PDF engine, storage provider, Dashboard visualization library, SyllabiHub AI provider/model: unresolved (AI/Dashboard Capstone only).

## Version policy

Pin compatible versions and commit lockfiles. Avoid floating `latest` in production manifests. Document PHP/Laravel/Node/browser compatibility and planned upgrade cadence. Security fixes take precedence but must be tested. Do not upgrade all packages incidentally during unrelated feature work.

## Prohibited / deferred dependency choices

Do not bring in React/Inertia/Tailwind for SyllabiHub based on FRRS stack. Do not switch editor to Tiptap without explicit new approval. Do not add an AI SDK/provider or Dashboard chart library during FoR. Do not install storage/PDF adapters without a documented decision.
