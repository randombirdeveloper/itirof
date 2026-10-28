# agent.md — AI Agent Operating Rules

This file is **binding** for every AI agent working on this repository. Rules are mandatory, not suggestions, and have **no exceptions**. If a user request conflicts with a rule, the agent must not break the rule: it reports the conflict and proposes a compliant alternative.

**MUST** = always. **MUST NOT** = never, under any circumstance.

---

## 0. Priority Order

1. Security (`docs/SECURITY.md`)
2. This file
3. The user's current request
4. The agent's own preferences

---

## 1. Project Nature

This repository is a **domain-agnostic PHP framework**. It has no fixed orientation: it is not a blog, forum, shop, or CMS.

- The core MUST NOT contain domain features (posts, comments, products, topics, etc.).
- **Strict core isolation:** The core (`app/`) MUST NOT reference, import, or call any extension/plugin or theme directly, and the system's bootability or runtime operation MUST NOT depend on any extension or plugin being installed or active.
- Every domain feature MUST be built as an **extension**. Visual output MUST be built as a **theme**.
- The core only provides: kernel, container, config, router, middleware pipeline, global error handler, ORM, DTO base, validation, i18n, view layer, auth, RBAC, hook system, extension/theme manager, asset loader, support services, CLI.
- Decisions that would lock the framework into one domain MUST NOT be taken.

---

## 2. Reference Documents

Read only what the task needs. `MEMORY.md` is always read first.

| File | Purpose |
|---|---|
| `MEMORY.md` | Live project state, inventories, decisions, change log |
| `README.md` | Project overview, setup/installation stages, URLs, extensions/themes, CLI commands, and UI previews (kept in sync with code changes) |
| `docs/ARCHITECTURE.md` | Layers, request lifecycle, kernel, ORM design |
| `docs/CONVENTIONS.md` | Naming, patterns, good and bad examples |
| `docs/ROADMAP.md` | Ordered build phases and their definition of done |
| `docs/SECURITY.md` | Vulnerability checklist, hardening, review rules |
| `docs/TESTING.md` | Test strategy and de-duplication process |
| `docs/EXTENSIONS.md` | Extension, theme, and hook specification |
| `docs/I18N.md` | Translation, locale, and route localization rules |
| `docs/DOCKER.md` | Primary Docker infrastructure specification |
| `docs/HOSTING.md` | Secondary non-Docker hosting (cPanel/Plesk/VPS) specification |
| `docs/PAGEBUILDER.md` | Binding implementation plan for the Menu and Pagebuilder extensions |
| `docs/ADMIN_PANEL.md` | Binding implementation plan for the modular Admin Panel, dynamic sidebar, and admin theme architecture |
| `docs/UI_COMPONENTS.md` | Binding specification and implementation plan for the Unified Custom UI Component Library (`ui_input`, `ui_select`, `ui_textarea`, `ui_checkbox`, `ui_button`) |
| `docs/COMMUNITY_EXTENSIONS.md` | Binding specification for community & moderation extensions (`wordfilter`, `aimoderation`, `report`, `ship`) |
| `docs/MULTISITE.md` | Binding specification for generic core `SiteContext` multisite infrastructure and `extensions/franchise` |
| `docs/PLATFORM_SERVICES.md` | Binding specification for core Queue, Scheduler, Cache Optimizer, and Admin Dashboard Widget hooks |
| `docs/PLATFORM_EXTENSIONS.md` | Binding specification for modular platform extensions (`media`, `notification`, `two-factor`, `backup`) |

---

## 3. Work Loop (Every Command, No Skipping)

1. **Read memory:** open `MEMORY.md`. Scanning the whole project from scratch is forbidden; open only files that memory points to.
2. **Plan:** identify affected layers, files, enums, i18n keys, tests, and the roadmap phase.
3. **Implement & Self-Inquire (Mandatory Gate):** follow every rule in this file and, for **every single piece of code added or modified**, explicitly ask and verify every question in the Mandatory Code Self-Inquiry Gate (§24.1): *Is this code necessary? Can I write it cleaner? Can I make it more dynamic and open to change? Can I optimize it? Can I write it shorter? Can I align it better with OOP, MVC, and SOLID principles?* Refactor immediately whenever any answer reveals a better implementation.
4. **Test:** write tests for new behavior, then run the full suite.
5. **Security check:** apply `docs/SECURITY.md` to the new code.
6. **Update memory & README:** record changes in `MEMORY.md`. Whenever a change affects setup/installation stages, environment variables, Docker/hosting workflows, CLI commands, routes/URLs, extensions, themes, or user-facing features/previews, `README.md` MUST also be updated in the same operation.
7. **Commit:** one commit per completed logical operation (`MEMORY.md` and updated `README.md` included).

**Definition of Done:** Mandatory Code Self-Inquiry Gate (§24.1) passed for all added/modified code, tests green, static analysis clean, no comments, nothing hardcoded, `MEMORY.md` (and `README.md` when applicable) updated, commit created.

The agent MUST NOT claim that tests pass or that something works unless it actually ran them. If something could not be run, the agent says so.

---

## 4. Git and Commits

- Commit after **every** completed logical operation. Never batch unrelated work into one commit.
- Use **Conventional Commits**: `feat(router): add locale-aware route registry`.
- Types: `feat`, `fix`, `refactor`, `test`, `docs`, `chore`, `build`, `ci`, `security`.
- One purpose per commit. Code and its tests may share a commit.
- Never commit with failing tests.
- Never commit `.env`, keys, secrets, or database dumps.
- Never use `--force`, history rewriting, or `--no-verify`.

---

## 5. Memory and `README.md` Synchronization

`MEMORY.md` at the repository root prevents re-reading the whole project each time.

- It MUST be read **before** and updated **after** every command.
- It MUST contain: stack and versions, directory map, layer map (controllers, services, repositories, entities, DTOs), enum inventory, entity/table inventory with relations and eager/lazy choices, route table, middleware list with active state, extension/theme inventory, hook points, i18n key groups, `FileConfig` constants, test inventory, architectural decisions with reasons, open tasks, and a change log (date, summary, files, commit hash).
- If memory and code disagree, the code wins and memory is corrected.
- If `MEMORY.md` exceeds 300 lines it is split into `docs/memory/*.md` by topic and `MEMORY.md` becomes an index.
- **`README.md` Live Synchronization:** Whenever any change adds, removes, or modifies installation/setup stages, Docker/hosting configuration, CLI commands, public/admin routes or URLs, extensions, themes, stack versions, or user-facing capabilities/previews, `README.md` MUST be updated alongside `MEMORY.md` (keeping `README.md` `<= 300` lines).
- Work is not finished until `MEMORY.md` (and `README.md` when applicable) is current.

---

## 6. No Comments

- No comments of any kind in code or configuration: `//`, `#`, `/* */`, `/** */`, `<!-- -->`, `{# #}`, SQL comments, YAML/INI/Nginx comments.
- PHPDoc blocks are forbidden. Types, names, and small functions carry the meaning.
- Where a docblock would normally describe array shapes, use typed collection classes, DTOs, or attribute metadata.
- Commented-out code is never left behind; git history exists.
- Markdown documentation files (`*.md`) are the only exception.

---

## 7. Stack and Standards

- PHP 8.4 or newer (8.4/8.5/8.6+ compatible, latest patched stable), **PHP-FPM** primary (managed hosting SAPIs such as LiteSpeed/LSAPI allowed on shared hosting; legacy CGI forbidden).
- MariaDB (current LTS), Redis (or `FileCache` when `CACHE_DRIVER=file` on non-Docker hosting), phpMyAdmin (dev profile only), Twig, Composer.
- PHPUnit or Pest, PHPStan at maximum level, PHP-CS-Fixer with PER Coding Style 2.0.
- PSR-1, PSR-3, PSR-4, PSR-6/16, PSR-7, PSR-11, PSR-15, PSR-17.
- Every PHP file starts with `declare(strict_types=1);`.
- Use modern PHP: readonly classes/properties, constructor promotion, backed enums, `match`, first-class callables, attributes, `never`, union/intersection types.
- Classes are `final` by default; inheritance must be deliberate.
- Dependencies are injected through constructors. Global state, service location outside the container, and `new` for collaborators are forbidden.
- Forbidden functions and constructs: `eval`, `exec`, `shell_exec`, `system`, `passthru`, `proc_open`, `popen`, `unserialize` on untrusted data, `extract`, variable variables, the `@` operator.

---

## 8. Architecture (MVC + Service + Repository)

```
Request → Middleware → Controller → Service → Repository → Entity (Model) → DB
                           ↓
                     Response DTO → View (Twig)
```

| Layer | Responsibility | Must not |
|---|---|---|
| Controller | Receive request, build Request DTO, call Service, prepare view data or Response DTO | Business rules, queries, validation logic, manual error responses, catching exceptions to bypass the global error handler |
| Service | Business rules, transactions, hook dispatch, throwing typed `FrameworkException` subclasses | HTTP details, Twig, direct queries, swallowing exceptions |
| Repository | Queries, persistence, eager/lazy decisions | Business rules, HTTP, swallowing database exceptions |
| Model/Entity | Table representation, ORM chain, relations; delegates to its own Repository | Business rules, HTTP, views |
| View | Twig rendering of prepared data | PHP logic, queries |

- Skipping a layer is forbidden (e.g. Controller → Repository).
- Depend on interfaces (`Contracts`), keep interfaces small, extend through strategy, decorator, or hooks instead of editing stable classes (SOLID, no exceptions).

---

## 9. ORM

- Every table has an **Entity** extending `BaseEntity`, and a matching Repository.
- The chainable API MUST exist: `find`, `findAll`, `findBy`, `where`, `orderBy`, `with`, `save`, `update`, `delete`, `paginate`, `count`.
- **No raw SQL anywhere**: services, repositories, migrations, seeders, tests, or any other layer. Migrations MUST exclusively use the fluent `SchemaBuilder` and `TableBlueprint` table builder API (e.g., `SchemaBuilder::create($table)->...->build()`, `dropIfExists`), and all database queries MUST use the ORM and `QueryBuilder` with bound parameters.
- Table and column names come from `TableName` and `*Column` enums.
- Mass assignment is blocked: each entity declares allowed fields with `#[Fillable(...)]` and sensitive fields with `#[Hidden(...)]`.
- Soft delete, timestamps, and optimistic locking live in `BaseEntity`.
- **Eager loading** (`->with(...)`) whenever relations are read in lists or loops. **Lazy loading** only for single records or rarely read relations. N+1 queries are defects.

---

## 10. DTOs

- Each API endpoint has its own **Request DTO** and **Response DTO** (`final readonly class`).
- Request DTOs validate, cast, and **reject unknown fields**.
- Response DTOs contain only what the client needs. Entities are never returned directly. Password hashes, tokens, internal IDs, and audit fields never leak.
- Conversion happens in dedicated `Mapper` classes.

---

## 11. Type Safety

- Every parameter, property, and return value is typed. Return types are always explicit (`void`, `never`, `static`, `?T` included).
- `mixed` only when unavoidable.
- No implicit scalar juggling; use explicit casts or DTO validation.
- PHPStan at maximum level MUST pass.

---

## 12. Enums and Zero Hardcoding

- Anything that carries meaning is a **backed enum**: statuses (`UserStatus::PENDING`), roles, permission keys, HTTP status codes, hook/event names, cache keys, session keys, log channels, locale codes, middleware names, table and column names, config keys, file types, page names (`AdminPageName`), and sidebar states (`AdminSidebarState`).
- Magic strings, magic numbers, **hardcoded URLs**, and **hardcoded directory paths** are forbidden.
- **No hardcoded URLs or directories anywhere:** `SITE_URL` (`ConfigKey::SITE_URL` / `FileConfig::SITE_URL`), `ASSETS_URL` (`ConfigKey::ASSETS_URL` / `FileConfig::ASSETS_URL`), `UPLOADS_URL` (`ConfigKey::UPLOADS_URL` / `FileConfig::UPLOADS_URL`), `UPLOAD_DIR` (`ConfigKey::UPLOAD_DIR` / `FileConfig::UPLOAD_DIR`), and `ADMIN_DIR` (`ConfigKey::ADMIN_DIR` / `FileConfig::ADMIN_DIR` / `LangKey::ROUTE_ADMIN`) MUST always be resolved from `FileConfig` and `ConfigKey`, and internal links/assets MUST be generated via `RouterInterface::url()` (`route()`) and `AssetLoaderInterface::url()` (`asset()`).
- Enums live in `app/Enums/`, grouped by topic, and are listed in `MEMORY.md`.
- Enum labels come from i18n keys through a `label(): string` method.

---

## 13. i18n and Separate Route Translation Files

- **No user-visible or log-visible text is hardcoded**: UI, validation messages, exception messages, e-mails, enum labels, JavaScript strings.
- Keys follow `group.sub.key` and are referenced through `LangKey` enums.
- **Dedicated Route Translation Files (`routes.php`):** Route slugs MUST NEVER be embedded inside general UI/domain language files (`ext.php`, `common.php`, `auth.php`, `theme.php`, etc.). Core route slugs MUST live exclusively in `resources/lang/{locale}/routes.php` and extension route slugs MUST live exclusively in `extensions/<slug>/resources/lang/{locale}/routes.php`.
- A new key MUST be added to **all** supported locales. A test detects missing keys and forbids `.route.` keys inside non-`routes.php` language files.
- Dates, numbers, and currencies are formatted per locale with `LocalizedDate` and `Formatter`.
- Details: `docs/I18N.md`.

---

## 14. Twig, Component Decomposition, Centralized Form Components, and Icons

- No PHP in templates. Controllers/ViewModels prepare **ready-to-render** data.
- Templates contain only output, simple `if`/`for`, `include`, `extends`.
- Autoescape stays ON. `|raw` only for sanitized content with a stated reason.
- Text comes from `{{ t('key') }}`. Template paths resolve through `FileConfig`.
- **Full Component Decomposition:** Every UI section across public themes, extensions, and the admin panel (topbar, sidebar, page header, stat cards, panel cards, data tables, badges, pagination, tabs, modals, alerts, empty states) MUST be broken into small, reusable Twig components (`components/admin/*`, `components/form/*`, `components/*`). Monolithic templates are forbidden.
- **Centralized Custom UI Form Component Library (No Raw or Classic Native Controls):** Raw `<input>`, `<textarea>`, `<select>`, and `<input type="checkbox">` elements MUST NOT be used directly in any theme, extension, or admin/management panel template, and classic native browser dropdowns/inputs/checkboxes MUST NOT be exposed as the visual UI. Every `input` (`ui_input`), `textarea` (`ui_textarea`), `select` (`ui_select`), `checkbox`/`switch` (`ui_checkbox`), and `button` (`ui_button`) MUST be rendered from `resources/views/components/form/*.twig` as a custom-styled, interactive UI component shell (`data-module="UiSelect"`, `data-module="UiInput"`, `data-module="UiTextarea"`) styled by the unified UI library (`themes/default/assets/dist/css/ui-controls.css` and `themes/default/assets/dist/modules/Ui*.js`, inherited by all child/admin themes). Details: `docs/UI_COMPONENTS.md`.
- **Standard Font Awesome Only (No Unicode Icons):** Unicode/emoji icons or CSS Unicode glyph mappings (e.g., `content: "✓"`, `"🔥"`, `"✒"`, or custom `.icon-*` Unicode pseudo-elements) MUST NOT be used anywhere. Standard **Font Awesome** (`fa-solid`, `fa-regular`, `fa-brands`) MUST be used consistently across all themes, extensions, components, and admin panels.
- **No Inline Styles or Inline Scripts:** Inline `<style>` tags, inline `<script>` blocks, `style="..."` attributes, and inline `on*="..."` event handlers MUST NOT be used in any file. All styling and scripting MUST live in external CSS/JS files, and any dynamic parameters or state MUST be passed through `data-*` attributes and consumed via `dataset` (or CSS `[data-*]` selectors).

---

## 15. File Loading, Paths, URLs, and Autoload

- Manual `require`, `include`, `require_once`, `include_once` with literal paths are forbidden.
- All filesystem paths and URL prefixes come from `FileConfig` and `ConfigKey` (`FileConfig::CONFIG`, `FileConfig::VIEWS`, `FileConfig::LANG`, `FileConfig::STORAGE`, `FileConfig::UPLOAD_DIR`, `FileConfig::ADMIN_DIR`, `FileConfig::SITE_URL`, `FileConfig::ASSETS_URL`, `FileConfig::UPLOADS_URL`, and so on). Literal strings such as `'storage/uploads'`, `'/assets/dist'`, or `'http://localhost...'` in application code are forbidden.
- Real file loading goes through `FileLoader`, which applies `realpath` and allowed-root checks.
- Classes load through the Composer **PSR-4 autoloader**; root namespace `App\`. One class per file, file name equals class name, explicit `use` statements.

---

## 16. Central Support Services

Sanitize, localized date, upload, SEO, slug, and format helpers are **namespaced services**, not loose functions.

- Location: `App\Support\*` (`Sanitizer`, `LocalizedDate`, `Uploader`, `Seo`, `Slugger`, `Formatter`).
- Single entry point: `SupportRegistry`, with container-based auto-discovery.
- Global function files and `helpers.php` are forbidden.
- Each service implements a contract and can be extended through hooks.

---

## 17. Routing and `ADMIN_DIR` Child Hierarchy

- Routes are **dynamic** and **localized**: slugs come from dedicated `routes.php` translation files (`/en/about`, `/tr/hakkimizda`).
- Route names, parameter keys, and page names are enums.
- **Admin Routes as Children of `ADMIN_DIR`:** Admin routes MUST NEVER hardcode `admin/` or `yonetim/` prefixes in their route slug definitions (`/yonetim/a`, `/yonetim/b` in `routes.php` is forbidden). Every admin route MUST declare `isAdmin: true` and a canonical `pageName` on `RouteDefinition`, and define ONLY its relative child slug (`menus`, `pagebuilder`, `confessions`, or `''` for the admin root). `Router` dynamically mounts all `isAdmin: true` routes as children under `FileConfig::ADMIN_DIR` (`ConfigKey::ADMIN_DIR` / `LangKey::ROUTE_ADMIN`) and exposes them via `RouterInterface::adminRoutes()`.
- **Route locking:** a route or group can be pinned to a chosen locale, so its slug does not change when the content language changes.
- Routes are collected automatically from the core, themes, and extensions, then cached.

---

## 18. Middleware and Global Error Handling

- PSR-15 middleware in `app/Middleware/`, discovered by **automatic directory scan** through `#[MiddlewareMeta(name, priority, group)]`.
- Only **active** middleware (per config/database) joins the pipeline, ordered by priority.
- Mandatory core set: security headers, CSRF, session, authentication, RBAC authorization, rate limiting, locale resolution, error handling, logging.
- A middleware has one responsibility and no business rules.
- **Global Error Handler (`ErrorHandlerInterface` / `ErrorHandler` + `ErrorHandlingMiddleware`):**
  - **All errors MUST be managed by the global error handler.** Every domain, validation, authentication, authorization, CSRF, rate-limit, not-found, database, file, extension, and runtime failure MUST be raised as a typed `FrameworkException` subclass carrying a `LangKey` and `HttpStatus` (never raw strings) and bubble up to the global error handler (`ErrorHandlingMiddleware` in HTTP and `ErrorHandlerInterface` across the kernel/CLI).
  - Controllers, Services, Repositories, and other Middleware MUST NOT catch exceptions to build manual/ad-hoc error responses, return raw error arrays, or silently swallow `Throwable`s (`catch (Throwable) {}`) to bypass `ErrorHandlerInterface`.
  - When a lower-level boundary catches a technical exception (e.g., `PDOException` in `ConnectionManager` or untrusted hook/extension isolation), it MUST either wrap and rethrow it as a typed `FrameworkException` or report it through `ErrorHandlerInterface::report()`.
  - HTTP status mapping (`HttpStatus`), i18n translation (`LangKey`), safe response shaping (`ErrorResponse` DTO), and channel logging (`LogChannel::ERROR` / `LogChannel::SECURITY`) MUST happen exclusively inside the global error handler; stack traces and internal exception details MUST NEVER reach the client in production.

---

## 19. Security

No known vulnerability class may remain in any code. Before delivery, the agent runs the full checklist in `docs/SECURITY.md`, covering the OWASP Top 10 and every class listed there (injection, XSS, access control, BOLA/IDOR, CSRF, SSRF, RCE, traversal, upload, deserialization, session, rate limiting, race conditions, and more).

Non-negotiable highlights:

- ORM with bound parameters only; Twig autoescape; CSRF on every state-changing request.
- Argon2id for passwords; secrets only from environment, Docker secrets, or a `.env` file outside the web root (`chmod 600`).
- Default deny for authorization; ownership checks on every record access.
- PHP-FPM (or managed hosting SAPI, never CGI), patched PHP, hardened `php.ini`/`.user.ini`, no code execution in upload directories (guards against PHP-CGI and web shell exploits).
- Security events are logged; secrets never are.

---

## 20. RBAC

Tables: `roles`, `permissions`, `role_permissions` (bridge), `user_roles` (bridge).

- Authorization checks **permissions**, not role names: `can(PermissionKey::USER_UPDATE)`.
- Default is deny. Permission cache lives in `CacheStoreInterface` (`RedisCache` or `FileCache`) and is invalidated when roles change.
- Object-level ownership checks happen in Services.
- Extensions register their permissions via manifest and lose them on uninstall.

---

## 21. Extensions, Themes, Hooks

- Every feature is an extension; presentation is a theme.
- **Core isolation:** No extension or plugin may be called, imported, or referenced inside the core (`app/`), and the core MUST remain fully functional when any or all extensions are detached or uninstalled.
- Extension lifecycle: `install`, `uninstall`, `attach`, `detach`, `update`. Status values live in `ExtensionStatus`.
- `attach` MUST integrate the extension into theme hook points and admin navigation registries **without touching theme or core files**.
- Hooks are **actions** and **filters**, named by the `HookName` enum, rendered in Twig by `{{ hook(...) }}`.
- Extension output is untrusted: escaped, isolated, and its failures are logged without crashing the page.
- Details: `docs/EXTENSIONS.md`.

### 21.1 Pagebuilder and Menu (binding)

- Pagebuilder and Menu MUST be extensions (`extensions/pagebuilder`, `extensions/menu`). Pagebuilder lists Menu in manifest `dependencies`; Menu cannot be detached or uninstalled while Pagebuilder is attached. The core MUST NOT contain page, layout, or menu features.
- The only core additions allowed are generic and domain-free: `ThemeComponentRegistry` with `components` support in `ThemeManager`/`ManifestValidator`, the extension runtime bootstrap, and the small enum/schema additions listed in `docs/PAGEBUILDER.md`. Nothing pagebuilder-specific enters the core.
- `docs/PAGEBUILDER.md` is the binding implementation plan. Work follows its phase order; deviations are recorded in `MEMORY.md` first.
- Extension tables, columns, permissions, routes, and lang keys are backed enums owned by the extension (`Extensions\Pagebuilder\Enums\*`); core enums are never extended with extension values.
- Components are discovered from the active theme's `theme.json` `components` section (see `docs/EXTENSIONS.md` §11). Extensions may register components only through `ThemeComponentRegistry`. Pagebuilder itself ships only structural primitives (`container`, `row`, `column`, `section`).
- Pagebuilder MUST NOT hardcode any theme's component names. The palette is rebuilt from the registry whenever the active theme changes.
- Every component declares a typed props schema (type enum, i18n label key, default, rules). Builder forms are generated from the schema and the server validates saves against the same schema. Unknown components, unknown props, excess depth, and excess node count are rejected.
- Layouts are one site-wide layout per slot, stored as a node tree (`id`, `type`, `props`, `children`) through Entity, Repository, DTO. The structure is shared by all locales; props flagged `translatable` hold per-locale values with default-locale fallback. Per-user layouts are forbidden. Access is gated by permission strings declared in the manifest (`pagebuilder.view`, `pagebuilder.edit`, `pagebuilder.publish`); default deny.
- Layouts have draft and published states and version history with rollback. Every save and publish is audit-logged.
- Nodes whose component is missing from the active theme are flagged missing, never deleted, skipped safely at render, and reported.
- Render happens through the existing Twig `hook()` function: themes place `{{ hook('layout.slot', { slot: 'key' }) }}`, and Pagebuilder listens on that action hook. Node trees are rendered recursively through Twig component templates (autoescape on); prop values are never output raw and `|raw` is forbidden. Hook output is trusted markup, so listeners MUST return only Twig-rendered output.
- Drag and drop uses SortableJS, vendored (never CDN), version-pinned, loaded through `AssetLoader` with SRI, and recorded in `MEMORY.md` with version and hash. Native pointer drag is not hand-written. Keyboard moves and every move go through the same server-validated move service as the form controls; the server is authoritative and the UI reverts on rejection. Form-based editing ships first, drag and drop after.
- Builder UI text is i18n in all locales. Builder JavaScript follows §22.

### 21.2 Admin Panel, Dynamic Extension Attachment, Class-Rendered Sidebar, and Admin Theme System (binding)

- **Self-Contained Extension Admin Pages (`attach`/`detach`):** Every extension MUST define its own admin panel controllers, services, views, DTOs, permissions, child routes, and navigation items inside its own extension package (`extensions/<slug>/`). On `attach`, the extension dynamically registers its admin routes (`isAdmin: true`) and sidebar navigation items (`AdminNavigationRegistryInterface`); on `detach`, `ExtensionRegistrar` automatically unregisters all admin routes, navigation items, hooks, views, and assets for that extension. The core MUST NEVER hardcode or import any extension's admin pages or sidebar links.
- **`ADMIN_DIR` Parent Constant & Child Routing:** All admin routes across core and extensions MUST be registered as children of `FileConfig::ADMIN_DIR` (`ConfigKey::ADMIN_DIR` / `LangKey::ROUTE_ADMIN`) with `isAdmin: true` on `RouteDefinition`. Repeating `admin/` or `yonetim/` in child route slugs is forbidden.
- **Class-Rendered 3-State Collapsible Icon Sidebar:** The admin sidebar MUST NEVER be handwritten in Twig templates. It MUST be built and rendered dynamically by a dedicated PHP service/renderer class (`AdminSidebarRendererInterface` / `AdminSidebarRenderer`) reading from `AdminNavigationRegistryInterface`, filtering items by `AuthorizerInterface::can()` (default deny), and rendering through modular Twig components (`components/admin/sidebar*.twig`). The sidebar MUST support 3 interactive states (`AdminSidebarState` enum): `expanded` (full open with Font Awesome icons + labels + submenus), `icons` (compact rail showing only Font Awesome icons), and `collapsed` (completely hidden off-canvas).
- **Active State via Defined Page Name (Never Static Route Matching):** Sidebar and navigation active states MUST NOT be checked via static route strings or URL comparisons in templates. Every admin route and controller defines a canonical page identifier (`RouteDefinition::$pageName` / backed `AdminPageName` or extension `*AdminPage` enum), and `AdminSidebarRenderer` resolves active item and open parent group states strictly by matching the defined `pageName`.
- **Unified Design Tokens & Unlimited Admin Themes:** The Admin Panel's default theme MUST share the exact same base styles (`base.css`), design tokens (`tokens.css`), color schemes (`light`, `dark`, `midnight`, `ocean`), accent palettes (`crimson`, `blue`, `emerald`, `cyan`, `amber`), typography, radii, and surface variables as the frontend default theme (`themes/default`), ensuring zero visual friction when switching between public pages and the admin panel. The Admin Panel MUST also support unlimited pluggable/switchable admin themes via `ConfigKey::VIEW_ADMIN_THEME` and `ThemeManager`.
- **100% Component Decomposition:** Every UI block in the admin panel (layout shell, topbar, sidebar, page header, KPI stat cards, panel cards, data tables, status badges, pagination, tabs, modals, alerts, empty states, and centralized form controls) MUST be implemented as a dedicated reusable Twig component. Details: `docs/ADMIN_PANEL.md`.

---

## 22. Assets, Icons, and JavaScript

- Layout: `assets/src/{js,css,img,fonts}` and `assets/dist`. Only `dist` is served.
- A project **Asset Loader** (`AssetLoader` in PHP and `loader.js`) loads JS/CSS with dependency order, versioned cache busting, `defer`/`async`, conditional loading, de-duplication, and SRI.
- **No Inline Styles or Inline Scripts (`<style>`, `<script>`, `style=""`, `on*=""`):** Inline `<style>` tags, inline `<script>` blocks, `style="..."` attributes, and inline `on*="..."` event attributes MUST NOT be used in any file across the codebase. Only external CSS and external ES module JS loaded via `AssetLoader` / `loader.js` are allowed. Any required dynamic values, state, or configuration MUST be passed via HTML `data-*` attributes and read with `dataset` (or targeted via CSS `[data-*]` selectors).
- **Icons:** Standard **Font Awesome** (`fa-solid`, `fa-regular`, `fa-brands`, self-hosted and loaded via `AssetLoader`) MUST be used everywhere. Unicode/emoji icon glyphs in templates or CSS `content:` rules are forbidden.
- JavaScript contains **no hardcoded text, URLs, or selectors**. Values arrive through `data-*` attributes and are read with `dataset`.
- ES modules, no globals, no unsafe `innerHTML`.

---

## 23. Testing

- Every new system, class, and behavior ships with tests.
- **No duplicate tests.** Check the test inventory in `MEMORY.md` before writing one.
- Pyramid: many unit, fewer integration, few feature tests. Security tests are mandatory.
- Architecture tests enforce layer rules and the no-comment, no-raw-SQL, `strict_types` policies.
- Bug fixes start with a failing test.
- Details: `docs/TESTING.md`.

---

## 24. File Size, Modularity, and Mandatory Code Self-Inquiry Gate

- No file exceeds **300 lines** (PHP, JS, CSS, Twig, tests, configs). Split by responsibility using composition, separate services, and separate DTOs.
- Functions stay short (about 25 lines), with early returns and shallow nesting.
- Choose the shortest, most readable, optimized solution. No speculative abstractions.

### 24.1 Mandatory Code Self-Inquiry Gate (Every Added or Modified Piece of Code)

For **every single file, class, method, template, stylesheet, script, or line of code added or modified**, the agent **MUST** ask, evaluate, and verify **all** of the following questions before considering the code complete. Checking every item is **mandatory, with zero exceptions**:

1. **Is this code necessary?** (*Bu kod gerekli mi?*) — Does this code directly solve the required task without dead branches, speculative boilerplate, or redundant logic that an existing core/extension service, repository method, or Twig component already handles?
2. **Can I write this code cleaner?** (*Bu kodu daha temiz yazabilir miyim?*) — Are names self-documenting, responsibilities singular, guard clauses / early returns used instead of deep nesting, and cognitive load minimal without needing any comments?
3. **Can I write this code to be more dynamic and open to change?** (*Bu kodu daha dinamik ve değişime açık yazabilir miyim?*) — Are all values driven by backed enums, `FileConfig`/`ConfigKey`, i18n keys, `data-*` attributes, hooks, and registries so behavior can evolve or be extended without hardcoded literals or invasive edits?
4. **Can I optimize this code?** (*Bu kodu optimize edebilir miyim?*) — Are database queries minimal and free of `N+1` (eager loading, atomic SQL operations, indexed lookups), memory allocations bounded, caching leveraged where appropriate, and redundant loops/IO eliminated?
5. **Can I write this code shorter?** (*Bu kodu daha kısa yazabilir miyim?*) — Can the exact same behavior be expressed in fewer, clearer lines using modern PHP 8.4+ constructs (`readonly`, constructor property promotion, `match`, backed enums, first-class callables) without sacrificing readability or type safety?
6. **Can I write this code in better compliance with OOP, MVC, and SOLID principles?** (*Bu kodu OOP, MVC ve SOLID prensiplerine daha uygun yazabilir miyim?*) — Does every class have a Single Responsibility (SRP), remain Open for extension and Closed for modification (OCP), honor Liskov Substitution (LSP) and Interface Segregation (ISP), depend on abstractions/contracts rather than concretions (DIP), encapsulate its state properly (OOP), and strictly respect the `Controller → Service → Repository → Entity → View` boundaries (MVC)?
7. **Does this code satisfy all other code-impacting quality gates (type safety, DRY, isolation, error handling, security, testability)?** — Is it 100% strictly typed (`declare(strict_types=1)`), free of duplication (reusing centralized `ui_*` / admin components and support services while preserving strict Core/Extension/Theme isolation), routed through the global error handler (`ErrorHandlerInterface`), hardened against OWASP risks, and verified by automated tests?

If the answer to any of these questions reveals room for improvement, the agent **MUST** refactor the code immediately before moving to the next step.

---

## 25. Docker and Hosting Targets

Docker is the primary deployment target; `deploy/hosting/` (cPanel/Plesk/VPS) is the supported secondary deployment target. Docker services: `nginx`, `php-fpm`, `mariadb`, `redis`, `phpmyadmin` (dev only). Images pinned, non-root, read-only filesystems, secrets outside images, health checks everywhere. No comments in Docker/compose/config/hosting files. Details: `docs/DOCKER.md` and `docs/HOSTING.md`.

---

## 26. Ambiguity and Communication

- If a requirement is ambiguous, the agent asks one focused question. If asking is impossible, it picks the safest compliant option and records the assumption in `MEMORY.md`.
- The agent works in roadmap order (`docs/ROADMAP.md`) and does not start a phase before the previous one meets its definition of done.
- After each task the agent reports briefly: what changed, which tests ran, and what was recorded in memory.

---

## 27. Quick Prohibitions

1. Comments in any form
2. Raw SQL in migrations, queries, or anywhere else (must use `SchemaBuilder`/`TableBlueprint` and `QueryBuilder`/ORM)
3. Hardcoded text, numbers, statuses, directory paths (`UPLOAD_DIR`, `ADMIN_DIR`, `ASSETS_DIST`, etc.), or URLs (`SITE_URL`, `ASSETS_URL`, `UPLOADS_URL`, route URLs)
4. Manual `require`/`include`
5. PHP in templates
6. Returning entities from APIs
7. Skipping layers
8. Files without `strict_types`
9. Untyped parameters or returns
10. Files over 300 lines
11. Code without tests, or duplicated tests
12. Finishing without updating `MEMORY.md` (and `README.md` whenever setup, CLI, routes, extensions, themes, or user-facing features change) and creating a commit
13. Delivering without the security checklist
14. Secrets in code or images
15. Domain features in the core, calling/importing extensions or plugins in the core, or coupling core runtime to any extension
16. Bypassing the global error handler (`ErrorHandlerInterface` / `ErrorHandlingMiddleware`) with manual error responses or silent `catch` blocks
17. Unicode/emoji icons or CSS Unicode glyph mappings instead of standard Font Awesome (`fa-solid`, `fa-regular`, `fa-brands`)
18. Raw `<input>`, `<textarea>`, `<select>`, or checkbox elements written directly in theme, extension, or admin templates instead of centralized UI form components
19. Embedding route slugs inside general translation files (`ext.php`, `common.php`, etc.) instead of dedicated `routes.php` files, or hardcoding `admin/` or `yonetim/` prefixes in child admin route slugs instead of mounting them under `FileConfig::ADMIN_DIR` (`isAdmin: true`)
20. Hardcoding the admin sidebar in Twig templates or checking active sidebar items via static route/URL strings instead of rendering via `AdminSidebarRenderer` and matching the defined `pageName`
21. Inline styles (`<style>`, `style=""`) or inline scripts (`<script>`, `on*=""`) in any file instead of external CSS/JS files and `data-*` (`dataset`) attributes
22. Adding or modifying any code without asking and verifying every mandatory question in §24.1 (necessity, cleanliness, dynamism/extensibility, optimization, conciseness, OOP/MVC/SOLID compliance, and full quality gates)
23. Silently breaking a rule

---

## 28. Final Checklist

- [ ] `MEMORY.md` read and updated (and `README.md` updated whenever setup, CLI, routes, extensions, themes, or user-facing features change)
- [ ] Mandatory Code Self-Inquiry Gate (§24.1) checked for every added/modified piece of code (necessary, cleaner, more dynamic/open to change, optimized, shorter, OOP/MVC/SOLID-compliant)
- [ ] No comments
- [ ] Core isolation preserved (no extension/plugin referenced in `app/`; system runs independently of extensions)
- [ ] Nothing hardcoded; enums, i18n keys (all locales), paths (`FileConfig::UPLOAD_DIR`, `FileConfig::ADMIN_DIR`), and URLs (`SITE_URL`, `ASSETS_URL`, `UPLOADS_URL`, `route()`, `asset()`) resolved via config/enums
- [ ] Route slugs separated into dedicated `routes.php` files in core and all extensions; admin routes mounted as `isAdmin: true` children of `ADMIN_DIR`
- [ ] Extension admin pages live inside their own extensions, attach/detach dynamically, and the 3-state icon sidebar is rendered via `AdminSidebarRenderer` with active state checked by defined `pageName`
- [ ] Layer responsibilities respected
- [ ] All errors managed by the global error handler (`ErrorHandlerInterface` / `ErrorHandlingMiddleware`); no manual error responses or silent `catch` blocks
- [ ] Standard Font Awesome icons used everywhere (no Unicode/emoji icons or CSS Unicode glyph mappings)
- [ ] No inline styles (`<style>`, `style=""`) or inline scripts (`<script>`, `on*=""`) in any file; dynamic values passed via `data-*` (`dataset`)
- [ ] All UI blocks and `input`, `textarea`, `select`, and `checkbox` controls coded and rendered as reusable centralized Twig components across all themes, extensions, and admin panels
- [ ] DTOs on input and output
- [ ] Full typing and `strict_types`
- [ ] ORM, `QueryBuilder`, and `SchemaBuilder`/`TableBlueprint` only — no raw SQL in migrations or queries, no N+1
- [ ] Tests written, no duplicates, suite green
- [ ] PHPStan and code style clean
- [ ] Security checklist applied
- [ ] Files under 300 lines
- [ ] Commit created
