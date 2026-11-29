---
title: "Actors, Roles and Responsibilities"
status: "CONFIRMED"
phase: "FoR + Capstone"
reviewed: "2026-11-30"
sources:
  - "SyllabiHub - Chapter 1 [Draft v5].pdf, pp. 18-24"
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.2.2-3.2.3 and 3.3.2"
  - "FRRS - Meeting Notes.pdf, pp. 1-5"
  - "11-9-2026 Transcription - Parts 1-3.pdf"
  - "Four FRRS role how-to videos, full-timeline visual frame sampling at approximately two-second intervals; narration not transcribed"
related:
  - "03_SCOPE_AND_SYSTEM_BOUNDARIES.md"
  - "../03_REQUIREMENTS_AND_WORKFLOWS/07_RBAC_AND_PERMISSION_MATRIX.md"
  - "../04_SYSTEM_ARCHITECTURE/07_AUTHORIZATION_AND_RBAC_ARCHITECTURE.md"
---

# Actors, Roles and Responsibilities

## Institutional/system actors

| Actor | Authority and expected interaction | Boundary / evidence qualification |
|---|---|---|
| Faculty Member | Primary SyllabiHub author; opens assigned course/term workspace, edits content, saves/revises, generates files and confirms handoff | FRRS authenticates and supplies institutional context; faculty owns working content and final handoff decision |
| Head of Academic Programs (HAP) | Owns/maintains official master templates and their institutional readiness/status in FRRS; participates in consultation and applicable evaluation | Do not move HAP's official template administration into SyllabiHub |
| Dean / University Director | FRRS-side formal review/approval/decline and institutional oversight; in the reviewed local source, Director and Admin both can update submission statuses through a shared guarded route | FRRS write permission does not automatically grant SyllabiHub write permission; SyllabiHub Director/oversight access remains separately defined and may be read-only |
| Authorized FRRS Administrator / Reviewer | Receives formal submission and performs FRRS-side validation/review process | FRRS remains authority for receipt and outcome |
| FRRS System | Identity/authentication, institutional role selection, academic context, official templates, formal receipt/review/approval, records and institutional notifications | Integration behavior must be inspected, not assumed |
| SyllabiHub Admin / Super Admin | Receives the SyllabiHub role that corresponds to the currently selected FRRS `admin` / `superadmin` role; administers SyllabiHub only within that profile’s configured permissions | The selected FRRS role drives the mapped SyllabiHub role; it does not grant FRRS or cross-system powers beyond the explicit SyllabiHub permission checklist |
| Public Viewer (Student/Faculty) | Anonymous viewer who searches approved and publicly eligible syllabus versions | Not part of survey respondent population; cannot view drafts or internal files |
| OpenCode / Developer | Inspects source, plans, implements approved requirements and tests | Must follow root `AGENTS.md` and phase gate |

## Respondent population and system actor are not the same

The latest user-supplied Chapter 1 Study Context and Participants excerpt states 65 individuals (64 faculty + 1 HAP), faculty as primary respondents, students excluded from questionnaire evaluation and public-viewing functions assessed through technical testing. This aligns with Chapter 3 §§3.2.2–3.2.3, including the 39-faculty target and one HAP administrative stakeholder. The earlier Chapter 1 v5 PDF is unchanged and is outdated for that passage only; see `OPEN-001` and the supplementary screenshot in `11_REFERENCE_MATERIALS/source_materials/Research_Clarifications/`.

## Role vocabulary

- **FRRS institutional role:** role assigned and managed by FRRS; authoritative for institutional access and role-selection context.
- **SyllabiHub application role:** the SyllabiHub permission profile deterministically mapped from the explicitly selected FRRS institutional role; it does not create an institutional identity.
- **FRRS active-role context:** the specific FRRS role the user selected for the current authenticated session; this is the source for the corresponding SyllabiHub role.
- **Mapped role profile:** the SyllabiHub permission checklist associated with the mapped role key. It is not independently selected by the user.
- **Role default:** default module/action permission set for a SyllabiHub role.
- **Individual override:** authorized account-level adjustment that takes precedence according to an approved precedence model.
- **HAP:** institutional owner of source-template governance in FRRS.
- **Director:** institutional reviewer/oversight actor in FRRS; don't assume a SyllabiHub administrator.

## Approved FRRS-to-SyllabiHub role mapping

The user clarified and approved a direct mapping: the explicitly selected FRRS role determines the corresponding SyllabiHub application role for that authenticated session. Do not create a second, unrelated role-selection step or assign an arbitrary SyllabiHub role based only on the person's name/title.

| FRRS selected role key | SyllabiHub mapped role/profile | Interpretation |
|---|---|---|
| `faculty` | `Faculty` | Faculty context, including when the same person also holds Director/Admin/Super Admin roles in FRRS |
| `admin` | `Admin` (HAP/academic-administration context where applicable) | When HAP selects FRRS Admin, the SyllabiHub role is Admin |
| `director` | `Director` | Director context |
| `superadmin` | `Super Admin` | When HAP selects FRRS Super Admin, the SyllabiHub role is Super Admin |

HAP is an institutional office/person context, not a separate FRRS role key in the reviewed source. The FRRS role selected in the current session controls the mapping. For example, the same HAP account maps to SyllabiHub Admin when `admin` is selected and SyllabiHub Super Admin when `superadmin` is selected. A Director account that selects `faculty` maps to SyllabiHub Faculty; if the user selects `director`, it maps to SyllabiHub Director.

The mapped SyllabiHub role profile supplies a predefined categorized module/action permission checklist. Only the mapped SyllabiHub Super Admin profile may edit global role-default checklists. SyllabiHub Admin may manage individual account overrides only when explicitly delegated a bounded target-profile and permission-key scope by Super Admin. Overrides are scoped to the external identity **and** selected FRRS role context; they do not change the mapped role itself or permit a Faculty context to impersonate Admin/Super Admin. The proposed exact per-action defaults and final allow/deny conflict rule remain for user review (`OPEN-030`); delegation schema/expiry and protected-key catalogue remain open (`OPEN-031`).

FRRS must explicitly validate that the selected role is currently assigned to the authenticated user. Do not use the `User::getActiveRoleAttribute()` first-assigned-role fallback to infer the selected role. Unknown/unmapped role keys fail closed. See [`FRRS role-to-SyllabiHub role mapping`](../04_SYSTEM_ARCHITECTURE/10_FRRS_ROLE_TO_SYLLABIHUB_ROLE_MAPPING.md).
