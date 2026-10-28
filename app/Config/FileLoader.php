<?php

declare(strict_types=1);

namespace App\Config;

use App\Contracts\FileLoaderInterface;
use App\Enums\LangKey;
use App\Exceptions\FileAccessException;

final readonly class FileLoader implements FileLoaderInterface
{
    private array $allowedRoots;

    public function __construct(
        private FileConfig $fileConfig = new FileConfig(),
    ) {
        $roots = [];
        foreach ($this->fileConfig->allowedRoots() as $allowedRoot) {
            if (is_string($allowedRoot)) {
                $realRoot = realpath($allowedRoot);
                $roots[] = $realRoot !== false ? $realRoot : rtrim($allowedRoot, DIRECTORY_SEPARATOR);
            }
        }
        $this->allowedRoots = $roots;
    }

    public function resolveSafePath(string $path, bool $mustExist = true): string
    {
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

        return $real !== false && is_file($real) && $this->isWithinAllowedRoots($real);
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
    }

    public function appendFile(string $path, string $content): void
    {
        $safeTarget = $this->resolveSafePath($path, false);
        file_put_contents($safeTarget, $content, FILE_APPEND | LOCK_EX);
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
        $raw = $this->readFile($path);
        $decoded = json_decode($raw, true, 64);
        if (!is_array($decoded)) {
            throw new FileAccessException(LangKey::ERROR_CONFIG_INVALID, ['path' => $path]);
        }

        return $decoded;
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
            if (
                $resolvedPath === $normalizedRoot
                || str_starts_with($resolvedPath, $normalizedRoot . DIRECTORY_SEPARATOR)
            ) {
                return true;
            }
        }

        return false;
    }
}
