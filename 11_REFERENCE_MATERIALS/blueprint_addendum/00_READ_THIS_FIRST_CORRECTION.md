# SyllabiHub Handoff v2 — Documentation Blueprint Correction

**Purpose:** This addendum corrects a gap in the earlier New Conversation Pack. The earlier pack summarized many approved decisions, but it did not specify the complete file-by-file Markdown documentation architecture that Handoff v2 must contain, nor did it define the expected content and OpenCode enforcement rules in sufficient detail.

**This addendum supplements the earlier context package. It does not replace it.** The project context, approved decisions, final Chapters 1–3, Handoff v1, and sanitized FRRS source remain relevant.

## Copy-ready message to send in the active new conversation

We need to strengthen the Handoff v2 preparation instructions. The previous context package captured much of our project context and approved decisions, but it did not fully specify the Markdown documentation structure and the detailed content each file must contain for OpenCode.

Please read this addendum carefully, especially:

- `01_HANDOFF_V2_FILE_TREE_AND_DOCUMENT_SPECIFICATION.md`
- `02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md`
- `03_REQUIREMENTS_TRACEABILITY_AND_PHASE_GATES.md`
- `04_APPROVED_TECHNICAL_DECISIONS_AND_DEFERRED_ITEMS.md`
- `05_DOCUMENTATION_PREPARATION_SEQUENCE_AND_QUALITY_GATE.md`

Use these as a detailed supplement to the previously attached `00_START_HERE_AND_MASTER_PROMPT.md` and project context files. Do not discard the earlier context or repeat questions already answered.

Our intended outcome is not merely a short README and a generic `AGENTS.md`. We need a complete, development-focused Handoff v2 with a clearly organized folder structure, separate Markdown documents for the agreed subject areas, explicit file-by-file content requirements, cross-references, stable requirement and decision IDs, source traceability, and enforceable OpenCode instructions.

Before drafting the package, inspect the final Chapters 1–3 PDFs, the original Handoff v1 ZIP and its internal files, the seven approved discussion records, the relevant source materials, and the sanitized FRRS source ZIP if it is attached. Use the actual source content; do not rely only on previous summaries. Preserve Handoff v1 and Chapters 1–3 unchanged.

Prepare Handoff v2 as a separate folder/package. Do not begin implementing the SyllabiHub application during this documentation task. First produce an inventory of the available sources, resolve only genuine evidence conflicts using the approved authority hierarchy, and then prepare the documentation according to the file tree and specifications in this addendum.

Do not collapse all topics into one or two enormous Markdown files. Create the individual files in the proposed structure. You may make a well-justified small adjustment if source inspection proves it necessary, but document the reason and preserve the coverage. Do not create empty placeholder documents merely to fill the tree; where information is unresolved, create a useful document that clearly records the unresolved status, evidence reviewed, and next verification step.

Most importantly, make OpenCode understand both what it must build and what it must not build, modify, assume, or take authority over. The Fundamentals of Research and Capstone phase boundary is mandatory: implement the current FoR requirements first; defer the full Dashboard and all SyllabiHub AI implementation until Capstone. Preserve the existing OpenAI integration in FRRS.

After creating Handoff v2, run a documentation consistency review: check every approved decision is represented, every current requirement has an ID and acceptance criteria, every requirement is assigned to the correct academic phase, every unresolved item is clearly marked, all internal links work, and no superseded technical direction is presented as current.

Please tell me exactly which source files you were able to inspect, which you could not inspect, and any limitations. Then deliver the complete Handoff v2 folder and ZIP for review. Do not claim any implementation, source verification, or test execution that did not actually happen.

## Why this correction is necessary

The Handoff v2 package is intended to be OpenCode's durable project operating context. It must do more than retell the conversation. It must translate decisions into:

1. A navigable documentation system.
2. A project-specific root `AGENTS.md`.
3. A traceable requirements and acceptance framework.
4. Technical design documents that distinguish approved choices from proposals and unresolved choices.
5. Security, integration, testing, and operational guardrails.
6. A phase-aware roadmap and an explicit Fundamentals of Research-to-Capstone handover.

The exact file tree and contents are specified in the companion documents in this addendum.
