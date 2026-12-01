---
title: "FoR Delivery Scope Changes — Brief for Manuscript Chapters 1–3"
status: "APPROVED"
phase: "FoR"
date: "2026-12-01"
supersedes: "Phase boundary that limited FoR to Modules 1 and 2 only (for this module)"
related:
  - "REBUILD_PLAN.md"
  - "02_GOVERNANCE_AND_DECISIONS/02_APPROVED_DECISION_BASELINE.md"
  - "03_REQUIREMENTS_AND_WORKFLOWS/03_BUSINESS_RULES_AND_VALIDATION.md"
  - "04_SYSTEM_ARCHITECTURE/04_FRRS_INTEGRATION_BOUNDARY.md"
  - "05_TECHNICAL_DESIGN/07_DOCUMENT_PROCESSING_AND_VERSIONING.md"
---

# FoR Delivery Scope Changes — Brief for Manuscript Chapters 1–3

## How to use this document

This brief lists **everything that changed in the Fundamentals of Research (FoR)
delivery scope** so that Chapters 1, 2 and 3 of the manuscript can be updated
consistently.

Rules for whoever edits the manuscript:

1. **Do not invent** requirements beyond this brief. Anything marked `OPEN` is
   still undecided and must not be written as a finished feature.
2. **Do not remove** the existing FoR modules (login, RBAC, maintenance, audit,
   system process). They remain in scope.
3. Keep the existing system name, institutional context and academic phase
   framing (FoR vs Capstone).
4. When a statement conflicts with this brief, this brief wins.

---

## 1. Summary of the change

The FoR scope previously covered:

- **Module 1:** Log In, RBAC (roles and permissions), Maintenance, Audit Trail.
- **Module 2:** System Process.
- SyllabiHub retrieved the official course syllabus template **from FRRS** and
  only prepared a mapped copy of it.

The FoR scope now **also** includes:

> **Course Syllabus Template Authoring** — the HAP Administrator authors a full
> course syllabus inside SyllabiHub using a rich-text editor, saves it in a
> SyllabiHub workspace with revisions, optionally imports an existing Word file,
> downloads PDF/DOCX copies for reference, and sends a chosen version to FRRS
> **as a draft** with one action.

This directly addresses the manuscript's stated problem: **repeated manual file
uploads** and **disconnected authoring and revision management**.

---

## 2. Before and after

| Area | Before | After |
|---|---|---|
| Template source | FRRS only (retrieved copy) | FRRS **and** SyllabiHub-authored |
| Authoring | Done outside the system in Word | Done inside SyllabiHub with a rich-text editor |
| Upload to FRRS | Manual download from one tool and upload to FRRS | One action: **Send to FRRS as draft** |
| Revision history | None for the master template | Workspace revisions with autosave |
| File format handling | Retrieve `.docx` only | Import `.docx`, edit online, export `.docx` and `.pdf` |
| Draft/finalized choice | n/a | **Draft only** from SyllabiHub; finalizing stays in FRRS |

---

## 3. Actors and responsibilities

| Actor | Responsibility in the new flow |
|---|---|
| **HAP Administrator** (FRRS `admin`, mapped to SyllabiHub Admin) | Creates and edits the master course syllabus, imports Word files, manages workspace drafts and revisions, downloads PDF/DOCX references, sends the version to FRRS as a draft for a chosen course code and program |
| **Super Administrator** | Everything the Admin can do, plus governance of permissions and configuration |
| **Faculty** | Receives the course syllabus in their workspace; may restructure sections in their own copy (same editing freedom), but cannot author the master template |
| **Director** | Reviews and decides on completed syllabi (unchanged) |
| **FRRS** | Remains authoritative for institutional identity, roles, academic data, official template status and records; receives the pushed draft |

> The push target selection (course code + program) is made by the HAP
> Administrator at the moment of sending, not automatically by the system.

---

## 4. New end-to-end process: authoring a course syllabus template

**P-00 — Course mapping is mandatory (`DEC-167`)**

A workspace cannot be created for an arbitrary course. The New template form lists
the courses and programs coming from FRRS, for example `INTE 403 · DIT 3-1`.
A course that is not in FRRS cannot receive an authored template.

**P-01 — Create from scratch (primary path)**

1. HAP Admin opens the **Template Authoring** workspace.
2. Creates a new template and selects the course code and program it belongs to.
3. The system loads the **PUP syllabus structure preset** (section 9). The preset
   is authoritative for structure, so merged cells and nested tables are correct
   by construction.
4. Institutional sections arrive with their placeholder content; every other
   section arrives as an outline with blank content.
5. The Admin edits content in a rich-text editor (headings, paragraphs, lists,
   tables, merged cells).
6. The system **autosaves** and records a revision.
7. The Admin may still restructure the preset: add, remove, rename or reorder
   sections, tables, rows and columns.

**P-02 — Continue from an existing Word file (optional, assisted)**

1. HAP Admin chooses **Import from Word** and uploads a `.docx`.
2. The system converts the file into editable content and maps it onto the
   current structure.
3. A **preview** shows what was carried across and what needs attention.
4. The Admin fixes the remainder and continues editing.
5. Autosave and revisions continue as in P-01.

> Import is a convenience, not the primary path. Creating from the preset avoids
> the fidelity problem entirely.

**P-03 — Reference downloads**

1. From the workspace the Admin downloads the current work as **PDF** or
   **DOCX**.
2. These files are **for reference only** and are never the submission artifact.

**P-04 — Send to FRRS as draft (`DEC-168`)**

1. The Admin opens a saved template and chooses **Send to FRRS as draft**.
2. The dialog confirms the course and program already bound to the workspace.
3. The system generates a `.docx` from the saved revision and pushes it to FRRS.
4. FRRS stores it as a **draft** in the Course Syllabus Template module.
5. The Admin sees a result (success or failure with a reason) and the push is
   audited in SyllabiHub.
6. Finalizing in FRRS remains a FRRS decision.

Pushing is **optional**. The Admin may instead download the DOCX and upload it
manually in FRRS.

**P-05 — Finalized template returns to SyllabiHub (`DEC-169`)**

1. When the FRRS template is finalized, the HAP Administrator runs **Retrieve
   from FRRS** in the Templates module. There is no scheduled synchronisation and
   no FRRS webhook.
2. It is stored as a new template snapshot.
3. The HAP Administrator **manually** marks the correct snapshot as official
   (`DEC-166`).

**P-06 — Faculty authoring (`DEC-165`)**

1. A faculty member retrieves the official template into their own workspace.
2. They complete the course-specific content.
3. They either **save a draft** or **send the syllabus to the Director**.
4. The Director approves or returns it.
5. Approval makes that syllabus **official** and publishes it to the public
   catalogue.
6. The previous official version becomes **archived** but stays publicly visible.

Drafts never appear publicly.

---

## 5. FRRS integration

### 5.1 Existing (already implemented, FoR)

| Capability | Direction | State |
|---|---|---|
| Authentication handoff and session introspection | FRRS → SyllabiHub | Implemented |
| Context revocation on FRRS logout | FRRS → SyllabiHub | Implemented |
| Course template **retrieval** (metadata + file) | FRRS → SyllabiHub | Implemented, read-only |

### 5.2 New (approved)

| Capability | Direction | State |
|---|---|---|
| Push an authored `.docx` into the FRRS course syllabus template | SyllabiHub → FRRS | **Approved** (`DEC-155`) |

Confirmed contract:

- The push creates a `course_syllabi` row in FRRS with `faculty_id = null`, the
  **chosen `program_id`** and `syllabus_status = 'draft'`.
- **It always appends a new row**; nothing is replaced, so every pushed version
  stays visible in FRRS (`DEC-158`).
- The course-level template file is never modified.
- FLSS synchronisation is never triggered, because only `finalized` triggers it
  and SyllabiHub only ever requests `draft`.
- Server-to-server using the existing client credentials.
- The file type and size are validated by FRRS; no caller-supplied path.
- Audited on both sides.
- Only **Admin and Super Admin** may push (`DEC-159`).
- After a successful push, the SyllabiHub UI shows the result with a direct link
  to the FRRS Course Syllabus Template screen, plus an OK action.

---

## 6. Data model additions

New SyllabiHub tables (Conceptual; names may change at implementation):

| Entity | Purpose |
|---|---|
| `syllabus_workspaces` | One authoring workspace per template owned by an admin |
| `syllabus_workspace_revisions` | Immutable snapshots of the editor content, numbered |
| `syllabus_section_presets` | Reusable PUP structure presets, optionally per course and program |
| `syllabus_pushes` | Every send-to-FRRS attempt: revision, course code, program, outcome, timestamp, actor |

Key rules:

- Authored templates live in **their own tables**, separate from the retrieved
  FRRS snapshots (`template_packages`).
- A revision is **immutable** once created; editing produces a new revision.
- A push references the **exact revision** that was sent.

---

## 7. Permissions

`OPEN` — the permission key names are fixed at implementation. The holders below
are approved, and every permission is enforced server-side:

| Capability | Intended holder |
|---|---|
| Open the authoring module | Admin, Super Admin |
| Create and edit own workspace templates | Admin, Super Admin |
| Import a Word file | Admin, Super Admin |
| Download PDF/DOCX reference copies | Admin, Super Admin |
| Send to FRRS as draft | Admin, Super Admin |
| Manage presets | Admin, Super Admin |
| Faculty restructure their own workspace | Faculty (own records only) |

All permissions are enforced server-side, not only by hiding buttons.

---

## 8. Lifecycle

**Authored template (SyllabiHub workspace)**

```
Draft → In Review → Sent to FRRS → Superseded / Archived
```

- `Draft` — being authored.
- `In Review` — optional internal check before sending.
- `Sent to FRRS` — a revision was pushed; the FRRS result is recorded.
- `Superseded` — a newer revision was sent.
- `Archived` — removed from the active list; retained as history.

**Retrieved FRRS snapshot (existing)**

```
Retrieved → Under Preparation → Under Validation → Ready for Faculty Use → Retired
```

Both lifecycles are separate. A SyllabiHub push does not change the FRRS
template status beyond creating a draft.

---

## 9. Verified syllabus structure (default preset)

Derived from a real PUP course syllabus sample
(`INTE 403 Systems Administration and Maintenance`).

| # | Section | Shape | Content when the template is created |
|---|---|---|---|
| 1 | Document title | “COURSE SYLLABUS” | Fixed |
| 2 | Course information | Table: course code, course title, course credit, prerequisite, semester, school year, instructor, schedule, room | Course code and title pre-filled; the rest blank |
| 3 | Course description | Paragraph block | Blank |
| 4 | Vision, mission and college goals | Nested tables with free text | **Placeholder content pre-filled** |
| 5 | Program Learning Outcomes (PLO) | Table with PLO statements plus an alignment matrix to institutional outcomes | Outline only, blank cells |
| 6 | Course Learning Outcomes (CLO) | Table with CLO statements plus an alignment matrix to PLOs | Outline only, blank cells |
| 7 | Outcomes-Based Teaching and Learning Plan (OBTL) | Large table: week, desired learning outcomes, content/topics, instructional delivery design (face-to-face and flexible), assessment (face-to-face and flexible), alignment to CLOs | Outline only, blank cells |
| 8 | List of references | Books and websites | Blank |
| 9 | Classroom policy | Two columns: face-to-face delivery and flexible teaching and learning activities | Blank |
| 10 | Grading system | Midterm and final term tables with class standing weights | Outline only, blank weights |
| 11 | Course requirements | Bulleted list | Blank |
| 12 | Signatories | Prepared by, reviewed and checked by, recommending approval, approved by | Role labels only; names blank |

**Placeholder policy (`DEC-154`)**

- **Pre-filled institutional content:** Vision, Mission, Quality Policy Statement,
  Institutional Learning Outcomes (ILO) and College Goals and Objectives.
  These are content placeholders, not just headings.
- **Blank outlines:** every other section keeps its heading, table shape and
  labels, but the course-specific content is left for the faculty to complete.

**Fixed page furniture (`DEC-157`)**

The **header and footer are fixed** and belong to the institutional template, not
to the course content:

- **Header:** university and campus identity, official logo and the document
  title band.
- **Footer:** page numbering and document control information.

Rules:

- Admin and Faculty cannot edit, remove or restyle the header or footer.
- They are applied at **DOCX and PDF generation**, so every exported file carries
  the same institutional frame.
- The editor shows a **locked header and footer band** around the content, drawn
  from the same definition, so the author always sees the institutional frame.
- A **print-styled preview** repeats the header and footer on every page using
  `@page` rules, which is closer to the final output than the editing canvas.
- The generated PDF/DOCX remains the **authoritative** output; the UI states it.
- Changing the header or footer requires a **preset update by the Super Admin**.

`OPEN` — the exact header and footer content (logo file, wording, page-number
format) must be supplied from the official PUP syllabus template before
implementation.

Characteristics that the editor and data model **must** support:

- Tables with **merged cells** (row and column spans)
- **Nested tables**
- **Alignment matrices** with a variable number of outcome columns
- Variable row counts (weeks, outcomes, references)
- Mixed content inside one section (text and tables together)
- Logos and images

Characteristics that may vary per course code and program:

- Number of PLO/CLO columns
- Presence or absence of sections
- Section names and ordering
- Additional tables requested by the instructor

---

## 10. Non-functional requirements affected

| Area | Requirement |
|---|---|
| Fidelity | Import preserves all text, headings, lists and table structure; visual layout may differ and must be reviewable before editing |
| Performance | Editor autosave under 1 second; template list under 2 seconds |
| Storage | Private local storage; no public URLs for drafts |
| Security | Upload validation (type, size, signature), authorization on every action, no path traversal |
| Audit | Workspace creation, edits, imports, downloads and every FRRS push are audited |
| Accessibility | WCAG 2.2 AA for the editor shell, dialogs and tables |
| Responsiveness | Usable at 360, 768, 1024 and 1440 px |

Limits already approved: **100 MB** upload cap; `.docx` source required for
authoring import; PDF is a preview/reference format only.

---

## 11. Scope boundaries

**Still FoR**

- Authentication, RBAC, maintenance, audit
- System process module
- Template authoring workspace, revisions, import, reference downloads
- Send to FRRS as draft
- Public catalogue **shell** only (no published content yet)

**Still Capstone**

- Full dashboard
- AI features
- Institutional IDP sign-in
- Director review automation beyond the approved manual flow
- Public catalogue enrichment beyond the shell

---

## 12. Impact on Chapter 1

**Problem statement** — add the authoring gap explicitly:

- Course syllabi are prepared outside the system and uploaded manually, causing
  duplicated files and inconsistent versions.
- There is no single place where the master course syllabus is authored,
  versioned and published to the official records system.

**Objectives** — add a specific objective:

> To design and develop a course syllabus authoring workspace that lets the HAP
> Administrator create, revise and publish a course syllabus template directly to
> the institutional records system as a draft.

**Scope and delimitation** — state that:

- Authorship moves into SyllabiHub.
- Publication to FRRS is **draft-only**.
- Final approval, FLSS synchronisation and official status remain in FRRS.
- Import is assisted, not a perfect visual clone.

**Significance of the study** — add the HAP Administrator as a direct beneficiary.

---

## 13. Impact on Chapter 2

- Review related systems for **online document authoring and collaboration**
  (word processors, document management systems) and for **learning-content
  authoring**.
- Justify why a general-purpose word processor is insufficient: no institutional
  template governance, no revision lineage, no direct publication to the records
  system.
- Review **document format conversion** literature (DOCX ↔ HTML) and state the
  known fidelity limits.
- Methodology: add the **proof of concept** requirement for the editor,
  covering import and export fidelity, before full integration.

---

## 14. Impact on Chapter 3

Update or add:

1. **Context diagram** — new external interaction: SyllabiHub → FRRS write.
2. **Use case diagram** — new use cases: Create template, Import Word file, Edit
   sections, Save revision, Download PDF/DOCX, Send to FRRS as draft.
3. **Data flow diagrams** — authoring flow and push flow.
4. **Entity relationship diagram** — workspace, revisions, presets, pushes.
5. **Data dictionary** — new entities and fields.
6. **Screen designs** — workspace list, editor, structure panel, import preview,
   send dialog, push history.
7. **Test cases** — import fidelity, revision immutability, push draft-only,
   authorization, audit, large file rejection.

---

## 15. Diagrams and figures to update

| Figure | Change |
|---|---|
| System context | Add the SyllabiHub → FRRS draft push |
| System boundaries | Move template authoring from FRRS to SyllabiHub |
| Process flow (current) | Show manual authoring and manual upload as the problem |
| Process flow (proposed) | Show authoring, autosave, revision, one-action push |
| ERD | Add the four new workspace entities |
| Use case | Add the six authoring use cases |

> Note: the proposed process flow in the earlier Chapter 1 draft was already
> identified as incorrect by the project owner. Use this brief when rebuilding it.

---

## 16. Suggested wording (copy-paste)

**Objective**

> To design and develop a course syllabus template authoring module that enables
> the HAP Administrator to create, revise and publish a course syllabus template
> directly to the Faculty Records and Reporting System as a draft, eliminating
> repeated manual file uploads.

**Scope statement**

> The system allows the HAP Administrator to author a course syllabus using an
> online editor, save revisions in a private workspace, import an existing Word
> document for continued editing, download PDF and DOCX reference copies, and
> send a selected revision to the institutional records system as a draft. Final
> approval, official status and institutional synchronisation remain the
> responsibility of the records system.

**Limitation statement**

> Document import is assisted. Text, headings, lists and table structures are
> preserved, but visual layout may differ from the original file and requires
> review by the author.

---

## 17. Open questions (must not be presented as finished in the manuscript)

1. How are images and logos handled on import?
2. What happens when a SyllabiHub revision and a FRRS edit diverge?
3. The exact header and footer content (logo file, wording, page-number format)
   is still to be supplied.

Settled and no longer open: the FRRS push target and append behaviour
(`DEC-155`, `DEC-158`), draft-only pushes (`DEC-152`), who may push (`DEC-159`),
the editable preset (`DEC-150`), the placeholder policy (`DEC-154`), assisted
import (`DEC-149`), the proof-of-concept scope (`DEC-156`) and the fixed header
and footer (`DEC-157`).

---

## 18. Decision traceability

| Decision | Meaning |
|---|---|
| `DEC-148` | Authoring module is part of FoR |
| `DEC-149` | DOCX import re-enabled as assisted import |
| `DEC-149` | Editor import/export fidelity is a PoC gate |
| `DEC-150` | PUP structure is a preset that can be edited |
| `DEC-151` | Authored templates use dedicated workspace tables with revisions |
| `DEC-152` | Every push creates a FRRS draft; action named “Send to FRRS as draft” |
| `DEC-153` | Preset-first authoring; DOCX generated from the structured model |
| `DEC-154` | Institutional sections carry placeholder content; the rest are blank outlines |
| `DEC-155` | Push writes a `course_syllabi` draft row for the chosen program |
| `DEC-156` | Proof of concept limited to import, edit and export fidelity |
| `DEC-157` | Header and footer are fixed institutional elements |
| `DEC-158` | A push appends a new `course_syllabi` row |
| `DEC-159` | Admin and Super Admin may push |
| `DEC-162` | DOCX is generated from a Word master template filled with structured data |
| `DEC-163` | Umo is the FoR experimental editor presentation |
| `DEC-164` | Faculty workspaces start from the finalized FRRS template |
| `DEC-165` | Faculty draft or send to the Director; approval makes it official and public |
| `DEC-166` | Course template official marking stays manual |
| `DEC-167` | Authored templates must map to an FRRS course and program |
| `DEC-168` | Push to FRRS is optional and draft-only |
| `DEC-169` | Finalized FRRS templates link in through the manual Retrieve action |
| `DEC-095` | Editor proof of concept required before integration |
| `DEC-097` | PHPWord is the DOCX generation library; template-first |
| `DEC-139` | FRRS keeps its `finalized`/`draft` semantics and FLSS synchronisation |
| `DEC-085` | Archive-first retention; permanent delete only from archive |

---

## 19. Glossary

| Term | Meaning |
|---|---|
| **HAP** | Head of Academic Programs; the institutional administrative role |
| **Course syllabus template** | The master course syllabus for a course code and program, from which faculty workspaces start |
| **Workspace** | The SyllabiHub area where an author edits and stores their own templates |
| **Revision** | An immutable saved snapshot of a workspace template |
| **Preset** | A reusable section structure, defaulting to the PUP syllabus format |
| **Push** | Sending a saved revision to FRRS as a draft |
| **Assisted import** | Converting a Word file into the editable structure with a review step, not a pixel-perfect clone |
| **FRRS** | Faculty Records and Reporting System, the institutional records system |
