# Staffing plan: admin-metronic-port (Tier 2)

Owner: chief-of-staff · Date: 2026-12-01 · Brief: `docs/org/admin-metronic-port/brief.md`

Process: the company `design-governance` sequence (research → spec → approval → build → independent audit), then regression QA.
Workspace: every deliverable goes in `docs/org/admin-metronic-port/`.
Reference kit (read-only): `C:\Users\MOHAMA~1\AppData\Local\Temp\claude\c490a754aad75318\36d1f301-fc8e-4a6c-9789-b18e8283be02\scratchpad\metronic-src\metronic-tailwind-html-starter-kit\`. The scratchpad can be cleared. If it is gone, re-extract it from `C:\Users\Mohamad Maraqa\Downloads\metronic-tailwind-html-starter-kit_v9.5.0.zip`.

## Steps

| # | Agent | Input | Deliverable | Parallel with | Gate |
|---|---|---|---|---|---|
| 0 | Coordinator → CEO | brief.md §Questions | CEO answers, or the CEO accepts the defaults | — | **G0:** target layout and scope confirmed (defaults allowed) |
| 1a | senior-ux-researcher | brief.md; the reference kit (`dist/html/layout-1/index.html` with `dist/assets`, opened locally); the running local admin | `gap-analysis.md` + screenshots in `screens/` of original vs current: ar/en, light/dark, desktop and mobile (375 px). Shell elements and page patterns are ranked by visual impact. Only real captures are allowed; no external research. | 1b | — |
| 1b | design-system-architect | brief.md; kit `src/css/**`, `dist/assets/css`; project `resources/css/admin.css`, `resources/css/metronic/**`, `resources/css/theme.css`, `resources/js/Components/UI/*`, `Components/Forms/*` | `token-component-audit.md`: diff of tokens, CSS layer and component markup (which kit component CSS is missing or overridden, where KTUI class usage drifts in the Vue wrappers, Keenicons, font and brand-colour deviations) | 1a | — |
| 2 | senior-product-designer | 1a + 1b + the CEO's answers | `port-spec.md`: for each element of the shell (sidebar, header/topbar, sticky behaviour, toolbar/page title, footer, drawers, dropdowns, search modal) and each shared pattern (PageHeader, KtCard, DataTable, FormPage/forms, badges, empty states, dashboard KPI/chart cards), give the exact target classes and markup, the states, the RTL rules, and the list of deliberate deviations with reasons (Tajawal, brand primary, omitted no-function features). Must follow the design-governance anti-"AI look" checklist. | — | **G1:** the CEO approves `port-spec.md` before any code is written (mandatory) |
| 3 | principal-frontend-engineer | port-spec.md; the current repo state (`git status`) | `implementation-plan.md`: the exact files to touch, an allowlist limited to admin presentation, files that are already dirty from other sessions and must be avoided or coordinated, the build order (shell first, then shared components, then per-page template fixes), and the Vue reimplementation of KTUI behaviours (sticky header, drawer, nested dropdown) with no KTUI JS and no inline styles | — | **G2:** the file allowlist is agreed, with no overlap with uncommitted work |
| 4 | senior-frontend-engineer | port-spec.md + implementation-plan.md | The code change, plus `build-notes.md` with the real output of `npx vue-tsc --noEmit`, `npm run build` and `php artisan test`, and before/after screenshots of the views listed in 1a. Translation keys are added to ar/en/he. `documentation/ui-ux-system.md` is updated. | — | Self-check: all commands pass |
| 5a | design-quality-auditor (independent) | port-spec.md, gap-analysis.md, the built admin running locally, the original kit | `design-audit.md`: pass/fail per spec item, fidelity to `layout-1`, the anti-"AI look" checklist, ar and en, light and dark | 5b, 5c | **G3:** audit passes. Failures go back to step 4 |
| 5b | accessibility-engineer | the built admin, port-spec.md | `a11y-rtl-review.md`: RTL/LTR mirroring (ar, he, en), keyboard and focus handling for the drawer, dropdowns and modal, aria states, contrast in both themes, reduced motion | 5a, 5c | **G3** (together with 5a) |
| 5c | regression-test-engineer | implementation-plan.md file list; the built admin | `regression-report.md`: Pest, vue-tsc and build output, plus a manual click-through of every admin route in `Pages/Admin/**` (list, create, edit, show, filters, pagination, modals, confirm, flash, search, notifications, locale switch, theme toggle, sidebar collapse and mobile drawer) with what was actually observed. The repo has no browser tests. | 5a, 5b | **G4:** no regressions; QA confirms it is "done" |
| 6 | chief-of-staff | the deliverables above that actually exist | `executive-report.md` (in Arabic for the CEO) | — | — |
| 7 | Coordinator → CEO | executive-report.md | — | — | **G5:** explicit CEO approval before any commit/push or production deploy |

Order: G0 → (1a ∥ 1b) → 2 → G1 → 3 → G2 → 4 → (5a ∥ 5b ∥ 5c) → G3/G4 → 6 → G5.
Fix loop: findings from 5a, 5b or 5c go back to step 4, and only the agent that raised a finding re-checks it.

## Why each agent is here
- **senior-ux-researcher:** the CEO's "not done well" has to become a concrete, evidenced list before anyone designs. This is a gap analysis against the original, not external research.
- **design-system-architect:** the gap is partly in the CSS and component layer (missing kit component CSS, wrappers drifting from KTUI markup). Fixing it there fixes all 28 pages that use the shared components.
- **senior-product-designer:** owns the port spec and the deliberate deviations (Arabic font, brand colour, features with no function). Design decisions belong to Design, not to Frontend.
- **principal-frontend-engineer:** the app is live and the working tree is dirty. A file allowlist and build order are needed before anyone edits. This role plans only and does not implement, so it can also arbitrate technical questions during the build.
- **senior-frontend-engineer:** the single implementer. It is one stream on purpose, because the shell and the shared components both touch `admin.css`, and parallel builders would conflict.
- **design-quality-auditor:** mandatory independent audit for UI work. It must not be the designer or the builder.
- **accessibility-engineer:** RTL is the default locale, and the drawers, dropdowns and nested menus are reimplemented in Vue, which is where focus and mirroring bugs usually appear.
- **regression-test-engineer:** a live app with no browser tests needs a deliberate route-by-route regression pass.

## Deliberately not staffed
- senior-product-manager / business analyst: scope is set by the CEO's answers to brief.md. There are no new requirements.
- principal-cto / architects / backend / database: there is no backend, data or architecture change.
- Security: no auth or permission change. If the build needs any CSP header change, stop and escalate to principal-security-engineer.
- DevOps: there is no deploy in this plan. A deploy is a separate step that needs CEO approval at G5.
- project-director: one sequential stream with gates. The coordinator can track it.
- documentation-architect / technical-writer: the implementer updates `documentation/ui-ux-system.md` as `CLAUDE.md` requires.
- agentic-council review panel: optional. The CEO has asked for council reviews before (memory). It can be added after G3 as an extra opinion, but it does not replace the auditor.

## Risks to watch
- **Missing reference for page content** (brief Q3): without the full Metronic package, "faithful" can only apply to the shell and the KTUI components. Set this expectation with the CEO at G0.
- **Dirty working tree / another session:** edits outside the G2 allowlist are not allowed. Shared files (`admin.css`, `lang/*.json`) need extra care.
- **Live production:** nothing ships without G5. Screenshots must not include real customer data in any shared artefact.
- **Behaviour parity without KTUI JS:** the sticky header, drawers and nested hover dropdowns must be rebuilt in Vue within the CSP.
- **The scratchpad reference copy can disappear.** Re-extract from the zip in Downloads.
