# Changelog

All notable changes are recorded here. Format follows Keep a Changelog, versions follow Semantic Versioning.

Rules for agents:

- Add an entry under `Unreleased` for every user-visible or architectural change.
- Group entries as `Added`, `Changed`, `Deprecated`, `Removed`, `Fixed`, `Security`.
- Security fixes are never described in a way that helps exploitation before a patch is released.
- Move `Unreleased` entries under a version heading at release time.

---

## [Unreleased]

---

## [1.1.0] - 2026-10-24

### Added

- Phase 13: Runtime extension bootstrap (`ExtensionRegistrar`, `ExtensionRuntime::bootAttached()` with `FAILED` isolation), theme parent-chain activation at boot from `view.active_theme`, `ExtensionDependencyGuard` on lifecycle operations, and generic core additions (`HookName::LAYOUT_SLOT`, `SecurityEvent::EXTENSION_ACTION`, `CacheKey::COMPONENTS`, `TableBlueprint::longText()`).
- Phase 14: Theme component contract (`PropType`, `PropDefinition`, `ComponentDefinition`, `ComponentManifestValidator`, `ThemeManager::activeComponents()` parent-to-child merge, `ThemeComponentRegistry` with `CacheKey::COMPONENTS` caching, `PropOptionsSourceInterface`), `themes/default` components (`heading`, `text`, `button`, `card`), and fixture themes `alpha`/`beta`.
- Phase 15: `extensions/menu` (`vendor/menu`) with `menus`, `menu_items`, `menu_item_translations` tables, `MenuTreeService` (reparenting, reordering, cycle prevention, depth limit 5, transactions), `MenuTargetValidator` (`route`, internal `path`, `https`-only `external` with `rel="noopener noreferrer"`), `MenuRenderer`, `MenuOptionsSource`, `menu` component, and 9 admin form routes (`menu.view`, `menu.manage`).
- Phase 16: `extensions/pagebuilder` (`vendor/pagebuilder`) backend with `pb_layouts` and `pb_layout_versions` tables, `PagebuilderPrimitives` (`container`, `row`, `column`, `section`), `PropValueCoercer`, `NodeTreeValidator` (8-depth, 300-node, 512 KB limits), `NodeTreeMover`, `LayoutService` (optimistic lock `409`, transactional publish, rollback, `EXTENSION_ACTION` audit logs), `LayoutRenderer` (2-tier `CacheKey::VIEW` slot cache, `<= 2` cold queries, `0` cached queries), `LayoutSlotListener` on `layout.slot`, and `MissingComponentReporter`.
- Phase 17: Pagebuilder Form Builder with 12 permission-gated `WEB` routes (`pagebuilder.view`, `pagebuilder.edit`, `pagebuilder.publish`), strict Request/Response DTOs, `LayoutEditorService`, `PagebuilderAdminController`, Twig prop-form generation per `PropType` with locale tabs (`en`/`tr`), and draft preview isolation.
- Phase 18: Drag-and-drop and keyboard reordering with vendored, pinned SortableJS `1.15.6` (`sha384-HZZ/fukV+9G8gwTNjN7zQDG0Sp7MsZy5DDN6VfY3Be7V9dvQpEpR2jF2HlyFUUjU`), `LayoutDnd.js` ES module driven by `data-*` attributes and `X-CSRF-Token`, `Alt + Arrow` keyboard navigation, and `aria-live="polite"` announcements.
- Phase 19: Full `docs/SECURITY.md` hardening verification, query budget and cache invalidation verification, and `v1.1.0` release.

---

## [1.0.0] - 2026-10-24

### Added

- Phase 0: Repository bootstrap, `FileConfig`, Docker stack (`nginx`, `php-fpm`, `mariadb`, `redis`, `phpmyadmin`), PHPStan (`level: max`), PHP-CS-Fixer (`@PER-CS2.0`), PHPUnit suites, and `CodebaseArchitectureTest`.
- Phase 1: `Application` kernel, PSR-11 `Container` (autowiring, singletons, factories, tags, `call()`, circular dependency detection), `ProviderRegistry`, `FileLoader`, `EnvironmentLoader`, `ConfigRepository`, PSR-3 `Logger` with secret masking, and `ErrorHandler`.
- Phase 2: PSR-7/17 HTTP messages, `Router` with localized route compilation, `MiddlewarePipeline`, `MiddlewareRegistry`, `RequestDtoFactory`, Response DTOs, `JsonResponder`, and `HttpKernel`.
- Phase 3: `ConnectionManager` with query counter, `QueryBuilder`, `SchemaBuilder`, `MigrationRunner`, `SeederRunner`, chainable Active-Record/Repository ORM (`BaseEntity`, `EntityQuery`, `EntityCollection`, `Relation`), and core entities (`User`, `Role`, `Permission`, `AuditLog`, `PasswordResetToken`).
- Phase 4: `Translator` (`en` and `tr` catalogs with 100% `LangKey` parity), `LocaleResolver`, `LocaleMiddleware`, `LocalizedDate`, `Formatter`, and `TwigRenderer` with autoescape and template namespace resolution.
- Phase 5: `SupportRegistry`, `Sanitizer`, `Slugger`, `Seo`, `Uploader` (MIME sniffing, allow-list, outside web root), `HttpClient` (SSRF and DNS rebinding protection), and `RedirectGuard`.
- Phase 6: `RedisCache` (host/locale-scoped PSR-16), `SessionManager` (strict mode, regeneration, timeouts), `CsrfGuard`, `RateLimiter`, `AuditLogger`, `AuthService` (Argon2id), `PasswordResetService`, `EmailVerificationService`, and security middlewares (`SecurityHeadersMiddleware`, `SessionMiddleware`, `RateLimitMiddleware`, `CsrfMiddleware`, `AuthenticationMiddleware`).
- Phase 7: Default-deny RBAC `Authorizer` with cached permissions, privilege escalation prevention, ownership/IDOR checks, `AuthorizationMiddleware`, and `UserController`/`UserService`.
- Phase 8: `HookDispatcher` (priority-ordered actions and filters, failure isolation, extension listener detachment) and Twig `hook()` function integration.
- Phase 9: `ManifestValidator` (manifest schema + SHA-256/HMAC-SHA256 package integrity verification), `ThemeManager`, `ExtensionManager` (`install`, `attach`, `detach`, `uninstall`), `themes/default`, and `extensions/example`.
- Phase 10: `AssetLoader` (topological dependency sorting, circular dependency detection, versioned URLs, `sha384-` SRI hashes, CSP `nonce`, conditional page/extension loading) and `assets/{src,dist}` (`loader.js`, `ConfirmDelete.js`, `app.css`).
- Phase 11: `ConsoleKernel`, `bin/console`, and CLI commands (`migrate`, `migrate:rollback`, `db:seed`, `cache:clear`, `route:list`, `extension:install`, `extension:attach`, `extension:detach`, `extension:uninstall`, `make:entity`, `make:service`, `make:extension`).
- Phase 12: Full `docs/SECURITY.md` hardening verification, dependency audit, performance verification, and `v1.0.0` release.
