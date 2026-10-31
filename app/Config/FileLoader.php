<?php

declare(strict_types=1);

namespace App\Config;

use App\Contracts\FileLoaderInterface;
use App\Enums\LangKey;
use App\Exceptions\FileAccessException;

final class FileLoader implements FileLoaderInterface
{
    private static array $rootsCache = [];
    private static array $safePaths = [];
    private static array $existsMap = [];
    private static array $jsonMap = [];
    private static bool $diskLoaded = false;
    private static bool $diskDirty = false;
    private readonly array $allowedRoots;
    private readonly bool $useDisk;

    public function __construct(
        private readonly FileConfig $fileConfig = new FileConfig(),
    ) {
        $rootKey = $this->fileConfig->root();
        $isDefaultRoot = $rootKey === FileConfig::rootPath();
        $this->useDisk = $isDefaultRoot && ($_ENV['APP_ENV'] ?? $_SERVER['APP_ENV'] ?? getenv('APP_ENV')) !== 'testing';
        if ($this->useDisk && !self::$diskLoaded) {
            $this->loadDiskCache();
        }
        if ($isDefaultRoot && isset(self::$rootsCache[$rootKey]) && is_array(self::$rootsCache[$rootKey])) {
            $this->allowedRoots = self::$rootsCache[$rootKey];

            return;
        }
        $roots = [];
        foreach ($this->fileConfig->allowedRoots() as $allowedRoot) {
            if (is_string($allowedRoot)) {
                $realRoot = realpath($allowedRoot);
                $roots[] = $realRoot !== false ? $realRoot : rtrim($allowedRoot, DIRECTORY_SEPARATOR);
            }
        }
        $this->allowedRoots = $roots;
        if ($isDefaultRoot) {
            self::$rootsCache[$rootKey] = $roots;
        }
    }

    public function resolveSafePath(string $path, bool $mustExist = true): string
    {
        if ($mustExist && $this->useDisk && isset(self::$safePaths[$path]) && is_string(self::$safePaths[$path])) {
            return self::$safePaths[$path];
        }
        if ($path === '' || str_contains($path, "\0")) {
            throw new FileAccessException(LangKey::ERROR_FILE_OUTSIDE_ROOT, ['path' => $path]);
        }

        $segments = explode('/', str_replace('\\', '/', $path));
        if (in_array('..', $segments, true)) {
            throw new FileAccessException(LangKey::ERROR_FILE_OUTSIDE_ROOT, ['path' => $path]);
        }

        $candidate = str_starts_with($path, DIRECTORY_SEPARATOR)
            ? $path
            : $this->fileConfig->root() . DIRECTORY_SEPARATOR . ltrim($path, '/\\');

        if ($mustExist) {
            $real = realpath($candidate);
            if ($real === false || !is_file($real)) {
                throw new FileAccessException(LangKey::ERROR_FILE_NOT_FOUND, ['path' => $path]);
            }
            $this->assertWithinAllowedRoots($real);
            if ($this->useDisk) {
                self::$safePaths[$path] = $real;
                self::$existsMap[$path] = true;
                $this->saveDiskCache();
            }

            return $real;
        }

        $parentDir = dirname($candidate);
        if (!is_dir($parentDir)) {
            mkdir($parentDir, 0775, true);
        }

        $realParent = realpath($parentDir);
        if ($realParent === false) {
            throw new FileAccessException(LangKey::ERROR_FILE_OUTSIDE_ROOT, ['path' => $path]);
        }

        $target = $realParent . DIRECTORY_SEPARATOR . basename($candidate);
        if (is_link($target)) {
            throw new FileAccessException(LangKey::ERROR_FILE_OUTSIDE_ROOT, ['path' => $path]);
        }
        $this->assertWithinAllowedRoots($target);

        return $target;
    }

    public function exists(string $path): bool
    {
        if ($this->useDisk && array_key_exists($path, self::$existsMap) && is_bool(self::$existsMap[$path])) {
            return self::$existsMap[$path];
        }
        if ($path === '' || str_contains($path, "\0")) {
            return false;
        }
        $segments = explode('/', str_replace('\\', '/', $path));
        if (in_array('..', $segments, true)) {
            return false;
        }
        $candidate = str_starts_with($path, DIRECTORY_SEPARATOR)
            ? $path
            : $this->fileConfig->root() . DIRECTORY_SEPARATOR . ltrim($path, '/\\');
        $real = realpath($candidate);
        $found = $real !== false && is_file($real) && $this->isWithinAllowedRoots($real);
        if ($this->useDisk) {
            self::$existsMap[$path] = $found;
            if ($found) {
                self::$safePaths[$path] = $real;
            }
            $this->saveDiskCache();
        }

        return $found;
    }

    public function readFile(string $path): string
    {
        $realPath = $this->resolveSafePath($path, true);
        $content = file_get_contents($realPath);
        if ($content === false) {
            throw new FileAccessException(LangKey::ERROR_FILE_NOT_FOUND, ['path' => $path]);
        }

        return $content;
    }

    public function writeFile(string $path, string $content): void
    {
        $safeTarget = $this->resolveSafePath($path, false);
        file_put_contents($safeTarget, $content, LOCK_EX);
        unset(self::$existsMap[$path], self::$existsMap[$safeTarget], self::$jsonMap[$path], self::$jsonMap[$safeTarget]);
    }

    public function appendFile(string $path, string $content): void
    {
        $safeTarget = $this->resolveSafePath($path, false);
        file_put_contents($safeTarget, $content, FILE_APPEND | LOCK_EX);
        unset(self::$existsMap[$path], self::$existsMap[$safeTarget], self::$jsonMap[$path], self::$jsonMap[$safeTarget]);
    }

    public function loadPhpArray(string $path): array
    {
        $loaded = $this->loadPhpValue($path);
        if (!is_array($loaded)) {
            throw new FileAccessException(LangKey::ERROR_FILE_NOT_FOUND, ['path' => $path]);
        }

        return $loaded;
    }

    public function loadPhpValue(string $path): mixed
    {
        $realPath = $this->resolveSafePath($path, true);

        return require $realPath;
    }

    public function loadJson(string $path): array
    {
        if ($this->useDisk && isset(self::$jsonMap[$path]) && is_array(self::$jsonMap[$path])) {
            return self::$jsonMap[$path];
        }
        $raw = $this->readFile($path);
        $decoded = json_decode($raw, true, 64);
        if (!is_array($decoded)) {
            throw new FileAccessException(LangKey::ERROR_CONFIG_INVALID, ['path' => $path]);
        }
        if ($this->useDisk) {
            self::$jsonMap[$path] = $decoded;
            $this->saveDiskCache();
        }

        return $decoded;
    }

    private function loadDiskCache(): void
    {
        self::$diskLoaded = true;
        $file = $this->fileConfig->path(FileConfig::STORAGE_CACHE, 'file_loader.json');
        if (!is_file($file) || (time() - (int) filemtime($file)) >= 3600) {
            return;
        }
        $decoded = json_decode((string) file_get_contents($file), true);
        if (is_array($decoded)) {
            self::$safePaths = is_array($decoded['safe'] ?? null) ? $decoded['safe'] : [];
            self::$existsMap = is_array($decoded['exists'] ?? null) ? $decoded['exists'] : [];
            self::$jsonMap = is_array($decoded['json'] ?? null) ? $decoded['json'] : [];
        }
    }

    private function saveDiskCache(): void
    {
        if (self::$diskDirty) {
            return;
        }
        self::$diskDirty = true;
        $file = $this->fileConfig->path(FileConfig::STORAGE_CACHE, 'file_loader.json');
        register_shutdown_function(static function () use ($file): void {
            if (!is_dir(dirname($file))) {
                mkdir(dirname($file), 0775, true);
            }
            $existing = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
            $safe = (is_array($existing) && is_array($existing['safe'] ?? null)) ? array_replace($existing['safe'], self::$safePaths) : self::$safePaths;
            $exists = (is_array($existing) && is_array($existing['exists'] ?? null)) ? array_replace($existing['exists'], self::$existsMap) : self::$existsMap;
            $json = (is_array($existing) && is_array($existing['json'] ?? null)) ? array_replace($existing['json'], self::$jsonMap) : self::$jsonMap;
            file_put_contents($file, (string) json_encode(['safe' => $safe, 'exists' => $exists, 'json' => $json]), LOCK_EX);
        });
    }

    private function assertWithinAllowedRoots(string $resolvedPath): void
    {
        if (!$this->isWithinAllowedRoots($resolvedPath)) {
            throw new FileAccessException(LangKey::ERROR_FILE_OUTSIDE_ROOT, ['path' => $resolvedPath]);
        }
    }

    private function isWithinAllowedRoots(string $resolvedPath): bool
    {
        foreach ($this->allowedRoots as $normalizedRoot) {
            if (is_string($normalizedRoot) && ($resolvedPath === $normalizedRoot || str_starts_with($resolvedPath, $normalizedRoot . DIRECTORY_SEPARATOR))) {
                return true;
            }
        }

        return false;
    }
}
