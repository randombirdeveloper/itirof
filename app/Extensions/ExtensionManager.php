<?php

declare(strict_types=1);

namespace App\Extensions;

use App\Config\FileConfig;
use App\Contracts\AuditLoggerInterface;
use App\Contracts\AuthorizerInterface;
use App\Contracts\ContainerInterface;
use App\Contracts\ExtensionRepositoryInterface;
use App\Contracts\PermissionRepositoryInterface;
use App\Contracts\RoleRepositoryInterface;
use App\Database\MigrationRunner;
use App\Entities\EntityCollection;
use App\Entities\ExtensionRecord;
use App\Entities\Permission;
use App\Entities\User;
use App\Enums\ExtensionColumn;
use App\Enums\ExtensionStatus;
use App\Enums\LangKey;
use App\Enums\PermissionColumn;
use App\Enums\PermissionKey;
use App\Enums\RoleRelation;
use App\Enums\SecurityEvent;
use App\Exceptions\ExtensionException;
use App\Kernel\Container;
use App\Repositories\ExtensionRepository;
use App\Repositories\PermissionRepository;
use App\Repositories\RoleRepository;
use App\Services\AuditLogger;

final class ExtensionManager
{
    private readonly ExtensionDependencyGuard $guard;

    public function __construct(
        private readonly ContainerInterface $container = new Container(),
        private readonly FileConfig $fileConfig = new FileConfig(),
        private readonly ExtensionRegistrar $registrar = new ExtensionRegistrar(),
        private readonly ExtensionRepositoryInterface $extensions = new ExtensionRepository(),
        private readonly PermissionRepositoryInterface $permissions = new PermissionRepository(),
        private readonly AuditLoggerInterface $audit = new AuditLogger(),
        private readonly ?MigrationRunner $migrationRunner = null,
        ?ExtensionDependencyGuard $dependencyGuard = null,
        private readonly MigrationRunner $fallbackRunner = new MigrationRunner(),
        private readonly RoleRepositoryInterface $roles = new RoleRepository(),
        private readonly ?AuthorizerInterface $authorizer = null,
    ) {
        $this->guard = $dependencyGuard ?? new ExtensionDependencyGuard($this->extensions, $this->registrar);
    }

    public function loadManifest(string $slug): array
    {
        return $this->registrar->loadManifest($slug);
    }

    public function install(string $slug): ExtensionRecord
    {
        $manifest = $this->loadManifest($slug);
        $name = $this->strField($manifest, 'name', $slug);
        $version = $this->strField($manifest, 'version', '1.0.0');

        $this->guard()->assertCanInstall($manifest);
        $this->runMigrations($slug, $manifest, rollback: false);
        $this->syncPermissions($name, $manifest);

        $existing = $this->extensions->findByName($name);
        if ($existing !== null) {
            $existing->set(ExtensionColumn::EXTENSION_VERSION, $version);
            $existing->set(ExtensionColumn::STATUS, ExtensionStatus::INSTALLED);
            $record = $this->extensions->save($existing);
        } else {
            $record = $this->extensions->save(new ExtensionRecord([
                ExtensionColumn::NAME->value => $name,
                ExtensionColumn::EXTENSION_VERSION->value => $version,
                ExtensionColumn::STATUS->value => ExtensionStatus::INSTALLED->value,
            ]));
        }

        $this->audit->record(SecurityEvent::EXTENSION_CHANGED, null, ['extension' => $name, 'action' => 'install']);

        return $record;
    }

    public function attach(string $slug): ExtensionRecord
    {
        $manifest = $this->loadManifest($slug);
        $name = $this->strField($manifest, 'name', $slug);
        $record = $this->requireRecord($name);

        $this->guard()->assertCanAttach($manifest);
        $this->syncPermissions($name, $manifest);
        $this->registrar->attach($slug, $manifest);

        $record->set(ExtensionColumn::STATUS, ExtensionStatus::ATTACHED);
        $saved = $this->extensions->save($record);
        $this->audit->record(SecurityEvent::EXTENSION_CHANGED, null, ['extension' => $name, 'action' => 'attach']);

        return $saved;
    }

    public function detach(string $slug): ExtensionRecord
    {
        $manifest = $this->loadManifest($slug);
        $name = $this->strField($manifest, 'name', $slug);
        $record = $this->requireRecord($name);

        $this->guard()->assertNoAttachedDependents($name);
        $this->registrar->detach($slug, $manifest);

        $record->set(ExtensionColumn::STATUS, ExtensionStatus::DETACHED);
        $saved = $this->extensions->save($record);
        $this->audit->record(SecurityEvent::EXTENSION_CHANGED, null, ['extension' => $name, 'action' => 'detach']);

        return $saved;
    }

    public function uninstall(string $slug): void
    {
        $manifest = $this->loadManifest($slug);
        $name = $this->strField($manifest, 'name', $slug);
        $this->guard()->assertNoAttachedDependents($name);
        $record = $this->extensions->findByName($name);
        if ($record !== null && $record->status() === ExtensionStatus::ATTACHED) {
            $this->detach($slug);
        }

        $this->runMigrations($slug, $manifest, rollback: true);
        $this->permissions->deleteByExtension($name);
        $this->extensions->deleteByName($name);
        $this->audit->record(SecurityEvent::EXTENSION_CHANGED, null, ['extension' => $name, 'action' => 'uninstall']);
    }

    public function update(string $slug): ExtensionRecord
    {
        $manifest = $this->loadManifest($slug);
        $name = $this->strField($manifest, 'name', $slug);
        $record = $this->requireRecord($name);

        $this->runMigrations($slug, $manifest, rollback: false);
        $this->syncPermissions($name, $manifest);
        $record->set(ExtensionColumn::EXTENSION_VERSION, $this->strField($manifest, 'version', '1.0.0'));
        $saved = $this->extensions->save($record);
        $this->audit->record(SecurityEvent::EXTENSION_CHANGED, null, ['extension' => $name, 'action' => 'update']);

        return $saved;
    }

    public function syncExtension(string $slug): ExtensionRecord
    {
        return $this->update($slug);
    }

    private function requireRecord(string $name): ExtensionRecord
    {
        return $this->extensions->findByName($name)
            ?? throw new ExtensionException(LangKey::ERROR_EXTENSION_INVALID, parameters: ['extension' => $name]);
    }

    private function strField(array $manifest, string $key, string $default = ''): string
    {
        return is_string($manifest[$key] ?? null) ? $manifest[$key] : $default;
    }

    private function guard(): ExtensionDependencyGuard
    {
        return $this->guard;
    }

    public function syncPermissions(string $extensionName, array $manifest): void
    {
        $corePerms = array_map(static fn(PermissionKey $k): string => $k->value, PermissionKey::cases());
        $adminRole = $this->roles->findBySlug('admin');
        $adminRoleId = $adminRole?->id();

        foreach (is_array($manifest['permissions'] ?? null) ? $manifest['permissions'] : [] as $permKey) {
            if (!is_string($permKey) || $permKey === '' || in_array($permKey, $corePerms, true)) {
                continue;
            }
            $perm = $this->permissions->findByKey($permKey) ?? $this->permissions->save(new Permission([
                PermissionColumn::KEY_NAME->value => $permKey,
                PermissionColumn::EXTENSION->value => $extensionName,
            ]));
            if ($adminRoleId !== null && $perm->id() !== null) {
                $this->roles->grantPermission($adminRoleId, $perm->id());
            }
        }

        if ($adminRoleId !== null && $this->authorizer !== null) {
            $roleWithUsers = $this->roles->findWithPermissions($adminRoleId);
            $users = $roleWithUsers?->relation(RoleRelation::USERS);
            if ($users instanceof EntityCollection) {
                foreach ($users as $user) {
                    if ($user instanceof User && $user->id() !== null) {
                        $this->authorizer->invalidateUser($user->id());
                    }
                }
            }
        }
    }

    private function runMigrations(string $slug, array $manifest, bool $rollback): void
    {
        $this->registrar->registerAutoloader($slug, $this->strField($manifest, 'namespace'));
        $rel = $this->strField($manifest, 'migrations');
        $dir = $rel !== '' ? $this->fileConfig->path(FileConfig::EXTENSIONS, $slug . '/' . $rel) : '';
        if ($dir !== '' && is_dir($dir)) {
            $runner = $this->migrations();
            $rollback ? $runner->rollback($dir) : $runner->migrate($dir);
        }
    }

    private function migrations(): MigrationRunner
    {
        if ($this->migrationRunner !== null) {
            return $this->migrationRunner;
        }
        $runner = $this->container->has(MigrationRunner::class) ? $this->container->get(MigrationRunner::class) : null;

        return $runner instanceof MigrationRunner ? $runner : $this->fallbackRunner;
    }
}
