# Handoff v2 — Document Status, IDs, and Cross-Reference Standard

## 1. Status vocabulary

Use these labels consistently. A status label describes the maturity/authority of a statement, not how important it is.

| Status | Meaning | OpenCode treatment |
|---|---|---|
| `CONFIRMED` | Verified fact from source or user-confirmed current state | May be treated as current, within its stated scope |
| `APPROVED` | Explicitly approved requirement/decision | Must be followed unless the user changes it |
| `APPROVED_DIRECTION` | Approved preferred direction, but technical contract/details remain to be validated | Follow the direction; do not pretend details are finalized |
| `PROPOSED` | Recommendation not yet explicitly approved | Do not implement as a binding requirement without approval |
| `UNVERIFIED` | Plausible/currently reported, but not checked against primary evidence | Verify before relying on it for a high-impact decision |
| `UNRESOLVED` | No decision has been made or evidence is insufficient | Record evidence needed; do not guess |
| `DEFERRED_CAPSTONE` | Part of future scope, intentionally not implemented in FoR | Preserve in documentation; do not implement during FoR |
| `SUPERSEDED` | Replaced by a later approved decision | Retain history but do not follow as current instruction |
| `REJECTED` | Explicitly not selected/accepted | Do not revive without explicit reconsideration |
| `IMPLEMENTED_UNVERIFIED` | Code exists but acceptance behavior has not been tested | Do not call complete |
| `TESTED_PASS` | Specific acceptance tests executed and passed | Report with test evidence and environment |
| `TESTED_FAIL` | Specific acceptance tests executed and failed | Record defect/blocker; do not hide |

Do not use ambiguous labels such as “done,” “final,” or “supported” without explaining exactly what they refer to.

## 2. Evidence quality

For each claim, prefer the narrowest primary source:

- Manuscript requirement: final chapter + page/section.
- Professor/module instruction: explicit professor requirement as relayed by the user, with the user confirmation recorded; attach written source if one exists.
- Approved project decision: latest explicit user confirmation, decision ID, and conversation/source note.
- FRRS behavior: actual inspected local source path, method/route/middleware; not merely a meeting note.
- Workflow behavior: approved discussion record, meeting transcript/notes, or role how-to material.
- Third-party dependency facts (license, supported versions, maintenance): official project documentation/repository/license or a verified package source; date of verification should be recorded.

If a source only partly supports a statement, state the supported part and the remaining uncertainty.

## 3. Stable ID rules

Use unique, stable identifiers:

- `DEC-###` — decisions.
- `FR-###` — functional requirements.
- `NFR-###` — non-functional requirements.
- `BR-###` — business rules.
- `UC-###` — use cases.
- `WF-###` — workflows.
- `SEC-###` — security requirements/controls.
- `UI-###` — UI criteria.
- `TEST-###` — test cases.
- `RISK-###` — risks.
- `ASSUMP-###` — assumptions.
- `OPEN-###` — open questions.
- `MILESTONE-###` — project milestones/releases.

Do not reuse a retired ID for a different requirement. If a requirement is split or merged, preserve an ID history/alias note.

## 4. Cross-reference requirements

- Decisions link to impacted requirements and documents.
- Requirements link to source evidence, use cases/workflows, design docs, test IDs, and phase.
- Test cases link back to requirements and acceptance criteria.
- Risks link to affected requirements/components and mitigation/owner.
- Open questions link to decisions/requirements they block.
- Screens link to UI and functional requirement IDs.
- Milestones link to accepted requirements and test evidence.

## 5. Evidence citation format in Markdown

Use human-readable references, not opaque conversation references. Examples:

- `SyllabiHub - Chapter 3 [Draft v7].pdf`, p. 12, Section 3.4.
- `SyllabiHub_Research_Handoff/approved_discussion_records/Discussion_B_HAP_Source_Template_Synchronization.pdf`, p. 4.
- `FRRS/app/Http/Controllers/AuthController.php`, method `attemptLogin()` (verify exact path and method in the provided source snapshot).
- `FRRS/routes/web.php`, route definition for local login (verify exact route and middleware).

If the source cannot be inspected, cite it only as an available-but-unreviewed source and do not base a factual claim on it.

## 6. Document-to-document consistency

A document must not declare a policy that contradicts a more authoritative decision. Where one topic is explained in multiple places:

- The decision baseline records what was approved and why.
- The subject-specific design document explains how the decision is intended to work.
- `AGENTS.md` states the short operational rule OpenCode must obey.
- The traceability matrix points requirements to all relevant locations.

Avoid duplicating long explanations. Prefer links to the single authoritative subject document.
