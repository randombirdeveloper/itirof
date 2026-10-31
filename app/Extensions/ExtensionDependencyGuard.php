<?php

declare(strict_types=1);

namespace App\Extensions;

use App\Contracts\ErrorHandlerInterface;
use App\Contracts\ExtensionRepositoryInterface;
use App\Entities\ExtensionRecord;
use App\Enums\ExtensionStatus;
use App\Enums\LangKey;
use App\Exceptions\ExtensionException;
use App\Repositories\ExtensionRepository;
use Throwable;

final class ExtensionDependencyGuard
{
    public function __construct(
        private readonly ExtensionRepositoryInterface $extensions = new ExtensionRepository(),
        private readonly ExtensionRegistrar $registrar = new ExtensionRegistrar(),
        private readonly ?ErrorHandlerInterface $errorHandler = null,
    ) {}

    public function assertCanInstall(array $manifest): void
    {
        foreach ($this->dependencyNames($manifest) as $depName) {
            if (!is_string($depName)) {
                continue;
            }
            $record = $this->extensions->findByName($depName);
            $status = $record?->status();
            if ($status !== ExtensionStatus::INSTALLED && $status !== ExtensionStatus::ATTACHED) {
                throw new ExtensionException(
                    LangKey::ERROR_EXTENSION_DEPENDENCY,
                    parameters: ['dependency' => $depName],
                );
            }
        }
    }

    public function assertCanAttach(array $manifest): void
    {
        foreach ($this->dependencyNames($manifest) as $depName) {
            if (!is_string($depName)) {
                continue;
            }
            $record = $this->extensions->findByName($depName);
            if ($record?->status() !== ExtensionStatus::ATTACHED) {
                throw new ExtensionException(
                    LangKey::ERROR_EXTENSION_DEPENDENCY,
                    parameters: ['dependency' => $depName],
                );
            }
        }
    }

    public function assertNoAttachedDependents(string $extensionName): void
    {
        $manifests = $this->registrar->discoverManifests();
        foreach ($this->extensions->findAllAttached() as $record) {
            if (!$record instanceof ExtensionRecord || $record->name() === $extensionName) {
                continue;
            }
            $manifest = $this->findManifestForRecord($record->name(), $manifests);
            if ($manifest === null) {
                continue;
            }
            if (in_array($extensionName, $this->dependencyNames($manifest), true)) {
                throw new ExtensionException(
                    LangKey::ERROR_EXTENSION_DEPENDENCY,
                    parameters: [
                        'dependency' => $extensionName,
                        'dependent' => $record->name(),
                    ],
                );
            }
        }
    }

    public function resolveTopologicalOrder(array $rawSelected, array $manifests): array
    {
        $ordered = [];
        $visiting = [];
        $visit = function (string $slug) use (&$visit, &$ordered, &$visiting, $manifests): void {
            if (isset($ordered[$slug]) || isset($visiting[$slug]) || !isset($manifests[$slug]) || !is_array($manifests[$slug])) {
                return;
            }
            $visiting[$slug] = true;
            foreach ($this->dependencyNames($manifests[$slug]) as $depName) {
                if (is_string($depName)) {
                    $visit($this->registrar->resolveSlug($depName));
                }
            }
            unset($visiting[$slug]);
            $ordered[$slug] = true;
        };

        foreach ($rawSelected as $item) {
            if (is_string($item) && preg_match('/^[a-z0-9_-]+$/', $item) === 1 && isset($manifests[$item])) {
                $visit($item);
            }
        }

        $platform = [];
        $site = [];
        foreach (array_keys($ordered) as $slug) {
            $scope = is_array($manifests[$slug] ?? null) && is_string($manifests[$slug]['scope'] ?? null) ? $manifests[$slug]['scope'] : 'site';
            $scope === 'platform' ? $platform[] = $slug : $site[] = $slug;
        }

        return array_merge($platform, $site);
    }

    public function buildCatalogRows(array $manifests, array $entities): array
    {
        $tableCounts = [];
        foreach ($entities as $e) {
            $scope = is_array($e) && is_string($e['scope'] ?? null) ? $e['scope'] : '';
            $tableCounts[$scope] = ($tableCounts[$scope] ?? 0) + 1;
        }

        $rows = [];
        foreach ($manifests as $slug => $manifest) {
            if (!is_string($slug) || !is_array($manifest)) {
                continue;
            }
            $name = is_string($manifest['name'] ?? null) ? $manifest['name'] : $slug;
            $deps = [];
            foreach ($this->dependencyNames($manifest) as $depName) {
                if (is_string($depName)) {
                    $deps[] = $this->registrar->resolveSlug($depName);
                }
            }
            $attached = $this->isAttached($slug, $name);
            $rows[] = [
                'slug' => $slug,
                'name' => $name,
                'version' => is_string($manifest['version'] ?? null) ? $manifest['version'] : '1.0.0',
                'scope' => is_string($manifest['scope'] ?? null) ? $manifest['scope'] : 'site',
                'deps' => $deps,
                'deps_csv' => implode(',', $deps),
                'table_count' => $tableCounts[$slug] ?? 0,
                'attached' => $attached,
                'recommended' => $attached || $slug !== 'example',
            ];
        }

        return $rows;
    }

    private function isAttached(string $slug, string $name): bool
    {
        if ($this->registrar->isAttached($slug)) {
            return true;
        }
        try {
            $record = $this->extensions->findByName($name);

            return $record instanceof ExtensionRecord && $record->status() === ExtensionStatus::ATTACHED;
        } catch (Throwable $exception) {
            $this->errorHandler?->report($exception);

            return false;
        }
    }

    private function findManifestForRecord(string $name, array $discovered): ?array
    {
        foreach ($discovered as $manifest) {
            if (is_array($manifest) && ($manifest['name'] ?? null) === $name) {
                return $manifest;
            }
        }
        try {
            $slug = $this->registrar->resolveSlug($name);

            return $this->registrar->loadManifest($slug);
        } catch (Throwable $exception) {
            $this->errorHandler?->report($exception);

            return null;
        }
    }

    private function dependencyNames(array $manifest): array
    {
        $deps = is_array($manifest['dependencies'] ?? null) ? $manifest['dependencies'] : [];
        $names = [];
        foreach (array_keys($deps) as $depName) {
            if (is_string($depName) && $depName !== '') {
                $names[] = $depName;
            }
        }

        return $names;
    }
}
