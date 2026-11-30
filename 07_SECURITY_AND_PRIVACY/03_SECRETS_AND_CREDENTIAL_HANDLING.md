---
title: "Secrets and Credential Handling"
status: "APPROVED_DIRECTION"
phase: "FoR M1/M2"
reviewed: "2026-11-29"
sources:
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md"
  - "SyllabiHub New Conversation Pack, 02_FRRS_LOCAL_INSPECTION_AND_SECURITY_NOTES.md"
  - "FRRS AGENTS read-only reference"
related:
  - "01_SECURITY_BASELINE_AND_THREAT_MODEL.md"
  - "02_DATA_CLASSIFICATION_PRIVACY_AND_RETENTION.md"
  - "../04_SYSTEM_ARCHITECTURE/05_AUTHENTICATION_HANDOFF_DESIGN.md"
  - "../05_TECHNICAL_DESIGN/09_CONFIGURATION_AND_LOCAL_ENVIRONMENT.md"
---

# Secrets and Credential Handling

## Separate secret domains

FRRS and SyllabiHub have independent `.env` files, APP_KEYs, session cookies/stores, database credentials and future integration client secrets. Do not copy values between apps. Do not use FRRS's OpenAI credential for SyllabiHub AI; the latter is Capstone-only and requires a separate provider decision.

## Never commit or package

- `.env`, `.env.*` with real values, APP_KEY, DB password, API keys, OAuth/client secrets.
- Authorization codes, access/refresh tokens, session cookies/IDs, raw IDP claims.
- Real production/staging credentials, private user data or exported personal records.
- SQL backups or live database snapshots.

The current Handoff v2 package intentionally contains no raw environment files, SQL dump, secret values, runtime logs or vendor/node_modules directories.

## Local configuration handling

Use example environment templates with clearly fake placeholders. Generate a unique SyllabiHub APP_KEY. Use local test-only credentials and non-production services. Set mail to log/fake. Keep secrets out of screenshots, terminal output, code review, generated documents and OpenCode prompts unless a secure secret-management path is actually available and explicitly authorized.

## Logging and debugging

Redact sensitive keys and values before logging. Never dump full request headers, cookies, session, full external claims, complete environment or provider response containing secrets. Do not ask the user to paste secrets into chat. Use safe identifiers and correlation IDs.

## Rotation and incident response

If a secret is exposed: stop using it, notify owner, rotate at source, remove from future commits/artifacts, review access/logs and record incident. Do not rewrite shared git history or remove audit evidence without explicit approval. The current secret-rotation state is not verified (`OPEN-021`).


## Separate local Laravel applications

The local setup uses separate FRRS and SyllabiHub project folders and `.env` files. SyllabiHub sets an explicit `SYLLABIHUB_SESSION`; FRRS derives `frrs-session` from `APP_NAME` because its `SESSION_COOKIE` is unset. `FRRS_SESSION` is a proposed override that has **not** been applied. These are configuration values, not secrets. Keep each APP_KEY, session store and database separate. Inspect CSRF/XSRF, state and logout-marker cookie names too because cookies are not isolated by port. Never put the local integration secret, PKCE verifier, authorization code or revocation signature key in frontend assets, URLs, committed files or logs.
