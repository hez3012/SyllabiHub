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
- **BR-004:** Public access is anonymous and limited to FRRS-confirmed approved plus public-eligible syllabus versions.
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

## Template and workspace

- **BR-007:** FRRS owns official HAP master templates and official status.
- **BR-008:** SyllabiHub stores/uses a mapped compatible representation, plus a traceable reference to source identity/version.
- **BR-009:** Internal readiness sequence is `Retrieved → Under Preparation → Under Validation → Ready for Faculty Use → Retired`; FRRS status is not changed by this lifecycle.
- **BR-010:** Only a template in `Ready for Faculty Use` can be offered as the default faculty workspace source.
- **BR-011:** The applicable mapped representation of the FRRS HAP-approved/Finalized template is loaded by default for the authorized course/term workspace.
- **BR-012:** A later FRRS source-template change does not silently overwrite or rebase an existing faculty working document.
- **BR-013:** Each working document references its course, term, actor/owner, source-template version and the corresponding working revision history.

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
- **BR-027:** FRRS remains the only authority for formal review, approval or decline.
- **BR-028:** Failed/unconfirmed handoff retains the valid saved revision/DOCX and allows explicit retry; duplicate protection/idempotency requires the verified contract.
- **BR-029:** Approved version synchronization is based only on authoritative FRRS approval status; public listing additionally requires public eligibility.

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
