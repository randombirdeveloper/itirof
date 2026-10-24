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
