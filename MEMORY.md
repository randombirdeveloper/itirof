# MEMORY.md — Live Project State

> Read this file first on every command. Update it after every command. Detailed split sections live in `docs/memory/inventory.md` and `docs/memory/testing.md`.

- **Last updated:** 2026-10-25
- **Current roadmap phase:** Phase 26 complete (`v1.2.0` — Default Theme & Modular Confession Extension with Pagebuilder Integration)
- **Last commit:** `HEAD`

---

## 1. Project Summary

Domain-agnostic PHP framework (`app/framework`, root namespace `App\`). No fixed orientation (not a blog, forum, shop, or CMS). All domain features are extensions; all visual output is a theme. Governing rules: `agent.md`.

---

## 2. Stack and Versions

| Component | Version | Notes |
|---|---|---|
| PHP | 8.5.11 CLI / `8.4.1-fpm-alpine3.20` Docker | PHP-FPM only |
| MariaDB | `11.4.4` LTS | internal network only |
| Redis | `7.4.1-alpine3.20` | password protected |
| Twig | `v3.30.0` | autoescape on |
| phpMyAdmin | `5.2.1` | `dev` profile only |
| Composer | `2.10.3` | `composer audit` in CI |
| PHPUnit | `12.5.40` | Unit, Integration, Feature, Architecture (`105` tests) |
| PHPStan | `2.3.1` | `level: max` |
| PHP-CS-Fixer | `v3.75.0` | `@PER-CS2.0` |

Root namespace: `App\` (PSR-4).

---

## 3. Directory Map

| Path | Responsibility | Status |
|---|---|---|
| `app/Kernel` | `Application`, `Container`, `ProviderRegistry`, `ErrorHandler`, `HttpKernel`, `Providers/*` | active |
| `app/Console` | `ConsoleKernel`, `Commands/*`, `bin/console` | active |
| `app/Config` | `FileConfig`, `FileLoader`, `EnvironmentLoader`, `ConfigRepository` | active |
| `app/Contracts` | Layer and service interfaces | active |
| `app/Attributes` | `MiddlewareMeta`, `Rule`, `Table`, `Fillable`, `Hidden` | active |
| `app/Exceptions` | Typed exceptions carrying `LangKey` and `HttpStatus` | active |
| `app/Logging` | PSR-3 `Logger` and `LoggerFactory` with secret masking | active |
| `app/Http` | PSR-7/17 messages (`Message/*`), `Routing/*`, `MiddlewarePipeline`, `MiddlewareRegistry`, `JsonResponder` | active |
| `app/Database` | `ConnectionManager`, `QueryBuilder`, `TableBlueprint` (chainable `create()->...->build()`), `SchemaBuilder`, `MigrationRunner`, `SeederRunner` | active |
| `app/I18n` | `Translator`, `LocaleResolver` | active |
| `app/View` | `TwigRenderer` (`t`, `route`, `csrf`, `asset`, `asset_styles`, `asset_scripts`, `hook`) | active |
| `app/Assets` | `AssetLoader` | active |
| `app/Hooks` | `HookDispatcher`, `HookContext` | active |
| `app/Extensions` | `ManifestValidator`, `ComponentManifestValidator`, `ComponentDefinition`, `PropDefinition`, `ThemeManager` (auto-registers theme `assets.css`/`assets.js`), `ThemeComponentRegistry`, `ExtensionRegistrar`, `ExtensionDependencyGuard`, `ExtensionRuntime`, `ExtensionManager` | active |
| `app/Cache` | `RedisCache`, `FileCache` | active |
| `app/Support` | `SupportRegistry`, `Sanitizer`, `LocalizedDate`, `Uploader`, `Seo`, `Slugger`, `Formatter`, `HttpClient` | active |
| `app/Security` | `SessionManager`, `CsrfGuard`, `RateLimiter`, `RedirectGuard` | active |
| `app/Controllers`, `app/Services`, `app/Repositories`, `app/Entities`, `app/DTO`, `app/Mappers`, `app/Enums`, `app/Middleware` | Core HTTP/ORM/Security pipeline | active |
| `extensions/`, `themes/` | `extensions/example`, `extensions/menu`, `extensions/pagebuilder`, `extensions/confession`, `themes/default` | active |
| `docs/memory/` | Split memory tables (`docs/memory/inventory.md`, `docs/memory/testing.md`) | active |

---

## 4–7. Layer, Enum, Entity & Route Inventory

See [`docs/memory/inventory.md`](docs/memory/inventory.md) for the full Layer Map (§4), Enum Inventory (§5), Entities and Tables (§6), and Routes (§7).

---

## 8. Middleware

`MiddlewareName::{ERROR_HANDLING(10), SECURITY_HEADERS(20), LOCALE(30), SESSION(40), RATE_LIMIT(50), CSRF(60), AUTHENTICATION(70), AUTHORIZATION(80), LOGGING(90)}` — all active.

---

## 9. Extensions, Themes, Hooks

| Item | Type | Status | Hook points or hooks used |
|---|---|---|---|
| `HookDispatcher` | Core Hook System | active | All `HookName` cases (incl. `HookName::LAYOUT_SLOT`, `HookName::COMPONENT_DATA`) |
| `themes/default` | Default Theme (`vendor/default-theme`) | active | Layout hook points, 11 modular CSS + 6 ES module JS via `ThemeManager` + `AssetLoader`, 22 Pagebuilder components |
| `extensions/example` | Sample Extension (`vendor/example`) | available | Hooks `header.after` via `HeaderBadge` |
| `extensions/menu` | Extension (`vendor/menu`, Phase 15) | active | Registers `menu` component, `menu.slugs` option source, `menu.render` hook, and 9 admin routes |
| `extensions/pagebuilder` | Extension (`vendor/pagebuilder`, Phases 16–20) | active | `dependencies: {"vendor/menu": "^1.0"}`; primitives `container`, `row`, `column`, `section`; hooks `layout.slot` via `LayoutSlotListener` and filters component context via `HookName::COMPONENT_DATA` |
| `extensions/confession` | Extension (`vendor/confession`, Phases 21–26) | active | `dependencies: {"vendor/menu": "^1.0", "vendor/pagebuilder": "^1.0"}`; 16 fluent `cf_*` tables, 2 option sources, `ConfessionComponentDataListener` on `HookName::COMPONENT_DATA`, 4 page routes + 4 JSON action routes |

---

## 10. i18n & 11. FileConfig Constants

- Supported locales: `en` (default, `Locale::EN`), `tr` (`Locale::TR`) with 100% key parity across core (`resources/lang/{en,tr}/*.php`), extensions (`extensions/*/resources/lang/{en,tr}/ext.php`), and themes (`themes/default/resources/lang/{en,tr}/theme.php`).
- `FileConfig` constants resolve project-relative paths under `FileConfig::rootPath()`.

---

## 12. Test Inventory

See [`docs/memory/testing.md`](docs/memory/testing.md) for the complete Unit, Integration, Feature, and Architecture test inventory (`105` tests, `340,186` assertions).

---

## 13. Architectural Decisions

| Date | Decision | Reason |
|---|---|---|
| 2026-10-24 | Framework is domain-agnostic; features ship as extensions | Keeps the core reusable for any product |
| 2026-10-24 | Active-record style entities delegating to repositories with PHP attribute metadata | Required `->save()`, `->find()` chain without docblocks |
| 2026-10-24 | Pagebuilder and Menu are separate extensions; Pagebuilder requires Menu | Keeps core domain-agnostic; menus reusable without builder |
| 2026-10-24 | Components come from `theme.json` `components` via core `ThemeComponentRegistry` | Dynamic palette per theme with no theme names hardcoded |
| 2026-10-24 | Vendored SortableJS `1.15.6` (`sha384-HZZ/fukV+9G8gwTNjN7zQDG0Sp7MsZy5DDN6VfY3Be7V9dvQpEpR2jF2HlyFUUjU`) | Nested, touch, and keyboard drag-and-drop with narrow vendor exclusion |
| 2026-10-24 | Fluent chainable `SchemaBuilder::create($table)->id()->...->build()` | Zero raw SQL in migrations; supports both closure callback and chainable `->build()` |
| 2026-10-24 | `ThemeManager` auto-registers active theme `assets.css`/`assets.js` into `AssetLoader` (`asset_styles()`/`asset_scripts()`) | Dynamic SRI + versioned asset loading for themes without hardcoded asset URLs |
| 2026-10-24 | `HookName::COMPONENT_DATA` filter hook in `LayoutRenderer` | Allows domain extensions (`extensions/confession`) to hydrate dynamic component data without coupling Pagebuilder to any domain |

---

## 14. Open Tasks

- None (`Phases 0–26` complete).

---

## 15. Known Issues

- None.

---

## 16. Assumptions & Security Notes

- Supported locales: `en` and `tr`.
- Strict CSP (`style-src 'self'; font-src 'self'; script-src 'self' 'nonce-...'`): all theme icons/fonts and styles are self-hosted and free of inline `style` attributes.

---

## 17. Change Log

| Date | Summary | Files | Commit |
|---|---|---|---|
| 2026-10-24 | Complete Phases 0–19 (`v1.0.0` core + `v1.1.0` Runtime Bootstrap, Theme Component Contract, Menu Extension, Pagebuilder Backend/Form/DnD/Hardening) | `app/*`, `extensions/{menu,pagebuilder}/*`, `themes/default/*`, `tests/*`, `docs/*` | `3491372`..`f8fe00c` |
| 2026-10-24 | Phase 20: Fluent chainable `SchemaBuilder::create()->...->build()`, `ThemeManager` auto-asset registration + `asset_styles()`/`asset_scripts()`, `HookName::COMPONENT_DATA` filter in `LayoutRenderer`, and `MEMORY.md` split into `docs/memory/*.md` | `app/Database/{SchemaBuilder,TableBlueprint}.php`, `app/Enums/HookName.php`, `app/Extensions/ThemeManager.php`, `app/View/TwigRenderer.php`, `app/Kernel/Providers/ViewServiceProvider.php`, `extensions/pagebuilder/src/{Listeners/LayoutSlotListener,Services/LayoutRenderer}.php`, `docs/memory/*`, `MEMORY.md`, `docs/ROADMAP.md`, `agent.md`, `tests/Architecture/CodebaseArchitectureTest.php` | `79ad342` |
| 2026-10-25 | Phase 21: `extensions/confession` manifest, 15 backed enums, fluent 16-table migration (`cf_*`), 16 entities, 10 repositories with eager loading, `ConfessionDatabaseSeeder` (`tr`/`en`), and `ConfessionLifecycleAndSchemaTest` | `extensions/confession/*`, `app/Entities/{EntityCollection,EntityRelationTrait,Relation}.php`, `composer.json`, `docs/ROADMAP.md`, `MEMORY.md` | `ce232cf` |
| 2026-10-25 | Phase 22: `extensions/confession` Request/Response DTOs, 7 domain services (`ConfessionService`, `StoryService`, `CommentService`, `ReactionService`, `AppealService`, `FaqService`, `SettingService`), `CategoryOptionsSource`, `FaqGroupOptionsSource`, `ConfessionComponentDataListener`, and `ConfessionServicesAndComponentDataTest` | `extensions/confession/src/{DTO,Services,Listeners}/*`, `extensions/confession/tests/Integration/ConfessionServicesAndComponentDataTest.php`, `docs/ROADMAP.md`, `MEMORY.md` | `80bcca9` |
| 2026-10-25 | Phase 23: `themes/default` 11 modular CSS files (`tokens`, `base`, `icons`, `layout`, `hero-stories`, `cards-feed`, `widgets-sidebar`, `forms-composer`, `detail-comments`, `legal-appeal`, `utilities-responsive`), 6 ES module JS files (`ThemeToggle`, `StoryCarousel`, `WidgetTabs`, `ConfessionActions`, `DialogModal`, `FaqAccordion`), and published SRI assets | `themes/default/assets/dist/{css,modules}/*`, `themes/default/theme.json`, `public/assets/dist/{css,modules}/*`, `tests/Unit/Assets/AssetLoaderTest.php`, `docs/ROADMAP.md`, `MEMORY.md` | `8a6514e` |
| 2026-10-25 | Phase 24: `themes/default` layout shell (`layout.twig` + `partials/{header,footer,confession-card,comment-item}.twig`), 18 Pagebuilder component Twig templates (`22` total registered in `theme.json`), and complete `en`/`tr` localization parity | `themes/default/views/{layout.twig,partials/*,components/*}`, `themes/default/resources/lang/{en,tr}/theme.php`, `themes/default/theme.json`, `tests/Integration/Extensions/ThemeComponentChainIntegrationTest.php`, `docs/ROADMAP.md`, `MEMORY.md` | `7aeada3` |
| 2026-10-25 | Phase 25–26: `ConfessionPageController`, `ConfessionActionController`, `ConfessionMenuAndLayoutSeeder` (4 menus + 11 published Pagebuilder slot trees), `ConfessionPagesAndActionsFeatureTest`, and `v1.2.0` release sync | `extensions/confession/*`, `themes/default/views/*`, `CHANGELOG.md`, `MEMORY.md`, `docs/*` | `HEAD` |
