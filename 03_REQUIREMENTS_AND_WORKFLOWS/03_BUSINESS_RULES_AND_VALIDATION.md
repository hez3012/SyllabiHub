---
title: "Business Rules and Validation"
status: "APPROVED"
phase: "FoR + Capstone"
reviewed: "2026-11-30"
sources:
  - "SyllabiHub - Chapter 1 [Draft v5].pdf, §§1.3-1.5 and operational definitions, pp. 3-24"
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.1-3.5"
  - "Approved Discussions B/C/D/H"
  - "Documentation Blueprint Addendum UPDATED, 02_ROOT_AGENTS_MD_AND_OPENCODE_RULES_SPECIFICATION.md"
related:
  - "01_FUNCTIONAL_REQUIREMENTS.md"
  - "04_USE_CASES_AND_END_TO_END_WORKFLOWS.md"
  - "../05_TECHNICAL_DESIGN/07_DOCUMENT_PROCESSING_AND_VERSIONING.md"
---

# Business Rules and Validation

## Identity and authorization

- **BR-001:** FRRS is the identity/authentication and institutional-role authority; SyllabiHub must not store or verify a parallel institutional password.
- **BR-002:** Complete FRRS role selection before issuing a SyllabiHub handoff.
- **BR-003:** A successful local login/handoff must be cryptographically/contractually verified by the server; client-provided role labels are not trusted.
- **BR-004:** Public access is anonymous and limited to versions that hold a recorded, verified review decision permitting publication. A Director review approval in SyllabiHub satisfies this publication gate; an FRRS institutional approval reference is additionally required before the interface may describe a version as institutionally approved (`DEC-082`, `DEC-083`).
- **BR-005:** SyllabiHub app permissions are distinct from FRRS institutional roles. Deny by default if effective permission is absent or uncertain.
- **BR-006:** Role defaults and individual overrides must be auditable. The selected FRRS role maps deterministically to the corresponding SyllabiHub profile; account overrides are scoped to external identity + selected role context. Global checklists are Super Admin-only; Admin override management requires explicit bounded delegation. Exact allow/deny conflict behavior and delegation schema remain open (`OPEN-030`, `OPEN-031`).


- **BR-043:** Only the explicitly selected, currently assigned FRRS active role determines the SyllabiHub role profile: `faculty` → Faculty; `admin` → Admin; `director` → Director; `superadmin` → Super Admin. Unknown/unassigned/missing role context is denied.
- **BR-044:** A single FRRS identity with multiple roles receives only the SyllabiHub profile corresponding to the role selected for the current FRRS session; a role switch requires a new handoff and invalidates the prior role context.
- **BR-045:** SyllabiHub role profiles have predefined configurable module/action permission checklists; individual overrides are scoped by stable external identity and selected FRRS role key. Overrides cannot rewrite the mapped role.
- **BR-046:** The FRRS sidebar `Enter to SyllabiHub` path uses the same secure same-tab handoff and enters the workspace directly; normal direct FRRS login stays on FRRS unless a valid SyllabiHub-initiated login transaction is pending.
- **BR-047:** SyllabiHub has no normal user Logout control; `Go back to FRRS` is navigation only. FRRS logout revokes the linked SyllabiHub context; protected SyllabiHub access fails closed when FRRS context validity cannot be verified.
- **BR-048:** OAuth-style `state` and PKCE protection, callback allow-listing, short-lived single-use code redemption and replay protection are required for the local handoff.


- **BR-049:** Only the SyllabiHub profile mapped from an explicitly selected FRRS `superadmin` role may edit global role-default permission checklists. FRRS `admin` is not sufficient, even for the same HAP identity.
- **BR-050:** Admin may manage individual account overrides only through an explicit, active delegation from SyllabiHub Super Admin. The delegation must specify allowed target profiles and permission keys; no wildcard scope by default.
- **BR-051:** Individual overrides are keyed by `(issuer, stable_external_subject, selected_frrs_role_key, permission_key)` and cannot change the mapped profile or flow into another selected-role context.
- **BR-052:** The FRRS-selected role key, not the person title/email or first assigned database role, determines SyllabiHub authority. FRRS role switch invalidates the previous SyllabiHub role context and requires a new handoff.
- **BR-053:** Protect the required Super Admin global-governance capability and prevent ordinary permission editing from leaving no usable governance path. Recovery must use FRRS-authorized Super Admin context; no local SyllabiHub backdoor or second role assignment is allowed.
- **BR-054:** SyllabiHub's initial `launch.access` checklist default is enabled for the four mapped profiles; a Super Admin may disable a profile's access, and both the FRRS sidebar visibility and SyllabiHub server must use the effective permission.
- **BR-055:** The proposed initial Faculty/Admin/Director/Super Admin action checklists are defaults for review, not claims of institutional policy approval. Unapproved/ambiguous grants fail closed until the user confirms the exact checklist before RBAC implementation.

## Review and publication

- **BR-056:** Faculty submits a saved revision for review. The Director records exactly one decision per submission: `approved` or `rejected`, with a bounded comment. A rejected submission returns to Faculty and is never published.
- **BR-057:** An `approved` decision automatically publishes the corresponding syllabus version to the public catalogue, unless the Director explicitly selected "Approve but keep private". Publication is a system consequence of the decision, not a separate manual catalogue step.
- **BR-058:** Super Admin may withdraw an already published version at any time. Withdrawal removes it from public view but preserves the record, its history and the original decision.
- **BR-059:** Review, rejection, publication and withdrawal actions present a modal dialog that states exactly what the action does and does not mean, including that a SyllabiHub review is not FRRS institutional receipt or approval unless a verified FRRS receipt exists.
- **BR-060:** Review decisions are append-only history. A later decision supersedes an earlier one; no decision row is overwritten or deleted.
- **BR-061:** A Director review decision never creates, implies or substitutes for FRRS receipt, institutional approval or FRRS public eligibility. Where a verified FRRS receipt exists, it is recorded as a separate institutional fact.

## Template and workspace

- **BR-007:** FRRS owns official HAP master templates and official status.
- **BR-008:** SyllabiHub stores/uses a mapped compatible representation, plus a traceable reference to source identity/version.
- **BR-009:** Internal readiness sequence is `Retrieved → Under Preparation → Under Validation → Ready for Faculty Use → Retired`; FRRS status is not changed by this lifecycle.
- **BR-010:** Only a template in `Ready for Faculty Use` can be offered as the default faculty workspace source.
- **BR-011:** The applicable mapped representation of the FRRS HAP-approved/Finalized template is loaded by default for the authorized course/term workspace.
- **BR-012:** A later FRRS source-template change does not silently overwrite or rebase an existing faculty working document.
- **BR-013:** Each working document references its course, term, actor/owner, source-template version and the corresponding working revision history.
- **BR-062:** SyllabiHub derives its DOCX template from the FRRS **HAP course syllabus template** (`courses.syllabus_file_path`, `syllabus_status = 'template'`) and stores a versioned local snapshot. The FRRS `document_templates` styling module is not the syllabus template and is not used as the DOCX source.
- **BR-063:** A new working document binds to the latest `Ready for Faculty Use` template snapshot for its scope; a continued draft keeps the snapshot it was created with. A newer source template never silently rebases an existing draft.
- **BR-064:** Upgrading a working document to a newer template snapshot is an explicit, audited action that creates a new working revision and preserves the original snapshot reference. Ambiguous template matching prevents the package from becoming Ready for Faculty Use.
- **BR-065:** FRRS keeps its existing `finalized`/`draft` semantics and its accepted `pdf`/`doc`/`docx` uploads. SyllabiHub requires a `.docx` source to prepare a template; a `pdf` or `doc` template is recorded as `unsupported_format`, cannot become Ready for Faculty Use, and shows a clear "DOCX required" message.
- **BR-066:** SyllabiHub owns template versioning because FRRS keeps only a single overwritable file field. Each detected change creates a new immutable snapshot; no snapshot is overwritten.
- **BR-067:** Exactly one template version per `(course_code, program)` is `official/current`. Marking a newer version official archives the previous one. Archived versions remain selectable by faculty for a new workspace with an explicit warning, and are never deleted.
- **BR-068:** The latest published syllabus version becomes the `official` completed syllabus for its subject; the previous official version is archived automatically.
- **BR-069:** Archived completed syllabi remain publicly visible as previous versions and are never deleted or hidden from history.
- **BR-070:** A withdrawn version is never official. An approved-but-private version never becomes the official public syllabus.
- **BR-071:** The workspace module must show every draft, revision and generated artifact with its mapped location/context; a draft must never disappear from the owner's view.
- **BR-072:** Faculty may delete their own draft from the active workspace. Deletion is archive-first and recoverable; permanent removal follows `DEC-085` with explicit confirmation and audit.
- **BR-073:** The editor owns body content only. Page size, margins, headers, footers and logos come from the PHPWord course template. Unsupported Word features are documented, never simulated.
- **BR-074:** The workspace UI follows a Google Docs pattern: document list plus an editor shell with title bar, toolbar, page canvas and persistent save state, exposing only Umo-supported capabilities.
- **BR-075:** FRRS course records are seeded/fixed and mapped read-only by `course_code` + `program`. SyllabiHub never creates or edits authoritative course master data.
- **BR-076:** CRUD "delete" in permission management means archive/delete. Permanent removal remains archive-only with explicit confirmation and audit; no ordinary hard-delete capability exists.

## Saving, revisions and history

- **BR-014:** Autosave/manual save persist current draft state; they do not each automatically create a navigable historical revision.
- **BR-015:** Explicit or meaningful checkpoint revisions are identifiable and immutable once saved.
- **BR-016:** Revision restore creates a new revision from the selected historic content; the source revision remains intact.
- **BR-017:** A generated file remains linked to the exact working revision it was generated from.
- **BR-018:** A submitted version is a stable snapshot; later edits do not mutate an already handed-off copy.
- **BR-019:** Preserve historical version metadata (month/year minimum where applicable) and history references when records/files are withdrawn; exact retention/unpublish rules require policy confirmation.

## Document processing and handoff

- **BR-020:** PDF and DOCX are independent outputs; a syllabus may have neither, one, or both.
- **BR-021:** PDF preview and DOCX generation statuses are tracked independently. One output does not imply success of the other.
- **BR-022:** PDF is the browser-preview path. DOCX is the editable/downloadable generated file.
- **BR-023:** Internal readiness/completeness checks do not equal FRRS official validation or approval.
- **BR-024:** A successful, stored DOCX is a prerequisite to enabling the handoff action.
- **BR-025:** Handoff requires explicit faculty confirmation; opening a workspace, saving, generating PDF or generating DOCX does not submit anything by itself.
- **BR-026:** SyllabiHub success means only that its own submission attempt is recorded; it must not report FRRS receipt until confirmed by FRRS.
- **BR-027:** The Director's SyllabiHub review decision governs whether a SyllabiHub-authored syllabus may be published. FRRS remains the only authority for the institutional record, formal receipt and institutional approval; SyllabiHub must never describe its own review as FRRS approval (`DEC-082`, `DEC-083`).
- **BR-028:** Failed/unconfirmed handoff retains the valid saved revision/DOCX and allows explicit retry; duplicate protection/idempotency requires the verified contract.
- **BR-029:** Publication is triggered by a recorded Director review approval (auto-publish) or an authorized Super Admin action, and additionally requires that the version is not marked private. FRRS approval status, when a verified receipt exists, is recorded as a separate institutional fact and is never inferred (`DEC-083`).

## Public access

- **BR-030:** A course record may be visible even where no approved syllabus file is available; show a clear “No approved syllabus currently available” notice.
- **BR-031:** Public users may select/view/download only publicly eligible official approved versions.
- **BR-032:** Public routes/data responses must not expose faculty drafts, unapproved revisions, internal AI reports, private submission metadata or restricted administrator data.
- **BR-033:** A public catalogue availability indicator is not an assertion that every term or course has an approved file.

## Maintenance and audit

- **BR-034:** FRRS handles institutional user, role, academic context and official HAP template maintenance.
- **BR-035:** SyllabiHub maintenance is limited to its own app roles, permissions, configuration and approved app-owned metadata.
- **BR-036:** SyllabiHub audit trail is separate from the FRRS audit trail.
- **BR-037:** Audit entries record significant event metadata and outcome; never store passwords, secrets, authorization codes or full syllabus contents by default.
- **BR-038:** Retention period and deletion process are not specified; do not delete history until policy approval.

## Academic phase

- **BR-039:** FoR includes Module 1 Log In/RBAC/Maintenance/Audit Trail and Module 2 System Process.
- **BR-040:** Full Dashboard and all SyllabiHub AI implementation are Capstone-only; this does not cancel their overall scope.
- **BR-041:** Preserve existing FRRS OpenAI integration; do not use it as permission to activate SyllabiHub AI in FoR.
- **BR-042:** No Mock Integration Adapter; use actual authorized local FRRS integration behavior.

## Validation rules that require explicit design

The following checks should be defined as deterministic, explainable rules and reported separately from FRRS validation: required-section presence; template field mapping; mandatory metadata; version/source association; saved state; successful DOCX existence/storage; and public approval/eligibility. The exact required section catalogue and allowed empty content must derive from the current official template, not a generic syllabus schema. Maximum size, MIME allow-list, anti-malware provider, retention and public eligibility source remain unresolved.
