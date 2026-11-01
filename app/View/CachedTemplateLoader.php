<?php

declare(strict_types=1);

namespace App\View;

use App\Cache\RevalidatingStore;
use App\Config\FileConfig;
use Twig\Loader\FilesystemLoader;

final class CachedTemplateLoader extends FilesystemLoader
{
    private const int MAP_TTL_SECONDS = 3600;

    private array $map = [];
    private bool $dirty = false;

    public function __construct(
        array $paths,
        private readonly string $mapFile,
        private readonly string $pathKey,
        private readonly ?RevalidatingStore $freshness = null,
    ) {
        parent::__construct([], FileConfig::rootPath());
        $this->paths[self::MAIN_NAMESPACE] = array_values(array_filter($paths, 'is_string'));
        $this->map = $this->loadMap();
    }

    public function isFresh(string $name, int $time): bool
    {
        $key = $this->pathKey . '|' . $name;
        if ($this->freshness?->fresh($key) !== null) {
            return true;
        }
        if (!parent::isFresh($name, $time)) {
            return false;
        }
        $this->freshness?->put($key, 0, []);

        return true;
    }

    protected function findTemplate(string $name, bool $throw = true): ?string
    {
        if (isset($this->map[$name]) && is_string($this->map[$name])) {
            return $this->map[$name];
        }
        $found = parent::findTemplate($name, $throw);
        if ($found !== null && $this->mapFile !== '') {
            $this->map[$name] = $found;
            $this->scheduleMapWrite();
        }

        return $found;
    }

    private function loadMap(): array
    {
        if ($this->mapFile === '' || !is_file($this->mapFile) || time() - (int) filemtime($this->mapFile) >= self::MAP_TTL_SECONDS) {
            return [];
        }
        $decoded = json_decode((string) file_get_contents($this->mapFile), true);

        return is_array($decoded) && is_array($decoded[$this->pathKey] ?? null) ? $decoded[$this->pathKey] : [];
    }

    private function scheduleMapWrite(): void
    {
        if ($this->dirty) {
            return;
        }
        $this->dirty = true;
        register_shutdown_function(function (): void {
            $decoded = is_file($this->mapFile) ? json_decode((string) file_get_contents($this->mapFile), true) : [];
            $all = is_array($decoded) ? $decoded : [];
            $all[$this->pathKey] = $this->map;
            file_put_contents($this->mapFile, (string) json_encode($all), LOCK_EX);
        });
    }
}
