---
title: "Git Branching and Change Workflow"
status: "APPROVED_DIRECTION"
phase: "FoR + Capstone"
reviewed: "2026-11-30"
sources:
  - "SyllabiHub New Conversation Pack, 02_FRRS_LOCAL_INSPECTION_AND_SECURITY_NOTES.md"
  - "FRRS AGENTS read-only reference"
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md"
related:
  - "03_OPENCODE_WORKFLOW_AND_REPORTING.md"
  - "04_DEPENDENCY_AND_VERSION_MANAGEMENT.md"
  - "../02_GOVERNANCE_AND_DECISIONS/05_CHANGE_CONTROL_AND_APPROVAL_RULES.md"
---

# Git Branching and Change Workflow

## Repository separation

FRRS and SyllabiHub are separate repositories and working trees. Do not add SyllabiHub files to FRRS or use FRRS branch state as SyllabiHub branch state.

## FRRS branch facts to verify

Prior context records private fork `hez3012/FRRS`, branch `syllabihub-integration`, origin only and no upstream remote by intentional choice. Preserve this configuration unless the user explicitly changes it. Do not add `upstream` as a routine cleanup. Check the current branch, remotes and status without printing credentials.

## SyllabiHub branch policy

No actual SyllabiHub repository/branch name has been supplied. Inspect before proposing branch names. A small-feature branch workflow is recommended; confirm the user's preferred branch naming and remote structure first. Do not create remotes, change default branch, force-push or rewrite history without approval.

## Change sequence

1. Confirm clean/dirty working tree and current branch.
2. Read root `AGENTS.md`, linked requirements, decisions, architecture and tests.
3. Identify IDs, phase, dependencies, exact file scope, DB/FRRS impact and rollback.
4. Obtain explicit approval for sensitive/high-impact changes.
5. Make one cohesive, reviewable change; avoid unrelated refactors.
6. Run targeted tests, then relevant regression checks.
7. Review diff for secrets, accidental generated files and unintended FRRS edits.
8. Update docs/traceability/test evidence/milestones.
9. Commit using a clear message; do not claim a commit exists unless it does.

## FRRS modifications

Any FRRS changes require explicit user approval, actual current file inspection, minimal scope, exact changed-file rationale, regression tests and rollback. Keep FRRS modifications clearly distinguished from SyllabiHub code changes and local-only findings.

## Protected operations

No force push, history rewrite, credential rotation, branch deletion, destructive reset, database restore or bulk file deletion without explicit approval and a recovery plan.


## New SyllabiHub repository bootstrap

The first sequence is a documentation-only baseline. Create the new SyllabiHub directory as a sibling to FRRS, extract the complete handoff tree at its root, initialize a local repository on `main` only if the folder is not already a repository, add a safe `.gitignore`, inspect the staged scope and commit the documentation baseline after user review. Do not scaffold Laravel in Sequence 01. A Private GitHub remote named `SyllabiHub` is recommended, but confirm the authenticated owner, exact repo name and Private visibility before creating `origin` or pushing. See `07_PROJECT_BOOTSTRAP_AND_REPOSITORY_SETUP.md`.
