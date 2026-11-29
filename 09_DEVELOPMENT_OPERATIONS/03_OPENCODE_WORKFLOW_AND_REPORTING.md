---
title: "OpenCode Workflow and Reporting"
status: "APPROVED"
phase: "FoR + Capstone"
reviewed: "2026-11-29"
sources:
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md and 07_DEVELOPMENT_SEQUENCE_AND_IMPLEMENTATION_GATES.md"
  - "SyllabiHub New Conversation Pack, 00_START_HERE_AND_MASTER_PROMPT.md"
related:
  - "../../AGENTS.md"
  - "../../00_START_HERE.md"
  - "../../02_GOVERNANCE_AND_DECISIONS/05_CHANGE_CONTROL_AND_APPROVAL_RULES.md"
  - "../../03_REQUIREMENTS_AND_WORKFLOWS/05_REQUIREMENTS_TRACEABILITY_MATRIX.md"
---

# OpenCode Workflow and Reporting

## Required task response format

For a significant implementation request, OpenCode should first report:

- **Goal and requirement IDs:** what is being changed and in which phase.
- **Evidence inspected:** exact docs, source paths, branch/revision and relevant methods/routes.
- **Plan:** files/components to change, dependencies, FRRS boundary, DB/storage impact and security implications.
- **Approval needed:** any high-risk or sensitive operation; do not proceed without it.
- **Tests:** specific test IDs and commands planned; do not claim tests before running them.
- **Rollback:** how to revert or recover if the operation fails.

After completing work, report changed files, behavior implemented, migrations/config changes, actual commands run, actual test results, known limitations, open items and documents updated.

## Rules

- Read root `AGENTS.md` and relevant subject docs every session; do not rely on chat history alone.
- Inspect existing code before suggesting architecture or creating files.
- Respect FoR/Capstone gates; no SyllabiHub AI/full Dashboard during FoR.
- Never invent routes, API fields, role mappings, thresholds or retention policies.
- Use actual authorized local FRRS behavior; no mock adapter.
- Use synthetic data; protect database names and secrets.
- Ask for approval before FRRS changes, destructive DB/file operations, external services, security/permission model changes, major dependency choices, production actions or phase changes.
- Do not use massive one-shot refactors. Prefer small batches with diffs and tests.
- Update requirement traceability, decision log, risk/open item register, test matrix and milestone status after changes.
- Keep tests marked `NOT_EXECUTED` until actually run.

## Session report template

```text
Task / requirement IDs:
Phase/module:
Sources inspected:
Repository / branch / commit:
Plan approved by:
Files changed:
FRRS impact:
DB/storage impact:
Security/privacy impact:
Commands run:
Tests run + exact outcomes:
Known limitations / open items:
Documentation updated:
Rollback / next gate:
```

## Stop conditions

Stop and report if the actual source contradicts this handoff, the current FRRS contract is absent, a decision is ambiguous, a requested change crosses the academic phase boundary, a permission would expose private information, a DB target cannot be confirmed, or a destructive operation lacks explicit authorization.
