# Memory — Architectural Decisions

| Date | Decision | Reason |
|---|---|---|
| 2026-10-24 | Framework is domain-agnostic; features ship as extensions | Keeps the core reusable for any product |
| 2026-10-24 | Active-record style entities delegating to repositories with PHP attribute metadata | Required `->save()`, `->find()` chain without docblocks |
| 2026-10-24 | Pagebuilder and Menu are separate extensions; Pagebuilder requires Menu | Keeps core domain-agnostic; menus reusable without builder |
| 2026-10-24 | Components come from `theme.json` and `extension.json` `components` via core `ThemeComponentRegistry` | Dynamic palette per theme and attached extensions with no component names hardcoded |
| 2026-10-24 | Vendored SortableJS `1.15.6` (`sha384-HZZ/fukV+9G8gwTNjN7zQDG0Sp7MsZy5DDN6VfY3Be7V9dvQpEpR2jF2HlyFUUjU`) | Nested, touch, and keyboard drag-and-drop with narrow vendor exclusion |
| 2026-10-24 | Fluent chainable `SchemaBuilder::create($table)->id()->...->build()` | Zero raw SQL in migrations; supports both closure callback and chainable `->build()` |
| 2026-10-24 | `ThemeManager` auto-registers active theme `assets.css`/`assets.js` into `AssetLoader` (`asset_styles()`/`asset_scripts()`) | Dynamic SRI + versioned asset loading for themes without hardcoded asset URLs |
| 2026-10-24 | `PagebuilderHook::COMPONENT_DATA` filter hook in `LayoutRenderer` | Allows domain extensions (`extensions/confession`) to hydrate dynamic component data without coupling Pagebuilder or Core `HookName` to any domain |
| 2026-10-25 | Dynamic extension PSR-4 autoloading in `ExtensionRegistrar` (and `tests/bootstrap.php` for tests); zero `Extensions\*` in `composer.json` | Enforces 100% core isolation (`agent.md` §1, §12): deleting any extension folder requires zero core or `composer.json` edits |
| 2026-10-25 | `ExtensionRegistrar` auto-registers/removes `extension.json` `components` and `assets` on `attach()`/`detach()` | Allows domain extensions (`extensions/confession`) to own their Pagebuilder components and CSS/JS assets while keeping `themes/default` 100% domain-agnostic |
| 2026-10-25 | Strict 1:1 Table-Entity-Repository ORM discipline (`EntityQuery` and `SchemaBuilder::hasTable` are the sole callers of `$connection->table()`) | Every table (all 31 tables across core and extensions, including pivots and `migrations`) has a `BaseEntity` and `BaseRepository`; `belongsToMany` uses pivot `BaseEntity` classes and supports nested dot eager loading (`with(['roles.permissions'])`) |
| 2026-10-25 | Ready-to-attach `extensions/auth` (`vendor/auth`) portal shipped as an `available` plugin | Keeps anonymous confession browsing free of login walls by default while providing a 1-command install/attach authentication portal (`login`, `register`, `forgot-password`, `verify-email`, `logout`) |
| 2026-10-25 | `ContentScreener` + `ContentScreeningResult` value object over `HookName::CONTENT_SCREEN` filter hook | `HookDispatcher::filter()` isolates and swallows listener exceptions; carrying `REJECTED`/`FLAGGED` in a typed result DTO lets calling services raise `ValidationException` cleanly to the global error handler |
| 2026-10-25 | AI moderation API keys (`AI_MODERATION_*_API_KEY`) read strictly from environment / Docker secrets | Complies with `agent.md` §19 (secrets never stored in database, views, or logs); admin UI displays only key presence status |
| 2026-10-25 | Generic domain-free `SiteContextInterface` in `app/` + `HookName::SITE_RESOLVE` two-stage boot (`scope: platform|site`) | Keeps `app/` 100% domain-agnostic while enabling `extensions/franchise` (`vendor/franchise`) to resolve subdomain table prefixes, cache namespaces, and upload subdirs at boot |
