---
title: "Components and Responsibility Boundaries"
status: "APPROVED_DIRECTION"
phase: "FoR + Capstone"
reviewed: "2026-11-29"
sources:
  - "SyllabiHub - Chapter 1 [Draft v5].pdf, pp. 1-6, 13-14, 20-24"
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.1-3.3 and 3.7"
  - "FRRS meeting notes/transcripts Parts 1-3"
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md"
related:
  - "01_SYSTEM_CONTEXT_AND_ARCHITECTURE.md"
  - "04_FRRS_INTEGRATION_BOUNDARY.md"
  - "../03_REQUIREMENTS_AND_WORKFLOWS/08_MAINTENANCE_OWNERSHIP_MATRIX.md"
---

# Components and Responsibility Boundaries

## Component ownership table

| Component | System owner | Input | Output | Must not own |
|---|---|---|---|---|
| Identity and authentication | FRRS | Credentials, institutional auth context, role-selection action | Verified identity and role context; authorized handoff | SyllabiHub local password store |
| Institutional role selection | FRRS | User's institutional role assignments | Resolved role/academic context | SyllabiHub institutional-role administration |
| Official template management | FRRS/HAP | Institutional template updates/approval | HAP-approved/Finalized source template/version | SyllabiHub official master template editing/status |
| Template mapping/readiness | SyllabiHub | Authorized FRRS template/version | Mapped editor representation and internal readiness state | FRRS template authority |
| Faculty workspace/editor | SyllabiHub | Verified user, assigned course/term, mapped template | Working document and revisions | Official approval |
| Revision manager | SyllabiHub | Saved working content | Viewable/compared/restorable revision checkpoints | FRRS audit/history or hidden overwrite |
| Document processor | SyllabiHub | Saved revision and template mapping | PDF preview, DOCX output, independent status | Claim of official institutional validation |
| Handoff orchestrator | SyllabiHub | Confirmed prepared DOCX + faculty consent | FRRS submission handoff attempt and local correlation record | Official receipt/review/approval decision |
| Institutional approval workflow | FRRS | Formal submitted file | Official receipt, institutional review, approval/decline, institutional record | SyllabiHub |
| Publication review decision | SyllabiHub (Director profile) | Submitted SyllabiHub syllabus | Approve/reject decision with comment; publication gate | FRRS institutional approval, official receipt, or FRRS public-eligibility authority |
| Public catalogue | SyllabiHub read-only interface, based on the recorded review decision | Recorded review approval plus publication state | Current/historic public version list and document | Drafts, rejected, pending, private, withdrawn or internal-only content |
| App RBAC/Maintenance | SyllabiHub | Approved app-specific roles and config | Enforced permission set | FRRS institutional user/role settings |
| Audit trail | Each application owns its own event history | Significant events in that system | Traceable audit metadata | Cross-system replacement of other's audit log |

## Separation of concerns within SyllabiHub

Keep responsibilities understandable in the Laravel app: controllers should translate HTTP requests, authenticate request context, authorize and orchestrate a use case; models represent persisted SyllabiHub entities/relationships; complex domain workflows may use targeted action/service classes when there is real orchestration. Use Livewire/Alpine for UI interaction and Blade for server-rendered pages. Do not create a layer for every CRUD action mechanically. See [`02_LARAVEL_MVC_AND_CODE_ORGANIZATION.md`](../05_TECHNICAL_DESIGN/02_LARAVEL_MVC_AND_CODE_ORGANIZATION.md).

## Integration ownership anti-patterns to avoid

- SyllabiHub directly querying or writing FRRS database tables.
- Copying FRRS user/role/course/template tables as a second authority.
- Treating a SyllabiHub admin as FRRS Super Admin by name alone.
- SyllabiHub marking an item approved from a successful network response without validating official FRRS status.
- Public endpoints serving the same broad file route used for faculty drafts.
- Audit events duplicated or modified across both systems without defined contract.
