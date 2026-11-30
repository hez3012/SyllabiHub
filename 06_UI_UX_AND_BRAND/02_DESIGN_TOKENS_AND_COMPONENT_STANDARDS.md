---
title: "Design Tokens and Component Standards"
status: "APPROVED_DIRECTION"
phase: "FoR M1/M2"
reviewed: "2026-11-29"
sources:
  - "SyllabiHub New Conversation Pack, 01_PROJECT_CONTEXT_AND_APPROVED_DECISION_BASELINE.md"
  - "Documentation Blueprint Addendum UPDATED, 04_APPROVED_TECHNICAL_DECISIONS_AND_DEFERRED_ITEMS.md"
related:
  - "01_BRAND_IDENTITY_AND_VISUAL_DIRECTION.md"
  - "04_SCREEN_SPECIFICATIONS.md"
  - "05_RESPONSIVE_ACCESSIBILITY_AND_UI_STATES.md"
---

# Design Tokens and Component Standards

## Token direction

The following are **recommended starting tokens**, not a final official PUP palette. Confirm exact brand values before visual sign-off.

**Quality direction (`DEC-096`):** a custom high-fidelity design system on Bootstrap 5.3 + vanilla CSS. High visual quality comes from disciplined tokens, spacing, hierarchy, states and accessibility — not from importing a third-party admin template. Lucide icons; WCAG AA contrast target; no Tailwind.

| Token | Direction | Status |
|---|---|---|
| `color.brand.primary` | Institutional red / deep red | Approved direction; exact hex TBD |
| `color.surface.base` | White / near-white | Approved direction |
| `color.text.primary` | Charcoal / dark gray | Approved direction |
| `color.text.secondary` | Mid-gray | Approved direction |
| `color.border.default` | Light neutral gray | Proposed |
| `color.state.success` | Accessible green | Proposed semantic state |
| `color.state.warning` | Accessible amber | Proposed semantic state |
| `color.state.danger` | Accessible red distinct from brand action | Proposed semantic state |
| `color.state.info` | Accessible blue/teal | Proposed semantic state |
| `font.family.heading` | Poppins | Approved (`DEC-091`) |
| `font.family.body` | Manrope | Approved (`DEC-091`) |
| `space.base` | 4px | Approved direction |

## Spacing recommendations

- 4px base grid; commonly use 8px increments for visible spacing.
- Icon-to-label: 8px.
- Label-to-field: 8px.
- Form field separation: 16px.
- Card/panel padding: around 24px on desktop.
- Major section gaps: 32–48px.
- Desktop page inset: around 32px.
- Mobile inset: around 16–20px.

Treat these as initial design values, test actual readability and density, and centralize values so they can be adjusted consistently.

## Component standards

- Buttons: clear verb labels; primary red, secondary neutral, destructive clearly differentiated; disabled states include reason text where needed.
- Inputs: persistent labels, help/error text, server validation messages.
- Tables: semantic headers, stable sorting/filtering, clear empty/loading/error states.
- Status chips: text + optional icon, never color alone; differentiate draft, ready, generation, handoff, FRRS receipt, official approval and public availability.
- Dialogs: explicit title/context/action for consequential changes; avoid nested dialogs.
- Alerts: distinguish local save, generation, submission, official review and sync messages.
- Icons: Lucide; include accessible text/aria-label for icon-only actions.
- Layout: task-specific, not all content inside generic cards.

## Notice, warning and unavailable-state standards

Notices are a first-class component, not ad-hoc red text.

| Severity | Use | Treatment |
|---|---|---|
| `info` | Neutral guidance, template updates available | Muted surface, info icon, optional action |
| `success` | Confirmed server outcome only | Subtle green accent, check icon, no animation |
| `warning` | Archived template selected, import caveat, maintenance soon | Amber accent, warning icon, short reason + action |
| `danger` | Irreversible or security-sensitive action | Red accent, shield/alert icon, explicit consequence + confirm |

Rules:
- Always **icon + title + message**; never color alone.
- One action maximum per notice; destructive actions use a modal with typed confirmation.
- Unavailable/withdrawn content gets a **designed empty state**, not a raw 404: clear status, no stale content, a "Back to search" action, and an optional link to a still-available previous version.
- Warnings appear where the decision is made (template selection, publish, delete), not only after failure.
- Copy is plain language and never exposes stack traces, file paths or internal IDs.

## Theme behavior

Light mode is default. Dark mode is intended but should be implemented only after contrast checks for all brand/state tokens. Persist preference only through an approved, privacy-safe mechanism. Theme must not change the meaning of status colors.
