---
title: "Maintenance Ownership Matrix"
status: "APPROVED_DIRECTION"
phase: "FoR M1"
reviewed: "2026-11-29"
sources:
  - "SyllabiHub - Chapter 1 [Draft v5].pdf, pp. 13-14, 20-24"
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.2-3.3"
  - "FRRS meeting notes and 2026-11-09 transcript Parts 1-3"
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md"
related:
  - "07_RBAC_AND_PERMISSION_MATRIX.md"
  - "09_AUDIT_EVENT_CATALOG.md"
  - "../04_SYSTEM_ARCHITECTURE/02_COMPONENTS_AND_RESPONSIBILITY_BOUNDARIES.md"
---

# Maintenance Ownership Matrix

## Guiding rule

Maintenance is not a reason to duplicate FRRS administration. FRRS remains responsible for institutional identity/accounts, institutional roles, academic context and official HAP master templates. SyllabiHub maintains only application-owned configuration and its permission catalogue.

| Maintenance area | System owner | SyllabiHub FoR action | Prohibited duplication / open point |
|---|---|---|---|
| Institutional user identity/profile | FRRS | Read verified identity claims only | Do not create or edit institutional accounts |
| Institutional roles and role selection | FRRS | Consume result after FRRS selection | Do not recreate role assignment UI |
| Academic program/course/term source records | FRRS (confirm exact source endpoints) | Read authorized context and map local workspace references | Do not create parallel authoritative academic records |
| HAP master course templates | FRRS/HAP | Retrieve and map source, record version/provenance | Do not edit or change official status |
| SyllabiHub internal template mapping | SyllabiHub | Prepare/validate Umo-compatible representation; track internal readiness | Must not mutate FRRS source master |
| SyllabiHub application roles | SyllabiHub | Maintain four FRRS-mapped permission profiles and their checklists; only mapped Super Admin edits global defaults | Admin override management is delegated/bounded; see OPEN-030/031 |
| SyllabiHub module/action permission defaults | SyllabiHub | Maintain only by authorized admin | Must be audit logged |
| Individual account overrides | SyllabiHub | Maintain if approved and delegated | Must not exceed administrator's delegation ceiling; precedence pending |
| SyllabiHub local app configuration | SyllabiHub | Maintain approved non-secret settings | Secrets are handled separately; no raw secret display |
| Working document and revision | SyllabiHub | User workspace controls and lifecycle | No FRRS ownership or external edits of drafts |
| Audit retention policy | Institutional policy + SyllabiHub implementation | Apply only after written retention decision | No invented period; OPEN-013 |
| Public eligibility policy | SyllabiHub Director review decision (publication gate) + institution/FRRS institutional record | Consume the recorded review decision; record an FRRS reference separately only when verified | Do not invent an eligibility flag; do not describe SyllabiHub review as FRRS approval; default deny (`DEC-082`, `DEC-083`) |
| Official submission/approval | FRRS | Initiate controlled handoff, track receipt evidence; record the Director's publication decision separately | Director review is a SyllabiHub publication gate, not an FRRS approval clone; no claim of FRRS receipt without a verified receipt (`DEC-082`, `DEC-090`) |

## Approved SyllabiHub-only Maintenance catalogue (direction approved)

SyllabiHub has an independent Maintenance module. It must never change or control FRRS Maintenance. The following controls are approved in principle; detailed UI, data fields, permissions, schedules and failure behavior are still to be specified.

| Candidate SyllabiHub Maintenance area | Recommended responsibility | Boundary / guardrail |
|---|---|---|
| General application configuration | SyllabiHub-owned branding/display settings, approved feature switches and user-facing maintenance notice | No arbitrary `.env` editor; no secrets displayed; no FRRS setting mutation. |
| Workspace Maintenance | Temporarily make the authenticated SyllabiHub workspace unavailable | FRRS continues operating; public catalogue setting remains independent. |
| Workspace Read-only Mode | Allow approved reads while blocking document mutations during selected maintenance windows | Must not imply that the FRRS account/role is read-only; enforce all writes server-side. |
| Public Catalogue Maintenance | Independently suppress public catalogue access when SyllabiHub public service is under maintenance | Does not alter any FRRS approval/public-eligibility state. |
| Scheduled Maintenance | Configure planned start/end windows and notices | Time zone, overlap and emergency override rules require implementation design. |
| Maintenance Message | Configure a clear notice for workspace/public maintenance states | Do not expose internal diagnostics or sensitive outage details. |
| Authorized Bypass | Permit specifically authorized SyllabiHub administrators to access selected app maintenance surfaces | Separate permission and audit event; cannot bypass FRRS validity/revocation checks or public-eligibility rules. |
| Application role catalogue | Maintain SyllabiHub app roles only, with stable identity and protected built-in roles | Never create or change FRRS institutional roles. Role names and deletion policy require approval. |
| Role permission defaults | Configure module/action permissions for each SyllabiHub role | Server-side enforcement; least privilege; changes audited. |
| Individual account overrides | Explicit allow/deny adjustments for a mapped FRRS identity in SyllabiHub | Does not create an institutional account; cannot exceed the operator's delegation ceiling; precedence must be approved. |
| Template mapping and readiness | Inspect mapped SyllabiHub representation, validation issues and its own readiness lifecycle | FRRS/HAP remains source-template owner; no editing official FRRS master files/status. |
| Document processing configuration | Display approved file-type/size constraints and generator availability/config status | Values must be approved; no unbounded arbitrary configuration; no retention period until written policy. |
| Public catalogue operations | Optional global SyllabiHub public-view maintenance switch and catalogue sync health | A global OFF switch may suppress public access; it must not grant publication to individual syllabus versions. Publication comes only from a recorded review approval (`DEC-082`, `DEC-083`). |
| Integration health | Read-only local/FRRS connection status, last successful sync, safe error/correlation summaries | Never display client secrets/tokens or provide a free-form production endpoint editor. |
| SyllabiHub audit viewer | Search/filter SyllabiHub security and business events under narrow permission | Separate from FRRS audit; never include passwords, tokens or full document bodies. |
| SyllabiHub backup/restore operations | Future app-owned DB/file backup status and controlled restore process | Must affect only SyllabiHub resources; restore requires explicit approval and tested rollback. |

### Recommended role separation (PROPOSED)

- **SyllabiHub Super Admin:** mapped from the explicitly selected FRRS `superadmin` role; manages the SyllabiHub governance checklist only within the ultimately approved authority and protected provisioning rules.
- **SyllabiHub Admin:** mapped from the explicitly selected FRRS `admin` role (HAP/academic-administration context where applicable); performs only checklist-authorized SyllabiHub administration.
- **Faculty:** mapped from FRRS `faculty`; maintains only authorized working documents and revisions.
- **Director:** mapped from FRRS `director`; receives the Director checklist. Do not copy FRRS route permissions automatically.
- HAP is not a separate FRRS role key in the inspected source; selected FRRS role (`admin` or `superadmin`) determines the SyllabiHub profile. See the role mapping architecture.

### Recommended permission precedence (PROPOSED)

Use default deny. A defensible model is: explicit account-level deny overrides role default allow; explicit account-level allow may grant only within the maximum delegation ceiling of the granting administrator; otherwise use the role default. A Super Admin-only protected route should manage role defaults and overrides. Require reason, actor, target, before/after permission diff and timestamp in the audit trail for every permission change. Obtain approval before implementing this precedence.

Do not add generic user directory, academic program/course/term CRUD, institutional account CRUD, official master-template editor, notification campaign manager, backup control for FRRS, or arbitrary environment-variable editor unless a new approved scope decision explicitly authorizes it.

## Ownership guardrails

Every maintenance item must identify its owning system, authorized role, affected table/config, validation rule, audit event, test ID and rollback behavior before implementation. If the source owner is uncertain, classify the item `UNRESOLVED` and do not expose a write operation.
