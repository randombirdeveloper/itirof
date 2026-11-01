<?php

declare(strict_types=1);

namespace App\Services;

use App\Cache\FileCache;
use App\Config\ConfigRepository;
use App\Config\EnvironmentLoader;
use App\Config\FileConfig;
use App\Config\FileLoader;
use App\Contracts\AuditLoggerInterface;
use App\Contracts\AuthorizerInterface;
use App\Contracts\AuthServiceInterface;
use App\Contracts\CacheStoreInterface;
use App\Contracts\ConfigInterface;
use App\Contracts\ErrorHandlerInterface;
use App\Contracts\FileLoaderInterface;
use App\Contracts\PermissionRepositoryInterface;
use App\Contracts\RoleRepositoryInterface;
use App\Contracts\ThemePreferenceServiceInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\UserRepositoryInterface;
use App\Database\EntitySchemaSynchronizer;
use App\Database\SeederRunner;
use App\DTO\Request\Admin\UpdateThemeSettingsRequest;
use App\DTO\Request\InstallPlatformRequest;
use App\DTO\Response\InstallStatusResponse;
use App\Entities\Permission;
use App\Entities\Role;
use App\Entities\User;
use App\Enums\InstallStep;
use App\Enums\LangKey;
use App\Enums\Locale;
use App\Enums\PermissionColumn;
use App\Enums\PermissionKey;
use App\Enums\RoleColumn;
use App\Enums\SecurityEvent;
use App\Enums\UserColumn;
use App\Enums\UserStatus;
use App\Exceptions\AuthorizationException;
use App\Extensions\ExtensionDependencyGuard;
use App\Extensions\ExtensionManager;
use App\Extensions\ExtensionRegistrar;
use App\Extensions\ThemeManager;
use App\I18n\Translator;
use App\Repositories\PermissionRepository;
use App\Repositories\RoleRepository;
use App\Repositories\UserRepository;
use Throwable;

final readonly class InstallService
{
    private const string LOCK_FILE = 'installed.json';

    public function __construct(
        private ConfigInterface $config = new ConfigRepository(),
        private FileConfig $fileConfig = new FileConfig(),
        private FileLoaderInterface $fileLoader = new FileLoader(),
        private EnvironmentLoader $envLoader = new EnvironmentLoader(),
        private EntitySchemaSynchronizer $entitySynchronizer = new EntitySchemaSynchronizer(),
        private ExtensionRegistrar $registrar = new ExtensionRegistrar(),
        private ExtensionDependencyGuard $dependencyGuard = new ExtensionDependencyGuard(),
        private ExtensionManager $extensionManager = new ExtensionManager(),
        private SeederRunner $seederRunner = new SeederRunner(),
        private ThemeManager $themeManager = new ThemeManager(),
        private ThemePreferenceServiceInterface $themePreferences = new ThemePreferenceService(),
        private UserRepositoryInterface $users = new UserRepository(),
        private RoleRepositoryInterface $roles = new RoleRepository(),
        private PermissionRepositoryInterface $permissions = new PermissionRepository(),
        private TranslatorInterface $translator = new Translator(),
        private AuditLoggerInterface $audit = new AuditLogger(),
        private CacheStoreInterface $cache = new FileCache(),
        private ?AuthServiceInterface $auth = null,
        private ?AuthorizerInterface $authorizer = null,
        private ?ErrorHandlerInterface $errorHandler = null,
    ) {}

    public function isInstalled(): bool
    {
        if ($this->fileLoader->exists($this->lockFilePath())) {
            return $this->safeUserCount() > 0;
        }

        if ($this->safeUserCount() > 0) {
            $firstUser = null;
            try {
                $firstUser = $this->users->findById(1);
            } catch (Throwable $exception) {
                $this->errorHandler?->report($exception);
            }
            $email = $firstUser?->email() ?? 'admin@system.local';
            $this->writeInstallLock([], $email);

            return true;
        }

        return false;
    }

    public function wizardViewData(Locale $locale = Locale::TR): array
    {
        $manifests = $this->registrar->discoverManifests();
        $entities = $this->entitySynchronizer->discoverAllEntities($manifests);
        $checks = $this->envLoader->systemChecks();
        $themes = $this->buildThemeCatalog();

        return [
            'is_installed' => $this->isInstalled(),
            'steps' => array_map(fn(InstallStep $s): array => [
                'key' => $s->value,
                'number' => $s->stepNumber(),
                'icon' => $s->icon(),
                'label' => $this->translator->get($s->label(), [], $locale),
            ], InstallStep::cases()),
            'checks' => $checks,
            'passed_checks_count' => count(array_filter($checks, static fn(mixed $c): bool => is_array($c) && (bool) ($c['ok'] ?? false))),
            'total_checks_count' => count($checks),
            'extensions' => $this->dependencyGuard->buildCatalogRows($manifests, $entities),
            'entities' => $entities,
            'entities_count' => count($entities),
            'ready_tables_count' => count(array_filter($entities, static fn(mixed $e): bool => is_array($e) && (bool) ($e['exists'] ?? false))),
            'public_themes' => $themes['public'],
            'admin_themes' => $themes['admin'],
            'active_theme' => $this->themeManager->activeTheme(),
            'active_admin_theme' => $this->themeManager->activeAdminTheme(),
            'theme_defaults' => $this->themePreferences->defaults(),
            'theme_options' => $this->themePreferences->optionsForAdmin(),
            'env_defaults' => $this->envLoader->installEnvDefaults($this->config),
        ];
    }

    public function executeInstall(InstallPlatformRequest $request, ?string $ipAddress = null): InstallStatusResponse
    {
        $this->assertCanExecuteInstall();
        $this->envLoader->persistInstallConfig($this->config, $request);

        $tablesCreated = $this->entitySynchronizer->synchronizeCore();
        $manifests = $this->registrar->discoverManifests();
        $attachedSlugs = [];
        foreach ($this->dependencyGuard->resolveTopologicalOrder($request->extensions, $manifests) as $slug) {
            if (!is_string($slug) || !isset($manifests[$slug]) || !is_array($manifests[$slug])) {
                continue;
            }
            $this->extensionManager->install($slug);
            $tablesCreated = array_merge($tablesCreated, $this->entitySynchronizer->synchronizeExtension($slug, $manifests[$slug]));
            $this->extensionManager->attach($slug);
            $attachedSlugs[] = $slug;
        }

        $seeded = $request->seed_database ? $this->seederRunner->run() : [];
        $adminUser = $this->provisionAdministrator($request);
        $this->applyThemeConfiguration($request, $ipAddress);
        $this->writeInstallLock($attachedSlugs, $adminUser->email());
        $this->cache->clear();

        $uniqueTables = count(array_flip(array_filter($tablesCreated, 'is_string')));
        $this->audit->record(SecurityEvent::EXTENSION_ACTION, $adminUser->id(), [
            'action' => 'platform.install',
            'tables' => $uniqueTables,
            'extensions' => $attachedSlugs,
        ], $ipAddress);

        return new InstallStatusResponse(
            true,
            $uniqueTables,
            $attachedSlugs,
            count($seeded),
            $adminUser->email(),
            $this->themeManager->activeTheme(),
            $this->themeManager->activeAdminTheme(),
        );
    }

    private function assertCanExecuteInstall(): void
    {
        if (!$this->isInstalled()) {
            return;
        }
        $actorId = $this->auth?->currentUser()?->id();
        if ($actorId === null || ($this->authorizer !== null && !$this->authorizer->can($actorId, PermissionKey::EXTENSION_MANAGE))) {
            throw new AuthorizationException(LangKey::ERROR_INSTALL_LOCKED);
        }
    }

    private function provisionAdministrator(InstallPlatformRequest $request): User
    {
        $adminRole = $this->roles->findBySlug('admin') ?? $this->roles->save((new Role())->fill([
            RoleColumn::SLUG->value => 'admin',
            RoleColumn::NAME_KEY->value => LangKey::COMMON_STATUS_OK->value,
        ]));
        foreach (PermissionKey::cases() as $permKey) {
            if ($this->permissions->findByKey($permKey->value) === null) {
                $this->permissions->save((new Permission())->fill([
                    PermissionColumn::KEY_NAME->value => $permKey->value,
                    PermissionColumn::EXTENSION->value => null,
                ]));
            }
        }
        foreach ($this->permissions->findAllOrdered() as $perm) {
            if ($perm instanceof Permission && $adminRole->id() !== null && $perm->id() !== null) {
                $this->roles->grantPermission($adminRole->id(), $perm->id());
            }
        }

        $hash = $this->auth !== null
            ? $this->auth->hashPassword($request->admin_password)
            : password_hash($request->admin_password, PASSWORD_ARGON2ID, ['memory_cost' => 19456, 'time_cost' => 2, 'threads' => 1]);
        $email = trim($request->admin_email);
        $user = $this->users->save(($this->users->findByEmail($email) ?? new User())->fill([
            UserColumn::NAME->value => trim($request->admin_name),
            UserColumn::EMAIL->value => $email,
            UserColumn::PASSWORD_HASH->value => $hash,
            UserColumn::STATUS->value => UserStatus::ACTIVE,
            UserColumn::LOCALE->value => $request->admin_locale,
        ]));
        if ($user->id() !== null && $adminRole->id() !== null) {
            $this->users->assignRole($user->id(), $adminRole->id());
        }

        return $user;
    }

    private function applyThemeConfiguration(InstallPlatformRequest $request, ?string $ipAddress): void
    {
        $discovered = $this->themeManager->discoverThemes();
        if (isset($discovered[$request->active_theme])) {
            $this->themeManager->activate($request->active_theme);
        }
        if (isset($discovered[$request->admin_theme])) {
            $this->themeManager->activateAdmin($request->admin_theme);
        }
        $this->themePreferences->updateDefaults(new UpdateThemeSettingsRequest(
            $request->theme_mode,
            $request->theme_accent,
            $request->theme_font,
            $request->theme_nav,
            $request->theme_columns,
        ), $ipAddress);
    }

    private function buildThemeCatalog(): array
    {
        $public = [];
        $admin = [];
        foreach ($this->themeManager->discoverThemes() as $slug => $manifest) {
            if (is_string($slug) && is_array($manifest)) {
                $label = $slug . ' (' . (is_string($manifest['name'] ?? null) ? $manifest['name'] : $slug) . ')';
                str_starts_with($slug, 'admin') ? $admin[$slug] = $label : $public[$slug] = $label;
            }
        }

        return ['public' => $public, 'admin' => $admin];
    }

    private function safeUserCount(): int
    {
        try {
            return $this->users->count();
        } catch (Throwable $exception) {
            $this->errorHandler?->report($exception);

            return 0;
        }
    }

    private function lockFilePath(): string
    {
        return $this->fileConfig->path(FileConfig::STORAGE_CACHE, self::LOCK_FILE);
    }

    private function writeInstallLock(array $extensions, string $adminEmail): void
    {
        $path = $this->lockFilePath();
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        file_put_contents($path, (string) json_encode(['installed' => true, 'admin' => $adminEmail, 'extensions' => $extensions, 'installed_at' => gmdate(DATE_ATOM)]), LOCK_EX);
    }
}
