---
title: "Decision Log"
status: "CONFIRMED"
phase: "FoR + Capstone"
reviewed: "2026-11-30"
sources:
  - "Approved discussion PDFs B/C/D/E/F/H/I in `11_REFERENCE_MATERIALS/approved_discussion_records/`"
  - "SyllabiHub New Conversation Pack, 01_PROJECT_CONTEXT_AND_APPROVED_DECISION_BASELINE.md"
  - "Documentation Blueprint Addendum UPDATED, 04_APPROVED_TECHNICAL_DECISIONS_AND_DEFERRED_ITEMS.md"
related:
  - "02_APPROVED_DECISION_BASELINE.md"
  - "04_OPEN_QUESTIONS_RISKS_AND_UNVERIFIED_ITEMS.md"
  - "07_AUTHENTICATION_AND_RBAC_DECISIONS_2026-11-30.md"
  - "05_CHANGE_CONTROL_AND_APPROVAL_RULES.md"
---

# Decision Log

## Baseline entries

This log captures the current approved baseline as at 2026-11-30. Where an original approval date is not visible in the supplied source, the date is deliberately recorded as **not available in the inspected record** rather than guessed.

| Log entry | Decision IDs | Recorded date | Change / provenance |
|---|---|---|---|
| LOG-001 | DEC-001–DEC-010 | Individual dates not recorded; reaffirmed in current context | FRRS boundary, auth start path, HAP master template authority, internal template mapping/readiness |
| LOG-002 | DEC-011–DEC-019 | Individual dates not recorded; reaffirmed in discussions and current workflow v5/v5.1 | Three version lineages, autosave/revisions, independent outputs, DOCX prerequisite, explicit handoff and retries |
| LOG-003 | DEC-020–DEC-025 | Individual dates not recorded; present in final Chapters 1–3/current context | Public view restriction, separate app RBAC, Maintenance ownership, separate audit trail |
| LOG-004 | DEC-026–DEC-033 | Updated by latest project context; original approval dates not recorded | Laravel/Blade stack, Umo candidate, PHPWord, rejected mock adapter, Tiptap/Tailwind superseded |
| LOG-005 | DEC-034–DEC-036 | Latest academic phase decision; exact date not recorded in source pack | SyllabiHub AI and full Dashboard deferred to Capstone; preserve FRRS OpenAI |
| LOG-006 | DEC-037–DEC-044 | Reaffirmed in current context/blueprint; original dates vary or are not recorded | Local environment separation, repository/database safety, frozen chapters, visual direction and privacy |
| LOG-007 | DEC-045–DEC-053 | 2026-11-29 | Local FRRS source discovery, IDP staging boundary, same-tab local run mode, cookie/session considerations, FRRS behavior, current homepage labels, corrected participant excerpt, supervised test-account contexts, and required FRRS-to-SyllabiHub launcher task |
| LOG-008 | DEC-054–DEC-063 | 2026-11-29 | Direct deterministic FRRS-selected-role mapping (no second SyllabiHub role assignment), configurable per-profile permission checklists and context-scoped overrides, role-based `launch.access`, state/PKCE handoff, stable external identity mapping, FRRS-driven session validity/revocation, FRRS sidebar direct launch, conditional homepage login return, separate project folders, SyllabiHub-only Maintenance, and `Go back to FRRS` navigation |
| LOG-009 | DEC-064–DEC-071 | 2026-11-30 | FRRS-selected role controls SyllabiHub authority context; categorized per-role checklist; Super Admin-only global checklist management; bounded delegated Admin override management; protected Super Admin governance; initial launch access defaults; proposed per-action checklist baseline and review gate. See `07_AUTHENTICATION_AND_RBAC_DECISIONS_2026-11-30.md` for the consolidated user-facing flow and engineering consequences. |

## Conflict resolution record

- Older roadmap ordering placed SyllabiHub AI before parts of the system process. The later explicit academic phase decision puts all SyllabiHub AI implementation in Capstone (`DEC-034`, `DEC-035`).
- Older frontend/editor directions mentioning Tailwind or Tiptap are superseded (`DEC-032`, `DEC-033`).
- Older mock integration approach is rejected (`DEC-031`).
- Older V1 statements that exclude public access are superseded by final Chapters 1–3 and approved v5/v5.1 workflow (`DEC-020`).

## Change process

Future decisions must receive a unique `DEC-###`, an explicit status, date/source, owner/approver where known, rationale, impact analysis, affected requirements/docs/tests, and supersession pointer if applicable. See [`05_CHANGE_CONTROL_AND_APPROVAL_RULES.md`](05_CHANGE_CONTROL_AND_APPROVAL_RULES.md).


## Additions from local FRRS follow-up (2026-11-29)

| ID | Status | Decision / finding | Rationale / implementation consequence | Evidence |
|---|---|---|---|---|
| DEC-045 | CONFIRMED | Local FRRS source snapshot reviewed at branch `syllabihub-integration`, commit `8fe46d7`; no SyllabiHub launch/handoff route exists. | OpenCode must recheck the current checkout and implement the new same-tab launch/handoff after the contract is agreed. | `FRRS(2).zip`; source inspection report |
| DEC-046 | CONFIRMED | IDP configuration is intentionally absent from the supplied local `.env`; the SyllabiHub IDP homepage button remains static during FoR. | No live provider calls or IDP config restoration during FoR; activation deferred to Capstone authorization. | User clarification 2026-11-29; source key-presence inspection |
| DEC-047 | CONFIRMED | The inspected FRRS local `.env` has `APP_URL=http://localhost` without an explicit port. | Before implementing absolute redirects/callbacks, verify and configure each app URL to match its actual local port; do not assume the archive `.env` is the current runtime configuration. | `FRRS(2).zip` safe configuration inspection; user-confirmed run arrangement |
| DEC-048 | APPROVED_DIRECTION | Use unique explicit session-cookie names, proposed `FRRS_SESSION` and `SYLLABIHUB_SESSION`. | Cookies share host/path across ports; separate names/stores/keys/DBs are required. Also verify XSRF/CSRF cookie isolation. | User clarification; local FRRS config/source inspection |
| DEC-049 | CONFIRMED | Both FRRS Admin and Director can update submission statuses in the inspected local source. | Do not describe FRRS Director as read-only; SyllabiHub permissions remain separate. | `routes/web.php`, `role:admin,director` |
| DEC-050 | CONFIRMED | The SyllabiHub homepage/local return and public-view navigation must remain in the same browser tab; no popup or new tab is intended. Current labels are `Login Locally via FRRS`, `Login SyllabiHub via FRRS (IDP)`, and `Public View Access`. | Preserve one continuous browser experience; the local button redirects to FRRS and returns after successful auth/role selection; public access opens in the same tab; the IDP control remains inactive during FoR. | User clarification 2026-11-29 |
| DEC-051 | CONFIRMED | Updated Chapter 1 Study Context and Participants excerpt states 64 faculty + 1 HAP, faculty are primary respondents, students are excluded from questionnaire evaluation, and public viewing is assessed technically. | Treat screenshot as updated passage-level evidence; leave frozen Chapter 1 v5 PDF unchanged until a complete revised PDF is supplied. | User-provided screenshot 2026-11-29; Chapter 3 §§3.2.2–3.2.3 |
| DEC-052 | CONFIRMED | Local test identity role choices are user-confirmed: HAP can select FRRS `admin` or `superadmin`; Director can select `director` or `faculty`; Faculty selects `faculty`. | Use the explicitly selected FRRS role as the SyllabiHub authority context; credentials remain excluded from docs, fixtures, logs and prompts. | User clarification 2026-11-29 and explicit confirmation 2026-11-30 |
| DEC-053 | CONFIRMED | Implementing the local FRRS-to-SyllabiHub launcher and secure same-tab handoff is a required OpenCode FoR development task; minimal local FRRS source changes are in scope where needed. | Recheck the user's current checkout, propose the precise route/contract/plan and obtain approval for that technical contract before editing. No live IDP/FLSS/production calls or unrelated FRRS changes. | User clarification 2026-11-29; inspected local source snapshot |
