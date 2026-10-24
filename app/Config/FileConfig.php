<?php

declare(strict_types=1);

namespace App\Config;

final readonly class FileConfig
{
    public const string APP = 'app';
    public const string BIN = 'bin';
    public const string CONFIG = 'config';
    public const string DATABASE = 'database';
    public const string MIGRATIONS = 'database/migrations';
    public const string SEEDERS = 'database/seeders';
    public const string RESOURCES = 'resources';
    public const string LANG = 'resources/lang';
    public const string VIEWS = 'resources/views';
    public const string THEMES = 'themes';
    public const string EXTENSIONS = 'extensions';
    public const string ASSETS = 'assets';
    public const string ASSETS_SRC = 'assets/src';
    public const string ASSETS_DIST = 'assets/dist';
    public const string PUBLIC_DIR = 'public';
    public const string STORAGE = 'storage';
    public const string STORAGE_LOGS = 'storage/logs';
    public const string STORAGE_CACHE = 'storage/cache';
    public const string STORAGE_UPLOADS = 'storage/uploads';
    public const string TESTS = 'tests';
    public const string DOCKER = 'docker';
    public const string DOCS = 'docs';
    public const string SECRETS = 'secrets';

    private string $resolvedRoot;

    public function __construct(string $rootPath = '')
    {
        $base = $rootPath !== '' ? $rootPath : dirname(__DIR__, 2);
        $real = realpath($base);
        $this->resolvedRoot = $real !== false ? $real : rtrim($base, '/\\');
    }

    public static function rootPath(): string
    {
        $real = realpath(dirname(__DIR__, 2));

        return $real !== false ? $real : dirname(__DIR__, 2);
    }

    public static function resolve(string $directory, string $relativePath = ''): string
    {
        return (new self())->path($directory, $relativePath);
    }

    public function root(): string
    {
        return $this->resolvedRoot;
    }

    public function path(string $directory, string $relativePath = ''): string
    {
        $trimmedDir = trim($directory, '/\\');
        $base = $trimmedDir === ''
            ? $this->resolvedRoot
            : $this->resolvedRoot . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $trimmedDir);

        if ($relativePath === '') {
            return $base;
        }

        $trimmedRel = ltrim($relativePath, '/\\');

        return $base . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $trimmedRel);
    }

    public function allowedRoots(): array
    {
        return [
            $this->path(self::APP),
            $this->path(self::CONFIG),
            $this->path(self::DATABASE),
            $this->path(self::RESOURCES),
            $this->path(self::THEMES),
            $this->path(self::EXTENSIONS),
            $this->path(self::ASSETS),
            $this->path(self::STORAGE),
            $this->path(self::SECRETS),
        ];
    }
}
