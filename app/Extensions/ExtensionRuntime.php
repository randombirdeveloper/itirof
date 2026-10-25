<?php

declare(strict_types=1);

namespace App\Extensions;

use App\Contracts\ErrorHandlerInterface;
use App\Contracts\ExtensionRepositoryInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\LoggerFactoryInterface;
use App\Contracts\SiteContextInterface;
use App\Database\SchemaBuilder;
use App\Entities\ExtensionRecord;
use App\Enums\ExtensionStatus;
use App\Enums\HookName;
use App\Enums\LangKey;
use App\Enums\LogChannel;
use App\Enums\TableName;
use App\Exceptions\ExtensionException;
use App\Logging\LoggerFactory;
use App\Repositories\ExtensionRepository;
use Psr\Log\LoggerInterface;
use Throwable;

final class ExtensionRuntime
{
    private array $statuses = [];
    private LoggerInterface $logger;

    public function __construct(
        private readonly ExtensionRegistrar $registrar = new ExtensionRegistrar(),
        private readonly ExtensionRepositoryInterface $extensions = new ExtensionRepository(),
        private readonly SchemaBuilder $schema = new SchemaBuilder(),
        ?LoggerFactoryInterface $loggerFactory = null,
        private readonly ?ErrorHandlerInterface $errorHandler = null,
        private readonly ?HookDispatcherInterface $hooks = null,
        private readonly ?SiteContextInterface $siteContext = null,
    ) {
        $this->logger = ($loggerFactory ?? new LoggerFactory(persistToFile: false))->channel(LogChannel::APP);
    }

    public function bootAttached(): void
    {
        try {
            if (!$this->schema->hasTable(TableName::EXTENSIONS)) {
                return;
            }
            $records = $this->extensions->findAllAttached();
        } catch (Throwable $exception) {
            $this->errorHandler?->report($exception);

            return;
        }

        $entries = [];
        foreach ($records as $record) {
            if (!$record instanceof ExtensionRecord) {
                continue;
            }
            $name = $record->name();
            $slug = $this->registrar->resolveSlug($name);
            if ($this->registrar->isAttached($slug)) {
                $this->statuses[$name] = ExtensionStatus::ATTACHED;
                $this->statuses[$slug] = ExtensionStatus::ATTACHED;
                continue;
            }
            if (($this->statuses[$name] ?? null) === ExtensionStatus::FAILED) {
                continue;
            }
            try {
                $manifest = $this->registrar->loadManifest($slug);
                $manifestName = is_string($manifest['name'] ?? null) ? $manifest['name'] : $name;
                $entries[$manifestName] = [
                    'slug' => $slug,
                    'name' => $manifestName,
                    'manifest' => $manifest,
                ];
            } catch (Throwable $exception) {
                $this->markFailed($name, $slug, $exception);
            }
        }

        $sorted = $this->sortByDependencies($entries);
        $platformEntries = [];
        $siteEntries = [];
        foreach ($sorted as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $scope = is_array($entry['manifest'] ?? null) && is_string($entry['manifest']['scope'] ?? null)
                ? $entry['manifest']['scope']
                : 'site';
            if ($scope === 'platform') {
                $platformEntries[] = $entry;
            } else {
                $siteEntries[] = $entry;
            }
        }

        foreach ($platformEntries as $entry) {
            $this->bootEntry($entry);
        }

        if ($platformEntries !== [] && $this->hooks !== null) {
            $host = is_string($_SERVER['HTTP_HOST'] ?? null) ? $_SERVER['HTTP_HOST'] : 'localhost';
            $cleanHost = strtolower((string) preg_replace('/:\d+$/', '', trim($host)));
            $this->hooks->filter(HookName::SITE_RESOLVE, [
                'host' => $cleanHost !== '' ? $cleanHost : 'localhost',
                'site_context' => $this->siteContext,
            ]);
        }

        foreach ($siteEntries as $entry) {
            $this->bootEntry($entry);
        }
    }

    public function status(string $nameOrSlug): ?ExtensionStatus
    {
        $val = $this->statuses[$nameOrSlug] ?? null;

        return $val instanceof ExtensionStatus ? $val : null;
    }

    public function isFailed(string $nameOrSlug): bool
    {
        return ($this->statuses[$nameOrSlug] ?? null) === ExtensionStatus::FAILED;
    }

    public function failed(): array
    {
        $failed = [];
        foreach ($this->statuses as $key => $status) {
            if ($status === ExtensionStatus::FAILED) {
                $failed[$key] = $status;
            }
        }

        return $failed;
    }

    private function bootEntry(array $entry): void
    {
        $slug = is_string($entry['slug'] ?? null) ? $entry['slug'] : '';
        $name = is_string($entry['name'] ?? null) ? $entry['name'] : $slug;
        $manifest = is_array($entry['manifest'] ?? null) ? $entry['manifest'] : [];

        $deps = is_array($manifest['dependencies'] ?? null) ? array_keys($manifest['dependencies']) : [];
        foreach ($deps as $depName) {
            if (!is_string($depName)) {
                continue;
            }
            if (($this->statuses[$depName] ?? null) !== ExtensionStatus::ATTACHED) {
                $this->markFailed(
                    $name,
                    $slug,
                    new ExtensionException(LangKey::ERROR_EXTENSION_DEPENDENCY, parameters: ['dependency' => $depName]),
                );

                return;
            }
        }

        try {
            $this->registrar->attach($slug, $manifest);
            $this->statuses[$name] = ExtensionStatus::ATTACHED;
            $this->statuses[$slug] = ExtensionStatus::ATTACHED;
        } catch (Throwable $exception) {
            try {
                $this->registrar->detach($slug, $manifest);
            } catch (Throwable $detachException) {
                $this->errorHandler?->report($detachException);
            }
            $this->markFailed($name, $slug, $exception);
        }
    }

    private function sortByDependencies(array $entries): array
    {
        $state = [];
        $sorted = [];

        $visit = function (string $name) use (&$visit, &$state, &$sorted, $entries): void {
            $current = $state[$name] ?? 0;
            $entry = $entries[$name] ?? null;
            if ($current === 2 || !is_array($entry)) {
                return;
            }
            if ($current === 1) {
                $slug = is_string($entry['slug'] ?? null) ? $entry['slug'] : $name;
                $this->markFailed($name, $slug, new ExtensionException(LangKey::ERROR_EXTENSION_DEPENDENCY));
                $state[$name] = 2;

                return;
            }

            $state[$name] = 1;
            $manifest = is_array($entry['manifest'] ?? null) ? $entry['manifest'] : [];
            $deps = is_array($manifest['dependencies'] ?? null) ? array_keys($manifest['dependencies']) : [];

            foreach ($deps as $depName) {
                if (is_string($depName) && isset($entries[$depName])) {
                    $visit($depName);
                }
            }

            $state[$name] = 2;
            if (!$this->isFailed($name)) {
                $sorted[] = $entry;
            }
        };

        foreach (array_keys($entries) as $name) {
            if (is_string($name)) {
                $visit($name);
            }
        }

        return $sorted;
    }

    private function markFailed(string $name, string $slug, Throwable $exception): void
    {
        $this->errorHandler?->report($exception);
        $this->statuses[$name] = ExtensionStatus::FAILED;
        $this->statuses[$slug] = ExtensionStatus::FAILED;
        $this->logger->error(LangKey::LOG_EXTENSION_BOOT_FAILED->value, [
            'extension' => $name,
            'slug' => $slug,
            'error' => $exception->getMessage(),
        ]);
    }
}
