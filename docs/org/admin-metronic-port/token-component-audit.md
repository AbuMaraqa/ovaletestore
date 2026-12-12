# Token, CSS and component audit: Metronic 9.5 starter kit vs the Ovalete admin

Owner: design-system-architect · Date: 2026-12-01 · Step 1b of `staffing-plan.md` · Runs alongside the UX researcher's screenshot gap analysis (1a)
Inputs: `brief.md`, `staffing-plan.md`, `ceo-decisions.md` (layout-1, **light** sidebar, dark mode as a toggle; Starter Kit only; admin only; header parts only where they have a real function), project `CLAUDE.md`, `documentation/ui-ux-system.md`.

Reference kit (read-only): `…\scratchpad\metronic-src\metronic-tailwind-html-starter-kit\` (below: **KIT**). Our code: `c:\xampp\htdocs\projects\ovalete` (below: **OURS**).

> **How I compared.** This is a code-level audit. I took no screenshots. I diffed the copied source files line by line, after normalising CRLF line endings. I then compared the **compiled** CSS of both sides rule by rule with a small parser: KIT `dist/assets/css/styles.css` (Tailwind 4.2.0) against OURS `public/build/assets/admin-Bp5VuFpZ.css` (Tailwind 4.3.5, built 2026-12-01 23:08). The two compilers write CSS differently (`:is()` wrapping, `0px` vs `0`, `transparent` vs `#0000`, `50%` vs `.5`), so the raw "only in kit / only in ours" lists contain noise. Below I report only differences I confirmed by reading the source rule. Scripts: `scratchpad\audit\cssdiff.py` and `scratchpad\audit\deep.py` (temporary, not part of the repo).

---

## 0. Executive summary

1. **The KTUI/Metronic CSS layer is not the problem.** All seven copied Metronic files and `config.ktui.css` are byte-identical to the kit. KTUI component rules are the same in both compiled bundles (722 shared rule selectors). The only differences are four minor ones caused by a newer KTUI version (§2.3).
2. **What makes it "not Metronic" is in three places:**
   - **Typography tokens.** Tajawal has no 600 weight, so every Metronic `font-semibold` renders as **bold**. The admin also inherits the storefront's 17px base size and 1.75 line height.
   - **Our Vue markup and Tailwind utilities.** The shell has drifted (always-on blurred header, active-item styles, toggle icon, no notifications drawer, flat user menu). Shared components skip KTUI classes that exist for exactly their job: tabs, toggle group, form item, dropdown, table sort, datatable footer, alert, progress, toast.
   - **Ad-hoc page styling.** KPI tiles with tinted icon chips, `rounded-xl shadow-lg` popovers, custom callouts, raw palette colours.
3. **The brand primary only half works.** KTUI hard-codes **blue** for `kt-badge-primary` in its `outline`/`light` variants and for the avatar indicator. Buttons are caramel while primary badges are blue.
4. **Fixing the shared components fixes almost every screen.** All 31 admin pages use `PageHeader`/`FormToolbar`/`FormPage`/`DataTable`/`ResourceTable`/`KtCard`/`Components/Forms/*`. None bypasses them completely. 20 pages/components add local ad-hoc pieces (§4).

---

## 1. Token diff (light + dark)

Sources: KIT `src/css/config.ktui.css` and the compiled `dist/assets/css/styles.css`. OURS `resources/css/metronic/config.ktui.css` (identical to KIT), plus `resources/css/theme.css` and `resources/css/admin.css:26-34`, plus the compiled admin bundle.

### 1.1 Semantic colour tokens (values read from both compiled bundles)

| Token | KIT light | OURS light | KIT dark | OURS dark | Verdict |
|---|---|---|---|---|---|
| `--background` | white | white | zinc-950 | zinc-950 | identical |
| `--foreground` | zinc-950 | zinc-950 | zinc-50 | zinc-50 | identical |
| `--card` / `--popover` (+ fg) | white / zinc-950 | same | zinc-950 / zinc-50 | same | identical |
| `--primary` | **blue-500** | **brand-600** `oklch(54% .14 40)` | **blue-600** | **brand-600** | **Intentional** (brand caramel), `admin.css:26-33` |
| `--primary-foreground` | white | white | white | white | identical |
| `--secondary` (+ fg) | zinc-100 / zinc-900 | same | zinc-800 / zinc-50 | same | identical |
| `--muted` / `--muted-foreground` | zinc-100 / zinc-500 | same | zinc-900 / zinc-500 | same | identical |
| `--accent` (+ fg) | zinc-100 / zinc-900 | same | zinc-900 / zinc-50 | same | identical |
| `--destructive` (+ fg) | red-600 / white | same | red-600 / white | same | identical |
| `--mono` (+ fg) | zinc-950 / white | same | zinc-300 / black | same | identical |
| `--border` | `oklch(94% .004 286.32)` | same | zinc-800 | same | identical |
| `--input` / `--ring` | zinc-200 / zinc-400 | same | zinc-800 / zinc-600 | same | identical |
| `--radius` | .5rem | .5rem | n/a | n/a | identical; xl = 12px, lg = 8px, md = 6px, sm = 4px |
| `color-scheme` | not set | `dark` on `.dark` (`admin.css:33`) | | | Intentional, harmless (native pickers) |
| `--color-success/-warning/-info` | not defined | green-500 / amber-500 / violet-500 (`theme.css:31-33`) | | | Intentional addition; same hues as KTUI badges |
| `--color-brand-*`, `--color-cocoa`, `--color-cream`, `--color-whatsapp*` | n/a | `theme.css:18-38` | | | Storefront tokens, also present in the admin bundle. Admin code should use only semantic tokens |

**Contrast** (computed from the oklch values in the compiled bundle, WCAG 2 formula):

| Pair | Ratio | AA normal text |
|---|---|---|
| white on brand-600 (primary button) | 5.38 | pass |
| brand-600 on white (`text-primary` links, active menu item) | 5.38 | pass |
| **brand-600 on zinc-950** (dark: active menu title, `text-primary` links, active tab) | **3.70** | **fail** (KIT blue-600 is 3.78, so the kit fails too) |
| brand-600 on zinc-900 (dark `bg-accent` rows) | 3.29 | fail |
| zinc-500 (`muted-foreground`) on zinc-950 | 4.12 | fail (inherited from Metronic) |
| zinc-500 on white | 4.83 | pass |

→ Dark mode needs a deliberate decision. One option is a separate dark `--primary` for text, for example brand-500 at 5.15:1 on zinc-950. White on brand-500 is below 4.5, so the button foreground would then have to change too. This is a design decision (§7 open questions).

### 1.2 KTUI hard-codes blue in places that ignore `--primary` (accidental, high visibility)

From `node_modules/@keenthemes/ktui/src/components`:
- `badge/badge.css:64`, `.kt-badge-outline.kt-badge-primary` → `bg-blue-50 text-blue-700 border-blue-100 dark:text-blue-600 dark:bg-blue-950/50`
- `badge/badge.css:95`, `.kt-badge-light.kt-badge-primary` → `bg-blue-100 text-blue-800 …`
- `avatar/avatar.css:43` → `bg-blue-600`

These render blue in our admin:
- `DataTable.vue:85` filter chips
- `AdminHeader.vue:81` "Panel" badge
- `Activity/Index.vue:56`
- the Analytics tracking badge
- `KtBadge` with `variant="primary"`, whose default appearance is `light`. This includes `OrderStatusBadge` "processing".

They sit next to caramel buttons, so the brand does not look like one system. **Accidental.** Override them in `admin.css` so they use `--primary` (fix F2).

### 1.3 Typography

| Item | KIT | OURS | Verdict |
|---|---|---|---|
| Font family | Loads **Inter** 400/500/600/700 from Google Fonts (`layout-1/index.html:38`). The compiled CSS never applies it: `--font-sans: ui-sans-serif, system-ui, …` (`styles.css:137-141`), so the kit renders in the **system UI font** (Segoe UI / SF). | `--font-sans: 'Tajawal', 'IBM Plex Sans Hebrew', ui-sans-serif, system-ui` (`theme.css:15`). Optionally overridden by the owner's uploaded font when its scope is "all" (`app/Support/SiteFont.php:46`, `app.blade.php:49-52`). | **Intentional** (Arabic-first brand font). Note that the kit's *intended* Latin face is Inter. |
| Weights available | 400/500/600/700 (Inter) | Tajawal 400/500/700/800 (`theme.css:6-9`; `@fontsource/tajawal` ships 200/300/400/500/700/800/900, **no 600**). The custom site font supports 400/500/700 only (`SiteFont::WEIGHTS`). | **Accidental and high impact.** KTUI uses `font-semibold` in 7 component files (card title, modal/drawer title, dropdown, …). Our admin code uses it 46 times. The sidebar's active sub-item is `kt-menu-item-active:font-semibold`. With no 600 face, CSS font matching picks **700**, so every Metronic "semibold" renders **bold**. This is the single largest typographic difference. |
| Base font size | `body.text-base` → 16px | `theme.css:43-45` `body { font-size: 1.0625rem }` (17px), **unlayered**, so it beats the `text-base` utility on `<body>` (`app.blade.php:54`) | **Accidental for the admin.** It was written for the storefront ("Tajawal has small x-height") but `theme.css` is shared. It affects all inherited text that has no `text-*` utility: plain `<p>` in cards, dropdown headers, tooltips. |
| Line height | Tailwind default 1.5 | `:lang(ar) body, :lang(he) body { line-height: 1.75 }` (`theme.css:46-49`) | Partly intentional (Arabic needs more leading). 1.75 is the storefront value, and it loosens dense admin text. Most KTUI components set their own leading via `text-sm`/`text-2sm`, so the effect is limited to inherited text. Decide a deliberate admin value (≈1.6) or keep 1.5 (design decision). |
| Custom sizes | `--text-2sm: .8125rem`, `--text-2xs: .6875rem` | same | identical |
| Ad-hoc sizes in admin code | none | `text-[13px]` ×2, `text-[11px]` ×6, `text-[10px]` ×4, `text-[9px]` ×1 (list in §4) | Accidental; map to `text-2sm`/`text-2xs`/`text-xs` |

### 1.4 Layout tokens

| Item | KIT `demos/demo1.css` | OURS | Verdict |
|---|---|---|---|
| `--sidebar-width` / collapse / default | 280 / 80 / 280px | same file | identical |
| `--header-height` | 70px (≥lg), 60px (<lg) | same | identical |
| Sidebar/header transitions | `.3s ease` | same | identical |
| Container | `kt-container-fixed`: `px-6 xl:px-7.5 xl:max-w-(--breakpoint-xl)` | same file | identical, but `.form-toolbar` (`admin.css:175-178`) uses `-mx-5 px-5 lg:-mx-7.5 lg:px-7.5`, which **does not match** the container (`px-6` until **xl**). From lg to xl (1024–1279px) the sticky form bar overflows the container by 6px per side. Below lg it is 4px short per side. **Bug.** |
| Body classes | `antialiased flex h-full text-base text-foreground bg-background demo1 kt-sidebar-fixed kt-header-fixed` | `app.blade.php:54`: same minus **`flex`**. `AdminLayout.vue:30` adds the demo classes again on mount. | Minor. `min-h-screen` on `.kt-wrapper` (`AdminLayout.vue:46`) compensates |
| Main area | `<main class="grow pt-5">` with separate containers for the toolbar and the content; no bottom padding | `AdminLayout.vue:48-51`: one container with `pb-7.5` | Minor, acceptable |
| Body background | `bg-background` (white / zinc-950) | same | identical |

### 1.5 Elevation, radius and shadow

The KTUI values are identical in both bundles:
- `kt-card`: `rounded-xl`, `shadow-xs` (rgba 0,0,0,.05)
- `kt-dropdown-menu` / `kt-dropdown`: `rounded-md`, `shadow-md`
- `kt-modal-content`: `rounded-lg`, `shadow-md`
- `kt-drawer`: `shadow-lg`

**Our deviations:**
- Popovers in `TableFilters.vue:43`, `ColumnToggle.vue:39`, `RowActions.vue:100` and the chart tooltip in `TrafficChart.vue:81` use `rounded-xl … shadow-lg` instead of the dropdown's `rounded-md shadow-md`.
- Toasts use `rounded-2xl shadow-lg` (`FlashToast.vue:39`) and `rounded-xl shadow-xl` (`AdminNotifications.vue:66`).
- Skeletons use `rounded-xl` where the KIT uses `rounded-lg` (`layout-1:5156`).

### 1.6 Theme mode

| | KIT | OURS |
|---|---|---|
| Default | `defaultThemeMode = 'light'`, applied by an inline `<head>` script before first paint (`layout-1/index.html:46-69`) | Follows the OS `prefers-color-scheme` when nothing is stored, and is applied **after mount** (`Composables/useTheme.ts:20-27`). The result is a light flash for dark users, and dark-OS users get dark by default. |
| Toggle location | `kt-switch` "Dark Mode" row inside the user dropdown (`layout-1:5104-5115`) | Separate moon/sun icon button in the topbar (`AdminHeader.vue:66-68`) |

CEO decision G0 says "light, dark kept as toggle", so the default must be **light**. A nonce'd head script is CSP-compatible (`Vite::cspNonce()` is already used in `app.blade.php:39-45`).

---

## 2. CSS layer diff

### 2.1 File-by-file (diffs after normalising CRLF)

| KIT file (`src/css/…`) | OURS (`resources/css/metronic/…`) | Status |
|---|---|---|
| `config.ktui.css` (97 lines) | `config.ktui.css` | **identical** |
| `demos/demo1.css` (134) | `demo1.css` | **identical** |
| `components/container.css` | same | **identical** |
| `components/menu.css` (379) | same | **identical** |
| `components/scrollable.css` | same | **identical** |
| `components/range.css` | same | **identical** |
| `components/rating.css` | same | **identical** |
| `components/image-input.css` | same | **identical**. Note: the KIT's own `components/index.css` does *not* import it; OURS does. Harmless. |
| `components/index.css` | modified | Same prelude (`@custom-variant light`, `.appearance-none`). Removed imports: apexcharts, color-picker, date-picker, datatables-net, dropzone, fullcalendar, leaflet. Added: image-input. |
| `components/apexcharts.css`, `color-picker.css`, `date-picker.css`, `datatables-net.css`, `dropzone.css`, `fullcalendar.css`, `leaflet.css` | — | **missing, and not needed.** These style third-party JS libraries we do not use. Charts are our own SVG (`Dashboard/RevenueChart.vue`, `Analytics/TrafficChart.vue`), dates are native `<input type="date">`, uploads use `MediaGallery.vue`. Copy only if a library is adopted. |
| `dist/assets/vendors/keenicons/styles.bundle.css` + fonts | `resources/css/vendors/keenicons/` | **identical** (`diff` empty). All 4 families are bundled. We use `ki-filled`; the kit also uses `ki-solid` (language check, `layout-1:5053`). Keep. |
| `@keenthemes/ktui/styles.css` | `node_modules/@keenthemes/ktui` **1.2.7** | KIT `package.json` asks for `^1.1.0`, but its lockfile **links a local KTUI checkout** (`package-lock.json:3286-3288`, `"link": true`), so the exact version behind the kit's `dist` is unknown. See §2.3. |
| Tailwind | KIT 4.2.0 (lock) | OURS ^4 → 4.3.5 installed | fine |
| `layout-1/index.html` header comment | says `v9.4.11` although `package.json` is 9.5.0 | — | informational |

### 2.2 Entry order

| # | KIT `src/css/styles.css` | OURS `resources/css/admin.css` |
|---|---|---|
| 1 | `@import 'tailwindcss'` | `@import 'tailwindcss'` |
| 2 | — | `@import './theme.css'` (fonts, brand `@theme`, **body font-size/line-height**) |
| 3 | `@source` ktui dist, alert, toast | `@source` our Vue/TS/Blade files |
| 4 | `config.ktui` | `metronic/config.ktui.css` |
| 5 | `@keenthemes/ktui/styles.css` | same |
| 6 | `components/index` | `metronic/components/index.css` |
| 7 | `demos/demo1.css` | `metronic/demo1.css` |
| 8 | keenicons via `<link>` | keenicons via `@import` |
| 9 | — | brand `--primary` overrides, motion, ripple, form system, gallery, RTE (`admin.css:25-331`) |

The order is equivalent. The only harmful item is #2: storefront typography rules leak into the admin (§1.3).

### 2.3 KTUI compiled-rule comparison (KIT `dist` vs OURS)

There are 722 shared `.kt-*` component selectors, and all have the same declarations once serialisation is normalised. These are the real differences (from `deep.py`, confirmed against `node_modules/@keenthemes/ktui/src/components/input/input.css:9-11`):
- `.kt-input`: KIT `display:flex; align-items:center; position:relative`. OURS (1.2.7) has `display:block`; the stacked `.kt-input:not(input)` still gets `flex items-center gap-1.5`. Visual impact on native inputs: none.
- `.kt-select[data-multiple]`, `.kt-select-tag(-remove)`: tag styling differs. We do not use KTUI multi-select. No impact.
- `.kt-rating`: `inline-flex` vs `flex`. Not used in the admin.
- `.kt-input-group .kt-input + .kt-btn`: OURS adds `shadow`. Negligible.

**Conclusion: do not "re-copy" KTUI. The component CSS is already faithful.**

### 2.4 Our overrides that change the Metronic look (`admin.css`, `theme.css`, scoped `<style>`)

| Where | What | Effect | Verdict |
|---|---|---|---|
| `theme.css:43-49` | body 17px, line-height 1.75 | larger, looser inherited text | accidental for the admin → scope to the storefront |
| `admin.css:51-59, 94-114` | `.kt-btn/.kt-menu-link/.kt-dropdown-menu-link` get `position:relative; isolation:isolate`, a press ripple (`usePressFeedback`) and `scale(.97)` on `:active`; KTUI's `transition-property: color, box-shadow` is widened | Material-style ripple and squash that Metronic does not have | design decision: remove for fidelity, or keep as a listed deviation |
| `admin.css:116-133` | `.kt-dropdown-menu` pop-in plus fade-out via `display … allow-discrete` | a motion addition, subtle | acceptable (reduced-motion respected) |
| `admin.css:147-149` | `.kt-menu-accordion[data-collapse]{display:flex}` | needed for the `KtCollapse` height animation | keep |
| `admin.css:175-181` | `.form-toolbar`: `bg-background/85 backdrop-blur`, `-mx-5/lg:-mx-7.5` | frosted sticky bar (design-governance §5 "glassmorphism") and the container mismatch (§1.4) | fix |
| `admin.css:183-204` | `.segmented`, `.locale-tabs` | reinvent `kt-toggle-group` and `kt-tabs kt-tabs-line` | replace (§3) |
| `admin.css:206-254` | `.media-tile/.media-drop` `rounded-xl`, `bg-white` | `bg-white` stays white in dark mode (intended for product photos) | acceptable; tile radius OK as a card |
| `admin.css:257-262` | `.rte` copies the `kt-input` look | consistent | keep |
| `PageLoader.vue:57-104` (scoped, shared with the storefront) | admin bar = `linear-gradient` + `box-shadow` glow; loading pill `rounded-full ring-1 backdrop-blur-md` with bouncing dots (`PageLoader.vue:36-45`) | gradient, glow and glass: §5 "AI look" items; not Metronic | replace the admin tone with a flat 2px `bg-primary` bar and no pill |
| `AdminHeader.vue:39` | `border-b border-border bg-background/95 backdrop-blur` always on | KIT: `bg-background`, border only once sticky (`data-kt-sticky-class="border-b border-border"`, `layout-1:1573`), no blur | fix |
| `AdminSidebar.vue:40` | backdrop `backdrop-blur-[2px]` overrides KTUI's 4px | trivial | use the plain `kt-drawer-backdrop` |

---

## 3. Component inventory: what KTUI expects vs what we emit

Rule: **behaviour stays in Vue; markup uses the KTUI class contract.** Several KTUI states are keyed to `data-kt-*-initialized` or `data-kt-*-toggle` attributes, which the Vue component must render even without KTUI JS:
- tabs: `[data-kt-tab-toggle].active`
- drawer: `[data-kt-drawer-initialized].open`
- dropdown toggle open: `[data-kt-dropdown-initialized].open > [data-kt-dropdown-toggle]`
- dropdown selected: `[data-kt-dropdown-initialized] .selected`
- sticky: `[data-kt-sticky-initialized].active`

Sources: `ktui/src/components/{tabs,drawer,dropdown,sticky}/*.css`.

| # | Component (file) | KTUI/KIT reference markup | What we emit now | Gap → required change |
|---|---|---|---|---|
| 1 | **Sidebar** `Navigation/AdminSidebar.vue` | `layout-1:73-130`: aside `kt-sidebar bg-background border-e border-e-border fixed top-0 bottom-0 z-20 hidden lg:flex …` (drawer on mobile: `kt-drawer kt-drawer-start`). Sub-link: `kt-menu-link border border-transparent items-center grow kt-menu-item-active:bg-accent/60 kt-menu-item-active:rounded-lg hover:bg-accent/60 hover:rounded-lg gap-[14px] ps-[10px] pe-[10px] py-[8px]`. Group title: `kt-menu-title text-sm font-medium text-foreground kt-menu-item-active:text-primary kt-menu-link-hover:!text-primary`. Arrow: `ki-plus` / `ki-minus` `text-[11px]` toggled with `kt-menu-item-show:hidden/inline-flex`. Toggle icon: `ki-black-left-line kt-toggle-active:rotate-180 … rtl:rotate-180 rtl:kt-toggle-active:rotate-0`. Logos: `.default-logo` + `.small-logo` images `min-h-[22px]`. | (a) The active sub-link is `kt-menu-item-active:border-border kt-menu-item-active:bg-background` (white pill with border) instead of `bg-accent/60` (`:96`). (b) The group title uses `kt-menu-item-here:text-primary` (`:82`), so an active group turns caramel; in the KIT only the active child does. (c) A custom animated plus/minus made of two spans (`:84-90`). (d) The toggle icon never rotates when collapsed (`:60`). (e) A 36px rounded logo plus a bold text wordmark (`:50-51`); no `.small-logo`. (f) The header is visible on mobile (KIT `hidden lg:flex`). (g) `aria-label="Admin"` is hard-coded English (`:65`). | Restore the KIT classes for (a), (b), (c), (d). (d) needs a bound class, e.g. `:class="{ 'rotate-180 rtl:rotate-0': collapsed }"`. Logo per spec: wordmark plus a mini mark for the collapsed state. Translate the aria-label. |
| 2 | **Header** `Navigation/AdminHeader.vue` | `layout-1:1573-1575`: `<header class="kt-header fixed top-0 z-10 start-0 end-0 flex items-stretch shrink-0 bg-background" data-kt-sticky-class="border-b border-border">` → `kt-container-fixed flex justify-between items-stretch lg:gap-4`. Mobile: mini logo `max-h-[25px]` + `kt-btn kt-btn-icon kt-btn-ghost` `ki-menu`. | always bordered and blurred (`:39`); breadcrumb in the mega-menu slot (`:52-56`); mobile logo `max-h-[30px]` | Implement the sticky border in Vue (add `border-b border-border` when `scrollY > 0`) and drop the blur. Breadcrumb vs empty slot is a designer decision (no mega menu, per G0). |
| 3 | **Topbar buttons** | `layout-1:3172-3180`: `kt-btn kt-btn-ghost kt-btn-icon size-9 rounded-full hover:bg-primary/10 hover:[&_i]:text-primary` + `ki-filled … text-lg` | matches (`:60-68`) | OK |
| 4 | **Notifications** `Navigation/AdminNotifications.vue` | `layout-1:3183-3200`: **drawer** `kt-drawer kt-drawer-end card flex-col max-w-[90%] w-[450px] top-5 bottom-5 end-5 rounded-xl border border-border`; header `flex items-center justify-between gap-2.5 text-sm text-mono font-semibold px-5 py-2.5 border-b border-b-border` + close `kt-btn kt-btn-sm kt-btn-icon kt-btn-dim`; `kt-tabs kt-tabs-line justify-between px-5 mb-2` | 340px `kt-dropdown-menu` (`:33`); live toast is ad-hoc (`:63-75`) | Rebuild as a Vue drawer with the KTUI classes plus `data-kt-drawer-initialized` and `.open`. **RTL: KTUI `drawer.css` has no RTL translate flip.** Add `rtl:-translate-x-full` for `kt-drawer-end` and `rtl:translate-x-full` for `-start`. Tabs only if there is real content (orders / traders). |
| 5 | **User dropdown** (`AdminHeader.vue:71-100`) | `layout-1:4904-5120`: trigger `img size-9 rounded-full border-2 border-green-500`; `kt-dropdown-menu w-[250px]`; header name + email + `kt-badge kt-badge-sm kt-badge-primary kt-badge-outline`; `kt-dropdown-menu-sub` with `kt-dropdown-menu-separator`; nested **Language** `kt-dropdown-menu-toggle` + `kt-badge kt-badge-stroke` current language → submenu `w-[180px]` with `ki-solid ki-check-circle text-green-500`; footer "Dark Mode" row with `kt-switch` + `kt-btn kt-btn-outline justify-center w-full` Log out | width 260px; no email line; languages as a flat list of `geolocation` icons (`:88-94`); avatar has a `ring-primary/40` instead of a border; theme is a separate button | Nested language submenu (Vue hover/click, logical `start-full`), dark-mode `kt-switch` row, `w-[250px]`, email line if available. Badge colour depends on F2. |
| 6 | **Search modal** `Navigation/AdminSearch.vue` | `layout-1:5201-5212`: `kt-modal-content max-w-[600px] top-[15%]`; **header holds the input**: `ki-magnifier text-xl` + `kt-input kt-input-ghost` + `kt-btn kt-btn-sm kt-btn-icon kt-btn-dim`; body `p-0 pb-5` with `kt-tabs kt-tabs-line` | Generic `KtModal` titled "Search", input in the body, `max-w-xl`, `top-[10%]` | Add a `KtModal` "bare header" slot; reproduce the header input. Tabs only for real groups (pages / products / orders). |
| 7 | **Modal** `UI/KtModal.vue` | `modal.css`: `kt-modal` (`.open`), `kt-modal-content rounded-lg shadow-md`, `kt-modal-header px-5 py-4 border-b`, `kt-modal-title text-base font-semibold text-mono`, `kt-modal-body px-5 py-4`, `kt-modal-footer … justify-between` | correct classes; close button is `kt-modal-close`; teleport plus focus trap | OK. Optionally use the KIT close style (`kt-btn kt-btn-sm kt-btn-icon kt-btn-dim`). |
| 8 | **Page toolbar** `UI/PageHeader.vue` | `layout-1:5137-5152`: `flex flex-wrap items-center lg:items-end justify-between gap-5 pb-7.5` › `h1.text-xl.font-medium.leading-none.text-mono` + `text-sm font-normal text-secondary-foreground` › actions `flex items-center gap-2.5` | matches | OK, **reference implementation** |
| 9 | **Form toolbar** `Forms/FormToolbar.vue` | same as #8 | `h1.text-lg.font-semibold` (renders bold, §1.3) in a sticky frosted bar (`admin.css:175`) | Use the #8 typography (`text-xl font-medium leading-none text-mono`); sticky without blur (`bg-background`, border only when stuck); fix the container offsets. |
| 10 | **Card** `UI/KtCard.vue` | `card.css`: `kt-card` › `kt-card-header` › `kt-card-heading` (`kt-card-title`, `kt-card-description`) + `kt-card-toolbar`; `kt-card-content` or `kt-card-table`; `kt-card-footer` | correct | OK |
| 11 | **Form card** `Forms/FormCard.vue` | as #10 | icon chip `size-9 rounded-lg bg-primary/10 text-primary` in every header; no `kt-card-heading`; description `text-xs text-secondary-foreground` instead of `kt-card-description`; toolbar `div.flex` instead of `kt-card-toolbar` | Make it a thin wrapper over `KtCard` (collapsible slot). Drop the tinted icon chip (repetitive decoration). |
| 12 | **Button** `UI/KtButton.vue` | `btn.css`: `kt-btn` (= primary), `kt-btn-{secondary,outline,ghost,dim,mono,destructive}`, `kt-btn-{sm,lg}`, `kt-btn-icon` | correct | OK. `RowActions`/`TablePagination` add `opacity-40`/`pointer-events-none` to spans; prefer `<button disabled>` (KTUI `:disabled` → opacity 50%). |
| 13 | **Badge** `UI/KtBadge.vue` | `badge.css`: `kt-badge` (h-6, text-xs) / `kt-badge-sm` / `kt-badge-xs`; variants; `kt-badge-outline`, `kt-badge-light`, `kt-badge-stroke`, `kt-badge-dot` | correct; default `appearance="light"` | OK. Primary is blue (§1.2). |
| 14 | **Data table** `DataTable/DataTable.vue` | `card.css` + `table.css` + `datatable.css`: `kt-card kt-card-grid` › `kt-card-table` › `kt-table-wrapper` › `table.kt-table` (thead already `bg-muted/40 font-normal text-secondary-foreground`, rtl-aware). Sort header: `span.kt-table-col` › `span.kt-table-col-label` + `span.kt-table-col-sort` (chevron pair, active state via `[aria-sort='asc'|'desc']`). Row hover: `.kt-table-highlight` (`tr:has(td):hover bg-muted/50`, `tr.checked bg-muted`). Footer: `kt-datatable-toolbar` (`py-3 px-4 … text-muted-foreground text-sm font-medium border-t`), `kt-datatable-length`, `kt-datatable-info`, `kt-datatable-pagination` › `kt-datatable-pagination-button` (`.active` = `bg-accent`) | Structure correct (`:62-95`), but: redundant `bg-muted/40 text-[13px] text-secondary-foreground [&>th]:font-normal` on the thead row (`:97`); sort uses Keenicons `arrow-up/down/up-down` (`:102-105`); row hover is `hover:bg-muted/30` and selection `bg-primary/5` (`:112`); footer is `kt-card-footer` + our flex (`:137-139`) | Adopt `kt-table-col`/`kt-table-col-sort`. **ARIA conflict:** KTUI keys on non-standard `aria-sort="asc"`; we correctly emit `ascending`/`descending`. Keep correct ARIA and add a 4-line shim in `admin.css` (`[aria-sort=ascending] .kt-table-col-sort:before{…}`). Use `kt-table-highlight` + `tr.checked`. |
| 15 | **Table footer** `DataTable/TablePagination.vue` | as #14 footer | `kt-btn kt-btn-sm kt-btn-ghost`; active page = `kt-btn-outline border-primary text-primary` (`:34`) | Use `kt-datatable-toolbar` / `-length` / `-info` / `-pagination` / `-pagination-button` (`.active` = `bg-accent`). |
| 16 | **Pagination** `UI/KtPagination.vue` | `pagination.css`: `kt-pagination` › `kt-pagination-item` | **unused anywhere** (grep) | Delete, or align with #15. |
| 17 | **Dropdown / popover** (`TableFilters.vue:43`, `ColumnToggle.vue:39`, `RowActions.vue:100`) | `dropdown-menu.css`: `kt-dropdown-menu` (`p-2 space-y-1 rounded-md shadow-md border bg-popover`, hidden unless `.open`), `kt-dropdown-menu-link`, `kt-dropdown-menu-separator`; `dropdown.css`: `kt-dropdown` + `kt-dropdown-header` / `kt-dropdown-body` for form panels | `rounded-xl border bg-popover shadow-lg` divs; RowActions separator is `border-t` (`:278`) | RowActions/ColumnToggle → `kt-dropdown-menu` (+ `kt-dropdown-menu-separator`). TableFilters → `kt-dropdown` with `kt-dropdown-header` / `kt-dropdown-body`. |
| 18 | **Tabs** (`Forms/LocaleTabs.vue`, `Settings/Edit.vue:110-119`, `Seo/SeoPanel.vue:54-66`) | `tabs.css`: `div.kt-tabs.kt-tabs-line` › `button.kt-tab-toggle[data-kt-tab-toggle].active` (KIT `layout-1:3191-3200`, `5213-5225`) | three different implementations: `.locale-tabs` CSS, hand-styled `Link`s, and `kt-btn` primary/outline buttons | One `KtTabs` pattern emitting `kt-tabs kt-tabs-line` + `kt-tab-toggle` + `data-kt-tab-toggle` + `.active`. Keep our roving tabindex and ARIA. |
| 19 | **Segmented** `Forms/SegmentedControl.vue` | `toggle-group.css`: `kt-toggle-group` › `kt-btn` (`.active` or `:has(input:checked)` = `bg-accent`) | custom `.segmented` (`admin.css:183-191`) | Emit `kt-toggle-group` + `kt-btn` + `.active` and delete `.segmented*`. |
| 20 | **Form field** `Forms/FormField.vue` | `form.css`: `kt-form-item` (gap-2.5) › `kt-form-label` (`text-sm font-medium leading-none`) › control › `kt-form-description` / `kt-form-message` (shown via `:has([aria-invalid=true])`) | custom flex + `label.text-sm.font-medium`; `.form-field-error` always visible (`admin.css:154-156`) | Emit `kt-form-item` / `kt-form-label` / `kt-form-description`. Keep `.form-field-error` (it shows server errors without aria-invalid), restyled to `kt-form-message` metrics (`text-xs font-normal`). |
| 21 | **Inputs / select / textarea / switch / checkbox** | `kt-input` (+`-sm/-lg`, stacked `label.kt-input`), `kt-input-group` + `kt-input-addon`, `kt-select` (native, chevron, rtl-aware), `kt-textarea`, `kt-switch`, `kt-checkbox` | used correctly across Forms/DataTable/Settings | OK |
| 22 | **Switch row** `Forms/SwitchRow.vue` | KIT pattern (`layout-1:5104-5115`): `flex items-center gap-2 justify-between` + `kt-switch`, no box | bordered `rounded-lg p-3.5` box; `MailSettingsFields.vue:29` repeats it with `rounded-xl p-4` | Acceptable as an app pattern. Unify the radius (lg) and padding. |
| 23 | **Alert / callout** `Forms/ErrorSummary.vue` | `alert.css`: `kt-alert kt-alert-{destructive,warning,success,info,primary}` + `kt-alert-light` / `-outline` | ErrorSummary correct; other callouts ad-hoc (§4) | Use `kt-alert … kt-alert-light` everywhere. |
| 24 | **Drawer** `Activity/ActivityPanel.vue` | `drawer.css`: `kt-drawer kt-drawer-end` + `kt-drawer-header` / `-title` / `-close` / `-content` / `-footer`, `kt-drawer-backdrop` | custom `aside` with `shadow-xl`, backdrop `blur-[2px]` | Same Vue logic, KTUI classes (shared with #4). |
| 25 | **Toast** `Common/FlashToast.vue`, `AdminNotifications.vue:63` | `toast.css`: `kt-toast` (+ positions, `kt-toast-progress`, rtl-aware) | `rounded-2xl bg-stone-900` / `bg-red-600` pill with a hand-drawn SVG check; FlashToast is shared with the storefront | Admin tone → KTUI toast classes (or `kt-alert` look), Keenicons. Keep the storefront tone. |
| 26 | **Progress / skeleton** (Dashboard, Analytics) | `kt-progress` › `kt-progress-indicator`; KIT skeleton `animate-pulse bg-accent rounded-lg` (`layout-1:5156`) | hand-made bars `h-2 rounded-full bg-accent` › `bg-primary` (`Dashboard/Index.vue:122-124, 183-185`); skeletons `rounded-xl` | Use `kt-progress kt-progress-primary`; skeletons `rounded-lg`. |
| 27 | **Avatar** `Common/UserAvatar.vue` | `avatar.css`: `kt-avatar` › `kt-avatar-image` / `kt-avatar-fallback` (+ `kt-avatar-indicator`, blue) | own img/initials with `ring-primary/40` | Acceptable. If the KIT trigger is copied, use `border-2` per KIT. The indicator colour falls under F2. |
| 28 | **Footer** `Navigation/AdminFooter.vue` | `layout-1:5163-5195` | matches structurally; **"Sitemap" is hard-coded** (`:21`), which breaks the `useTrans()` rule | Translate it. |

---

## 4. Pages and page-level components that bypass the shared components with ad-hoc styling

No admin page builds its layout without the shared components. These are the local ad-hoc pieces (file:line). Lines marked * are in files that are currently **dirty from another session** (see §6).

**KPI / stat tiles (tinted icon chips, raw palette tones; design-governance §5 "row of identical KPI cards")**
- `Pages/Admin/Dashboard/Index.vue:35-37` (tones `bg-green-500/10 text-green-600`, `violet`, `amber`), `:73-98` (tiles, `rounded-xl` chip, `▲/▼` glyphs at `:85`)
- `Pages/Admin/Customers/Index.vue:16-20, 30-37`
- `Pages/Admin/Customers/Show.vue:98` (`kt-card gap-2 p-4` tiles)
- `Pages/Admin/PriceTiers/Form.vue:61, 65-66`
- `Pages/Admin/Companies/Show.vue:52` (`text-3xl font-bold`)
- `Components/Admin/Analytics/AnalyticsReport.vue:48-50`

**Callouts that should be `kt-alert`**
- `Pages/Admin/Traders/Index.vue:35` (amber raw colours + `rounded-xl`)
- `Pages/Admin/Currencies/Index.vue:27`, `Pages/Admin/Currencies/Form.vue:80, 83` (`kt-card` used as an info box)
- `Pages/Admin/Roles/Form.vue:58-64`
- `Components/Admin/Orders/OrderStatusFlow.vue:17`
- `Components/Admin/Settings/MailTestCard.vue:19, 31`

**Hand-built card headers / boxes inside cards (cards inside cards)**
- `Pages/Admin/Roles/Form.vue:78-93` (raw `kt-card-header` + `kt-card-title text-sm`)
- `Components/Admin/Settings/FontSettingsFields.vue:85`, `SmtpSettingsFields.vue:27` (`rounded-xl border p-5` inside a card)
- `Components/Admin/Products/TierPriceFields.vue:29`
- `Components/Admin/Products/VariationsEditor.vue:77, 114, 117`
- `Components/Admin/Settings/LocationsEditor.vue:32`, `PhoneLinesEditor.vue:27`
- `Pages/Admin/Attributes/Form.vue:62`

These repeating-row boxes are legitimate. Standardise them on one radius (`rounded-lg`) and padding (`p-4`).

**Tabs not using `kt-tabs`:** `Pages/Admin/Settings/Edit.vue:110-119`; `Components/Admin/Seo/SeoPanel.vue:54-66`; `Components/Forms/LocaleTabs.vue:56-75`.

**Icon chips on table rows / empty states:** `Pages/Admin/Roles/Index.vue:32`; `Pages/Admin/Analytics/Index.vue:107` (`rounded-2xl`); `Pages/Admin/Dashboard/Index.vue:170`; `Components/DataTable/DataTable.vue:125`.

**Non-KTUI table:** `Components/Activity/ActivityTimeline.vue:44` (`table.w-full.text-xs`).

**Arbitrary font sizes**
- `DataTable.vue:86 [10px], :97 [13px]`
- `Activity/Index.vue:50 [10px]`
- `AdminHeader.vue:54 [10px]`
- `TableFilters.vue:61, 65 [11px]`
- `LocaleTabs.vue:71 [11px]`
- `ImageInput.vue:51 [11px]`
- `RichTextEditor.vue:140 [11px]`
- `ProductOrganization.vue:62 [13px], :65 [11px]`
- `SerpPreview.vue:34 [10px]`
- `ActivityTimeline.vue:36 [9px]`

**Raw palette colours** (should be semantic tokens or KTUI variants): the files above, plus `AdminNotifications.vue:41-42, 70`, `Customers/Show.vue:65`, `FontSettingsFields.vue:138`, `ActivityTimeline.vue:50`, `BarcodePreview.vue:51` (`text-gray-900`, intentional: printed barcode).

**Not ad-hoc, noted for completeness:** `Pages/Admin/Brands/Form.vue`, `Categories/Form.vue` and `Products/Form.vue` use `FormToolbar` + `FormCard` directly instead of `FormPage`. They still go through the shared components.

---

## 5. RTL: kit vs ours

| Aspect | KIT | OURS | Note |
|---|---|---|---|
| Mechanism | `<html dir="ltr">`. RTL comes from switching `dir`; no separate RTL CSS. Directional fixes are Tailwind `rtl:` variants in the markup (243 in `layout-1`: `rtl:start-0` ×116, `rtl:before:translate-x-1/2` ×115, `rtl:rotate-180` ×5, `rtl:translate-x-2/4`, `rtl:kt-toggle-active:rotate-0`). JS placement attributes for popovers: `data-kt-dropdown-placement-rtl`, `data-kt-dropdown-offset-rtl`, `data-kt-menu-item-placement-rtl`. | `<html dir>` from mcamara (`app.blade.php:11`). Sidebar bullets copy the KIT `rtl:` classes (`AdminSidebar.vue:100`). Toggle uses `rtl:translate-x-2/4` (`:56`). Popovers are positioned with logical `end-0` (no JS placement needed). | Equivalent. We need no `*-rtl` placement attributes because positioning is logical CSS. |
| Layout CSS | `demo1.css` uses `padding-inline-start` and `inset-inline-start`, so the shell mirrors automatically. Exception: `demo1.css:120` `transform: translateX(100%)` on the collapsed "…" heading is **not** RTL-aware (kit bug). | same file | Optional `rtl:` fix in `admin.css`. |
| KTUI component CSS | `[dir=rtl]` rules exist for table (`text-right`), select (chevron left), switch, toast progress, accordion indicator, separators. **`drawer.css` has no RTL rule**: `kt-drawer-start` is `-translate-x-full` and `kt-drawer-end` is `translate-x-full` in every direction. | Sidebar drawer: `-translate-x-full rtl:translate-x-full` (`AdminSidebar.vue:45`). ActivityPanel: `translate-x-full rtl:-translate-x-full`. | Any new `kt-drawer-*` (notifications, activity) **must** add the RTL flip itself. |
| Directional icons | `rtl:rotate-180` on arrows | `rtl:rotate-180` / `ltr:rotate-180` used consistently (`AdminHeader.vue:54`, `TablePagination.vue:31,38`, `FormToolbar`, `AdminSearch`) | OK |
| Nested direction | n/a | `LocaleTabs` renders `dir="ltr"` panels for `en` inside the Arabic UI. Tailwind 4's `rtl:` variant is `&:where(:dir(rtl), [dir="rtl"], [dir="rtl"] *)` (verified in `node_modules/tailwindcss/dist/lib.mjs`), and KTUI uses `[dir='rtl'] .x`, so **RTL rules still apply inside an LTR panel** (e.g. `kt-select` chevron on the left, `kt-table` text right). | Low impact. Spec should accept it, or the panel content should avoid direction-dependent KTUI parts. |
| Numbers | n/a | `<bdi dir="ltr">` around numbers/SKUs (Dashboard, Notifications) | good |

---

## 6. Recommended fix list for the implementer (ordered by impact)

Each item should be confirmed in `port-spec.md` (step 2) before build. "Shared" = also used by the storefront.

| # | Impact | Fix | Files |
|---|---|---|---|
| F1 | **Very high**: the overall weight and size of all text | (a) Scope `body{font-size:1.0625rem}` and `line-height:1.75` to the storefront, so the admin is back to `text-base` 16px with a deliberate Arabic line height. (b) Solve the missing 600 weight. Options for the designer: an admin face/pairing that ships a real 600 for Arabic + Latin, **or** an explicit admin mapping (e.g. treat semibold as 500 or 700 on purpose via `--font-weight-semibold` in admin scope). Check the owner's custom font (400/500/700) as well. | `resources/css/theme.css` (**shared**, so move rules to `storefront.css` or guard with `body:not(.demo1)`), `resources/css/admin.css`, possibly `package.json` (font) |
| F2 | **High**: brand consistency | Override `.kt-badge-outline.kt-badge-primary`, `.kt-badge-light.kt-badge-primary` (light and dark) and `.kt-avatar-indicator` to `--primary`-based colours (`color-mix` / `bg-primary/10 text-primary border-primary/20`). Decide the dark-mode primary-as-text contrast (§1.1). | `resources/css/admin.css` |
| F3 | **High**: shell fidelity | Header: no blur, border only after scroll (Vue scroll listener → `border-b border-border`). Sidebar: KIT active/hover classes, group title per KIT, `ki-plus`/`ki-minus` arrow, rotating collapse icon, `default-logo`/`small-logo`, `hidden lg:flex` header. Theme: default **light**, applied by a nonce'd head script, toggle as the `kt-switch` row in the user menu (per spec). | `Navigation/AdminHeader.vue`, `Navigation/AdminSidebar.vue`, `Layouts/AdminLayout.vue`, `Composables/useTheme.ts`, `resources/views/app.blade.php` (**shared**, head script only) |
| F4 | **High**: functional header parts (G0: real functions only) | Notifications → KTUI drawer (with RTL flip). User menu → KIT structure with a nested language submenu (Vue hover/click, keyboard). Search → KIT modal header with ghost input. | `Navigation/AdminNotifications.vue`, `AdminHeader.vue`, `AdminSearch.vue`, `UI/KtModal.vue` (header slot), new `UI/KtDrawer.vue` |
| F5 | **High**: every list screen | DataTable: `kt-table-col` / `kt-table-col-sort` + `aria-sort` shim, `kt-table-highlight`, remove the redundant thead utilities. Footer → `kt-datatable-toolbar` / `-length` / `-info` / `-pagination(-button)`. Popovers → `kt-dropdown-menu` / `kt-dropdown`. | `DataTable/DataTable.vue`, `TablePagination.vue`, `TableFilters.vue`, `ColumnToggle.vue`, `RowActions.vue`, `admin.css` (shim) |
| F6 | **High**: every form screen | FormToolbar uses PageHeader typography, no blur, container offsets fixed (`-mx-6 px-6 xl:-mx-7.5 xl:px-7.5`). FormCard wraps KtCard (`kt-card-heading` / `kt-card-description` / `kt-card-toolbar`, no icon chip). FormField → `kt-form-item` / `kt-form-label` / `kt-form-description`. | `Forms/FormToolbar.vue`, `Forms/FormCard.vue`, `Forms/FormField.vue`, `admin.css:152-181` |
| F7 | Medium | One tabs component on `kt-tabs kt-tabs-line` / `kt-tab-toggle[data-kt-tab-toggle].active`. SegmentedControl → `kt-toggle-group`. Delete `.locale-tabs*` and `.segmented*` CSS. | new `UI/KtTabs.vue`, `Forms/LocaleTabs.vue`, `Forms/SegmentedControl.vue`, `Pages/Admin/Settings/Edit.vue`, `Components/Admin/Seo/SeoPanel.vue`, `admin.css:183-204` |
| F8 | Medium | Callouts → `kt-alert … kt-alert-light`. Progress → `kt-progress`. Skeleton `rounded-lg`. Arbitrary sizes → scale. Raw palette → semantic tokens. Repeating-row boxes → one radius/padding. | the §4 file list (page templates only) |
| F9 | Medium (needs designer input) | KPI tiles and icon chips (Dashboard, Customers, PriceTiers, Analytics, Companies/Show): the spec should define one Metronic-faithful stat pattern, or justify each tile with the question it answers (design-governance §3/§5). | the §4 KPI list |
| F10 | Medium | Drawer / toast / loader in admin tone: ActivityPanel → `kt-drawer`. FlashToast admin tone → KTUI toast / alert look. PageLoader admin tone → flat 2px `bg-primary` bar, no glow/gradient/glass pill. | `Activity/ActivityPanel.vue`, `Common/FlashToast.vue` (**shared**), `Common/PageLoader.vue` (**shared**, change only `tone==='admin'`) |
| F11 | Low (designer decision) | Remove or keep the ripple / press-squash (`usePressFeedback`, `admin.css:51-114`). Metronic has neither. | `admin.css`, `Composables/usePressFeedback.ts`, `AdminLayout.vue:15` |
| F12 | Low | Hygiene: delete unused `UI/KtPagination.vue`. Translate `AdminFooter.vue:21` "Sitemap" and `AdminSidebar.vue:65` `aria-label="Admin"` (new keys in `lang/{ar,en,he}.json`). Optional `rtl:` fix for `demo1.css:120` via an `admin.css` override (leave the vendor file untouched). | as listed |

**Do not do:** re-copy KTUI or the Metronic CSS (already identical, §2), or load KTUI JS (CLAUDE.md).

### Overlap with uncommitted work (`git status --short`, run twice during this audit; the tree changed between runs, so another session is **active**)

Currently modified:
- `app/Http/Controllers/Admin/OrderController.php`
- `app/Http/Controllers/Admin/UserController.php`
- `app/Models/OrderItem.php`
- `database/data/catalog/products.json`
- **`resources/js/Pages/Admin/Orders/Show.vue`**
- **`resources/js/Pages/Admin/Users/Form.vue`**
- `tests/Feature/Migration/RestoreDescriptionsTest.php`

Untracked: he translation JSONs, `tests/Feature/Admin/OrderItemImagesTest.php`, `tests/Feature/Admin/UserFormRolesTest.php`, `docs/`.

- **Direct overlap:** `Pages/Admin/Orders/Show.vue` and `Pages/Admin/Users/Form.vue` are admin page templates inside the port scope. They must be excluded from the G2 allowlist, or coordinated after that session commits.
- `resources/css/admin.css`, `resources/css/theme.css`, `lang/{ar,en,he}.json`, `app.blade.php` and every file in `Components/**` and `Layouts/**` are **clean right now**. Because another session is active, re-check them immediately before editing. `admin.css` and the `lang` files are the most likely collision points.
- Shared with the storefront (out of scope, regression risk): `theme.css`, `app.blade.php`, `Common/FlashToast.vue`, `Common/PageLoader.vue`, `Composables/useTheme.ts` (check usage before changing).

---

## 7. Open questions (for the senior-product-designer / CEO at G1)

1. **Admin typeface.** Keep Tajawal (no 600) with an explicit weight mapping, or adopt a pairing with a real 600 (Latin per kit intent = Inter; an Arabic face with 600)? This changes the look more than any other single decision. Is the owner's custom font active for the admin in production (`font_scope`)? I cannot see production settings.
2. **Dark-mode primary.** brand-600 as text on zinc-950 is 3.70:1 (fails AA, and the kit fails too). Accept parity with Metronic, or define a lighter dark-mode primary with a dark button foreground?
3. **Header centre slot.** Keep the breadcrumb where the mega menu was, or leave it empty as in a kit without a mega menu?
4. **Motion extras** (ripple, squash, dropdown pop-in, KtCollapse height animation, animated plus/minus): keep as listed deviations or remove for fidelity?
5. **KPI tiles.** The kit has no reference for page content. The spec must define the stat-card pattern.
