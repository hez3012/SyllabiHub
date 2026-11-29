# New Conversation — File Upload Checklist

Use this checklist when opening the new ChatGPT conversation for SyllabiHub Handoff v2 preparation.

## A. Attach these files

### 1. Context and instructions — from this package

Attach these Markdown files:

- `00_START_HERE_AND_MASTER_PROMPT.md`
- `01_PROJECT_CONTEXT_AND_APPROVED_DECISION_BASELINE.md`
- `02_FRRS_LOCAL_INSPECTION_AND_SECURITY_NOTES.md`
- `03_NEW_CONVERSATION_FILE_CHECKLIST.md` (optional but recommended)

You can also attach the complete ZIP containing all four files. Best practice: attach the ZIP and the two final research chapter PDFs separately. Paste the copy-ready master prompt from `00_START_HERE_AND_MASTER_PROMPT.md` as the first message, or attach the file and explicitly tell ChatGPT to read and follow it.

### 2. Final approved research chapters — attach separately

Attach only the current final baseline PDFs:

- `SyllabiHub - Chapter 1 [Draft v5].pdf`
- `SyllabiHub - Chapter 2 [Draft v5].pdf`
- `SyllabiHub - Chapter 3 [Draft v7].pdf`

These are the latest finalized baseline versions recorded in the previous conversation. Do not substitute older versions such as Chapter 1 v4, Chapter 2 v4, Chapter 3 v5, or Chapter 3 v6. Do not revise Chapters 1–3 while preparing Handoff v2 unless the user later expressly changes that instruction.

### 3. Existing Handoff v1 — attach the original ZIP

Attach:

- `SyllabiHub_Research_Handoff (2).zip`

This is the prior Handoff v1 archive. Preserve it unchanged. It includes:

- Existing Markdown context and decision documents.
- Approved discussion records B, C, D, E, F, H, and I.
- FRRS discovery meeting notes and three transcripts.
- Four role/how-to videos under `Meeting_How_To_Videos/`.
- Client interview preparation guide and preliminary requirements analysis.
- Legacy technical references, including the two-part comprehensive technical reference and revised scope guide.
- PUP research manual and reference manuscript.
- Repository guideline file for FRRS reference only.

The new conversation should inspect the archive and identify which items are active evidence, approved discussion records, or legacy/historical references. Older technical references contain superseded decisions and must not override the current approved baseline.

### 4. FRRS source — attach the prepared filtered export

Attach this file separately:

- `FRRS_SOURCE_FOR_HANDOFF_SANITIZED.zip`

This filtered source export was prepared from the previously uploaded `FRRS.zip` in the prior conversation. **You do not need to sanitize the source manually.** The original `FRRS.zip` remains unchanged; the new export is a separate, smaller review copy.

It retains the relevant FRRS application source, routes, middleware, configuration source, migrations, tests, safe project manifests/lockfiles, `.env.example` (if present), and FRRS's `AGENTS.md` as a read-only reference.

The export excludes real `.env` files, logs, runtime storage and uploads, `vendor`, `node_modules`, `.git`, generated `public/build` assets, database data artifacts, database seeders containing real-looking account details and a shared test password, formal portrait images, and database dumps. Email and Philippine mobile-number literals found in retained text/source files were replaced with safe placeholders. A notice inside the archive documents these exclusions and limited redactions.

The archive passed ZIP integrity testing and a scan for common high-confidence credential patterns found no matches. This is still a best-effort filtered export, not a guarantee that every possible secret or personal datum has been removed. Treat it as a source-inspection snapshot, not a deployable replacement for the local FRRS project. Do not execute application commands or connect it to databases/services during Handoff v2 preparation.

## B. Do NOT attach these files again

Do not upload:

- The raw separate environment reference file `env(1)` or any `.env`.
- The previously uploaded original `FRRS.zip` (not sanitized). Attach `FRRS_SOURCE_FOR_HANDOFF_SANITIZED.zip` instead.
- The SQL backup `DB_BACKUP_u810553028_test_frrs_20261124_000007_2JOoXDmT.sql.gz`.
- Raw database exports containing user, role, audit, session, notification, or other real records.
- Runtime logs such as `laravel.log`.
- Private user/faculty/student documents or real syllabus uploads.

The local database is already restored and confirmed working by the user. It is not required for Handoff v2 documentation preparation.

## C. Optional supporting files

The following are optional if the new conversation needs to review exact figures/layouts outside the final PDFs or clarify visual references:

- `Conceptual Framework (v5).png`
- `Current Process Flowchart (v3.5).png`
- `Proposed Process Flowchart (v5) - Part 1.png`
- `Proposed Process Flowchart (v5) - Part 2.png`

If the final chapter PDFs already show the same figures clearly, these separate PNGs are not necessary.

Do not attach unrelated draft artwork, duplicate chapter versions, or the Capstone Defense Presentation draft. The user explicitly said to disregard that defense presentation draft.

## D. Recommended first message in the new conversation

After attaching the files, paste the following:

> We are continuing the SyllabiHub project from a previous conversation. Please read `00_START_HERE_AND_MASTER_PROMPT.md` first and follow it. Then inspect the other context files, the final Chapters 1–3 PDFs, the Handoff v1 ZIP, and `FRRS_SOURCE_FOR_HANDOFF_SANITIZED.zip` if attached. Our first task is to prepare Handoff v2 in a separate package; do not start coding the application. Preserve Handoff v1 and the final Chapters 1–3 unchanged. Confirm which files you can actually access, identify the source authority and any genuine gaps, then prepare the Handoff v2 documentation package.

## E. Final upload sanity check

Before sending, confirm:

- [ ] You attached the three correct final chapter PDFs (Ch1 v5, Ch2 v5, Ch3 v7).
- [ ] You attached the original Handoff v1 ZIP unchanged.
- [ ] You attached this context package or all four Markdown files.
- [ ] You did not attach raw `.env` files or the separate env reference.
- [ ] You did not attach the old unredacted FRRS ZIP.
- [ ] You did not attach the SQL backup or database rows.
- [ ] You attached `FRRS_SOURCE_FOR_HANDOFF_SANITIZED.zip` instead of the original FRRS ZIP.
- [ ] You stated that the immediate task is Handoff v2 preparation, not application coding.
