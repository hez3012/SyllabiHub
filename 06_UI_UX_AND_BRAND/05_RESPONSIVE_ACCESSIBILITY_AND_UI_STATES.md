---
title: "Responsive, Accessibility and UI States"
status: "APPROVED_DIRECTION"
phase: "FoR M1/M2"
reviewed: "2026-11-29"
sources:
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.1, 3.3-3.4"
  - "Documentation Blueprint Addendum UPDATED, 04_APPROVED_TECHNICAL_DECISIONS_AND_DEFERRED_ITEMS.md"
  - "Umo Editor POC requirements"
related:
  - "02_DESIGN_TOKENS_AND_COMPONENT_STANDARDS.md"
  - "04_SCREEN_SPECIFICATIONS.md"
  - "06_UI_ACCEPTANCE_CRITERIA.md"
  - "../08_TESTING_AND_QUALITY/05_UI_RESPONSIVENESS_AND_ACCESSIBILITY_TESTS.md"
---

# Responsive, Accessibility and UI States

## Responsive behavior

Design for the confirmed evaluation/browser/device matrix once it is approved (`OPEN-020`). Use responsive layouts for navigation, forms, tables, preview and public search. The editor must remain usable at the agreed device widths; if full mobile editing is not feasible, explicitly scope which actions are supported on mobile and obtain approval rather than letting the UI silently break.

## Accessibility expectations

- All core actions are keyboard reachable with visible focus.
- Labels are associated with inputs; errors are announced and tied to fields.
- Buttons/links have descriptive names; icon-only actions have accessible labels.
- Dialogs have an accessible title, focus management and Escape behavior where safe.
- Status is not conveyed by color alone; include text/icon.
- Text contrast and focus indicators meet the adopted accessibility target once chosen.
- Tables expose semantic headers and meaningful reading order.
- Editor iframe has a title, safe focus entry/exit and keyboard operability.
- Respect reduced-motion settings; no essential state depends on animation.

Formal WCAG target/version has not been explicitly approved; propose WCAG 2.2 AA for review, but do not claim certification based only on questionnaire ratings.

## Standard UI states

Every data-driven screen must define:
- Initial/loading state.
- Empty state (no courses, no revisions, no public file available).
- Success state (only after confirmed response).
- Validation error state.
- Permission denied state.
- Not found/withdrawn state.
- Network/server failure state.
- Stale/conflict state (e.g. concurrent revision update).
- Disabled action with an understandable reason.
- Session expired/reauthentication state.

## Workflow-specific state distinctions

Show draft saved/saving/error; PDF and DOCX generation state separately; handoff requested/attempted/receipt-confirmed separately; official review decision separately; public availability separately. Do not use a generic green “Complete” badge to represent these different outcomes.
