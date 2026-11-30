---
title: "Use Cases and End-to-End Workflows"
status: "APPROVED_DIRECTION"
phase: "FoR + Capstone"
reviewed: "2026-11-29"
sources:
  - "SyllabiHub - Chapter 1 [Draft v5].pdf, pp. 1-6, 18-24"
  - "Proposed Process Flowchart v5 Part 1 PNG"
  - "Proposed Process Flowchart v5.1 Part 2 PNG"
  - "Approved Discussions B/C/D/F/H"
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.1-3.4"
related:
  - "01_FUNCTIONAL_REQUIREMENTS.md"
  - "03_BUSINESS_RULES_AND_VALIDATION.md"
  - "07_RBAC_AND_PERMISSION_MATRIX.md"
  - "../04_SYSTEM_ARCHITECTURE/05_AUTHENTICATION_HANDOFF_DESIGN.md"
  - "../05_TECHNICAL_DESIGN/07_DOCUMENT_PROCESSING_AND_VERSIONING.md"
---

# Use Cases and End-to-End Workflows

## Use case catalogue

| ID | Actor(s) | Goal | Main path | Alternate/failure path | Phase |
|---|---|---|---|---|---|
| UC-001 | Faculty, FRRS, SyllabiHub | Sign in locally | Faculty selects Login Locally → FRRS login → institutional role selection → verified handoff → SyllabiHub session | Invalid/expired/replayed handoff; no role selected; FRRS unavailable → safe denial/retry | FoR M1 |
| UC-002 | Public Viewer | Browse public syllabi | Public View Access → search course → view availability → choose approved/public eligible version → view/download | No approved version → availability notice → return to search | FoR M2 |
| UC-003 | HAP/FRRS, SyllabiHub Admin | Provision source template | FRRS official template published → authorized retrieval → mapping/preparation → validation → Ready for Faculty Use | Retrieval or mapping failure → retain last known valid mapping; report not ready | FoR M2 |
| UC-004 | Faculty | Create and edit course/term document | Open assigned workspace → default mapped template loaded → faculty edits → autosave/manual save | Session expiry/save conflict/network failure → retain recovery data and safe prompt | FoR M2 |
| UC-005 | Faculty | Manage working revisions | View revision list → compare → restore selection → new revision created | No historical revision; restore conflict; unavailable revision → no destructive overwrite | FoR M2 |
| UC-006 | Faculty | Prepare outputs | Run readiness → resolve missing items → generate PDF preview and DOCX separately → verify status | Either format fails/outdated; retry without losing draft | FoR M2 |
| UC-007 | Faculty, SyllabiHub, FRRS | Submit syllabus to FRRS | Review PDF/inspect DOCX → explicit confirm → handoff attempt → FRRS receipt | No DOCX, no confirmation, timeout, decline, duplicate retry → retain evidence and status | FoR M2 |
| UC-008 | Director, SyllabiHub | Review and decide | Director opens submitted syllabus → reviews content and readiness → records approve or reject with comment → approval auto-publishes unless kept private | Reject → returns to Faculty with reason; withdrawn → removed from public view, history preserved | FoR M2 |
| UC-009 | SyllabiHub Admin | Configure permissions | Select SyllabiHub role/account → configure permitted module actions → save and audit | Unauthorized change, conflicting override or invalid state → reject/rollback | FoR M1 |
| UC-010 | Authorized oversight/admin | Inspect audit trail | Open restricted audit screen → filter events → view metadata | Unauthorized viewer; retention/record missing → deny and record safe outcome | FoR M1 |
| UC-011 | SyllabiHub Admin | Perform app maintenance | Open app-owned setting/permission catalogue → edit approved item → save/audit | Unknown maintenance item or FRRS-owned record → do not expose action | FoR M1 |
| UC-C01 | Authorized users | Use full Dashboard | Enter Capstone Dashboard → inspect approved metrics/visualizations | No approved metric source/access → do not display misleading data | Capstone M3 |
| UC-C02 | Faculty | Request advisory AI output | Choose one of four approved AI capabilities → review suggestion/analysis → apply/edit/discard | Provider timeout/invalid output/data policy breach → safe failure, no mutation | Capstone M3 |

## End-to-end workflow catalogue

### WF-001 — Local authentication and session establishment

1. Display the three exact homepage choices.
2. Faculty chooses `Login Locally via FRRS`; navigation stays in the same browser tab.
3. Redirect to FRRS local auth using a registered callback and protected state value (exact route/contract unverified).
4. FRRS authenticates and resolves multi-role selection.
5. FRRS validates the explicitly selected role is currently assigned to the authenticated identity.
6. FRRS issues the approved-direction short-lived one-time handoff code bound to SyllabiHub state and PKCE challenge.
7. SyllabiHub validates and redeems the code server-to-server, maps the selected role to the corresponding SyllabiHub profile, and establishes its own session.
8. SyllabiHub server validates state/callback, redeems code server-to-server, validates issuer/client/audience/expiry/one-time use and role/context as applicable.
9. Create SyllabiHub session with regenerated session ID and least-privilege context.
10. On any failure, deny access safely; do not accept query string identity claims.

### WF-002 — HAP master template retrieval and readiness (Part 1)

FRRS remains authoritative for source master and official status. An authorized SyllabiHub process retrieves the approved/Finalized source and relevant academic identifiers. SyllabiHub records source provenance, maps required fields/layout to the Umo-compatible representation, prepares and validates it through the five-state internal readiness lifecycle, and makes it available only when Ready for Faculty Use. Existing faculty documents are not silently rebased when the source template changes.

### WF-003 — Faculty workspace authoring and revision

FRRS context authorizes assigned course and term. SyllabiHub shows the corresponding workspace and mapped template. Faculty explicitly creates/opens a working document, edits in Umo, sees save state, uses autosave and Save Now, and creates meaningful checkpoints. Faculty may view/compare/restore previous checkpoints; restore creates a new revision. All content references remain tied to the original FRRS source version.

### WF-004 — Readiness, PDF and DOCX

Faculty chooses Ready for Submission. SyllabiHub identifies the saved revision, runs deterministic completeness/readiness checks, and returns precise failures. When passed, it separately generates PDF preview and DOCX. It records the status of each format independently. PDF may be reviewed in-browser; DOCX must be successfully stored before handoff is enabled. A failure does not destroy draft/revision.

### WF-005 — Explicit FRRS handoff (Part 2)

Faculty reviews PDF preview and DOCX, selects Submit to FRRS, and confirms. SyllabiHub performs authorized package validation and attempts handoff using the actual verified FRRS contract. It records its local attempt status. Only FRRS-confirmed receipt may transition the SyllabiHub view to a received state. If FRRS does not confirm, retain revision/DOCX and record failed or unconfirmed state; allow user-initiated retry with idempotency/reconciliation rules only after those are verified. FRRS performs official file validation, review and decision. An FRRS institutional approval reference, when received, is recorded as a separate institutional fact; the Director's SyllabiHub review decision remains the publication gate described in WF-008.

### WF-006 — Public catalogue

Anonymous visitor opens public URL, searches course subject/title and views availability. If no published syllabus is available, display the availability notice and return-search option. If available, display only current/historic versions that hold a recorded review approval, are not marked private, and have not been withdrawn; the selected version may be viewed/downloaded. No SyllabiHub login is required. Drafts, pending submissions, rejected versions, internal reports and restricted metadata are denied at the data-access layer.

### WF-007 — Permission maintenance and audit

An authorized SyllabiHub administrator opens app role/account settings, edits only permissions within their own authority, confirms the change and saves. SyllabiHub records actor, affected role/account, resource, changed permission identifiers, timestamp and outcome without logging credentials. Role default/override precedence must be approved before coding.

### WF-008 — Director review and publication

Faculty submits a saved revision for review. SyllabiHub places the submission in a pending-review state and notifies the Director profile. The Director opens the submission, reviews the content and readiness result, and records exactly one decision: `approved` or `rejected`, with a bounded comment, through a modal that states what the decision does and does not mean. A rejection returns the submission to Faculty with the reason and never publishes it. An approval publishes the version automatically unless "Approve but keep private" was selected. The published record stores the decision reference, approver, decision time, publication time and actor. Super Admin may later withdraw the version; withdrawal removes it from public view while preserving the decision and history. At no point does the decision claim FRRS receipt or institutional approval.

## Workflow invariants

- A handoff attempt is not an FRRS receipt; receipt is not institutional approval; a Director review decision gates publication but is not FRRS approval.
- Template readiness is not official HAP template status.
- PDF and DOCX output states are independent.
- Public browsing is no-login but not public access to every record.
- Failures must preserve saved working data and historical evidence.
