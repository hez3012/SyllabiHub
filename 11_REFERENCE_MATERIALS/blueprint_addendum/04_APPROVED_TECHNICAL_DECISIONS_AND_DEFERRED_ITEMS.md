# SyllabiHub — Approved Technical Decisions and Deferred Items Addendum

This document consolidates specific details that must be carried into Handoff v2. It supplements the original project-context document and must be reconciled with source evidence. It is not permission to invent missing implementation details.

## 1. Project structure and boundaries

- SyllabiHub is a separate but complementary Laravel application. It is not the institutional entry point or a replacement for FRRS.
- Planned local folders:

```text
C:\Laravel-Projects\
├── FRRS\
└── SyllabiHub\
```

- Use separate application directories, databases, `.env` files, application keys, sessions/session stores, and unique session cookie names.
- Never add SyllabiHub tables to the FRRS database as a shortcut.
- Planned local ports FRRS `8000` and SyllabiHub `8001` are provisional; check actual availability.
- Use a consistent hostname such as `localhost`. Do not mix `localhost` and `127.0.0.1` casually.
- Browser cookies are not isolated by port. Unique cookie names are still required to avoid collisions. They do not remove port numbers or create a shared origin.

## 2. FRRS system authority

FRRS remains authoritative for:

- Institutional identity and authentication context.
- Institutional user/account management and institutional roles.
- Academic context such as the applicable institution/course/program/term records, as confirmed by actual source and institutional behavior.
- HAP official master-template management and official template statuses.
- Official submission receipt, validation, review, approval/decline decision, and institutional records.
- Institutional notifications and oversight.

SyllabiHub owns:

- Faculty authoring/editor workspace.
- Working drafts, autosave, recovery, and working revision history.
- Prepared SyllabiHub-compatible representations of the applicable FRRS template.
- SyllabiHub internal template-readiness lifecycle.
- DOCX/PDF document processing and generation.
- Faculty-controlled explicit handoff to FRRS and local handoff status records.
- Public browsing/viewing of officially approved and publicly eligible syllabi.
- SyllabiHub application-level permissions, module access, configuration, and per-account overrides where approved.

Do not duplicate FRRS modules or institutional authority in SyllabiHub.

## 3. Academic scope gate

### Fundamentals of Research (current)

- Module 1: Log In; RBAC (Roles and Permissions); Maintenance; Audit Trail.
- Module 2: System Process.
- Implement and demonstrate these requirements first.
- Basic homepage, navigation, access choices, faculty workspace entry, and necessary workflow status are allowed.
- Do not implement the full Dashboard module.
- Do not implement SyllabiHub AI services, AI UI, provider configuration, AI dependencies, prompts, AI-specific schema, or AI dashboard features.

### Capstone (continuation)

- Module 3: Dashboard, including AI Integration.
- The final Chapters 1–3 remain unchanged and continue into Capstone.
- SyllabiHub AI remains in the full approved project scope; it is deferred, not removed.
- Future approved AI capabilities: Draft Content, Improve Content, Analyze Syllabus, Summarize and Explain.
- AI remains advisory; faculty review is required. No autonomous approval, submission, finalization, or silent overwrite.

### FRRS OpenAI separation

- Preserve FRRS's existing OpenAI integration and related functionality.
- Do not remove, disable, migrate, or unnecessarily modify it.
- FRRS's OpenAI environment configuration and credentials remain separate from any future SyllabiHub AI integration.
- Credential rotation due to previously exposed values is a separate security action and must be coordinated with the relevant owner/provider; it is not a reason to remove the integration.

## 4. Exact homepage options

Preserve these exact labels:

1. `Login Locally`
2. `Login via FRRS (IDP)`
3. `Browse Public Syllabi`

- Local login must return to SyllabiHub automatically after FRRS authentication and role selection.
- The future IDP option remains static during current local staging.
- Public browsing is unauthenticated but restricted to approved/public-eligible syllabus records.

## 5. Authentication design direction

- FRRS is the authentication authority.
- Do not create separate SyllabiHub institutional login credentials.
- Multi-role users select their institutional role in FRRS before handoff.
- A short-lived, single-use authorization code issued by FRRS and redeemed server-to-server by SyllabiHub is the preferred design direction.
- This is not yet a finalized endpoint/API/data contract. Inspect actual source and validate the full design before implementation.
- Define callback allow-list, state, CSRF protection, short expiry, one-time use, replay prevention, client/issuer/audience validation as applicable, safe claims/context, error flow, and logging rules.
- Do not send password, long-lived tokens, session IDs, or sensitive role details in a redirect URL.
- Define logout, expiry, and role revocation behavior. Logging out of one application does not automatically prove the other's session is invalidated.

## 6. Cookie, session, and local environment

- Unique session cookie name for SyllabiHub; do not collide with FRRS cookie.
- Separate `APP_KEY` values and session storage.
- Appropriate cookie attributes (`HttpOnly`, `Secure` when HTTPS, and appropriate `SameSite` policy) should be selected based on the actual flow and browser testing, not copied blindly.
- Regenerate sessions after authentication/handoff.
- Provisional local ports: 8000 and 8001, verify them.
- Verify installed PHP, Composer, Node.js, npm, MySQL, Apache/runtime, and required extensions before scaffolding.
- User does not want XAMPP. Do not assume FRRS dependency versions are automatically correct for SyllabiHub.
- The separate environment file from Kuya Norlan was used as a reference and locally adjusted; do not treat it as a production or canonical config file. Do not copy it or request it again.

## 7. FRRS local source/database facts and restrictions

- The inspected source is the user's fork/local working copy of FRRS, not the actual live production source.
- The user's fork is private `hez3012/FRRS`, cloned at `C:\Laravel-Projects\FRRS`, working branch `syllabihub-integration`; only `origin` remote is configured intentionally.
- Local FRRS working database: `frrs_staging_copy`; `frrs_local` is preserved.
- User confirms the database restore is completed and the local data is working.
- Local FRRS role contexts (Superadmin, Admin, Faculty, Director) were reported as working.
- Do not connect to live FRRS/FLSS/IDP/AWS/S3/production SMTP or other actual institutional services during local testing without explicit authorization.
- Do not run migrations, seeders, resets, destructive SQL, or bulk data changes without explicit approval and target confirmation.
- Keep the local mail configuration safe (the inspected local `.env` used `MAIL_MAILER=log`).

Earlier source inspection found Laravel 12 / PHP `^8.2` in FRRS's `composer.json`, React/Inertia/Tailwind in its package manifest, relevant routes in `routes/web.php`, and no `routes/api.php` at that point. The local login path uses `AuthController` and role selection; the IDP flow uses `IDPController`; no SyllabiHub-specific handoff was found. These are prior local-source findings to reverify from the sanitized export and user's actual local repository. Do not transplant FRRS's React/Inertia/Tailwind stack into SyllabiHub.

## 8. Maintenance and RBAC

- Institutional identity and roles remain in FRRS.
- SyllabiHub maintains its own application permission model, module access, and account-level overrides where approved.
- Role/permission mapping must be evidence-based. Do not assume that `Superadmin`, `Admin`, `Faculty`, and `Director` map one-to-one to SyllabiHub app roles.
- Maintenance functions must be classified by ownership. Do not duplicate FRRS maintenance for institutional users, academic records, official HAP templates, or institutional role management.
- SyllabiHub maintenance should be limited to its own configuration/permissions and other specifically approved items.

## 9. Audit trail

SyllabiHub maintains its own audit trail separate from FRRS's. Record significant events with actor, action, affected resource, timestamp, outcome, and a safe correlation reference where useful. Restrict visibility and protect integrity. Do not log passwords, tokens, authorization codes, secrets, or unnecessary contents of documents. Retention policy is unresolved until institutionally validated.

## 10. Template, workspace, and version lifecycle

- When an authorized faculty member opens or creates the applicable course/term workspace, load the mapped Umo-compatible representation of the applicable FRRS HAP approved/Finalized master template by default, subject to actual retrieval/authorization behavior.
- SyllabiHub internal template-readiness lifecycle:
  `Retrieved → Under Preparation → Under Validation → Ready for Faculty Use → Retired`.
- This is separate from FRRS's official HAP template status.
- Keep separate version lineages:
  1. FRRS master-template versions.
  2. SyllabiHub working revisions.
  3. Submitted/officially approved syllabus versions.
- Preserve relevant historical syllabus metadata, including month/year at minimum where previously approved. Preserve history when files/course records are withdrawn or removed according to verified requirements.
- A course/syllabus record may have PDF, DOCX, both, or neither. Do not require both formats by assumption.

## 11. Technology direction

| Area | Current direction | Status/qualification |
|---|---|---|
| Backend | Laravel / PHP | Approved direction; exact versions to verify |
| Database | MySQL | Approved direction |
| Server-rendered frontend | Laravel Blade | Approved direction |
| CSS/UI toolkit | Bootstrap + Vanilla CSS | Approved direction; do not switch to Tailwind without approval |
| Interactivity | Alpine.js + Livewire | Approved direction |
| Rich text editor | Umo Editor | Approved primary candidate; isolated Vue iframe POC required |
| DOCX generation | PHPWord | Approved primary approach |
| DOCX import | PHPWord Word2007 Reader first; Mammoth.js second | Candidates requiring evaluation |
| PDF generation | Unselected | Unresolved |
| Cloud/file storage | Unselected | Unresolved; evaluate later |
| AI provider/model | Unselected | Capstone only; unresolved |
| Dashboard chart library | Unselected | Capstone only; unresolved |
| Font | Manrope or Poppins | Under consideration, not locked |

### Code organization preference

Use straightforward Laravel MVC. Avoid both extremes: do not put all business logic in giant controllers, but also do not create service/repository/helper/DTO classes mechanically. Add a layer only where it has a clear responsibility and concrete benefit.

## 12. Umo Editor proof of concept

Before building the complete faculty workspace, create a small isolated POC. Verify:

- Umo version, MIT license, maintenance and dependencies.
- Vue build/hosting strategy and iframe embedding feasibility.
- Secure `postMessage` with strict origin checks.
- Editor content serialization/restoration.
- Communication with Laravel/Livewire host.
- Autosave feasibility, failure/retry, and recovery.
- Server-side validation/sanitization.
- Browser, mobile, keyboard, and accessibility behavior.

Do not declare Umo integration successful until tested. Do not silently switch editor technology if the POC fails; report findings and seek approval.

## 13. Document processing

- PHPWord is the primary DOCX generation approach.
- Evaluate PHPWord Word2007 Reader first for DOCX import; Mammoth.js second.
- PDF engine remains unresolved.
- Test realistic documents with tables, merged cells, header/footer, lists, numbering, page breaks, page numbers, fonts/styles, and images.
- Assess template fidelity, not only whether a document opens.

## 14. UI and visual system

- Red and white are primary brand colors.
- Gray/charcoal are supporting neutrals.
- Light mode is default; dark mode option is intended.
- Manrope/Poppins not finally selected; Lucide icons preferred.
- 4px base spacing grid, typical 8px multiples.
- Suggested spacing: 8px icon-label, 8px label-field, 16px form-field, 24px card padding, 32–48px major section gaps, 32px desktop page padding, 16–20px mobile padding.
- Layout must be purpose-specific: homepage, public browsing, workspace/editor, maintenance, and audit views should not all be generic card dashboards.
- Avoid excessive gradients, glassmorphism, meaningless metrics, excessive cards, random floating objects, overcrowding, and AI-slop.
- Review desktop and mobile screen specifications/screenshots before approving major screens.

## 15. Roadmap and academic phase reconciliation

The previously approved broad sequence included foundation, FRRS authentication, design system/homepage, Umo POC, template/workspace, autosave/revisions, document generation, AI, FRRS submission handoff, public/admin features, and testing/security.

The latest academic clarification requires a phase-aware reordering:

**FoR:** project foundation/local environment; inspect FRRS and prepare/test local authentication handoff; design system and homepage/navigation; Umo POC; template retrieval/workspace; autosave/revisions; DOCX/PDF processing; FRRS submission handoff; public viewing and maintenance/permissions as mapped to the approved requirements; testing/security and FoR acceptance.

**Capstone:** full Dashboard (Module 3) and AI integration, along with other remaining Capstone requirements. AI has moved to Capstone due to the later explicit phase decision; it has not been removed from the project.

## 16. Superseded and rejected directions

The following older directions must not be revived as current decisions: 

- **Mock Integration Adapter:** explicitly rejected. The user wants the actual FRRS codebase and real authorized integration behavior, tested locally; do not build a mock adapter.
- **Tailwind for SyllabiHub:** superseded. The current approved frontend direction is Bootstrap + Vanilla CSS with Blade, Alpine.js, and Livewire. FRRS's Tailwind stack is not a reason to use Tailwind in SyllabiHub.
- **Tiptap:** superseded as the primary editor choice. Umo Editor is the selected primary candidate, subject to the isolated POC. Do not silently change editor.
- **Old research-only active instructions:** PUP research manual guide, PixCel manuscript guide, and an old new-conversation prompt should not become active OpenCode instructions. Preserve Handoff v1 intact as historical source material.
- **Capstone Defense Presentation draft:** explicitly disregard; it is not an active source for Handoff v2.

If an older source document mentions one of these directions, retain it as history and link the newer decision that supersedes it.

## 17. Development workflow

OpenCode must inspect first, plan before significant code, keep changes scoped, seek approval for high-impact actions, test actual behavior, report changed files/results honestly, and update the documentation. It must never silently refactor FRRS or SyllabiHub, invent endpoints/roles/business policies, run destructive DB operations, expose credentials, or implement Capstone-only features during FoR.
