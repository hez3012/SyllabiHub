---
title: "Future AI Design — Capstone Only"
status: "DEFERRED_CAPSTONE"
phase: "Capstone M3"
reviewed: "2026-11-29"
sources:
  - "SyllabiHub - Chapter 1 [Draft v5].pdf, pp. 1-6"
  - "SyllabiHub - Chapter 2 [Draft v5].pdf, §§2.2 and synthesis, pp. 3-4, 8-10"
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.1, 3.3, 3.4 and 3.5"
  - "Approved Discussion E; Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md"
related:
  - "10_FUTURE_DASHBOARD_DESIGN_CAPSTONE_ONLY.md"
  - "../01_PROJECT_CONTEXT/02_ACADEMIC_PHASES_AND_MODULE_REQUIREMENTS.md"
  - "../08_TESTING_AND_QUALITY/01_TEST_STRATEGY.md"
  - "../07_SECURITY_AND_PRIVACY/02_DATA_CLASSIFICATION_PRIVACY_AND_RETENTION.md"
---

# Future AI Design — Capstone Only

## Phase status

The four advisory capabilities remain part of the overall approved SyllabiHub project scope but all SyllabiHub AI implementation is deferred to Capstone (`FR-C02`–`FR-C05`, `DEC-034`). FoR must not add an AI provider, prompts, service, inference pipeline, AI-only dependency/configuration, AI schema/table, AI UI or dashboard element. No placeholder AI service is allowed.

## Approved capability names

1. **Draft Content** — advisory generation of syllabus content.
2. **Improve Content** — advisory improvement of faculty-provided content.
3. **Analyze Syllabus** — advisory analysis against appropriate template/course references.
4. **Summarize and Explain** — advisory summary/explanation of syllabus content.

## Human authority

Faculty remains the author and decision-maker. AI output may be reviewed, edited, applied or discarded. AI must not independently approve, submit, finalize, alter source templates, or silently overwrite a faculty document. It must not run actions against FRRS or use an AI result to bypass readiness, authorization or institutional review.

## Capstone selection gates

Before provider selection or integration, approve:
- Provider/model and hosting/data region.
- Privacy, retention, training-use policy, data handling and institutional authorization.
- Whether prompts/outputs may include confidential or personal syllabus content.
- Server-side credential storage and model access controls.
- Prompt/version management and input context strategy.
- Content filtering, injection defense, output schema validation and error handling.
- Timeouts, retries, rate/usage limits and cost monitoring.
- Logging/redaction and audit event policy.
- Fallback behavior and user notice.
- Evaluation dataset and faculty rating procedure.

## Output quality evaluation

Chapter 2 §2.2 and Chapter 3 §3.3 define three study-specific dimensions:
- Accuracy and Preservation of Provided Information and Intended Meaning.
- Relevance and Completeness of Required Content.
- Clarity and Coherence.

Chapter 3 expects standardized scenarios, prompts, reference materials and generated outputs so faculty assess comparable outputs. Use synthetic or appropriately authorized references; never expose personal/confidential records to an external provider without authorization. These are evaluation criteria, not a provider choice.

## FRRS OpenAI integration

Preserve the existing FRRS OpenAI integration. It is independent from future SyllabiHub AI. Do not remove it or repurpose FRRS credentials for SyllabiHub. SyllabiHub must have its own future provider decision and secrets after Capstone approval.
