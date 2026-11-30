---
title: "UI Responsiveness and Accessibility Tests"
status: "APPROVED_DIRECTION"
phase: "FoR M1/M2"
reviewed: "2026-11-29"
sources:
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.1, 3.3-3.4"
  - "Documentation Blueprint Addendum UPDATED, 04_APPROVED_TECHNICAL_DECISIONS_AND_DEFERRED_ITEMS.md"
  - "06_UI_UX_AND_BRAND/04_SCREEN_SPECIFICATIONS.md"
related:
  - "../../06_UI_UX_AND_BRAND/04_SCREEN_SPECIFICATIONS.md"
  - "../../06_UI_UX_AND_BRAND/05_RESPONSIVE_ACCESSIBILITY_AND_UI_STATES.md"
  - "../../06_UI_UX_AND_BRAND/06_UI_ACCEPTANCE_CRITERIA.md"
  - "02_TEST_CASES_AND_ACCEPTANCE_MATRIX.md"
---

# UI Responsiveness and Accessibility Tests

## Test matrix

| UI-TEST ID | Area | Method | Expected result |
|---|---|---|---|
| UI-TEST-001 | Homepage | Keyboard and visual label check | Three exact access choices are distinct and usable |
| UI-TEST-002 | Faculty navigation | Test role-specific visibility | Only allowed modules/actions appear; route still server-protected |
| UI-TEST-003 | Forms | Label, required state, error and focus check | Inputs have labels; errors are clear and announced |
| UI-TEST-004 | Workspace/editor | Keyboard-only pass | Editor and save/revision controls are reachable and operable |
| UI-TEST-005 | Editor iframe | Focus entry/exit and postMessage validation | Focus remains understandable; untrusted origin messages rejected |
| UI-TEST-006 | Public catalogue | Anonymous flow, no-file and historic versions | No login prompt; clear status; only eligible files exposed |
| UI-TEST-007 | Tables/search | Keyboard sort/filter, semantic header check | Table semantics/read order preserved |
| UI-TEST-008 | Status/error states | Force loading/empty/success/error/disabled states | Status is not color-only; text explains state/action |
| UI-TEST-009 | Responsive layout | Approved viewport widths | No unintended horizontal overflow; actions remain reachable |
| UI-TEST-010 | Dark mode | Contrast and status color review | Meaning/contrast remains accessible; mode only if approved |
| UI-TEST-011 | Focus/dialog | Modal focus management and escape behavior | Focus stays within appropriate dialog and returns to trigger |
| UI-TEST-012 | Screen reader smoke | Read navigation, headings, labels, dialogs | Content structure and controls have meaningful names |
| UI-TEST-013 | Reduced motion | OS reduced-motion preference | No essential workflow depends on animation |

## Device/browser matrix

**Adopted for FoR (`DEC-116`):** Chrome, Edge and Firefox (latest) on desktop; Chrome Android and Safari iOS (latest two versions) on mobile; viewports 360/768/1024/1440 px. Full editing is desktop-scoped; mobile supports viewing and limited editing, documented explicitly. Safari is marked `UNVERIFIED` where it cannot be tested locally. Before testing, record the exact browser/version, OS/device, viewport, zoom and assistive technology. Do not report blanket “mobile supported” based on one screenshot.

## Accessibility target

**WCAG 2.2 AA is adopted** as the FoR target (`DEC-096`). Automated scans are supplementary; manual keyboard and assistive-technology checks remain necessary. This is an internal conformance target, not a certification claim.

## Status

UI-TEST cases remain `NOT_EXECUTED` unless a later report cites evidence. Record actual screenshots using synthetic data and do not show private documents/identifiers.
