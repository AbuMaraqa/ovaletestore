# Gap analysis: Metronic layout-1 (original) vs Ovalete admin (current)

Owner: senior-ux-researcher · Date: 2026-12-01 · Initiative: `admin-metronic-port` (Tier 2)
Inputs: `brief.md`, `staffing-plan.md`, `ceo-decisions.md` (target = **layout-1, light sidebar**, dark mode as a toggle; Starter Kit only; admin only; only header parts with a real function).

---

## 0. Status: what this document is and is not

**No screenshots have been captured yet.** This research session had no shell or browser tool. I could read and search files and fetch URLs, but I could not run `php artisan serve`, `tinker`, `npm` or Playwright. Because of that:

- **Not done:** the local server was not started, no temporary admin user was created, nothing was installed, and `docs/org/admin-metronic-port/screens/` is empty. Nothing needs cleaning up.
- **Done instead:** a line-by-line comparison of the original markup and CSS against our Vue templates and CSS. Every finding below cites the kit line or the project file it comes from.
- **Ready to run:** a capture script at
  `C:\Users\MOHAMA~1\AppData\Local\Temp\claude\c490a754aad75318\36d1f301-fc8e-4a6c-9789-b18e8283be02\scratchpad\shots-tool\capture.mjs`
  It produces every PNG named in the "Shot" column below. It masks PII with Playwright's `mask` option (table cells, notification items, the customer card on order detail, toasts). Section 7 explains how to run it. **It has not been run yet.**

Each finding carries an evidence tag:
- **[V] Verified in source**: the difference is in the markup or CSS. A screenshot would only illustrate it.
- **[P] Predicted render**: I worked it out from the CSS cascade or by calculation. A screenshot must confirm it before it goes into the spec.

Severity scale:
- **Critical**: broken behaviour, or it alone makes the panel read as "not Metronic" on every screen.
- **Major**: clearly visible on many screens, or on a high-traffic overlay.
- **Minor**: a detail or polish item, or a rule violation with small visual impact.

---

## 1. References inspected (all local files, read in this session)

| Ref | File | What it is |
|---|---|---|
| K-HTML | `…\scratchpad\metronic-src\metronic-tailwind-html-starter-kit\dist\html\layout-1\index.html` | The original shell. Its header comment says **v9.4.11**, but the kit's `package.json` says 9.5.0. |
| K-CSS | kit `src/css/styles.css`, `config.ktui.css`, `demos/demo1.css`, `components/index.css`; compiled `dist/assets/css/styles.css` | Kit CSS layer |
| KTUI | `node_modules/@keenthemes/ktui/src/components/{card,table,datatable,pagination,tabs,drawer,dropdown,btn}/*.css` (project copy, v1.2.7; the kit pins `^1.1.0`) | Component styles shared by both |
| O-shell | `resources/js/Layouts/AdminLayout.vue`, `Components/Navigation/{AdminSidebar,AdminHeader,AdminNotifications,AdminSearch,AdminFooter,adminMenu}.vue/ts`, `resources/views/app.blade.php` | Our shell |
| O-css | `resources/css/{admin,theme}.css`, `resources/css/metronic/{config.ktui,demo1}.css`, `metronic/components/{index,container,menu}.css` | Our CSS layer |
| O-pages | `Components/UI/{PageHeader,KtCard,KtModal,KtButton,KtCollapse}.vue`, `Components/DataTable/{DataTable,TableFilters,TablePagination}.vue`, `Components/Table/ResourceTable.vue`, `Components/Forms/{FormPage,FormToolbar,FormCard,FormField}.vue`, `Components/Common/{PageLoader,UserAvatar}.vue`, `Components/Activity/ActivityPanel.vue`, `Pages/Admin/{Dashboard/Index,Products/Index,Products/Form,Orders/Show,Settings/Edit}.vue` | Our page patterns |

No external websites were used. The staffing plan says "no external research", and the CEO set the reference to the Starter Kit only.

---

## 2. Executive summary: the ten gaps that matter most

1. **The sidebar collapses incorrectly when a group is open** (Critical, [P]). An unlayered rule in our `admin.css` beats Metronic's rule that hides sub-menus in the 80 px rail, so the active group's children should stay visible in the collapsed sidebar. Details in S-01.
2. **Every `font-semibold` renders as Bold 700** (Major, [V]). Metronic uses weight 600 for card titles, user names, active menu items and dropdown headers. We load Tajawal only at 400/500/700/800, so the browser falls back to 700. The panel looks heavier than Metronic everywhere. Details in F-02.
3. **Storefront body typography leaks into admin** (Major, [V]). The unlayered `body { font-size: 1.0625rem }` and `:lang(ar) body { line-height: 1.75 }` in `theme.css` override Metronic's `text-base` body (16 px, about 1.5). Any text without an explicit size inherits 17 px at 1.75. Details in F-03.
4. **The header is always bordered, translucent and blurred** (Major, [V]). Metronic's header is flat `bg-background` and gets `border-b` only once the page scrolls. Ours has `border-b border-border bg-background/95 backdrop-blur` permanently. Details in H-01.
5. **Two different page-title systems** (Major, [V]). List and detail pages use `PageHeader`, which matches the kit toolbar. Form pages (8 `FormPage` pages plus the product form) use a sticky blurred `FormToolbar` with a different h1 size and weight and negative margins that do not line up with the container. Details in T-02 and T-03.
6. **The search modal is a generic titled dialog, not the Metronic search modal** (Major, [V]). Metronic's modal has the input in the header, a dim close button, line tabs and grouped results. Details in O-01.
7. **The user dropdown has different content and structure** (Major, [V]). We have no email line, a meaningless "Panel" badge, the languages as three flat rows each with the same geolocation icon (not a nested Language submenu with a current-language badge), and dark mode is missing from the menu. Details in H-06.
8. **Notifications are a 340 px dropdown, not the Metronic floating drawer** (Major, [V]). Details in H-05.
9. **The data-table look drifts from KTUI** (Major, [V]). Vertical cell borders, Keenicon sort arrows instead of `kt-table-col-sort`, active page shown as a caramel outline instead of a neutral `bg-accent`, and a taller header. This affects all 14 list screens that use `DataTable` or `ResourceTable`. Details in P-03 to P-06.
10. **Decorative motion Metronic does not have** (Major, [V]). A press ripple and scale-squash on every button and menu link, a gradient progress bar with glow plus a blurred floating "loading" pill, a dropdown pop-in, a bell wiggle and KPI count-ups. This adds a "template/AI" feel the original does not have. Details in F-06.

**What already matches**, so nobody needs to redo it (all [V]): `demo1.css` is byte-identical to the kit. `config.ktui.css` tokens are identical except that primary is remapped. Sidebar widths are 280/80 px and header heights 70/60 px. The `kt-container-fixed` rules, the `kt-menu-heading` markup, the sub-item `kt-menu-link`/bullet markup, the `PageHeader` toolbar markup, the `KtCard` markup, the footer structure, the topbar icon-button classes and the dropdown-menu primitives (`kt-dropdown-menu`, `-sub`, `-link`, `-separator`, and an outline logout button) all match. **The shell skeleton is right. The drift is in details, states, overlays, typography and the page-level components.**

---

## 3. Shell

### 3.1 Page frame

| ID | Element | Original (kit) | Current | Gap | Sev | Ev | Shot |
|---|---|---|---|---|---|---|---|
| S-00 | `<body>` | `antialiased flex h-full text-base text-foreground bg-background demo1 kt-sidebar-fixed kt-header-fixed` (K-HTML:44) | `h-full antialiased demo1 kt-sidebar-fixed kt-header-fixed text-base text-foreground bg-background` (`app.blade.php:54`), no `flex`. The layout root `.flex.grow` sits inside Inertia's `#app`, so `grow` does nothing. `.kt-wrapper` gets `min-h-screen` to make up for it (`AdminLayout.vue:46`). | A different flex chain. Footer placement and short pages are currently fine because of `min-h-screen`, but this is not the kit's mechanism. | Minor | V | `current-*-dashboard` |
| S-00b | Content containers | The toolbar and the content each sit in their own `kt-container-fixed`. `main.grow.pt-5` (K-HTML:5130–5158) | One `#admin-page.kt-container-fixed.pb-7.5` (`AdminLayout.vue:49`) | Visually the same, plus 30 px of bottom padding the kit does not have. | Minor | V | — |

### 3.2 Sidebar

| ID | Element | Original | Current (`AdminSidebar.vue`) | Gap | Sev | Ev | Shot |
|---|---|---|---|---|---|---|---|
| S-01 | Collapsed state with an open group | `demo1.css:101` hides `.kt-menu > .kt-menu-item > .kt-menu-accordion` (`display:none`) inside `@layer components` while the rail is collapsed and not hovered | `admin.css:147` sets `.kt-menu-accordion[data-collapse]{display:flex}` **unlayered**, and `KtCollapse` renders open groups with `v-show` (no inline `display:none`) | Unlayered rules beat layered ones, so the open group's sub-items (for example Products › All products when on the products page) **stay rendered inside the 80 px rail**. Sub-item titles are not covered by demo1's hide selector (it only targets direct `.kt-menu-link` children), so the text is clipped by `overflow:hidden`. | **Critical** | P | `current-ar-desktop-collapsed`, `original-desktop-collapsed` |
| S-02 | Logo area | Image logo `default-logo min-h-[22px]` plus `small-logo` (mini mark shown when collapsed), and separate `dark:hidden` / `hidden dark:block` light and dark variants (K-HTML:78–85) | Optional uploaded image at `size-9 rounded-lg` plus the site name as text, `default-logo text-base font-bold text-mono` (lines 49–52). No `small-logo` and no dark variant. | When collapsed, only the 36 px image remains. **If no logo is uploaded, the collapsed header is empty** (`ui-ux-system.md` lists logo upload as a pending step). The text logo is bold 700 Tajawal, not a wordmark. There is no dark-mode logo. | Major | V | `current-*-collapsed`, `current-*-dark-dashboard` |
| S-03 | Collapse toggle icon | `ki-black-left-line kt-toggle-active:rotate-180 transition-all duration-300 rtl:rotate-180 rtl:kt-toggle-active:rotate-0` (K-HTML:87) | `rtl:rotate-180` only (line 60) | The arrow does not flip when the sidebar collapses, so it keeps pointing "collapse" while collapsed. | Minor | V | `*-collapsed` |
| S-04 | Active sub-item | `kt-menu-item-active:bg-accent/60 kt-menu-item-active:rounded-lg` and `hover:bg-accent/60` (K-HTML:117). The kit also has `dark:menu-item-active:border-border`, but it lacks the `kt-` prefix, so it never applies. | `kt-menu-item-active:rounded-lg kt-menu-item-active:border-border kt-menu-item-active:bg-background` (line 96) | Ours is a **white pill with a 1 px border**. The kit is a **soft grey fill with no border**. This shows on every page inside a group (Products, Traders, Staff, Settings). | Major | V | `current-ar-desktop-products` vs `original-desktop` |
| S-05 | Top-level single links | Not in layout-1: every top-level item is an accordion (`data-kt-menu-item-toggle="accordion"`) or a `kt-menu-label` with a "Soon" badge (K-HTML:95, 1501) | 12 single links. Active state `bg-accent/60 rounded-lg`, and the icon turns `text-primary` (lines 108–117). | The kit has no reference for this, so it is a reasonable extrapolation from the sub-item active state. The spec should define it on purpose (see open question 2). | Minor | V | `current-*-dashboard` |
| S-06 | Accordion indicator | Keenicons `ki-plus` / `ki-minus` `text-[11px]` swapped with `kt-menu-item-show`. Arrow box `ms-1 me-[-10px]` (K-HTML:104–113) | Hand-drawn 10 px CSS cross whose vertical bar folds away, `ms-auto`, no `me-[-10px]` (lines 84–90) | A different glyph, and the indicator sits about 10 px further inward than the kit's. | Minor | V | `*-dashboard` |
| S-07 | Parent active colour | Parent title `kt-menu-item-active:text-primary` (K-HTML:101) | `kt-menu-item-here:text-primary` (line 82) | Same visual result, because we set `.here` on the parent. No action needed. | — | V | — |
| S-08 | Menu badges | `kt-menu-badge me-[-10px]` › `kt-badge kt-badge-sm` (neutral, K-HTML:1509) | `kt-menu-badge ms-auto` › `kt-badge kt-badge-sm kt-badge-warning` / `kt-badge-destructive rounded-full` (lines 83, 118) | A solid coloured pill (functional: pending orders and traders) instead of a neutral one. This is a valid deviation, but it needs to be documented. | Minor | V | `*-dashboard` |
| S-09 | Mobile drawer | KTUI turns `#sidebar` into `kt-drawer kt-drawer-start` (`shadow-lg bg-popover max-w-[90%]`, backdrop `bg-black/30` with 4 px blur), and the sidebar header is `hidden lg:flex` (K-HTML:76–77, `drawer.css:8–12,56`) | A custom `translate-x` panel at `z-30`, its own backdrop with `backdrop-blur-[2px]`, and the sidebar header (logo) shown on mobile (lines 40–48) | The blur, shadow, surface and logo row all differ slightly. | Minor | V | `current-*-mobile-drawer`, `original-mobile-drawer` |
| S-10 | Dimensions | 280 px / 80 px collapsed. Header 70 px (60 px below `lg`). Menu paddings `ps-2 lg:ps-5 pe-1 lg:pe-3`, `py-5 pe-2`, `gap-1` (K-HTML:91–94) | Identical (`demo1.css` matches byte for byte; lines 64–66) | Matches. | — | V | — |

### 3.3 Header and topbar

| ID | Element | Original | Current (`AdminHeader.vue`) | Gap | Sev | Ev | Shot |
|---|---|---|---|---|---|---|---|
| H-01 | Header surface | `kt-header fixed … bg-background` plus `data-kt-sticky-class="border-b border-border"`, so the border appears only once the page scrolls (K-HTML:1573) | `… border-b border-border bg-background/95 backdrop-blur` permanently (line 39) | At the top of the page the kit header blends into the content with no line. Ours always shows a hairline and frosted glass. This is visible on every screen and is also a §5 "glass" trope. | Major | V | `*-dashboard` vs `*-dashboard-scrolled` (both sources) |
| H-02 | Left zone (desktop) | Mega menu: `kt-menu flex-col lg:flex-row gap-5 lg:gap-7.5`, `text-sm font-medium` links (K-HTML:1600–1612) | A breadcrumb: "Panel › {menu label}", `text-sm`, `ki-right text-[10px]` (lines 52–56) | Per CEO decision 5, the mega menu is not reproduced. The breadcrumb is a substitute, and it repeats the page h1 directly below it. The designer must decide whether to keep it, and how it should look. | Minor (deliberate) | V | `*-dashboard` |
| H-03 | Mobile left zone | Mini logo `max-h-[25px]` plus a ghost `ki-menu` button plus the mega-menu toggle (K-HTML:1577–1590) | Uploaded logo `max-h-[30px]` (only if one exists) plus the `ki-menu` button (lines 42–49) | With no logo, the mobile header has no brand mark at all. | Minor | V | `current-*-mobile-dashboard` |
| H-04 | Topbar order and items | Search, notifications (drawer), chat (drawer), apps (dropdown), avatar. `gap-2.5`, icon buttons `kt-btn kt-btn-ghost kt-btn-icon size-9 rounded-full hover:bg-primary/10 hover:[&_i]:text-primary` (K-HTML:3170–4906) | Search, notifications (dropdown), **theme toggle (sun/moon)**, avatar (lines 59–101). Same button classes. | Chat and apps are correctly omitted (CEO decision 5). The theme toggle is an extra topbar icon: in the kit, dark mode is a `kt-switch` row inside the user menu (K-HTML:5105–5115). | Minor | V | `*-dashboard` |
| H-05 | Notifications | `kt-drawer kt-drawer-end card w-[450px] max-w-[90%] top-5 bottom-5 end-5 rounded-xl border`. Header `px-5 py-2.5 border-b text-sm font-semibold`, dim close button, `kt-tabs kt-tabs-line` tabs, footer `grid grid-cols-2 p-5` with two outline buttons ("Archive all", "Mark all as read") (K-HTML:3183–3207, 4448–4455) | `kt-dropdown-menu absolute end-0 w-[340px] p-0`. Header `px-4 py-3`, "mark all read" as a text link, items with coloured round icon chips (`bg-amber-500/10`, `bg-green-500/10`) and unread rows tinted `bg-primary/5` (`AdminNotifications.vue:33–57`). Plus a counter badge on the bell and a wiggle animation. | A different container type (dropdown vs floating drawer), width, paddings and footer pattern. The counter badge is a justified functional addition. The wiggle is not in Metronic. | Major | V | `*-notifications` (both) |
| H-06 | User dropdown | `kt-dropdown-menu w-[250px]`. Header: avatar `size-9 rounded-full border-2 border-green-500`, name `text-sm font-semibold`, **email** `text-xs text-secondary-foreground`, badge. Items: profile links, nested **Language** submenu (`kt-dropdown-menu-toggle` with a `kt-badge kt-badge-stroke` showing the current language and a flag), separator, **Dark Mode `kt-switch` row**, outline Log out button (K-HTML:4904–5119) | `w-[260px]`. Avatar with `ring-2 ring-primary/40 ring-offset-1`, name only, badge reading "Panel" (`t('admin.panel')`). Items: "View store", then **each locale as a flat row with the same `ki-geolocation` icon** and a check on the current one, separator, outline Log out (lines 75–100) | Missing: the email line, the nested language submenu with current-language badge, and the dark-mode switch. Extra: a "Panel" badge that conveys nothing, and three identical-icon language rows. Width +10 px. Avatar ring style differs. | Major | V | `*-user-menu` (both) |
| H-07 | Avatar | `size-9 rounded-full border-2 border-green-500` (online state) | `size-9 rounded-full ring-2 ring-primary/40 ring-offset-1 ring-offset-background`, or an initials circle with `:style` background (`UserAvatar.vue`) | A caramel halo instead of the kit's green border. Minor, but visible in the top corner on every page. | Minor | V | `*-dashboard` |

### 3.4 Toolbar and page title

| ID | Element | Original | Current | Gap | Sev | Ev | Shot |
|---|---|---|---|---|---|---|---|
| T-01 | List and detail toolbar | `flex flex-wrap items-center lg:items-end justify-between gap-5 pb-7.5` › h1 `text-xl font-medium leading-none text-mono` plus subtitle `text-sm font-normal text-secondary-foreground` plus actions `flex items-center gap-2.5` with `kt-btn kt-btn-outline` (K-HTML:5137–5150) | `PageHeader.vue:10–15` is identical (actions add `flex-wrap`) | Matches. | — | V | `current-*-products` |
| T-02 | Form-page title | Same as T-01 (the kit has one toolbar pattern) | `FormToolbar.vue` (8 `FormPage` pages plus `Products/Form.vue`): `.form-toolbar` sticky under the header, `bg-background/85 backdrop-blur`, h1 `text-lg font-semibold` (renders at 700, see F-02), a ghost back button, a pulsing "unsaved" badge, and a border plus `shadow-xs` once stuck (`admin.css:175–181`) | **A second title system.** Size 18/700 vs 20/500, translucent glass, a back arrow, and no subtitle. Moving from a list to its form visibly changes the page head. The sticky save bar is a valid workflow feature, but its look is not Metronic. | Major | V | `current-*-product-form` vs `current-*-products` |
| T-03 | Form toolbar alignment | `kt-container-fixed` padding is `px-6` (24 px) and `xl:px-7.5` (30 px) (`container.css:4`) | `.form-toolbar` uses `-mx-5 px-5 lg:-mx-7.5 lg:px-7.5` (`admin.css:176`) | The bleed does not match the container: 4 px short below `lg`, and 6 px over the container padding between `lg` and `xl` (1024–1279 px), so the stuck bar's edges do not line up with the cards. | Minor | P | `current-*-product-form` (scrolled) |
| T-04 | Settings title | — | `PageHeader` title only, then a hand-rolled tab row (see P-10) | — | — | V | `current-*-settings` |

### 3.5 Footer

| ID | Element | Original | Current (`AdminFooter.vue`) | Gap | Sev | Ev | Shot |
|---|---|---|---|---|---|---|---|
| FT-01 | Structure | `kt-footer` › `kt-container-fixed` › `flex flex-col md:flex-row justify-center md:justify-between items-center gap-3 py-5`, copyright `order-2 md:order-1`, nav `gap-4 text-sm text-secondary-foreground` (K-HTML:5163–5191) | Identical structure | Matches. | — | V | — |
| FT-02 | Content | Five links | "View store" plus **"Sitemap" hard-coded in English** (line 21) | Breaks the project rule "never hardcode UI text", and shows English inside the Arabic UI. Whether a sitemap link belongs in an admin footer at all is a content decision. | Minor | V | `current-ar-*-dashboard` (footer) |

### 3.6 Overlays

| ID | Element | Original | Current | Gap | Sev | Ev | Shot |
|---|---|---|---|---|---|---|---|
| O-01 | Search modal | `kt-modal-content max-w-[600px] top-[15%]`. **The header is the search field**: `ki-magnifier text-xl` plus `kt-input kt-input-ghost` plus a `kt-btn kt-btn-sm kt-btn-icon kt-btn-dim` close button. Body `p-0 pb-5` with `kt-tabs kt-tabs-line` (`kt-tab-toggle py-5`) and grouped results (K-HTML:5201–5236) | Generic `KtModal` with the title "Search" and `kt-modal-close`, `max-w-xl` (576 px), `top-[10%]`. Body: a bordered `kt-input` with an icon, then a flat list of `kt-dropdown-menu-link` rows, each with a `ki-arrow-right` icon (`AdminSearch.vue:32–53`, `KtModal.vue:31–37`) | The most recognisable Metronic overlay is rebuilt as a plain dialog. A redundant title bar, a different input treatment, no tabs (our real groups could be Pages, Products and Orders), and different width and offset. | Major | V | `*-search` (both) |
| O-02 | Side panel (Activity) | Kit drawers float: `top-5 bottom-5 end-5 rounded-xl border w-[450px] max-w-[90%]` (K-HTML:3183, 4466) | `ActivityPanel.vue:33`: full height `inset-y-0 end-0 max-w-[520px] border-s shadow-xl`, backdrop with `backdrop-blur-[2px]` | A different drawer geometry from the kit's. | Minor | V | (not in script; open it manually from any row's activity action) |
| O-03 | Dropdown motion | KTUI shows and hides instantly (`.kt-dropdown-menu:not(.open){display:none}`, `dropdown-menu.css:10`) | `admin.css:116–132`: a 180 ms `pop-in` (translate and scale) plus a fade-out | Not Metronic behaviour. See F-06. | Minor | V | — |

---

## 4. Foundations

| ID | Topic | Original | Current | Gap | Sev | Ev |
|---|---|---|---|---|---|---|
| F-01 | Typeface | `<link>` loads Inter (K-HTML:39), **but the compiled kit CSS never uses it**: `--font-sans: ui-sans-serif, system-ui, sans-serif…` (dist `styles.css`; grep for "Inter" returns 0). In practice the original renders in the OS UI font (Segoe UI on Windows). | Tajawal plus IBM Plex Sans Hebrew (`theme.css:15`) | Intentional for Arabic, and accepted. But note that the "Metronic look" the CEO sees in the kit is Segoe UI / system-ui, not Inter. Tajawal's Latin has a small x-height, so `text-sm`/`text-2sm` labels in **/en** will read smaller and lighter than in the kit. The spec should decide whether /en keeps Tajawal. | Major (en), accepted (ar) | V / P |
| F-02 | Weight 600 | KTUI and the kit use `font-semibold` widely: `kt-card-title` (`card.css:98`), the user name, `kt-menu-item-active:font-semibold`, the notification header, `kt-drawer-title` | `theme.css:6–9` loads Tajawal **400/500/700/800 only**. Under CSS font matching, a request for 600 resolves to the next heavier available face, **700**. | Every semibold element renders bold. Card titles, active menu items and names look heavier than in Metronic on every screen. | **Major** | V |
| F-03 | Body size and leading | `text-base` on body: 1rem (16 px), Tailwind line-height 1.5 (K-HTML:44) | `theme.css:45–51` (unlayered, imported by `admin.css`): `body{font-size:1.0625rem}` and `:lang(ar) body,:lang(he) body{line-height:1.75}`. Unlayered rules beat the `text-base` utility. | Any text without its own `text-*` class (card body copy, `<dd>` values, plain `<p>`, `font-medium`-only spans) inherits **17 px / 1.75** in Arabic. This makes Arabic screens looser and taller than Metronic's density. These are storefront readability rules leaking into admin. | **Major** | V (rule) / P (extent) |
| F-04 | Primary colour | `--primary: blue-500` (light) and `blue-600` (dark) (`config.ktui.css:9,34`) | `--primary: var(--color-brand-600)` in **both** themes (`admin.css:26–33`) = `oklch(0.54 0.14 40)`, about **#B04C26** (my conversion) | This is the brand decision. Its effects: (a) every primary button, active menu text, bullet, link, tab underline and focus accent becomes rust/caramel; (b) `OrderStatusBadge` maps *processing* to `primary`, so a status now shares the brand colour (semantic colours should carry meaning only); (c) **dark-mode contrast**: by my calculation (OKLab to sRGB, relative luminance about 0.145) `text-primary` on `zinc-950` is about **3.7:1**, below the 4.5:1 AA threshold for normal text (active sub-menu text, links, "mark all read"). On white it is about 5.4:1 and passes. | Major (dark contrast) | P (computed; the accessibility engineer must measure it) |
| F-05 | Spacing rhythm on pages | The kit shows `pb-7.5` under the toolbar and `gap-5` in the toolbar. Page grids are not in the kit. | Dashboard `gap-5 mt-5` (`Dashboard/Index.vue:73,106,140`). Order detail `gap-6 mb-6 space-y-6` (`Orders/Show.vue:80–85`). Product form `gap-5 lg:gap-7.5` (`Products/Form.vue:138`). Settings `mb-6`. | Three different gutters between cards across screens. | Minor | V |
| F-06 | Motion | KTUI buttons transition only `color, box-shadow` (`btn.css:9`). No press transform, no ripple, no page loader. | `admin.css:51–133`: a ripple on `.kt-btn`, `.kt-menu-link` and `.kt-dropdown-menu-link`; `scale(.97)` on button press; a dropdown pop-in. `PageLoader.vue`: a **gradient bar with glow** (a hard-coded `#c9a24d` gold outside the tokens) and a **blurred floating "loading" pill**. Dashboard: KPI count-up, animated bars, card stagger. Bell wiggle. | Adds a consumer-app or "template" feel that Metronic does not have. The glow, gradient and glass pill hit the design-governance §5 checklist. All of it respects reduced motion. | Major | V |
| F-07 | Status-colour utilities | — | `theme.css:35–37` maps `--color-info` to **violet-500** | It matches KTUI's info badge, as documented. Noted only because violet KPI chips (`Dashboard/Index.vue:36`) come from it. | — | V |

---

## 5. Page patterns (shared components)

The starter kit has **no** cards-with-content, tables, forms or dashboards (only a skeleton, K-HTML:5156). Here the reference is **KTUI component CSS** (shipped with Metronic, and the same library the kit uses), plus the kit's own uses of `kt-tabs`, `kt-badge`, `kt-btn` and `kt-dropdown-menu`.

| ID | Pattern | Reference | Current | Gap | Sev | Ev | Shot |
|---|---|---|---|---|---|---|---|
| P-01 | `KtCard` | `kt-card` › `kt-card-header` (`min-h-14 px-5 border-b`) › `kt-card-heading`/`kt-card-title`/`kt-card-toolbar`, `kt-card-content` (`py-5 px-5`), `kt-card-table`, `kt-card-footer` (`card.css`) | `KtCard.vue` uses exactly these | Matches. Visual drift only comes from F-02 (title weight). | — | V | any |
| P-02 | `FormCard` header | `kt-card-header` › `kt-card-title` | Adds a **`size-9 rounded-lg bg-primary/10 text-primary` icon chip** before every card title, and the description is `text-xs` (`FormCard.vue:42–48`) | Not a KTUI or kit pattern. A tinted icon tile on every form card is one of the §5 "icon + title" filler signals. | Minor | V | `current-*-product-form` |
| P-03 | Table borders | `kt-table` = horizontal row lines only. `kt-table-border` adds `border-e` per cell (`table.css:11–17,133–144`). | `DataTable.vue:95`: `kt-table kt-table-border` inside `kt-card-table` (the card strips only the outer border) | **Vertical lines between every column**, a spreadsheet grid, on all 14 list screens. Not confirmed against a Metronic list page (none in the kit). The spec must choose. | Major | V (classes) / P (look) | `current-*-products`, `-orders`, `-customers` |
| P-04 | Header row and sorting | `thead th`: `h-10 px-4 font-normal bg-muted/40 text-secondary-foreground` (KTUI default `text-sm`). Sorting markup: `kt-table-col` › `kt-table-col-label` plus `kt-table-col-sort` (two small chevrons, the active one darker, driven by `aria-sort`) (`table.css:27,62–128`) | `text-[13px]`, an arbitrary value (the `text-2sm` token is 13 px). Sort uses Keenicons `arrow-up` / `arrow-down` / `arrow-up-down` in `text-primary` (`DataTable.vue:97–105`) | A different sort affordance, primary-coloured when active, and an arbitrary font size. | Minor | V | same |
| P-05 | Row hover | `.kt-table-highlight tr:hover` gives `bg-muted/50`, and checked rows get `bg-muted` (`table.css:56–59`) | `hover:bg-muted/30`, and selected rows get `bg-primary/5` (caramel tint) (`DataTable.vue:112`) | A fainter hover and a brand-tinted selection instead of neutral. | Minor | V | — |
| P-06 | Table footer and pagination | `kt-datatable-toolbar` (`py-3 px-4 text-muted-foreground text-sm font-medium border-t`) and `kt-datatable-pagination-button` (`h-7 min-w-7 rounded-md`; **active and hover = `bg-accent text-accent-foreground`**) (`datatable.css:7–36`) | `kt-card-footer` (`px-5 py-4`), `kt-btn kt-btn-sm`. **The active page is `kt-btn-outline border-primary text-primary`** (`TablePagination.vue:19,34`) | The current page is shown as a caramel-outlined button, where KTUI uses a neutral grey chip. The footer is also slightly taller. | Major | V | `current-*-products` |
| P-07 | Table card header | `kt-card-header` = `min-h-14` (56 px), no vertical padding | Adds `py-4 gap-3 flex-wrap`, a title plus a count badge, a 280 px search `kt-input`, Export, Filters and Columns buttons (`DataTable.vue:63–76`) | About 68 px or more tall: a busier header than a plain KTUI card header. The functions are needed, but density and order belong in the spec. | Minor | V | same |
| P-08 | Filter popover | `kt-dropdown-menu` = `p-2 rounded-md shadow-md border bg-popover` (`dropdown-menu.css:8`) | `rounded-xl border bg-popover p-4 shadow-lg` plus the `animate-pop-in` animation (`TableFilters.vue:43`) | A different radius, shadow and padding from every other dropdown in the panel. | Minor | V | (open "Filters") |
| P-09 | Empty states | — (no kit reference) | Icon in a `size-14` round tile plus text (`DataTable.vue:124–128`, `Dashboard/Index.vue:169–172`) | No Metronic reference to measure against. Left to the designer. | — | V | — |
| P-10 | Tabs | `kt-tabs kt-tabs-line` (`gap-7 border-b`) › `kt-tab-toggle` (`py-2 text-sm font-medium text-secondary-foreground`, active `text-primary border-b-2 border-primary`). The kit uses this in the modal and the drawer (K-HTML:3191, 5213; `tabs.css`). | Settings: hand-rolled `<Link>` tabs `px-4 py-2.5 text-sm font-medium`, inactive `text-muted-foreground` (`Settings/Edit.vue:110–119`). LocaleTabs: custom `.locale-tab` (`admin.css:193–204`, `gap-1 px-3.5 py-2.5`). | Two bespoke tab styles instead of the KTUI one: different gap (4 px vs 28 px), padding and inactive colour. | Minor | V | `current-*-settings`, `current-*-product-form` |
| P-11 | Settings width | — | The form is constrained to `max-w-4xl` inside the 1280 px container (`Settings/Edit.vue:121`) | At 1440 px, about a third of the content width is left empty on the end side. This differs from every other admin page, which uses the full container. | Minor | V | `current-*-settings` |
| P-12 | Dashboard KPI cards | No kit reference | Four `kt-card`s, each with a coloured `size-11 rounded-xl` icon tile (primary, green, violet, amber), a `▲/▼ %` outline badge and a count-up (`Dashboard/Index.vue:34–96`) | Not comparable to the kit. Flagged for the designer against design-governance §5 ("rows of identical KPI cards… tiny trend arrows"). They do answer "vs last month", so they are not automatically a fail. | — | V | `current-*-dashboard` |
| P-13 | Order detail | No kit reference | Toolbar with a status badge plus four outline buttons plus a delete dropdown. A status-flow card, an items table card, a notes card, and a customer `<dl>` card in the side column | Structurally sound KTUI usage. The drift is only F-02, F-03 (unclassed `<dd>` at 17 px / 1.75 in Arabic) and F-05 (`gap-6`). | Minor | V/P | `current-*-order-detail` (PII masked) |

---

## 6. RTL notes (from source; to be confirmed with `original-desktop-rtl` and `current-ar-*` shots)

- The kit is RTL-ready through logical properties and `rtl:` variants (`rtl:translate-x-2/4`, `rtl:rotate-180`, `rtl:start-0` on bullets). Ours copies the same utilities on the toggle and the bullets. Our mobile drawer uses `-translate-x-full rtl:translate-x-full`, which is correct.
- `TablePagination.vue:31,38` uses `arrow-right` with `ltr:rotate-180` for "previous". This is correct, but it is the reverse of the kit's habit of `ki-right` with `rtl:rotate-180`. It is worth normalising.
- `kt-menu-heading` is `uppercase`, which has no effect in Arabic. Fine.
- I cannot judge from source how the RTL breadcrumb chevron or the RTL search modal look. They need the shots.

---

## 7. Screenshot plan (pending: needs someone with a shell)

1. From `c:\xampp\htdocs\projects\ovalete` in PowerShell: `public/build/manifest.json` already exists (checked), so no build is needed. Start the server with `php artisan serve --port=8011`.
2. Create a temporary user with `php artisan tinker`. `DatabaseSeeder` assigns the role **`super-admin`** (`database/seeders/DatabaseSeeder.php:26`). Delete the user afterwards, and do not change any existing user's password.
3. In `…\scratchpad\shots-tool\` run `npm init -y` and `npm i playwright`. Use a version whose browser build matches `chromium-1228`, or set `CHROMIUM_PATH` to that `chrome.exe`.
4. Set `BASE`, `ADMIN_EMAIL` and `ADMIN_PASSWORD`, then run `node capture.mjs`. The output goes to `docs/org/admin-metronic-port/screens/`.
   - **Original:** desktop light, dark and RTL, each with these states: default, scrolled, collapsed, user menu, search, notifications drawer. Mobile with the drawer.
   - **Current:** `en` and `ar` desktop with the same states, plus the products, product form (create, so no PII), orders, settings/general, customers and first-order detail pages. `ar` desktop in dark. `ar` and `en` mobile with the drawer.
   - **PII:** `.kt-table tbody td`, notification items, toasts and the order-detail `<dl>`/`<dd>` are masked with solid grey boxes. **Review every PNG before committing.**
5. Stop the server and delete the temporary user.

After capture, the researcher (or the auditor) should re-check every **[P]** row against the images, especially S-01, F-03, F-04 and T-03, and add the filenames to this document.

---

## 8. Open questions for the CEO and the designer

1. **English typeface:** keep Tajawal for `/en` (one brand face), or use the system or Inter stack there to match the kit's Latin rendering? (F-01)
2. **Top-level single links:** layout-1 has none. Confirm that the active style should match sub-items (grey fill), not our current white-with-border variant. (S-04, S-05)
3. **Breadcrumb in place of the mega menu:** keep it, restyle it, or leave the left header zone empty as in a menu-less Metronic header? (H-02)
4. **Sticky form save bar (T-02):** it is valuable for long product forms. Should it stay as a deliberate deviation restyled to Metronic tokens, or should forms use the standard toolbar plus a card footer save?
5. **Brand primary in dark mode:** accept a lighter brand step for dark mode (as Metronic does, blue-500 vs blue-600) to reach AA? (F-04)
6. **Logo:** is a real logo uploaded in production? If not, the collapsed rail and the mobile header have no brand mark. (S-02, H-03)
