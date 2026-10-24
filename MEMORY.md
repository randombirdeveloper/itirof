# MEMORY.md — Live Project State

> Read this file first on every command. Update it after every command. Split into `docs/memory/*.md` once it exceeds 300 lines.

- **Last updated:** 2026-10-24
- **Current roadmap phase:** Phase 2 — HTTP Foundation (Phases 0–1 complete)
- **Last commit:** `3a15bca`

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
| PHPUnit | `12.5.40` | Unit, Integration, Feature, Architecture |
| PHPStan | `2.3.1` | `level: max` |
| PHP-CS-Fixer | `v3.75.0` | `@PER-CS2.0` |

Root namespace: `App\` (PSR-4).

---

## 3. Directory Map

| Path | Responsibility | Status |
|---|---|---|
| `app/Kernel` | `Application`, `Container`, `ProviderRegistry`, `ErrorHandler`, `Providers/*` | active |
| `app/Config` | `FileConfig`, `FileLoader`, `EnvironmentLoader`, `ConfigRepository` | active |
| `app/Contracts` | Layer and service interfaces | active |
| `app/Exceptions` | Typed exceptions carrying `LangKey` and `HttpStatus` | active |
| `app/Logging` | PSR-3 `Logger` and `LoggerFactory` with secret masking | active |
| `app/Controllers` | HTTP controllers | planned |
| `app/Services` | Business logic | planned |
| `app/Repositories` | Persistence | planned |
| `app/Entities` | ORM entities | planned |
| `app/DTO` | Request and Response DTOs | planned |
| `app/Mappers` | Entity to DTO mappers | planned |
| `app/Enums` | All backed enums | active |
| `app/Middleware` | PSR-15 middleware | planned |
| `app/Support` | Sanitizer, LocalizedDate, Uploader, Seo, Slugger, Formatter, HttpClient | planned |
| `app/Extensions` | Extension and theme manager | planned |
| `extensions/` | Installed extensions | planned |
| `themes/` | Installed themes | planned |
| `resources/lang`, `resources/views` | Translations, core views | planned |
| `assets/src`, `assets/dist` | Front-end sources and builds | planned |
| `database/migrations`, `database/seeders` | Schema and seed data | planned |
| `storage/` | Logs, cache, uploads outside web root | active |
| `tests/` | Unit, Integration, Feature, Architecture | active |
| `docker/` | Container configuration | active |
| `public/` | Web root, front controller only | planned |

---

## 4. Layer Map

| Layer | Classes |
|---|---|
| Kernel | `Application`, `Container`, `ProviderRegistry`, `ErrorHandler`, `CoreServiceProvider` |
| Config | `FileConfig`, `FileLoader`, `EnvironmentLoader`, `ConfigRepository` |
| Logging | `Logger`, `LoggerFactory` |
| Exceptions | `FrameworkException`, `ContainerException`, `ServiceNotFoundException`, `FileAccessException`, `ConfigurationException`, `ValidationException`, `AuthenticationException`, `AuthorizationException`, `NotFoundException`, `RateLimitException`, `CsrfException`, `ExtensionException` |
| Controllers | none yet |
| Services | none yet |
| Repositories | none yet |
| Entities | none yet |
| Request DTOs | none yet |
| Response DTOs | none yet |
| Mappers | none yet |

---

## 5. Enum Inventory

| Enum | Cases | Used in |
|---|---|---|
| `LangKey` | Error, HTTP, LogChannel, Environment, Locale, UserStatus, ExtensionStatus, Auth, Validation, Route, Common, CLI, Extension keys | Exceptions, Enums, Translator |
| `HttpStatus` | `OK`, `CREATED`, `NO_CONTENT`, `FOUND`, `BAD_REQUEST`, `UNAUTHORIZED`, `FORBIDDEN`, `NOT_FOUND`, `METHOD_NOT_ALLOWED`, `CONFLICT`, `UNPROCESSABLE_ENTITY`, `TOO_MANY_REQUESTS`, `INTERNAL_SERVER_ERROR`, `SERVICE_UNAVAILABLE` | `FrameworkException`, `ErrorHandler`, HTTP layer |
| `LogChannel` | `APP`, `SECURITY`, `AUDIT`, `HTTP`, `DATABASE`, `EXTENSION`, `ERROR` | `Logger`, `LoggerFactory`, `ErrorHandler` |
| `ConfigKey` | `APP_*`, `DB_*`, `REDIS_*`, `SECURITY_*`, `VIEW_ACTIVE_THEME`, `MIDDLEWARE_ACTIVE`, `ROUTES_LOCKED` | `ConfigRepository`, `config/app.php` |
| `Environment` | `LOCAL`, `TESTING`, `PRODUCTION` | `ConfigRepository`, `ErrorHandler`, `CoreServiceProvider` |
| `Locale` | `EN`, `TR` | `ConfigRepository`, i18n, Routing |

---

## 6. Entities and Tables

| Entity | Table | Relations | Eager/Lazy choice |
|---|---|---|---|
| none yet | | | |

---

## 7. Routes

| Name (enum) | Locales and slugs | Locked locale | Middleware | Controller |
|---|---|---|---|---|
| none yet | | | | |

---

## 8. Middleware

| Name | Priority | Group | Active |
|---|---|---|---|
| none yet | | | |

---

## 9. Extensions, Themes, Hooks

| Item | Type | Status | Hook points or hooks used |
|---|---|---|---|
| none yet | | | |

---

## 10. i18n

| Key group | File | Locales complete |
|---|---|---|
| none yet | | |

Supported locales: `en` (default, `Locale::EN`), `tr` (`Locale::TR`).

---

## 11. FileConfig Constants

| Constant | Resolves to |
|---|---|
| `APP`, `BIN`, `CONFIG`, `DATABASE`, `MIGRATIONS`, `SEEDERS`, `RESOURCES`, `LANG`, `VIEWS`, `THEMES`, `EXTENSIONS`, `ASSETS`, `ASSETS_SRC`, `ASSETS_DIST`, `PUBLIC_DIR`, `STORAGE`, `STORAGE_LOGS`, `STORAGE_CACHE`, `STORAGE_UPLOADS`, `TESTS`, `DOCKER`, `DOCS`, `SECRETS` | Project-relative paths under `FileConfig::rootPath()` |

---

## 12. Test Inventory

| Test | Type | Behavior covered |
|---|---|---|
| `Tests\Unit\Config\FileConfigTest` | Unit | Root and relative path resolution, allowed roots, static resolution |
| `Tests\Unit\Config\FileLoaderAndConfigTest` | Unit | `FileLoader` allowed-root & path traversal blocking, `ConfigRepository` typed access, base enum labels |
| `Tests\Unit\Kernel\ContainerTest` | Unit | PSR-11 autowiring, interface bindings, singletons, factories, tags, `call()`, circular dependency detection |
| `Tests\Unit\Kernel\ApplicationAndErrorHandlerTest` | Unit | `Application::boot()`, `Logger` secret masking, `ErrorHandler` exception mapping and production safety |
| `Tests\Architecture\CodebaseArchitectureTest` | Architecture | `strict_types`, no comments/docblocks, 300-line limit, no raw SQL/PDO, layer rules, backed enums, middleware attributes, template/JS rules |

---

## 13. Architectural Decisions

| Date | Decision | Reason |
|---|---|---|
| 2026-10-24 | Framework is domain-agnostic; features ship as extensions | Keeps the core reusable for any product |
| 2026-10-24 | Layers: Controller, Service, Repository, Entity, View | Enforces separation of concerns |
| 2026-10-24 | Active-record style entities delegating to repositories | Required `->save()`, `->find()` chain with testable persistence |
| 2026-10-24 | Argon2id for password hashing | Current best practice |
| 2026-10-24 | PHP-FPM only, hardened `php.ini` | Closes PHP-CGI and web shell attack surface |
| 2026-10-24 | Entity metadata through PHP attributes | Avoids docblocks under the no-comments rule |
| 2026-10-24 | Supported locales: `en` (default) and `tr` | Matches `docs/I18N.md` specification |

---

## 14. Open Tasks

- [ ] Implement Phase 2 — HTTP Foundation from `docs/ROADMAP.md`

---

## 15. Known Issues

None.

---

## 16. Assumptions Log

- Supported locales set to `en` (default) and `tr` as shown in `docs/I18N.md`.

---

## 17. Change Log

| Date | Summary | Files | Commit |
|---|---|---|---|
| 2026-10-24 | Initialize git, `.gitignore`, `.editorconfig`, root docs, and enrich `docs/ROADMAP.md` | `.gitignore`, `.editorconfig`, `MEMORY.md`, `README.md`, `CHANGELOG.md`, `docs/*`, `storage/*` | `e5f7b7c` |
| 2026-10-24 | Complete Phase 0 bootstrap | `composer.json`, `docker/*`, `phpstan.neon`, `.php-cs-fixer.dist.php`, `phpunit.xml`, `app/Config/FileConfig.php`, `tests/*` | `3a15bca` |
| 2026-10-24 | Complete Phase 1 Kernel: PSR-11 DI Container, ProviderRegistry, FileLoader, ConfigRepository, Logger, ErrorHandler, Base Enums & Exceptions | `app/Kernel/*`, `app/Config/*`, `app/Contracts/*`, `app/Enums/*`, `app/Exceptions/*`, `app/Logging/*`, `config/app.php`, `tests/Unit/*` | pending |
