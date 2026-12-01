# Brief: Faithful Metronic port of the Ovalete admin panel

Owner: chief-of-staff · Date: 2026-12-01 · Status: awaiting CEO answers (see "Questions for the CEO")

## Request (CEO, verbatim, Arabic)
"لقد قمت مسبقا باعطائك الداش بورد الاصلية ولم يقم بنقلها بشكل جيد ، شغل مهندسين التصميم حتى يقوموا بنقل اللوحة بشكل احترافي في مشروع ovalate"
Source supplied: `C:\Users\Mohamad Maraqa\Downloads\metronic-tailwind-html-starter-kit_v9.5.0.zip`

Meaning: the CEO already supplied the original Metronic dashboard, and the earlier port into the Ovalete admin panel was not done well. The design engineers must now port the panel professionally and faithfully.

## Problem
The CEO judges the current admin panel to be a weak copy of the Metronic original. `documentation/ui-ux-system.md` §"Admin (faithful Metronic demo1 port)" says the port is faithful. The CEO disagrees, and nobody has yet written down what exactly differs.

## What a quick read-only inspection shows (chief-of-staff, not a design review)
Reference kit (extracted, read-only): `…\scratchpad\metronic-src\metronic-tailwind-html-starter-kit\`

- **The kit only has app shells.** `dist/html/` has 17 layout shells (`layout-1` … `layout-17`, plus `layout-1/dark-sidebar`). In `layout-1/index.html` the page body is just a page-title toolbar (h1, subtitle, one outline button, lines 5136–5152) and one `animate-pulse` skeleton placeholder (line 5156). The kit has **no** dashboard widgets, data tables, forms or detail pages. So it can only be the reference for the **shell** and the **KTUI component styling**. It cannot be the reference for page content.
- **CSS layer.** `resources/css/metronic/demo1.css` has the same line count as the kit's `src/css/demos/demo1.css` (135 lines). The project also copies `config.ktui.css` and part of `src/css/components/*`: container, menu, scrollable, image-input, range, rating. It does not copy apexcharts, date-picker, dropzone, datatables-net, color-picker, fullcalendar or leaflet.
- **Shell markup.** `AdminLayout.vue`, `AdminSidebar.vue` and `AdminHeader.vue` reuse demo1's ids and classes (`kt-sidebar`, `kt-header`, `kt-wrapper`, `kt-container-fixed`, `kt-menu`). Visible differences from `layout-1`:
  - The header always has a border and `bg-background/95 backdrop-blur`. The original adds the border only once you scroll (sticky class).
  - The original's header **mega menu** (line 1600) has been replaced by a breadcrumb.
  - The original's topbar has a notifications **drawer** (line 3183), a chat drawer (line 4466), an apps dropdown and a richer user dropdown with nested sub-menus (lines 4787–5031). The port has a smaller topbar.
  - The global font is Tajawal (`resources/css/theme.css:15`), not the kit's typeface. This is intentional for Arabic.
- **Admin pages.** There are 31 Vue pages under `resources/js/Pages/Admin/**`. 28 of them build on shared components (`PageHeader`, `FormPage`, `DataTable`, `Components/Forms/*`, `Components/UI/*`). Fixing those shared pieces therefore changes almost every screen without editing each page.
- **POS.** `PosLayout.vue` is a separate layout.
- **No browser tests.** There is no `tests/Browser`, so visual regression has to be checked by hand or by screenshot.

**Size of the gap:** the shell is structurally close to demo1, but its detail differs (topbar contents, header behaviour, drawers, spacing). Page-level fidelity has no reference in this kit. "Not ported well" is probably a mix of shell detail and how the pages look. A gap analysis must show this with screenshots before anyone builds.

## Goal / definition of done
1. A written gap analysis (with real screenshots) of the current admin vs the agreed Metronic target, in ar (RTL) and en (LTR), light and dark, desktop and mobile.
2. A port spec approved by the CEO.
3. The admin shell matches the target layout visually and behaviourally: sidebar, header/topbar, toolbar/page title, footer, drawers, dropdowns. Any deliberate deviation is listed in the spec with a reason.
4. Shared page patterns (page header/toolbar, cards, tables, forms, badges, empty states, dashboard KPI cards) use KTUI component styling consistently on every admin screen.
5. No regressions: every admin feature works as before. Pest, `vue-tsc` and `npm run build` pass, with real output reported.
6. An independent design audit passes and an accessibility/RTL review passes.
7. `documentation/ui-ux-system.md` is updated to match what was actually done.
8. Not deployed until the CEO approves the deploy.

## Constraints (from `CLAUDE.md` and the CEO)
- Only Metronic/KTUI CSS. **KTUI JS must not be loaded.** Drawers, dropdowns, accordions, sticky header and modals are reimplemented in Vue. No other UI framework.
- Components live in `resources/js/Components/UI`. Keep components under about 200 lines and extract composables.
- Strict CSP: nothing may write inline `style` attributes (Vue `:style` and CSSOM are fine).
- RTL by default (ar), plus en and he. Use logical utilities only (`ms-/me-/ps-/pe-/start-/end-`, `rtl:`). All text goes through `useTrans()` with keys in `lang/{ar,en,he}.json`.
- The look must be professional and must **not** look AI-generated (company `design-governance` skill). The client UI must never show developer instructions.
- **The app is live in production.** The working tree may hold another session's uncommitted changes. The port may touch only admin presentation files (layouts, navigation, UI/Forms components, admin CSS, admin pages' templates). No changes to backend, storefront or routes, and no data changes.
- Nothing is deployed without explicit CEO approval.

## Out of scope (unless the CEO says otherwise)
- Storefront, auth pages and backend logic.
- New admin features with nothing behind them, for example a chat drawer or an apps menu with no real function.
- The POS layout (see questions).

## Tier
**Tier 2 (feature-sized UI rework).** It spans the whole admin presentation layer and touches UI, so the design gates and an independent audit are mandatory. It is not Tier 3: there is no new product, no backend or architecture change and no business decision beyond scope.

## Questions for the CEO (each has a recommended default)
1. **What exactly looked wrong?** Two or three examples or screenshots of the parts you dislike most, if you can share them.
   *Default:* the UX researcher's gap analysis lists the differences, and you confirm them when you approve the spec.
2. **Target layout and sidebar style.** `layout-1` (demo1, light sidebar, the current base), `layout-1/dark-sidebar`, or another of layouts 2–17?
   *Default:* `layout-1`, light sidebar, with dark mode kept as a user toggle.
3. **Page content reference.** This starter kit has no dashboard, table or form pages. Do you have the full Metronic package (with demo pages), and should its pages be the reference?
   *Default:* the shell copies `layout-1` exactly. Pages are restyled through the shared components using KTUI component styles, with no change to data or features.
4. **Original header parts that have no Ovalete function** (mega menu, chat drawer, apps menu).
   *Default:* reproduce their look and placement only where there is a real function behind them: notifications drawer, user menu, language, theme, search. Never show fake features.
5. **POS screen.** Is `PosLayout.vue` in scope?
   *Default:* not in this round.
