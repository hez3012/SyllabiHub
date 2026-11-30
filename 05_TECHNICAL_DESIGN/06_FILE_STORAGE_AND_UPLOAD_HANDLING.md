---
title: "File Storage and Upload Handling"
status: "APPROVED_DIRECTION"
phase: "FoR M2"
reviewed: "2026-11-29"
sources:
  - "SyllabiHub - Chapter 1 [Draft v5].pdf, pp. 4-6, 20-24"
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.2.4-3.2.5 and 3.7"
  - "Approved Discussion H"
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md"
related:
  - "07_DOCUMENT_PROCESSING_AND_VERSIONING.md"
  - "08_API_AND_INTEGRATION_CONTRACTS.md"
  - "../07_SECURITY_AND_PRIVACY/04_FILE_AND_DOCUMENT_SECURITY.md"
  - "../09_DEVELOPMENT_OPERATIONS/06_BACKUP_RESTORE_AND_RECOVERY.md"
---

# File Storage and Upload Handling

## Ownership

SyllabiHub stores its faculty working files, generated PDF/DOCX outputs and any internal mapped template representations it is authorized to hold. FRRS remains the source of official institutional master templates and official submission/approval records. SyllabiHub must not write to FRRS storage directly or assume FRRS file paths are local/shared.

## Storage direction

Provider is **resolved**: the local private disk (`storage/app/private`) is the confirmed FoR storage provider (`DEC-088`). Serve files only through authorized download routes; never expose a public URL. Do not connect to AWS/S3 or an institutional bucket without explicit approval. Production storage requires an approved provider, access model, encryption, retention, backup and operational owner.

**Approved upload policy (`DEC-087`):** 100 MB maximum; DOCX and PDF only; extension + MIME + magic-byte validation; randomized storage names; private disk. ClamAV scanning is required where available — locally installed as ClamAV 1.5.5 with updated signatures.

## Upload validation

Before accepting any file, verify:

- Actor is authenticated and authorized for the target workspace/resource.
- Allowed file extension, MIME type and file signature are consistent.
- File size is within an approved limit (`OPEN-018`; do not copy FRRS's historical 10 MB setting as SyllabiHub policy).
- Name/path is generated safely; prevent traversal and collisions.
- Content is treated as untrusted; use malware scanning if an approved scanner is available.
- Private files are stored outside public web root or behind private object access controls.
- Metadata and document association are validated independently from client-supplied names.

## Download and preview

Private draft files and generated working outputs are served only through authorized controller/storage access. Public files are served only after the recorded review approval permits publication and the version is not private or withdrawn. Avoid direct persistent public URLs for drafts. Set safe content-disposition and content-type headers; use attachment disposition for private downloads where appropriate. Validate every file retrieval, not just the page list.

## Integrity and lifecycle

Use generated storage keys unrelated to user-supplied names. Keep an artifact record with format, revision association, size, MIME/signature, checksum, generated timestamp, generator/version, status and storage reference. A generated file from a prior revision remains associated with that revision; do not overwrite it silently.

## Security and backup

Private storage requires least-privilege filesystem/object permissions. Protect against path traversal, malicious macros/content, archive bombs where archive handling is later added, unsafe inline rendering and accidental public exposure. Backup file content and corresponding metadata/database consistently; verify restore. Do not include private uploads or real user docs in this handoff package.
