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
