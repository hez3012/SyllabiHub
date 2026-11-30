---
title: "Information Architecture and Navigation"
status: "APPROVED_DIRECTION"
phase: "FoR M1/M2"
reviewed: "2026-11-29"
sources:
  - "SyllabiHub - Chapter 1 [Draft v5].pdf, pp. 1-6, 20-24"
  - "Proposed Process Flowchart v5 Part 1 PNG and v5.1 Part 2 PNG"
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md"
related:
  - "04_SCREEN_SPECIFICATIONS.md"
  - "02_DESIGN_TOKENS_AND_COMPONENT_STANDARDS.md"
  - "../03_REQUIREMENTS_AND_WORKFLOWS/07_RBAC_AND_PERMISSION_MATRIX.md"
---

# Information Architecture and Navigation

## Public/homepage entry

The initial page presents three exact access choices:

1. **Login Locally via FRRS** — navigate in the same browser tab to local FRRS authentication; after successful login and any FRRS role selection, automatically return to SyllabiHub through the verified handoff.
2. **Login SyllabiHub via FRRS (IDP)** — visible but static/inactive during FoR local staging; no IDP route/provider request is sent.
3. **Public View Access** — anonymous public catalogue.

These latest labels supersede older wording in the historical context pack; do not rename without a new explicit decision. Do not open a popup or new tab.


## FRRS-originated authenticated entry

The authenticated FRRS sidebar includes **`Enter to SyllabiHub`** for an authenticated user whose explicitly selected FRRS role maps to an enabled SyllabiHub profile and has effective launch permission. Clicking it starts the same secure state/PKCE-protected handoff in the same browser tab and enters the SyllabiHub workspace directly; it does not show the SyllabiHub public homepage. FRRS should not expose a new SyllabiHub role selector.

Direct FRRS login by itself must remain on the FRRS dashboard. Automatic return to SyllabiHub occurs only when login was initiated from the SyllabiHub homepage via a valid pending transaction, or when the user explicitly selects the FRRS sidebar launch item.

## Authenticated SyllabiHub shell

- Display the role/context corresponding to the selected FRRS role (`faculty` → Faculty; `admin` → Admin; `director` → Director; `superadmin` → Super Admin), for example "Signed in as: Super Admin (via FRRS)".
- Offer **`Switch role in FRRS`**, which navigates in the same tab to FRRS role selection. This is navigation only; SyllabiHub never provides its own role picker.
- Show **`Go back to FRRS`** as the return action.
- Do not show a normal SyllabiHub Logout control; FRRS is the sole normal login/logout authority.
- The return action is navigation only. It must not invalidate the FRRS context or SyllabiHub session.
- Role changes happen in FRRS. A new SyllabiHub session/context is established by a new handoff after FRRS selection.

## Faculty area — FoR

A minimal authenticated shell may expose:
- Home / assigned course and term workspaces.
- Source template and internal readiness indicator (view only for faculty where no admin permission).
- Working document / editor.
- Revisions (history, compare, restore).
- Readiness/completeness checks.
- PDF preview and DOCX output state.
- Submission handoff status/timeline.
- Account/session actions as approved.

Use clear course/term context at all times. Keep workspace entry simple; do not substitute a full Dashboard with metrics.

## SyllabiHub administration — FoR

Only for authorized app administrators:
- Role and permission defaults.
- Individual account overrides.
- SyllabiHub-owned maintenance items.
- Internal template mapping/readiness where approved.
- Restricted SyllabiHub audit trail.

The Director profile additionally receives the **review queue** and the publication state of each
submitted syllabus; Super Admin can withdraw a published version.

Do not expose FRRS account management, role assignment or official template editing here.

## Public area

Public search → course/result list → availability indicator → current/historical published version list → document view/download. If no published version is present, show the availability notice and return-to-search action. Do not show internal status labels or private metadata.

## Capstone-only area

The full Dashboard and AI-assisted controls are absent from FoR. They may be introduced as Capstone navigation after approval of `FR-C01`–`FR-C05` and associated UI/acceptance documents. Do not create disabled AI menu items as placeholders during FoR.

## Navigation authorization

Navigation visibility follows the SyllabiHub permission matrix for user experience, but every route/data action must enforce authorization server-side. A hidden navigation item is not an access control. Public browsing is a separate anonymous route group.

## Implemented authenticated navigation (2026-12-02)

The authenticated shell now exposes only destinations the current profile may use: Overview, Modules,
My workspaces (`workspace.view`), Templates and documents (any template view key), Submission handoffs
(own or oversight), Academic oversight, Maintenance (`maintenance.view`), Audit trail, System
configuration (`system_config.view`), Public catalogue (`public_catalogue.view`), plus the governance
group for Super Admin (or a delegated Admin for overrides). Every destination is re-authorized
server-side; hiding a link is not the boundary. The public area remains `/public/catalogue` with no
login.