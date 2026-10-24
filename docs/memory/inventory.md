# Memory — Layer, Enum, Entity, Route & Hook Inventory

## 4. Layer Map

| Layer | Classes |
|---|---|
| Kernel & Console | `Application`, `Container`, `ProviderRegistry`, `ErrorHandler`, `HttpKernel`, `ConsoleKernel`, `Commands/*`, `CoreServiceProvider`, `HttpServiceProvider`, `DatabaseServiceProvider`, `ViewServiceProvider`, `SupportServiceProvider`, `SecurityServiceProvider` |
| Config & Cache | `FileConfig`, `FileLoader`, `EnvironmentLoader`, `ConfigRepository`, `RedisCache`, `FileCache` |
| Http, View, Assets, Hooks & Extensions | `Stream`, `Uri`, `UploadedFile`, `MessageTrait`, `Response`, `ServerRequest`, `HttpFactory`, `RouteDefinition`, `RouteMatch`, `Router`, `MiddlewarePipeline`, `MiddlewareRegistry`, `JsonResponder`, `Translator`, `LocaleResolver`, `TwigRenderer`, `AssetLoader`, `HookDispatcher`, `HookContext`, `ManifestValidator`, `ComponentManifestValidator`, `ComponentDefinition`, `PropDefinition`, `ThemeManager`, `ThemeComponentRegistry`, `ExtensionRegistrar`, `ExtensionDependencyGuard`, `ExtensionRuntime`, `ExtensionManager` |
| Database | `ConnectionManager`, `QueryBuilder`, `TableBlueprint`, `SchemaBuilder`, `MigrationRunner`, `SeederRunner` |
| Support & Security | `SupportRegistry`, `Sanitizer`, `LocalizedDate`, `Uploader`, `Seo`, `Slugger`, `Formatter`, `HttpClient`, `RedirectGuard`, `SessionManager`, `CsrfGuard`, `RateLimiter` |
| Controllers | `SystemController`, `UserController`, `AuthController`, `Extensions\Menu\Controllers\MenuAdminController`, `Extensions\Pagebuilder\Controllers\PagebuilderAdminController`, `Extensions\Confession\Controllers\{ConfessionPageController,ConfessionActionController}` |
| Services | `SystemStatusService`, `UserService`, `Authorizer`, `AuthService`, `PasswordResetService`, `EmailVerificationService`, `AuditLogger`, `Extensions\Menu\Services\{MenuTreeService,MenuTreeState,MenuTargetValidator,MenuOptionsSource,MenuRenderer,MenuAdminService}`, `Extensions\Pagebuilder\Services\{PagebuilderPrimitives,PropValueCoercer,NodeTreeValidator,NodeTreeMover,LayoutService,LayoutRenderer,MissingComponentReporter,LayoutEditorService}`, `Extensions\Pagebuilder\Listeners\LayoutSlotListener`, `Extensions\Confession\Services\{ConfessionService,StoryService,CommentService,ReactionService,AppealService,FaqService,SettingService,CategoryOptionsSource,FaqGroupOptionsSource}`, `Extensions\Confession\Listeners\ConfessionComponentDataListener` |
| Repositories | `BaseRepository`, `UserRepository`, `RoleRepository`, `PermissionRepository`, `ExtensionRepository`, `Extensions\Menu\Repositories\{MenuRepository,MenuItemRepository,MenuItemTranslationRepository}`, `Extensions\Pagebuilder\Repositories\{LayoutRepository,LayoutVersionRepository}`, `Extensions\Confession\Repositories\{SettingRepository,CategoryRepository,AuthorRoleRepository,TagRepository,ConfessionRepository,CommentRepository,ReactionRepository,AppealRepository,FaqRepository,KvkkMatrixRepository}` |
| Entities | `BaseEntity`, `EntityRelationTrait`, `EntityQuery`, `EntityCollection`, `Relation`, `User`, `Role`, `Permission`, `AuditLog`, `PasswordResetToken`, `ExtensionRecord`, `Extensions\Menu\Entities\{Menu,MenuItem,MenuItemTranslation}`, `Extensions\Pagebuilder\Entities\{Layout,LayoutVersion}`, `Extensions\Confession\Entities\{Setting,SettingTranslation,Category,CategoryTranslation,AuthorRole,AuthorRoleTranslation,Tag,Confession,ConfessionTag,Comment,Reaction,Appeal,Faq,FaqTranslation,KvkkMatrixRow,KvkkMatrixTranslation}` |
| DTOs & Mappers | `RequestDtoFactory`, `HealthCheckRequest`, `LoginRequest`, `RegisterUserRequest`, `ShowUserRequest`, `AuthStatusResponse`, `ErrorResponse`, `SystemStatusResponse`, `UserResponse`, `SystemStatusMapper`, `UserMapper`, `Extensions\Menu\DTO\Request\*`, `Extensions\Menu\DTO\Response\MenuAdminActionResponse`, `Extensions\Pagebuilder\DTO\Request\*`, `Extensions\Pagebuilder\DTO\Response\PagebuilderActionResponse`, `Extensions\Confession\DTO\Request\{CreateConfessionRequest,CreateCommentRequest,ToggleReactionRequest,CreateAppealRequest}`, `Extensions\Confession\DTO\Response\ConfessionActionResponse` |

---

## 5. Enum Inventory

| Enum | Cases | Used in |
|---|---|---|
| `LangKey`, `TranslationParam`, `CommandName` | Translation keys, placeholder parameter names, CLI command names | `Translator`, `ConsoleKernel`, Exceptions, Enums, Views |
| `ViewName`, `ViewKey`, `HookName`, `AllowedFileType`, `PropType` | View templates, context keys, hook points (`HookName::LAYOUT_SLOT`, `HookName::COMPONENT_DATA`), upload MIME types, component prop types (`string`, `text`, `int`, `bool`, `enum`, `url`, `choice`) | `TwigRenderer`, `HookDispatcher`, `Uploader`, `ComponentManifestValidator`, `PropDefinition`, `LayoutRenderer` |
| `CacheKey`, `CacheDriver`, `SessionKey`, `SecurityEvent`, `PermissionKey` | Cache scopes (`CacheKey::COMPONENTS`), cache driver (`redis`, `file`), session keys, security audit events (`SecurityEvent::EXTENSION_ACTION`), RBAC permission keys | `RedisCache`, `FileCache`, `SecurityServiceProvider`, `SessionManager`, `CsrfGuard`, `AuditLogger`, `AuthService`, `Authorizer` |
| `HttpStatus`, `HttpMethod`, `RouteName`, `RouteParam`, `MiddlewareName`, `MiddlewareGroup`, `RuleName` | HTTP and routing enums | `app/Http/*`, `app/Middleware/*`, `app/DTO/*` |
| `LogChannel`, `ConfigKey`, `Environment`, `Locale` | Kernel and config enums | `app/Logging/*`, `app/Config/*`, `app/Kernel/*` |
| `TableName`, `UserColumn`, `RoleColumn`, `PermissionColumn`, `PivotColumn`, `ExtensionColumn`, `ExtensionStatus`, `UserStatus`, `UserRelation`, `RoleRelation`, `RelationType`, `SortDirection`, `SqlOperator` | ORM, Extension, and Database enums | `app/Database/*`, `app/Entities/*`, `app/Repositories/*`, `app/Extensions/*` |
| `MenuTable`, `MenuColumn`, `MenuRelation`, `MenuTargetType`, `MenuOrientation`, `MenuMoveDirection`, `MenuPermission`, `MenuRoute`, `MenuLang`, `MenuHook`, `PagebuilderTable`, `PagebuilderColumn`, `PagebuilderRelation`, `PagebuilderPermission`, `PagebuilderRoute`, `PagebuilderLang`, `PagebuilderPrimitive`, `ConfessionTable`, `ConfessionColumn`, `ConfessionStatus`, `CommentStatus`, `AppealReason`, `ApplicantType`, `AppealStatus`, `FaqGroup`, `StoryMood`, `PopularPeriod`, `ReactionTargetType`, `ReactionType`, `ConfessionRoute`, `ConfessionPermission`, `ConfessionLang` | Extension-owned enums for `extensions/menu`, `extensions/pagebuilder`, and `extensions/confession` | `extensions/menu/src/*`, `extensions/pagebuilder/src/*`, `extensions/confession/src/*` |

---

## 6. Entities and Tables

| Entity | Table | Relations | Eager/Lazy choice |
|---|---|---|---|
| `User` | `TableName::USERS` | `roles` (`belongsToMany`), `audit_logs` (`hasMany`), `password_reset` (`hasOne`) | Eager via `User::with([...])` |
| `Role` | `TableName::ROLES` | `permissions` (`belongsToMany`), `users` (`belongsToMany`) | Eager via `Role::with([...])` |
| `Permission` | `TableName::PERMISSIONS` | — | — |
| `AuditLog` | `TableName::AUDIT_LOGS` | `user` (`belongsTo`) | Lazy or eager |
| `PasswordResetToken` | `TableName::PASSWORD_RESETS` | `user` (`belongsTo`) | Lazy or eager |
| `ExtensionRecord` | `TableName::EXTENSIONS` | — | — |
| `Menu`, `MenuItem`, `MenuItemTranslation` | `MenuTable::{MENUS,MENU_ITEMS,MENU_ITEM_TRANSLATIONS}` | `items` (`hasMany`), `translations` (`hasMany`), `menu`/`parent`/`children` | Eager in 3 queries via `MenuItemRepository::findByMenuIdWithTranslations` |
| `Layout`, `LayoutVersion` | `PagebuilderTable::{LAYOUTS,LAYOUT_VERSIONS}` | `versions` (`hasMany`), `layout` (`belongsTo`) | Direct query / eager |
| `Setting`, `Category`, `AuthorRole`, `Tag`, `Confession`, `Comment`, `Reaction`, `Appeal`, `Faq`, `KvkkMatrixRow` (+ translation/pivot entities) | `ConfessionTable::*` (`16` `cf_*` tables) | `category`, `authorRole`, `tags`, `comments`, `translations` | Eager via `Confession::with(['category', 'authorRole', 'tags'])` and repository batch loading |

---

## 7. Routes

| Name (enum) | Locales and slugs | Locked locale | Middleware | Controller |
|---|---|---|---|---|
| `RouteName::HEALTH` | `/health` | `null` | `MiddlewareGroup::API` | `SystemController::health` |
| `RouteName::HOME` | `/en/home`, `/tr/anasayfa` | `null` | `MiddlewareGroup::WEB` | `SystemController::home` |
| `RouteName::ABOUT` | `/en/about`, `/tr/hakkimizda` | `null` | `MiddlewareGroup::WEB` | `SystemController::health` |
| `RouteName::USER_PROFILE` | `/en/users/{id}`, `/tr/kullanicilar/{id}` | `null` | `MiddlewareGroup::WEB` | `UserController::show` |
| `RouteName::AUTH_REGISTER` | `/en/register`, `/tr/kayit` (`POST`) | `null` | `MiddlewareGroup::WEB` | `AuthController::register` |
| `RouteName::AUTH_LOGIN` | `/en/login`, `/tr/giris` (`POST`) | `null` | `MiddlewareGroup::WEB` | `AuthController::login` |
| `RouteName::AUTH_LOGOUT` | `/en/logout`, `/tr/cikis` (`POST`) | `null` | `MiddlewareGroup::WEB` | `AuthController::logout` |
| `MenuRoute::ADMIN_*` (9 routes) | `/en/admin/menus*`, `/tr/yonetim/menuler*` | `null` | `MiddlewareGroup::WEB` | `MenuAdminController` |
| `PagebuilderRoute::ADMIN_*` (12 routes) | `/en/admin/pagebuilder*`, `/tr/yonetim/sayfa-olusturucu*` | `null` | `MiddlewareGroup::WEB` | `PagebuilderAdminController` |
| `ConfessionRoute::{HOME,DETAIL,APPEAL,KVKK,ACTION_*}` (8 routes) | `/en/confessions*`, `/tr/itiraflar*`, `/en/appeal-removal*`, `/tr/itiraz-kaldirma*`, `/en/privacy-kvkk`, `/tr/kvkk-aydinlatma` | `null` | `MiddlewareGroup::WEB` | `ConfessionPageController`, `ConfessionActionController` |
