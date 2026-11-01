# Changelog Archive

Older releases moved out of `CHANGELOG.md` to keep every project file within the 300-line limit.

---

## [1.5.0] - 2026-10-25

### Added

- Phase 37: Upgraded centralized UI Component Library (`resources/views/components/form/*` — `ui_select`, `ui_input`, `ui_textarea`, `ui_checkbox`, `ui_button`) to render custom-styled, interactive shells (`.ui-select-shell[data-module="UiSelect"]` with visually-hidden `.ui-select-native`, custom `.ui-select-trigger` combobox, floating `.ui-select-popover`, optional `.ui-select-search-input`, and `.ui-select-option` items with `fa-solid fa-check`; `.ui-input-shell[data-module="UiInput"]` with contextual Font Awesome leading icons, password show/hide toggle, search clear button, and number `-`/`+` steppers; `.ui-textarea-shell[data-module="UiTextarea"]` with live character counter; `.ui-check-shell` with custom `.ui-check-box` and `.ui-switch-track`).
- Phase 38: Added `themes/default/assets/dist/css/ui-controls.css` and ES modules `themes/default/assets/dist/modules/{UiSelect,UiInput,UiTextarea}.js`, registered them in `themes/default/theme.json` (inherited automatically by `themes/admin-default` and `themes/admin-ocean`), added all admin/UI Font Awesome glyph variables to `themes/default/assets/dist/css/icons.css`, and eliminated competing native `input`/`select`/`textarea` selectors across theme and extension stylesheets.
- Phase 39: Added `UiComponentLibraryFeatureTest` and strengthened `CodebaseArchitectureTest` to verify custom `.ui-*-shell` rendering across `themes/default`, `themes/admin-default`, and extensions.
- Phase 40: Executed live headless Chromium E2E verification across `/tr/itiraflar`, `/tr/itiraz-kaldirma`, `/tr/giris`, `/en/admin/dashboard`, and `/en/admin/users`, and updated `HttpFactory::fromGlobals()` to include scheme and host when resolving relative `REQUEST_URI`s.

---

## [1.4.0] - 2026-10-25

### Added

- Phase 31: Separated route slugs into dedicated `routes.php` files (`resources/lang/{en,tr}/routes.php` and `extensions/*/resources/lang/{en,tr}/routes.php`), added `FileConfig::ADMIN_DIR` / `ConfigKey::ADMIN_DIR` / `LangKey::ROUTE_ADMIN` child route mounting (`RouteDefinition::$isAdmin`, `RouteDefinition::$pageName`, `Router::adminRoutes()`), and implemented `AdminSidebarState` (`expanded`, `icons`, `collapsed`), `AdminNavGroup`, `AdminPageName`, `AdminNavItem`, `AdminNavigationRegistry`, and `AdminSidebarRenderer` (`{{ admin_sidebar(page_name, sidebar_state) }}`) with RBAC filtering (`AuthorizerInterface::can()`) and strict `pageName` active matching.
- Phase 32: Created `themes/admin-default` (`"parent": "default"`, sharing `tokens.css`, `base.css`, `icons.css`, and `ThemeToggle.js` for 100% visual & color parity across `light`, `dark`, `midnight`, and `ocean`), 3 modular admin CSS files (`admin-shell.css`, `admin-sidebar.css`, `admin-components.css`), `AdminSidebar.js` ES module (3-state sidebar switcher with `localStorage` persistence), 16 reusable `components/admin/*.twig` components, and `resources/views/components/form/button.twig` (`ui_button`).
- Phase 33: Implemented core Admin Panel controllers, services, DTOs, and views (`AdminDashboardController`, `AdminExtensionController`, `AdminThemeController`, `AdminAccessController`, `AdminDashboardService`, `AdminAccessService`) mounted under `ADMIN_DIR` (`/en/admin/*` and `/tr/yonetim/*`).
- Phase 34: Wired dynamic extension admin attachment in `MenuProvider`, `PagebuilderProvider`, and `ConfessionProvider` (`AdminNavItem` registration on `boot` and automatic removal in `ExtensionRegistrar::detach()`), and refactored all extension admin views to extend `components/admin/shell.twig` with defined `pageName`s.
- Phase 35: Added secondary pluggable admin theme `themes/admin-ocean` (`"parent": "admin-default"`) and `ThemeManager::{activateAdmin, activeAdminTheme, activeAdminManifest, discoverThemes}` (`ConfigKey::VIEW_ADMIN_THEME`) supporting unlimited custom admin themes.
- Phase 36: Added full unit, feature, translation-parity, and architecture test coverage for the Admin Panel (`AdminNavigationAndSidebarRendererTest`, `AdminPanelCoreFeatureTest`, `ExtensionAdminAttachmentFeatureTest`, `AdminMultiThemeFeatureTest`).

---

## [1.3.0] - 2026-10-25

### Added

- Phase 28: Dynamic confession feed filtering (`?category=`, `?tag=`, `?page=`), collision-safe `serial_code`/`slug` generation across soft deletes (`ConfessionRepository::nextSerialNumber()`), detail view counter (`ConfessionRepository::incrementViewCount()`), `SettingService::flushViewCache()` invalidation on domain writes, and appeal status lookup by `TRK-YYYY-XXXXXX` tracking code (`GET /appeal-removal?tracking_code=...` and `POST /appeal-removal/status`).
- Phase 29: Confession Moderation & Admin Panel (`ConfessionAdminService`, `ConfessionAdminController`, `pages/admin.twig`, `ModerateConfessionRequest`, `ModerateCommentRequest`, `ResolveAppealRequest`, `UpdateConfessionSettingRequest`) with 5 permission-gated localized routes (`confession.view`, `confession.moderate`, `confession.settings`), `moderation.require_approval` queue toggle, and `SecurityEvent::EXTENSION_ACTION` audit logs.
- Phase 30: Ready-to-attach `extensions/auth` (`vendor/auth`) authentication portal plugin (status: `available`, inactive by default) wrapping core `UserService`, `AuthServiceInterface`, `PasswordResetService`, and `EmailVerificationService` with `auth-card` component, 3 localized GET views (`login`, `register`, `forgot-password`), and 6 POST action endpoints.

---

## [1.2.1] - 2026-10-25

### Changed

- Phase 27: Enforced strict core, default-theme, and cross-extension isolation (`ExtensionRegistrar` dynamic PSR-4/component/asset registration, `IsolationAndOrmArchitectureTest`) and 100% 1:1 Table-Entity-Repository ORM discipline across all 31 tables.

---

## [1.2.0] - 2026-10-25

### Added

- Phase 20: Fluent chainable `SchemaBuilder::create($table)->id()->foreignId()->boolean()->index()->foreign()->build()` without raw SQL, `ThemeManager` auto-registration of active theme chain `assets.css` and `assets.js` into `AssetLoaderInterface`, Twig `asset_styles()` and `asset_scripts()` helpers, and `HookName::COMPONENT_DATA` filter hook in `LayoutRenderer`.
- Phase 21: `extensions/confession` (`vendor/confession`) with 15 backed enums, fluent 16-table migration (`cf_*`), 16 Active-Record entities, 10 repositories with eager loading, and `ConfessionDatabaseSeeder` (`tr`/`en`).
- Phase 22: Confession Request/Response DTOs, 7 domain services (`ConfessionService`, `StoryService`, `CommentService`, `ReactionService`, `AppealService`, `FaqService`, `SettingService`), `CategoryOptionsSource`, `FaqGroupOptionsSource`, and `ConfessionComponentDataListener` on `HookName::COMPONENT_DATA`.
- Phase 23: `themes/default` (`vendor/default-theme`) 11 modular CSS files (`tokens`, `base`, `icons`, `layout`, `hero-stories`, `cards-feed`, `widgets-sidebar`, `forms-composer`, `detail-comments`, `legal-appeal`, `utilities-responsive`), self-hosted icons, and 6 ES module JS files (`ThemeToggle`, `StoryCarousel`, `WidgetTabs`, `ConfessionActions`, `DialogModal`, `FaqAccordion`) published with SRI `sha384` hashes.
- Phase 24: `themes/default` layout shell (`layout.twig` and `partials/{header,footer,confession-card,comment-item}.twig`), 18 Pagebuilder component Twig templates (`22` total registered in `theme.json`), and 100% `en`/`tr` translation parity.
- Phases 25–26: `ConfessionPageController` (`home`, `detail`, `appeal`, `kvkk`), `ConfessionActionController` (`storeConfession`, `storeComment`, `toggleReaction`, `storeAppeal`), `ConfessionMenuAndLayoutSeeder` (4 menus + 11 published Pagebuilder slot trees), localized page/action routes, and full `v1.2.0` architecture/security/localization audit.

---

## [1.1.0] - 2026-10-24

### Added

- Phases 13–19: Runtime extension bootstrap (`ExtensionRegistrar`, `ExtensionRuntime`), `ThemeComponentRegistry`, `extensions/menu` (`vendor/menu`), and `extensions/pagebuilder` (`vendor/pagebuilder`) with SortableJS `1.15.6` drag-and-drop and 2-tier slot caching.

---

## [1.0.0] - 2026-10-24

### Added

- Phases 0–12: Core framework bootstrap (`Application`, PSR-11 `Container`, PSR-7/15/17 HTTP pipeline & `Router`, fluent `SchemaBuilder` & Active-Record/Repository ORM, `Translator`/`TwigRenderer`, `SupportRegistry`, `RedisCache`/`SessionManager`/`CsrfGuard`/`AuthService`/RBAC `Authorizer`, `HookDispatcher`, `ExtensionManager`/`ThemeManager`, `AssetLoader` with SRI, and `ConsoleKernel` CLI).
