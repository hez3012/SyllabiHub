---
title: "Future Dashboard Design — Capstone Only"
status: "DEFERRED_CAPSTONE"
phase: "Capstone M3"
reviewed: "2026-11-29"
sources:
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md and 03_REQUIREMENTS_TRACEABILITY_AND_PHASE_GATES.md"
  - "SyllabiHub - Chapter 1 [Draft v5].pdf, p. 4 and conceptual framework pp. 3-6"
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.1 and 3.7"
related:
  - "11_FUTURE_AI_DESIGN_CAPSTONE_ONLY.md"
  - "../10_ROADMAP_AND_HANDOVER/03_CAPSTONE_CONTINUATION_PLAN.md"
  - "../01_PROJECT_CONTEXT/02_ACADEMIC_PHASES_AND_MODULE_REQUIREMENTS.md"
---

# Future Dashboard Design — Capstone Only

## Phase status

Full Dashboard / Module 3 is deferred to Capstone (`FR-C01`, `DEC-035`). It is not part of FoR implementation. FoR may include a basic post-login landing/workspace list, navigation, status messages and links required to reach Module 1/2 workflows; these are not the full Dashboard.

## Design questions for Capstone

Before a Dashboard implementation is proposed, confirm:
- Dashboard user audiences and role-specific views.
- Required indicators/metrics and their authoritative source system.
- Whether each metric is current, historical, aggregated or user-specific.
- Access controls and aggregation privacy.
- Refresh cadence, data freshness and failure state.
- Whether a chart is actually useful or a table/filter/status list is clearer.
- Accessibility, responsive design and performance needs.
- Selected visualization library compatibility and license.

## Guardrails

Do not create placeholder cards with invented counts, fake activity metrics, speculative chart components, dashboard tables or dashboard-only dependencies during FoR. Do not copy FRRS dashboard modules as a template for SyllabiHub. A future dashboard must not duplicate institutional reports that belong in FRRS.

## Acceptance after Capstone approval

Metrics have documented definitions and source lineage; role-specific access is tested; data correctness/freshness is visible; empty/error states are meaningful; responsive/accessibility tests pass; the existing FoR flows remain regression-safe.
