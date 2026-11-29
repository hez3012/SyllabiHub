---
title: "Scope and System Boundaries"
status: "APPROVED"
phase: "FoR + Capstone"
reviewed: "2026-11-29"
sources:
  - "SyllabiHub - Chapter 1 [Draft v5].pdf, pp. 1-2, 3-6, 13-24"
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.1, 3.2, 3.3, 3.4 and 3.7"
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md"
related:
  - "02_ACADEMIC_PHASES_AND_MODULE_REQUIREMENTS.md"
  - "04_ACTORS_ROLES_AND_RESPONSIBILITIES.md"
  - "../04_SYSTEM_ARCHITECTURE/02_COMPONENTS_AND_RESPONSIBILITY_BOUNDARIES.md"
  - "../04_SYSTEM_ARCHITECTURE/04_FRRS_INTEGRATION_BOUNDARY.md"
---

# Scope and System Boundaries

## In-scope product capabilities

- Authenticated faculty preparation workspace entered through FRRS-authoritative identity and role context.
- HAP-approved/Finalized FRRS template retrieval, mapping to an Umo-compatible representation, internal SyllabiHub readiness, and authorized workspace provisioning.
- Course/term-bound faculty working documents, in-system editing, autosave/manual save, recovery, and content-based working revision history.
- Keyword/filter search for authorized source templates, assigned workspaces, working documents and history.
- SyllabiHub permission profiles deterministically mapped from the verified selected FRRS role, configurable module/action checklists and account-specific overrides scoped to identity + selected FRRS role context.
- Separate SyllabiHub audit trail, maintenance surface and configuration governance.
- Independent PDF preview/output and DOCX generation/storage; validation/readiness; controlled, explicit faculty-initiated FRRS submission handoff.
- Public, no-login browsing of official approved and public-eligible syllabus versions, including current and historical versions, with safe unavailability notices.
- Quantitative evaluation and technical testing as defined in Chapters 1–3.

## Explicit system ownership

| Capability / record | Authority | SyllabiHub responsibility |
|---|---|---|
| Identity, authentication, institutional account | FRRS | Consume verified context only |
| Institutional role and academic assignment | FRRS | Use verified role/context for authorization inputs; do not redefine institutional truth |
| HAP master syllabus template and official status | FRRS | Retrieve, preserve source reference/version, prepare mapped representation, track separate internal readiness |
| Faculty syllabus working document and draft revisions | SyllabiHub | Own and preserve content/revision lifecycle |
| PDF/DOCX files generated from a saved working revision | SyllabiHub | Generate/store/associate and track each format independently |
| Formal receipt, institutional review/approval/decline | FRRS | Initiate handoff and track externally confirmed outcome |
| Approved syllabus public availability | FRRS official approval + approved eligibility source | Synchronize only confirmed approved/public-eligible versions; expose read-only catalogue |
| SyllabiHub app roles, permissions, account overrides | SyllabiHub | Own and audit its own authorization model |


## FRRS active role → SyllabiHub role boundary

The active FRRS role is authoritative for the SyllabiHub role context. The approved mapping is `faculty` → Faculty, `admin` → Admin (HAP/academic-administration context where applicable), `director` → Director, and `superadmin` → Super Admin. A single person holding multiple FRRS roles receives the SyllabiHub profile corresponding to the role selected for the current FRRS session. SyllabiHub must not independently ask the user to choose a different role or infer role from the person's institutional title. See [`10_FRRS_ROLE_TO_SYLLABIHUB_ROLE_MAPPING.md`](../04_SYSTEM_ARCHITECTURE/10_FRRS_ROLE_TO_SYLLABIHUB_ROLE_MAPPING.md).

## Not SyllabiHub's responsibility

SyllabiHub must not recreate FRRS account management, institutional role assignment, official HAP template lifecycle, formal institutional approval, institutional notification delivery, or FRRS module dashboards. It must not claim local approval is official. It must not become the authoritative identity provider or operate a parallel credential store.

## FoR versus Capstone

FoR implements Module 1 and Module 2, as defined in [`02_ACADEMIC_PHASES_AND_MODULE_REQUIREMENTS.md`](02_ACADEMIC_PHASES_AND_MODULE_REQUIREMENTS.md). The full Dashboard and all SyllabiHub AI implementation are Capstone-only. A basic homepage, public landing page, access selection, role-aware navigation, simple status information and faculty workspace entry are included only where they support FoR workflows.

## Public access boundary

Public viewers do not authenticate and are not institutional SyllabiHub users. They may search and view/download only official syllabus versions that are both approved by FRRS and explicitly marked eligible for public release under the institutional policy/source data. The public interface must not expose draft or in-progress working documents, unapproved versions, internal AI analyses, faculty-only content, restricted administration details, submission metadata, identity/permission information or private file paths. The authoritative field/source for public eligibility is unresolved (`OPEN-012`).

## System and deployment boundary

FRRS and SyllabiHub are separate Laravel application instances/directories with separate databases, `.env`, `APP_KEY`, session storage, and unique session cookie names. Do not co-locate application tables in the FRRS database. Local ports 8000/8001 are provisional only. Integration is through a validated, explicitly authorized handoff—not direct database sharing or an invented mock adapter.

## Known boundaries that still require verification

- Exact FRRS authentication/handoff route and claim structure (`OPEN-004`, `OPEN-005`).
- Authoritative FRRS public-eligibility data source (`OPEN-012`).
- Detailed SyllabiHub Maintenance operating parameters (`OPEN-006`, `OPEN-034`), per-action checklist defaults and allow/deny conflict rule (`OPEN-030`), and override-delegation schema/expiry (`OPEN-031`).
- PDF engine, object/file storage and retention (`OPEN-009`, `OPEN-010`, `OPEN-013`, `OPEN-017`).
