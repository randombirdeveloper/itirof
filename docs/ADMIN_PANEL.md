# Admin Panel, Dynamic Sidebar & Pluggable Admin Themes — Implementation Plan

Binding implementation plan for the modular Admin Panel, dynamic extension admin attachment, class-rendered 3-state icon sidebar, `ADMIN_DIR` child routing, and pluggable admin theme architecture (Phases 31–36 of `docs/ROADMAP.md`). Governing rules: `agent.md` §13, §14, §17, §21.2.

---

## 1. Non-Negotiable Architectural Rules

1. **Self-Contained Extension Admin Pages (`attach`/`detach`):**
   - Extensions (`extensions/menu`, `extensions/pagebuilder`, `extensions/confession`, `extensions/auth`, and future extensions) own their admin controllers, services, views, DTOs, permissions, and routes inside their own directory.
   - On `attach` (`Provider::boot`), each extension registers its admin child routes (`isAdmin: true`, `pageName: ...`) into `RouterInterface` and its sidebar navigation items (`AdminNavItem`) into `AdminNavigationRegistryInterface`.
   - On `detach`, `ExtensionRegistrar` automatically removes all admin routes (`RouterInterface::removeByExtension`) and sidebar items (`AdminNavigationRegistryInterface::removeByExtension`).
   - Core (`app/`) MUST NEVER import, reference, or hardcode any extension's admin pages or sidebar links.

2. **`ADMIN_DIR` Parent Constant & Child Routing:**
   - The admin base prefix is defined by `FileConfig::ADMIN_DIR` (`'admin'`), `ConfigKey::ADMIN_DIR` (`'app.admin_dir'`), and localized root slug `LangKey::ROUTE_ADMIN` (`'routes.admin'` -> `'admin'` in `en`, `'yonetim'` in `tr`).
   - Every admin route sets `isAdmin: true` on `RouteDefinition` and declares ONLY its relative child slug (`''`, `'extensions'`, `'themes'`, `'menus'`, `'pagebuilder'`, `'confessions'`) in `routes.php`.
   - Hardcoding `admin/` or `yonetim/` in child route slugs (`/yonetim/a`, `/yonetim/b`) is forbidden. `Router` dynamically prefixes all `isAdmin: true` routes under `ADMIN_DIR` and exposes them via `RouterInterface::adminRoutes()`.

3. **Separate Route Translation Files (`routes.php`):**
   - Route slugs MUST NEVER be embedded inside general translation files (`ext.php`, `common.php`, `theme.php`, etc.).
   - Core route slugs live in `resources/lang/{locale}/routes.php`; extension route slugs live in `extensions/<slug>/resources/lang/{locale}/routes.php`.

4. **Unified Design Tokens, Colors & Pluggable Admin Theme Engine:**
   - The default admin theme (`themes/admin-default`, configured via `ConfigKey::VIEW_ADMIN_THEME`) inherits `tokens.css`, `base.css`, `icons.css`, and `ThemeToggle.js` from `themes/default` (`"parent": "default"`).
   - Color modes (`light`, `dark`, `midnight`, `ocean`), accent palettes (`crimson`, `blue`, `emerald`, `cyan`, `amber`), surface tokens (`--color-bg`, `--color-surface`, `--color-surface-elevated`, `--color-border`, `--color-primary`), typography, and radii are 100% identical to the public theme so users experience zero visual shock when entering the admin panel.
   - Unlimited custom admin themes can be installed under `themes/` and activated via `ConfigKey::VIEW_ADMIN_THEME` (`ThemeManager`).

5. **Class-Rendered 3-State Icon Sidebar & Defined `pageName` Active Check:**
   - The sidebar is NEVER handwritten in Twig templates. It is built and rendered by `App\View\Admin\AdminSidebarRenderer` (`AdminSidebarRendererInterface`) via Twig function `{{ admin_sidebar(active_page_name, sidebar_state) }}`.
   - `AdminSidebarRenderer` reads registered `AdminNavItem` entries from `AdminNavigationRegistryInterface`, filters them by `AuthorizerInterface::can()` (default deny), resolves URLs via `RouterInterface::url()`, and translates labels via `TranslatorInterface::get()`.
   - Sidebar supports 3 states (`AdminSidebarState` enum):
     - `EXPANDED = 'expanded'` (Tam Açık: Font Awesome icons + localized labels + group titles + badges + submenus)
     - `ICONS_ONLY = 'icons'` (Sadece İkonlar: compact icon rail with tooltips and flyout submenus)
     - `COLLAPSED = 'collapsed'` (Tamamen Kapalı: hidden off-canvas, toggled via topbar button)
   - Active state is NEVER checked via static route strings or URL matching. Every admin route/controller defines a canonical `pageName` (`RouteDefinition::$pageName` / backed `AdminPageName` or extension `*AdminPage` enum), and `AdminSidebarRenderer` marks items and parent groups active strictly by comparing `pageName`.

6. **100% Component Decomposition & Centralized Form Controls:**
   - All admin UI blocks (`components/admin/*`) and form controls (`components/form/{input,textarea,select,checkbox,button}.twig`) are reusable Twig components. Raw `<input>`, `<textarea>`, `<select>`, or checkbox tags and Unicode/emoji icons are forbidden.

---

## 2. Architecture Flow

```
Extension attach (Provider::boot)
  ├──▶ RouterInterface::add(RouteDefinition(..., isAdmin: true, pageName: '...'))
  └──▶ AdminNavigationRegistryInterface::register(AdminNavItem(pageName, routeName, labelKey, icon, permission, group))

HTTP Request (/en/admin/... or /tr/yonetim/...)
  ──▶ Router::match() (resolves isAdmin: true child route + defined pageName)
  ──▶ Middleware Pipeline (ErrorHandling, SecurityHeaders, Locale, Session, RateLimit, Csrf, Auth, RBAC, Logging)
  ──▶ Admin Controller ──▶ Admin Service ──▶ Repository ──▶ Entity
  ──▶ TwigRenderer (active admin theme chain + {{ admin_sidebar(page_name, sidebar_state) }})
        └──▶ AdminSidebarRenderer ──▶ AdminNavigationRegistry + Authorizer::can() ──▶ components/admin/sidebar*.twig
```

---

## 3. Core Contracts, Enums & Classes

| Class / Interface / Enum | Layer | Responsibility |
|---|---|---|
| `App\Enums\AdminSidebarState` | Enum | `EXPANDED ('expanded')`, `ICONS_ONLY ('icons')`, `COLLAPSED ('collapsed')` |
| `App\Enums\AdminNavGroup` | Enum | `OVERVIEW ('overview')`, `CONTENT ('content')`, `EXTENSIONS ('extensions')`, `ACCESS ('access')` |
| `App\Enums\AdminPageName` | Enum | `DASHBOARD`, `EXTENSIONS`, `THEMES`, `USERS`, `ROLES`, `AUDIT_LOGS` |
| `App\Enums\PermissionKey` | Enum | Adds `ADMIN_ACCESS`, `EXTENSION_MANAGE`, `THEME_MANAGE`, `ROLE_MANAGE`, `AUDIT_VIEW` |
| `App\Extensions\AdminNavItem` | Value Object | `pageName`, `routeName`, `labelKey`, `icon`, `permission`, `group`, `order`, `extensionNamespace`, `parentPageName` |
| `App\Contracts\AdminNavigationRegistryInterface` | Contract | Register, query, and remove admin navigation items by extension namespace |
| `App\Extensions\AdminNavigationRegistry` | Extensions | In-memory & cached registry of core and attached extension `AdminNavItem`s |
| `App\Contracts\AdminSidebarRendererInterface` | Contract | Render dynamic RBAC-filtered sidebar for a given `activePageName` and `AdminSidebarState` |
| `App\View\Admin\AdminSidebarRenderer` | View | Builds grouped view-model, checks `pageName` active state + `Authorizer::can()`, renders `components/admin/sidebar.twig` |
| `App\Controllers\Admin\{AdminDashboardController,AdminExtensionController,AdminThemeController,AdminAccessController}` | Controller | Core admin endpoints (dashboard, extension lifecycle UI, frontend/admin theme switcher, users/roles/audit logs) |
| `App\Services\Admin\{AdminDashboardService,AdminAccessService}` | Service | System KPI aggregation, role/permission assignment, audit log queries |

---

## 4. Component Inventory (`<= 300` lines each)

### 4.1 Admin UI Components (`themes/admin-default/views/components/admin/`)

| Component | Purpose |
|---|---|
| `shell.twig` | Master layout wrapper (`data-module="AdminSidebar"`, `data-sidebar-state`, sidebar, topbar, main content) |
| `sidebar.twig` | Rendered by `AdminSidebarRenderer`; brand header, state toggle, group loop, footer |
| `sidebar-group.twig` | Group heading (hidden in `icons` state) and item list |
| `sidebar-item.twig` | Font Awesome icon, label, badge, submenu, `data-page-name`, `aria-current="page"` when active |
| `topbar.twig` | 3-state sidebar switcher (`expanded`/`icons`/`collapsed`), breadcrumb, theme/accent toggle, locale switcher, user menu |
| `breadcrumb.twig` | Accessible breadcrumb trail |
| `page-header.twig` | Page title, Font Awesome icon, subtitle, primary/secondary action slot |
| `stat-card.twig` | KPI metric card (icon, value, label, status accent) |
| `panel-card.twig` | Section card with header, toolbar actions, body, and footer |
| `data-table.twig` | Responsive table shell with headers, rows slot, and `empty-state.twig` fallback |
| `badge.twig` | Semantic badge (`success`, `warning`, `danger`, `info`, `neutral`) |
| `pagination.twig` | Localized pagination controls |
| `tabs.twig` | Accessible tab navigation (`WidgetTabs.js`) |
| `alert-banner.twig` | Flash/status feedback banner |
| `empty-state.twig` | Empty state block with Font Awesome icon and CTA |
| `modal.twig` | Accessible confirmation/action dialog (`DialogModal.js`) |

### 4.2 Centralized Form Components (`resources/views/components/form/`)

| Component | Purpose |
|---|---|
| `input.twig` | Centralized `<input>` (`text`, `email`, `password`, `number`, `search`, `hidden`) with label, icon, validation attributes |
| `textarea.twig` | Centralized `<textarea>` with label, rows, max length, error message |
| `select.twig` | Centralized `<select>` with options list, selected value, label, error message |
| `checkbox.twig` | Centralized checkbox and toggle switch component |
| `button.twig` | Centralized `<button>` / link button with Font Awesome icon and variant styling |

---

## 5. Ordered Implementation Phases

### Phase 31 — Routing Separation, `ADMIN_DIR` Hierarchy, Navigation Registry & Sidebar Renderer
- [x] 31.1 Separate route translations into dedicated `routes.php` files across core and all extensions; forbid `.route.` in `ext.php`.
- [x] 31.2 Add `FileConfig::ADMIN_DIR`, `ConfigKey::{ADMIN_DIR, VIEW_ADMIN_THEME}`, `LangKey::ROUTE_ADMIN`, `RouteDefinition::{isAdmin, pageName}`, and `Router::adminRoutes()`.
- [x] 31.3 Create `AdminSidebarState`, `AdminNavGroup`, `AdminPageName` enums and `AdminNavItem` value object.
- [x] 31.4 Implement `AdminNavigationRegistryInterface` and `AdminNavigationRegistry`, wired into `ExtensionRegistrar::detach()`.
- [x] 31.5 Implement `AdminSidebarRendererInterface` and `AdminSidebarRenderer` (active state by `pageName`, RBAC filtering via `AuthorizerInterface::can()`) and register `admin_sidebar()` in `TwigRenderer`.

### Phase 32 — Default Admin Theme (`themes/admin-default`), Unified Tokens, 3-State Sidebar JS & Components
- [x] 32.1 Create `themes/admin-default/theme.json` (`"parent": "default"`, sharing `tokens.css`, `base.css`, `icons.css`, `ThemeToggle.js` with `themes/default`).
- [x] 32.2 Write modular CSS (`admin-shell.css`, `admin-sidebar.css`, `admin-components.css`) supporting `expanded`, `icons`, and `collapsed` states across `light`, `dark`, `midnight`, and `ocean` palettes.
- [x] 32.3 Implement `AdminSidebar.js` ES module (`data-module="AdminSidebar"`, 3-state control, `localStorage` persistence, `aria-expanded`, zero `innerHTML`).
- [x] 32.4 Build all 16 `components/admin/*.twig` and 5 centralized `components/form/*.twig` components.

### Phase 33 — Core Admin Panel Controllers, Services, DTOs & Views
- [x] 33.1 `AdminDashboardController` & `AdminDashboardService` (`AdminPageName::DASHBOARD`, child route `''` -> `/en/admin`, `/tr/yonetim`).
- [x] 33.2 `AdminExtensionController` (`AdminPageName::EXTENSIONS`, child route `extensions` -> attach, detach, install, uninstall extensions via UI).
- [x] 33.3 `AdminThemeController` (`AdminPageName::THEMES`, child route `themes` -> switch public theme and admin theme, palette & component inspector).
- [x] 33.4 `AdminAccessController` & `AdminAccessService` (`AdminPageName::{USERS, ROLES, AUDIT_LOGS}` -> RBAC role/permission management and audit log viewer).

### Phase 34 — Dynamic Extension Admin Attachment & View Component Refactoring
- [x] 34.1 Register `AdminNavItem` entries in `MenuProvider`, `PagebuilderProvider`, and `ConfessionProvider` on `boot()`.
- [x] 34.2 Refactor `extensions/menu`, `extensions/pagebuilder`, and `extensions/confession` admin templates to extend the unified admin layout, pass their defined `pageName`, and use `components/admin/*` + `components/form/*`.
- [x] 34.3 Integration & feature tests verifying that `attach` adds extension items to `AdminSidebarRenderer` and `detach` removes them cleanly.

### Phase 35 — Pluggable Multi-Theme Admin Verification
- [x] 35.1 Add secondary admin theme (`themes/admin-ocean`) and `ThemeManager` admin theme resolution (`ConfigKey::VIEW_ADMIN_THEME`) to verify unlimited admin theme switching without data loss or extension changes.

### Phase 36 — Security, Accessibility, Query Budget & Architecture Hardening (`v1.4.0`)
- [x] 36.1 Full 403/CSRF/IDOR test matrix on all admin routes, architecture test enforcement for `AdminSidebarRenderer`, `pageName` active check, centralized form components, PHPStan max, and `CHANGELOG.md` / `MEMORY.md` sync.
