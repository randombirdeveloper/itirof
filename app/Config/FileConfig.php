<?php

declare(strict_types=1);

namespace App\Config;

final class FileConfig
{
    private static ?string $defaultRootPath = null;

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
    public const string PUBLIC_ASSETS_DIST = 'public/assets/dist';
    public const string STORAGE = 'storage';
    public const string STORAGE_LOGS = 'storage/logs';
    public const string STORAGE_CACHE = 'storage/cache';
    public const string STORAGE_CACHE_STORE = 'storage/cache/store';
    public const string STORAGE_CACHE_TOOLS = 'storage/cache/tools';
    public const string STORAGE_UPLOADS = 'storage/uploads';
    public const string UPLOAD_DIR = self::STORAGE_UPLOADS;
    public const string ADMIN_DIR = 'admin';
    public const string SITE_URL = 'http://localhost:8081';
    public const string ASSETS_URL = self::SITE_URL . '/' . self::ASSETS_DIST;
    public const string UPLOADS_URL = self::SITE_URL . '/uploads';
    public const string BUNDLE_THEME_CSS = 'bundle-theme.min.css';
    public const string BUNDLE_ADMIN_CSS = 'bundle-admin.min.css';
    public const string BUNDLE_APP_CSS = 'bundle-app.min.css';
    public const string BUNDLE_THEME_JS = 'bundle-theme.min.js';
    public const string BUNDLE_ADMIN_JS = 'bundle-admin.min.js';
    public const string BUNDLE_APP_JS = 'bundle-app.min.js';
    public const string CACHE_FILE_I18N = 'i18n_catalogs.json';
    public const string CACHE_FILE_TWIG_FRESHNESS = 'twig_freshness.json';
    public const string TESTS = 'tests';
    public const string DOCKER = 'docker';
    public const string DEPLOY = 'deploy';
    public const string DEPLOY_HOSTING = 'deploy/hosting';
    public const string DOCS = 'docs';
    public const string SECRETS = 'secrets';
    public const string ENV_FILE = '.env';

    private readonly string $resolvedRoot;

    public function __construct(string $rootPath = '')
    {
        if ($rootPath === '') {
            $this->resolvedRoot = self::rootPath();

            return;
        }
        $real = realpath($rootPath);
        $this->resolvedRoot = $real !== false ? $real : rtrim($rootPath, '/\\');
    }

    public static function rootPath(): string
    {
        $envBase = $_ENV['APP_BASE_PATH'] ?? $_SERVER['APP_BASE_PATH'] ?? getenv('APP_BASE_PATH');
        if (is_string($envBase) && trim($envBase) !== '') {
            $candidate = rtrim(trim($envBase), '/\\');
            $real = realpath($candidate);

            return $real !== false ? $real : $candidate;
        }
        if (self::$defaultRootPath !== null) {
            return self::$defaultRootPath;
        }
        $candidate = dirname(__DIR__, 2);
        $real = realpath($candidate);

        return self::$defaultRootPath = ($real !== false ? $real : $candidate);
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
            $this->path(self::PUBLIC_ASSETS_DIST),
            $this->path(self::STORAGE),
            $this->path(self::SECRETS),
            $this->path(self::ENV_FILE),
        ];
    }
}
