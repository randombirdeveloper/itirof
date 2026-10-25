# Memory — Layer, Enum, Entity, Route & Hook Inventory

## 4. Layer Map

| Layer | Classes |
|---|---|
| Kernel & Console | `Application`, `Container`, `ProviderRegistry`, `ErrorHandler`, `HttpKernel`, `ConsoleKernel`, `Commands/*`, `CoreServiceProvider`, `HttpServiceProvider`, `DatabaseServiceProvider`, `ViewServiceProvider`, `SupportServiceProvider`, `SecurityServiceProvider` |
| Config & Cache | `FileConfig`, `FileLoader`, `EnvironmentLoader`, `ConfigRepository`, `RedisCache`, `FileCache` |
| Http, View, Assets, Hooks & Extensions | `Stream`, `Uri`, `UploadedFile`, `MessageTrait`, `Response`, `ServerRequest`, `HttpFactory`, `RouteDefinition`, `RouteMatch`, `Router`, `MiddlewarePipeline`, `MiddlewareRegistry`, `JsonResponder`, `Translator`, `LocaleResolver`, `TwigRenderer`, `AdminSidebarRenderer`, `AssetLoader`, `HookDispatcher`, `HookContext`, `ManifestValidator`, `ComponentManifestValidator`, `ComponentDefinition`, `PropDefinition`, `ThemeManager`, `ThemeComponentRegistry`, `AdminNavItem`, `AdminNavigationRegistry`, `ExtensionRegistrar`, `ExtensionDependencyGuard`, `ExtensionRuntime`, `ExtensionManager` |
| Database | `ConnectionManager`, `QueryBuilder`, `TableBlueprint`, `SchemaBuilder`, `MigrationRunner`, `SeederRunner` |
| Support & Security | `SupportRegistry`, `Sanitizer`, `LocalizedDate`, `Uploader`, `Seo`, `Slugger`, `Formatter`, `HttpClient`, `RedirectGuard`, `SessionManager`, `CsrfGuard`, `RateLimiter` |
| Controllers | `SystemController`, `UserController`, `AuthController`, `Admin\{AdminDashboardController,AdminExtensionController,AdminThemeController,AdminAccessController}`, `Extensions\Auth\Controllers\AuthPortalController`, `Extensions\Menu\Controllers\MenuAdminController`, `Extensions\Pagebuilder\Controllers\PagebuilderAdminController`, `Extensions\Confession\Controllers\{ConfessionPageController,ConfessionActionController,ConfessionAdminController}` |
| Services | `SystemStatusService`, `UserService`, `Authorizer`, `AuthService`, `PasswordResetService`, `EmailVerificationService`, `AuditLogger`, `ContentScreener`, `Admin\{AdminDashboardService,AdminAccessService}`, `Extensions\Auth\Services\AuthPortalService`, `Extensions\Menu\Services\{MenuTreeService,MenuTreeState,MenuTargetValidator,MenuOptionsSource,MenuRenderer,MenuAdminService}`, `Extensions\Pagebuilder\Services\{PagebuilderPrimitives,PropValueCoercer,NodeTreeValidator,NodeTreeMover,LayoutService,LayoutRenderer,MissingComponentReporter,LayoutEditorService}`, `Extensions\Pagebuilder\Listeners\LayoutSlotListener`, `Extensions\Confession\Services\{ConfessionService,ConfessionAdminService,StoryService,CommentService,ReactionService,AppealService,FaqService,SettingService,CategoryOptionsSource,FaqGroupOptionsSource}`, `Extensions\Confession\Listeners\{ConfessionComponentDataListener,ConfessionReportTargetListener}` |
| Repositories | `BaseRepository`, `UserRepository`, `RoleRepository`, `PermissionRepository`, `ExtensionRepository`, `UserRoleRepository`, `RolePermissionRepository`, `MigrationRepository`, `AuditLogRepository`, `PasswordResetRepository`, `Extensions\Example\Repositories\ExampleItemRepository`, `Extensions\Menu\Repositories\{MenuRepository,MenuItemRepository,MenuItemTranslationRepository}`, `Extensions\Pagebuilder\Repositories\{LayoutRepository,LayoutVersionRepository}`, `Extensions\Confession\Repositories\{SettingRepository,SettingTranslationRepository,CategoryRepository,CategoryTranslationRepository,AuthorRoleRepository,AuthorRoleTranslationRepository,TagRepository,ConfessionRepository,ConfessionTagRepository,CommentRepository,ReactionRepository,AppealRepository,FaqRepository,FaqTranslationRepository,KvkkMatrixRepository,KvkkMatrixTranslationRepository}` |
| Entities | `BaseEntity`, `EntityRelationTrait`, `EntityQuery`, `EntityCollection`, `Relation`, `User`, `Role`, `Permission`, `UserRole`, `RolePermission`, `MigrationRecord`, `AuditLog`, `PasswordResetToken`, `ExtensionRecord`, `Extensions\Example\Entities\ExampleItem`, `Extensions\Menu\Entities\{Menu,MenuItem,MenuItemTranslation}`, `Extensions\Pagebuilder\Entities\{Layout,LayoutVersion}`, `Extensions\Confession\Entities\{Setting,SettingTranslation,Category,CategoryTranslation,AuthorRole,AuthorRoleTranslation,Tag,Confession,ConfessionTag,Comment,Reaction,Appeal,Faq,FaqTranslation,KvkkMatrixRow,KvkkMatrixTranslation}` |
| DTOs & Mappers | `RequestDtoFactory`, `ContentScreeningSubject`, `ContentScreeningResult`, `HealthCheckRequest`, `LoginRequest`, `RegisterUserRequest`, `ShowUserRequest`, `Admin\{ExtensionLifecycleActionRequest,ActivateThemeRequest,UpdateUserStatusRequest,AssignRolePermissionsRequest}`, `AuthStatusResponse`, `ErrorResponse`, `SystemStatusResponse`, `UserResponse`, `AdminActionResponse`, `SystemStatusMapper`, `UserMapper`, `Extensions\Auth\DTO\Request\{PasswordResetLinkRequest,PasswordResetConfirmRequest,VerifyEmailTokenRequest}`, `Extensions\Auth\DTO\Response\AuthPortalResponse`, `Extensions\Menu\DTO\Request\*`, `Extensions\Menu\DTO\Response\MenuAdminActionResponse`, `Extensions\Pagebuilder\DTO\Request\*`, `Extensions\Pagebuilder\DTO\Response\PagebuilderActionResponse`, `Extensions\Confession\DTO\Request\*`, `Extensions\Confession\DTO\Response\ConfessionActionResponse` |

---

## 5. Enum Inventory

| Enum | Cases | Used in |
|---|---|---|
| `LangKey`, `TranslationParam`, `CommandName` | Core translation keys, placeholder parameter names, CLI command names | `Translator`, `ConsoleKernel`, Exceptions, Enums, Views |
| `ViewName`, `ViewKey`, `HookName`, `ScreeningDecision`, `AllowedFileType`, `PropType`, `AdminSidebarState`, `AdminNavGroup`, `AdminPageName` | Core view templates, context keys, hook points (`HookName::{LAYOUT_SLOT,CONTENT_SCREEN}`), content screening outcomes (`allowed`, `flagged`, `rejected`), upload MIME types, component prop types, 3-state sidebar (`expanded`, `icons`, `collapsed`), sidebar nav groups (`overview`, `content`, `extensions`, `access`), canonical admin `pageName`s | `TwigRenderer`, `AdminSidebarRenderer`, `AdminNavigationRegistry`, Admin Controllers, `HookDispatcher`, `ContentScreener`, `Uploader`, `ComponentManifestValidator`, `PropDefinition`, `LayoutRenderer` |
| `CacheKey`, `CacheDriver`, `SessionKey`, `SecurityEvent`, `PermissionKey` | Cache scopes (`CacheKey::COMPONENTS`), cache driver (`redis`, `file`), session keys, security audit events (`SecurityEvent::EXTENSION_ACTION`), RBAC permission keys (`ADMIN_ACCESS`, `EXTENSION_MANAGE`, `THEME_MANAGE`, `ROLE_MANAGE`, `AUDIT_VIEW`) | `RedisCache`, `FileCache`, `SecurityServiceProvider`, `SessionManager`, `CsrfGuard`, `AuditLogger`, `AuthService`, `Authorizer`, Admin Controllers |
| `HttpStatus`, `HttpMethod`, `RouteName`, `RouteParam`, `MiddlewareName`, `MiddlewareGroup`, `RuleName` | Core HTTP and routing enums (including `RouteName::ADMIN_*`) | `app/Http/*`, `app/Middleware/*`, `app/DTO/*`, `app/Controllers/Admin/*` |
| `LogChannel`, `ConfigKey`, `Environment`, `Locale` | Kernel and config enums | `app/Logging/*`, `app/Config/*`, `app/Kernel/*` |
| `TableName`, `EntityMetadataColumn`, `MigrationColumn`, `UserColumn`, `RoleColumn`, `PermissionColumn`, `PivotColumn`, `AuditLogColumn`, `PasswordResetColumn`, `ExtensionColumn`, `ExtensionStatus`, `UserStatus`, `UserRelation`, `RoleRelation`, `RelationType`, `SortDirection`, `SqlOperator` | ORM, Extension, and Database enums | `app/Database/*`, `app/Entities/*`, `app/Repositories/*`, `app/Extensions/*` |
| `ExampleTable`, `ExampleColumn`, `ExampleView`, `ExampleLang`, `AuthRoute`, `AuthLang`, `AuthView`, `MenuTable`, `MenuColumn`, `MenuRelation`, `MenuTargetType`, `MenuOrientation`, `MenuMoveDirection`, `MenuPermission`, `MenuRoute`, `MenuLang`, `MenuHook`, `PagebuilderTable`, `PagebuilderColumn`, `PagebuilderRelation`, `PagebuilderPermission`, `PagebuilderRoute`, `PagebuilderLang`, `PagebuilderPrimitive`, `PagebuilderHook`, `ConfessionTable`, `ConfessionColumn`, `ConfessionRelation`, `ConfessionStatus`, `CommentStatus`, `AppealReason`, `ApplicantType`, `AppealStatus`, `FaqGroup`, `StoryMood`, `PopularPeriod`, `ReactionTargetType`, `ReactionType`, `ConfessionRoute`, `ConfessionPermission`, `ConfessionLang`, `ConfessionHook` | Extension-owned enums for `extensions/example`, `extensions/auth`, `extensions/menu`, `extensions/pagebuilder`, and `extensions/confession` | `extensions/{example,auth,menu,pagebuilder,confession}/src/*` |

---

## 6. Entities and Tables

| Entity | Table | Relations | Eager/Lazy choice |
|---|---|---|---|
| `User` | `TableName::USERS` | `roles` (`belongsToMany` via `UserRole::class`), `audit_logs` (`hasMany`), `password_reset` (`hasOne`) | Eager via `UserRepository::findWithRolesAndPermissions()` (`roles.permissions`) |
| `Role` | `TableName::ROLES` | `permissions` (`belongsToMany` via `RolePermission::class`), `users` (`belongsToMany` via `UserRole::class`) | Eager via `Role::with([...])` |
| `Permission` | `TableName::PERMISSIONS` | — | — |
| `UserRole`, `RolePermission`, `MigrationRecord` | `TableName::{USER_ROLES,ROLE_PERMISSIONS,MIGRATIONS}` | Pivot / migration tracking entities | Direct ORM via `UserRoleRepository`, `RolePermissionRepository`, `MigrationRepository` |
| `AuditLog` | `TableName::AUDIT_LOGS` | `user` (`belongsTo`) | Lazy or eager via `AuditLogRepository` |
| `PasswordResetToken` | `TableName::PASSWORD_RESETS` | `user` (`belongsTo`) | Direct ORM via `PasswordResetRepository` |
| `ExtensionRecord` | `TableName::EXTENSIONS` | — | Direct ORM via `ExtensionRepository` |
| `ExampleItem` | `ExampleTable::ITEMS` | — | Direct ORM via `ExampleItemRepository` |
| `Menu`, `MenuItem`, `MenuItemTranslation` | `MenuTable::{MENUS,MENU_ITEMS,MENU_ITEM_TRANSLATIONS}` | `items` (`hasMany`), `translations` (`hasMany`), `menu`/`parent`/`children` | Eager in 3 queries via `MenuItemRepository::findByMenuIdWithTranslations` |
| `Layout`, `LayoutVersion` | `PagebuilderTable::{LAYOUTS,LAYOUT_VERSIONS}` | `versions` (`hasMany`), `layout` (`belongsTo`) | Direct query / eager |
| `Setting`, `Category`, `AuthorRole`, `Tag`, `Confession`, `Comment`, `Reaction`, `Appeal`, `Faq`, `KvkkMatrixRow` (+ 6 translation/pivot entities) | `ConfessionTable::*` (`16` `cf_*` tables) | `category`, `authorRole`, `tags` (`belongsToMany` via `ConfessionTag::class`), `comments`, `translations` | Eager via `Confession::with([ConfessionRelation::CATEGORY, ConfessionRelation::AUTHOR_ROLE, ConfessionRelation::TAGS])` and 16 repositories |
| `Poll`, `PollTranslation`, `PollOption`, `PollOptionTranslation`, `PollVote` | `PollTable::*` (`5` `pl_*` tables) | `translations` (`hasMany`), `options` (`hasMany`) | Eager via `PollRepository` (`with([PollRelation::TRANSLATIONS, PollRelation::OPTIONS])`) |
| `Announcement`, `AnnouncementTranslation` | `AnnouncementTable::*` (`2` `an_*` tables) | `translations` (`hasMany`) | Eager via `AnnouncementRepository` (`with([AnnouncementRelation::TRANSLATIONS])`) |
| `WordfilterTerm`, `WordfilterSetting`, `WordfilterHit` | `WordfilterTable::*` (`3` `wf_*` tables) | — | Direct ORM via `WordfilterTermRepository`, `WordfilterSettingRepository`, `WordfilterHitRepository` |
| `AimoderationSetting`, `AimoderationVerdict`, `AimoderationUsage` | `AimoderationTable::*` (`3` `am_*` tables) | — | Direct ORM via `AimoderationSettingRepository`, `AimoderationVerdictRepository`, `AimoderationUsageRepository` |
| `ReportCategory`, `ReportCategoryTranslation`, `ReportCase`, `ReportEntry`, `ReportSetting` | `ReportTable::*` (`5` `rp_*` tables) | `translations` (`hasMany`), `entries` (`hasMany`) | Eager via `ReportCategoryRepository` and `ReportCaseRepository` |
| `ShipName`, `ShipPair`, `ShipVote`, `ShipSetting` | `ShipTable::*` (`4` `sh_*` tables) | — | Direct ORM via `ShipNameRepository`, `ShipPairRepository`, `ShipVoteRepository`, `ShipSettingRepository` |
| `FranchiseSite`, `FranchiseApplication`, `FranchiseToken`, `FranchiseSetting` | `FranchiseTable::*` (`4` global unprefixed `fr_*` tables) | — | Direct ORM via `FranchiseSiteRepository`, `FranchiseApplicationRepository`, `FranchiseTokenRepository`, `FranchiseSettingRepository` |

---

## 7. Routes

| Name (enum) | Locales and slugs | Locked locale | Middleware | Controller |
|---|---|---|---|---|
| `RouteName::HEALTH` | `/health` | `null` | `MiddlewareGroup::API` | `SystemController::health` |
| `RouteName::HOME` | `/en/home`, `/tr/anasayfa` | `null` | `MiddlewareGroup::WEB` | `SystemController::home` |
| `RouteName::ABOUT` | `/en/about`, `/tr/hakkimizda` | `null` | `MiddlewareGroup::WEB` | `SystemController::health` |
| `RouteName::USER_PROFILE` | `/en/users/{id}`, `/tr/kullanicilar/{id}` | `null` | `MiddlewareGroup::WEB` | `UserController::show` |
| `RouteName::AUTH_{REGISTER,LOGIN,LOGOUT}` | `/en/{register,login,logout}`, `/tr/{kayit,giris,cikis}` (`POST`) | `null` | `MiddlewareGroup::WEB` | `AuthController` |
| `RouteName::ADMIN_*` (10 routes, `isAdmin: true` under `ADMIN_DIR`) | `/en/admin`, `/en/admin/{extensions,themes,users,roles,audit-logs}*`, `/tr/yonetim`, `/tr/yonetim/{eklentiler,temalar,kullanicilar,roller,denetim-kayitlari}*` | `null` | `MiddlewareGroup::WEB` | `AdminDashboardController`, `AdminExtensionController`, `AdminThemeController`, `AdminAccessController` |
| `AuthRoute::*` (9 routes, when `vendor/auth` attached) | `/en/auth/*`, `/tr/giris*`, `/tr/kayit*`, `/tr/sifremi-unuttum`, `/tr/sifre-sifirla/*`, `/tr/eposta-dogrula`, `/tr/cikis` | `null` | `MiddlewareGroup::WEB` | `AuthPortalController` |
| `MenuRoute::ADMIN_*` (9 routes, `isAdmin: true`) | `/en/admin/menus*`, `/tr/yonetim/menuler*` | `null` | `MiddlewareGroup::WEB` | `MenuAdminController` |
| `PagebuilderRoute::ADMIN_*` (12 routes, `isAdmin: true`) | `/en/admin/pagebuilder*`, `/tr/yonetim/sayfa-olustucu*` | `null` | `MiddlewareGroup::WEB` | `PagebuilderAdminController` |
| `ConfessionRoute::{HOME,SUBMIT,DETAIL,APPEAL,KVKK,ACTION_*,ADMIN_*}` (15 routes; 5 `isAdmin: true`) | `/en/confessions*`, `/tr/itiraflar*`, `/en/write-confession`, `/tr/itiraf-et`, `/en/appeal-removal*`, `/tr/itiraz-kaldirma*`, `/en/privacy-kvkk`, `/tr/kvkk-aydinlatma`, `/en/admin/confessions*`, `/tr/yonetim/itiraflar*` | `null` | `MiddlewareGroup::WEB` | `ConfessionPageController`, `ConfessionActionController`, `ConfessionAdminController` |
| `PollRoute::{VOTE,ADMIN_*}` (5 routes; 4 `isAdmin: true`) | `/en/polls/vote`, `/tr/anketler/oy-ver`, `/en/admin/polls*`, `/tr/yonetim/anketler*` | `null` | `MiddlewareGroup::WEB` | `PollActionController`, `PollAdminController` |
| `AnnouncementRoute::ADMIN_*` (4 routes, `isAdmin: true`) | `/en/admin/announcements*`, `/tr/yonetim/duyurular*` | `null` | `MiddlewareGroup::WEB` | `AnnouncementAdminController` |
| `WordfilterRoute::ADMIN_*` (5 routes, `isAdmin: true`) | `/en/admin/word-filter*`, `/tr/yonetim/yasakli-kelimeler*` | `null` | `MiddlewareGroup::WEB` | `WordfilterAdminController` |
| `AimoderationRoute::ADMIN_*` (3 routes, `isAdmin: true`) | `/en/admin/ai-moderation*`, `/tr/yonetim/yapay-zeka-moderasyonu*` | `null` | `MiddlewareGroup::WEB` | `AimoderationAdminController` |
| `ReportRoute::{SUBMIT,ADMIN_*}` (7 routes; 6 `isAdmin: true`) | `/en/actions/report`, `/tr/islem/bildir`, `/en/admin/reports*`, `/tr/yonetim/raporlar*` | `null` | `MiddlewareGroup::WEB` | `ReportActionController`, `ReportAdminController` |
| `ShipRoute::{INDEX,CREATE,VOTE,ADMIN_*}` (7 routes; 4 `isAdmin: true`) | `/en/ships*`, `/tr/shipler*`, `/en/admin/ships*`, `/tr/yonetim/shipler*` | `null` | `MiddlewareGroup::WEB` | `ShipPageController`, `ShipActionController`, `ShipAdminController` |
| `FranchiseRoute::{DIRECTORY,APPLY,SSO_CONSUME,ADMIN_*}` (10 routes; 7 `isAdmin: true`) | `/en/communities*`, `/tr/topluluklar*`, `/en/admin/franchises*`, `/tr/yonetim/bayilik*` | `null` | `MiddlewareGroup::WEB` | `FranchisePageController`, `FranchiseActionController`, `FranchiseAdminController` |
