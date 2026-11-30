---
title: "FRRS Role to SyllabiHub Role Mapping"
status: "APPROVED"
phase: "FoR M1"
reviewed: "2026-11-30"
sources:
  - "User clarification in SyllabiHub continuation discussion, 2026-11-29 to 2026-11-30"
  - "FRRS(2).zip, reviewed local snapshot branch `syllabihub-integration`, commit `8fe46d7`"
  - "SyllabiHub - Chapter 3 [Draft v7].pdf, §§3.2.2-3.2.3"
related:
  - "05_AUTHENTICATION_HANDOFF_DESIGN.md"
  - "06_SESSION_LOGOUT_AND_REVOCATION.md"
  - "07_AUTHORIZATION_AND_RBAC_ARCHITECTURE.md"
  - "../03_REQUIREMENTS_AND_WORKFLOWS/07_RBAC_AND_PERMISSION_MATRIX.md"
  - "../03_REQUIREMENTS_AND_WORKFLOWS/05_REQUIREMENTS_TRACEABILITY_MATRIX.md"
  - "../02_GOVERNANCE_AND_DECISIONS/04_OPEN_QUESTIONS_RISKS_AND_UNVERIFIED_ITEMS.md"
---

# FRRS Role to SyllabiHub Role Mapping

## 1. Governing rule

The **explicitly selected, currently valid FRRS role determines the SyllabiHub role profile and authority context**. This is direct and deterministic. The person's job title or permanent identity does not override the selected role. There is no independent SyllabiHub role selector, no manually maintained user-to-SyllabiHub-role assignment, and no second role-selection step after FRRS authentication.

FRRS owns institutional identity, credentials, assigned roles and active-role selection. SyllabiHub owns the permission checklist and application behavior attached to each mapped profile.

## 2. Approved mapping

| Verified FRRS selected role key | SyllabiHub role key/profile | Display label |
|---|---|---|
| `faculty` | `faculty` | Faculty |
| `admin` | `admin` | Admin |
| `director` | `director` | Director |
| `superadmin` | `superadmin` | Super Admin |

HAP is not a separate FRRS role key in the reviewed source snapshot. HAP's selected `admin` role maps to SyllabiHub Admin; the same HAP identity selecting FRRS `superadmin` maps to SyllabiHub Super Admin.

## 3. Multi-role examples confirmed by the user

- HAP identity with FRRS Admin and Super Admin roles: select Admin → SyllabiHub Admin; select Super Admin → SyllabiHub Super Admin.
- Director identity with FRRS Director and Faculty roles: select Faculty → SyllabiHub Faculty; select Director → SyllabiHub Director.
- For any user with multiple FRRS roles, only the explicitly selected role in the current FRRS session is used for the handoff.

The selected role is the SyllabiHub authority context, not just a display label. Therefore the mapped profile controls which checklist and context-scoped overrides are evaluated.

## 4. Mapping and permission are distinct layers

1. FRRS authenticates the person and validates their selected role.
2. SyllabiHub verifies the one-time handoff and current FRRS authentication context.
3. SyllabiHub maps the verified role key to the matching SyllabiHub profile in Section 2.
4. SyllabiHub loads the configurable permission checklist for that mapped profile.
5. SyllabiHub applies only account overrides scoped to `(issuer, stable_external_subject, selected_frrs_role_key)`.
6. SyllabiHub applies resource/data scope and denies any action not authorized by the effective permission result.

The role mapping is fixed/deterministic. Super Admin may edit a profile's permission checklist but may not change the mapping or assign a different profile to an individual. Admin may manage account overrides only where a Super Admin explicitly delegates a bounded scope; Admin cannot edit global profile checklists.

## 5. FRRS sidebar launch eligibility

The authenticated FRRS sidebar item `Enter to SyllabiHub` is shown for the currently selected mapped role when its SyllabiHub profile is enabled and its effective `launch.access` permission is allowed. The initial recommended checklist enables `launch.access` for all four mapped profiles; a SyllabiHub Super Admin may change a profile's default through the global checklist editor.

Sidebar visibility is a convenience, not a security boundary. SyllabiHub must independently verify the handoff, selected role, mapped profile and effective `launch.access` before creating an authenticated session. Deny when any element is missing, stale, disabled, unassigned or unverifiable.

## 6. Role-switch behavior

When the user returns to FRRS and switches from one active role to another:

- The old SyllabiHub authentication context must be invalidated/revoked.
- The old role's SyllabiHub session must not remain usable with its previous authority.
- The next SyllabiHub entry requires a fresh handoff from FRRS.
- The new SyllabiHub profile/checklist is derived from the newly selected FRRS role.
- Individual overrides from the prior role context must not carry over.

The authenticated SyllabiHub shell displays the current mapped profile (for example
"Signed in as: Super Admin (via FRRS)") and offers `Switch role in FRRS`, which navigates in the same
tab to the FRRS role-selection surface. This is navigation only. SyllabiHub never provides its own
role picker, because the selected role must be chosen and validated by FRRS.

## 7. Explicitly prohibited

- No independent SyllabiHub login/password or role picker.
- No per-person manual SyllabiHub profile assignment.
- No profile inference from HAP/Director title, email, name or first database role.
- No use of FRRS `User::getActiveRoleAttribute()` first-assigned-role fallback as a handoff authority.
- No trust in a role key supplied by the browser unless FRRS validates it and the SyllabiHub receiver verifies the handoff.
- No transfer of all FRRS permissions into SyllabiHub.
- No assumption that FRRS Director's ability to update FRRS submission statuses confers the same action inside SyllabiHub.
- No override that changes the mapped role or allows a user to impersonate another FRRS role.

## 8. Source verification note

The reviewed local source snapshot includes `admin`, `superadmin`, `director` and `faculty` role keys, supports multi-role selection and stores selected role context in the FRRS session. It also contains a first-assigned-role fallback; that fallback must not be used for SyllabiHub. OpenCode must verify these facts against the user's current working checkout before implementing the contract; archive commit `8fe46d7` is not a claim about the current checkout or production.

## 9. Related decisions and open points

The role mapping and selected-role authority rule are approved (`DEC-054`, `DEC-064`, `DEC-065`). Global checklist authority and bounded override delegation are approved (`DEC-066`, `DEC-067`). Exact per-action default checklist values remain a proposed baseline for review (`OPEN-030`); exact allow/deny conflict behavior and delegation schema are still to be finalized (`OPEN-031`).
