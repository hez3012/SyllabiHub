---
title: "Phase 10 — Director Review and Public Catalogue"
status: "TESTED_PASS"
phase: "FoR Stage 10A–10C"
date: "2026-12-01"
related:
  - "09_DEVELOPMENT_OPERATIONS/41_PHASE_06_FACULTY_WORKSPACE_REPORT.md"
  - "02_GOVERNANCE_AND_DECISIONS/02_APPROVED_DECISION_BASELINE.md"
---

# Phase 10 — Director Review and Public Catalogue

## Goal

Close the loop: the Director decides on a submitted syllabus, the approved version
becomes the official syllabus for its course and program, and the public catalogue
shows approved versions to anonymous visitors (`DEC-165`).

## Delivered — 10A, the review queue

| Change | Detail |
|---|---|
| `GET /oversight` | Queue of `submitted` faculty workspaces, oldest first, plus the last 20 decisions |
| `GET /oversight/{id}` | Review screen: course, program, faculty reference, revision, faculty note, and the **submitted PDF** |
| Files | `GET /oversight/{id}/submission.pdf` (inline) and `/submission.docx` (download), restricted to `syllabus-submissions/` |
| Access | `oversight.review.decide` only — Faculty, Admin and Super Admin are refused |
| Empty state | “Nothing is waiting.” |

The Director reviews the **frozen submission**, not the live editor. That keeps the
review honest: what was sent is what is judged, and it matches the oversight
permission that explicitly excludes live workspace body content.

## Delivered — 10B, the decision

| Change | Detail |
|---|---|
| Approve | `POST /oversight/{id}/approve` with a **Publish to the public catalogue** checkbox and an optional note |
| Approve + publish | `status = approved`, `official_slot = official`, `published_at` set |
| Approve privately | `status = approved`, no official slot, no publication date |
| Previous official | Steps down to `archived` and loses the official slot, but keeps `published_at` so it **stays publicly visible** |
| Return | `POST /oversight/{id}/return` with a **required** note; `status = rejected`, workspace becomes editable again and flips to `draft` on the next save |
| Locking | Approved and archived faculty workspaces are read-only; archive and delete are refused |
| Faculty view | The returned note is shown in the editor sidebar as *Returned by the Director* |
| Uniqueness | DB unique index on `(course_code, program_key, official_slot)`, so two official versions can never exist |
| Audit | `SYLLABUS_APPROVED_AND_PUBLISHED`, `SYLLABUS_APPROVED_PRIVATE`, `SYLLABUS_RETURNED_TO_FACULTY` |

## Delivered — 10C, the public catalogue

| Change | Detail |
|---|---|
| `GET /public` | Anonymous list of published syllabi, grouped by course and program, with search |
| `GET /public/{id}` | Reader view with the PDF frame, DOCX download and **previous versions** |
| Visibility rule | `kind = faculty` **and** `published_at` set **and** `withdrawn_at` null. Drafts, returned work, private approvals and withdrawn versions are never listed and return 404 on direct access |
| Files | `GET /public/{id}/file.pdf` and `/file.docx`, path-guarded to `syllabus-submissions/` |
| Search | Course code, program and title |
| Empty states | Nothing published, no search match, and a version whose files are missing |

## Fixes after owner review (`2026-12-01`)

| Issue | Fix |
|---|---|
| The Director's embedded PDF looked like a bare browser frame | New **document viewer**: a titled bar with *Open* and *DOCX*, a dotted grey stage with the page floating on a shadow, and a footer line. The browser's own PDF toolbar is hidden (`#toolbar=0&navpanes=0&statusbar=0&view=FitH`) so the frame reads as the document itself. The same viewer is used on the public catalogue. |
| A returned syllabus still showed **Sent to Director** in the faculty table | The return request never reached the record in that session: no `SYLLABUS_RETURNED_TO_FACULTY` audit event and an untouched `updated_at`. The endpoint was then exercised through the **full middleware stack** and returned `302 → /oversight`, writing `rejected` plus the note. The stuck development row was repaired the same way. Every failed decision now records `SYLLABUS_DECISION_FAILED` (result `failure`) so a stuck submission is visible in the audit trail. |
| Nothing on the table hinted at a returned syllabus | The status badge reads **Returned** and the Director's note appears under it, truncated. |
| Opening a returned syllabus gave no context | A **modal** opens on load with the Director's note and a *Start editing* button. The read-only "Waiting for the Director" notice no longer appears once the syllabus is returned. |
| Revision Restore/Delete failed silently while sent | Those buttons are hidden whenever the workspace is read-only. Revision deletion is allowed only while the workspace is editable; a locked workspace (submitted, approved, archived) refuses it. |

| Approval and public visibility were the same switch | **Publication is separate** (`DEC-180`): the Director can publish or remove an approved syllabus at any time, from the review screen. The decision, the official marker and the stored files stay; only `published_at` changes. |

## Evidence

| Check | Command | Result |
|---|---|---|
| Oversight tests | `php artisan test --filter=OversightTest` | **13 passed, 45 assertions** |
| Catalogue tests | `php artisan test --filter=PublicCatalogueTest` | **7 passed, 19 assertions** |
| Full suite | `php artisan test` | **167 passed, 934 assertions** |
| Code style | `vendor\bin\pint` | passed |
| Asset build | `npm run build` | built |
| Live data | workspace 5 (`ACCO 013`, submitted) | PDF and DOCX present, queue count 1 |

## Tests added

1. The Director sees a submitted syllabus in the queue.
2. Faculty and Admin cannot open the queue.
3. Approve + publish sets the official slot, publication date, note and audit event.
4. Approving a new version archives the previous official and keeps it published.
5. Approving privately leaves no publication date.
6. Returning requires a note and unlocks the workspace; the next save returns it to draft.
7. Only a submitted syllabus can be decided.
8. The submitted PDF is served to the Director; a missing file is a 404.
9. Anonymous visitors see only published, non-withdrawn syllabi.
10. Private, submitted, returned, draft and withdrawn versions are never listed or reachable.
11. A previous version stays visible with the current one.
12. The published PDF is served anonymously.

## Known limitations

- **No faculty name.** SyllabiHub stores only the FRRS issuer and subject, so the
  Director sees `Faculty #<subject>`. Adding a display name needs an explicit
  claim in the handoff contract; no personal data is copied today.
- **No reviewer assignment.** The permission is named “assigned”, but every
  Director sees the whole queue until an assignment model exists.
- **Withdraw is not exposed yet.** `public_catalogue.withdraw` exists for Super
  Admin, but the catalogue administration surface belongs to the next stage;
  `withdrawn_at` is already enforced by the visibility rule.
- **No notification** is sent to the faculty member when a syllabus is returned.

## Next

**Public catalogue administration** — Super Admin withdraw with history, catalogue
monitoring, then Phase 11 (maintenance, audit trail, configuration).
