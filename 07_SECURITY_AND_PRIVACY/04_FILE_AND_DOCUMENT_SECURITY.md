---
title: "File and Document Security"
status: "APPROVED_DIRECTION"
phase: "FoR M2"
reviewed: "2026-11-29"
sources:
  - "SyllabiHub - Chapter 1 [Draft v5].pdf, pp. 4-6, 20-24"
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.2.4-3.2.5 and 3.5"
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md"
related:
  - "01_SECURITY_BASELINE_AND_THREAT_MODEL.md"
  - "../05_TECHNICAL_DESIGN/06_FILE_STORAGE_AND_UPLOAD_HANDLING.md"
  - "../05_TECHNICAL_DESIGN/07_DOCUMENT_PROCESSING_AND_VERSIONING.md"
  - "../08_TESTING_AND_QUALITY/04_DOCUMENT_PROCESSING_TEST_MATRIX.md"
---

# File and Document Security

## Upload safety

Treat PDF, DOCX, images and any imported template as untrusted. Validate extension, MIME and signature; enforce the approved 100 MB limit; use safe filename/key generation, authorization, storage quota and integrity checksum. Reject malformed or unsupported content. DOCX and PDF are the only accepted formats (`DEC-087`). Scan with ClamAV where available (installed locally as 1.5.5); quarantine or reject on detection. Do not assume a 10 MB limit from FRRS applies to SyllabiHub.

## Processing safety

- Process documents in a controlled server-side context with bounded memory/time.
- Avoid executing macros, embedded scripts or external links.
- Do not render raw DOCX/PDF content as trusted HTML.
- Sanitize extracted rich text and encode on output.
- Limit archive expansion if ZIP or embedded package parsing is introduced.
- Record processing failure without discarding the source revision.
- Keep generator/parser versions and artifact checksum in metadata.

## Storage and retrieval

Drafts, revisions, internal mapped templates, pending submissions and working generated artifacts are private. Store on the local private disk (`storage/app/private`, `DEC-088`) outside the public web root, and authorize every fetch/preview/download on the server. Use opaque storage keys rather than user-supplied paths. For public files, resolve only versions holding a recorded review approval that are not private or withdrawn. No guessable object key may bypass the catalogue check.

## Preview and download

Set safe content-type and disposition headers; serve untrusted files through a controlled endpoint. Consider Content Security Policy and sandboxing for previews. A document should not be embedded inline merely because a browser can display the media type. Do not expose filesystem paths, internal bucket names or private URL signatures.

## Retention and deletion

Do not hard-delete content with dependent revision, handoff, approval, audit or public-history references. Retention is indefinite (`DEC-085`); deletion is archive-first, and permanent removal happens only from the archive with explicit confirmation and audit. Withdrawn/deleted course behaviour remains subject to institutional confirmation (`OPEN-024`).
