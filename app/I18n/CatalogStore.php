<?php

declare(strict_types=1);

namespace App\I18n;

use App\Config\FileConfig;

final class CatalogStore
{
    private const string FILE_NAME = 'i18n_catalogs.json';

    private static array $entries = [];
    private static array $dirty = [];
    private static bool $flushRegistered = false;

    public function __construct(
        private readonly FileConfig $fileConfig = new FileConfig(),
        private readonly int $revalidateSeconds = 60,
    ) {}

    public static function reset(): void
    {
        self::$entries = [];
        self::$dirty = [];
    }

    public function fresh(string $key): ?array
    {
        $entry = $this->lookup($key);

        return $entry !== null && time() - $entry->checked < $this->revalidateSeconds ? $entry->data : null;
    }

    public function matching(string $key, int $stamp): ?array
    {
        $entry = $this->lookup($key);
        if ($entry === null || $entry->stamp !== $stamp) {
            return null;
        }
        $this->store($key, $entry->renewed(time()));

        return $entry->data;
    }

    public function put(string $key, int $stamp, array $data): void
    {
        $this->store($key, new CatalogEntry($stamp, time(), $data));
    }

    private function lookup(string $key): ?CatalogEntry
    {
        return CatalogEntry::tryFrom($this->entries()[$key] ?? null);
    }

    private function store(string $key, CatalogEntry $entry): void
    {
        $path = $this->path();
        $entries = $this->entries();
        $entries[$key] = $entry->toArray();
        self::$entries[$path] = $entries;
        self::$dirty[$path] = true;
        self::registerFlush();
    }

    private function entries(): array
    {
        $path = $this->path();
        $loaded = self::$entries[$path] ?? null;

        return is_array($loaded) ? $loaded : self::$entries[$path] = self::read($path);
    }

    private static function read(string $path): array
    {
        $decoded = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        return is_array($decoded) ? array_filter($decoded, static fn(mixed $raw): bool => CatalogEntry::tryFrom($raw) !== null) : [];
    }

    private static function registerFlush(): void
    {
        if (self::$flushRegistered) {
            return;
        }
        self::$flushRegistered = true;
        register_shutdown_function(static function (): void {
            foreach (array_keys(self::$dirty) as $path) {
                $current = self::$entries[$path] ?? [];
                self::write((string) $path, array_replace(self::read((string) $path), is_array($current) ? $current : []));
            }
            self::$dirty = [];
        });
    }

    private static function write(string $path, array $entries): void
    {
        $directory = dirname($path);
        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }
        $temporary = $path . '.' . bin2hex(random_bytes(4)) . '.tmp';
        file_put_contents($temporary, (string) json_encode($entries), LOCK_EX);
        rename($temporary, $path);
    }

    private function path(): string
    {
        return $this->fileConfig->path(FileConfig::STORAGE_CACHE, self::FILE_NAME);
    }
}
