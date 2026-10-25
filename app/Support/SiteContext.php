<?php

declare(strict_types=1);

namespace App\Support;

use App\Contracts\SiteContextInterface;
use App\Enums\TableName;
use BackedEnum;

final class SiteContext implements SiteContextInterface
{
    private int $siteId = 0;
    private string $siteKey = 'default';
    private string $host = 'localhost';
    private string $tablePrefix = '';
    private string $cacheNamespace = 'default';
    private string $uploadSubdir = '';
    private string $status = 'active';
    private array $globalTables = [
        'sqlite_master' => true,
        'information_schema.TABLES' => true,
        TableName::EXTENSIONS->value => true,
    ];

    public function siteId(): int
    {
        return $this->siteId;
    }

    public function siteKey(): string
    {
        return $this->siteKey;
    }

    public function host(): string
    {
        return $this->host;
    }

    public function tablePrefix(): string
    {
        return $this->tablePrefix;
    }

    public function cacheNamespace(): string
    {
        return $this->cacheNamespace;
    }

    public function uploadSubdir(): string
    {
        return $this->uploadSubdir;
    }

    public function isPrimary(): bool
    {
        return $this->siteId === 0 && $this->tablePrefix === '';
    }

    public function status(): string
    {
        return $this->status;
    }

    public function prefixTable(BackedEnum|string $table): string
    {
        $raw = $table instanceof BackedEnum ? (string) $table->value : $table;
        if ($this->tablePrefix === '' || $this->isGlobalTable($raw) || str_starts_with($raw, $this->tablePrefix)) {
            return $raw;
        }

        return $this->tablePrefix . $raw;
    }

    public function pinGlobalTable(BackedEnum|string ...$tables): void
    {
        foreach ($tables as $table) {
            $raw = $table instanceof BackedEnum ? (string) $table->value : $table;
            if ($raw !== '') {
                $this->globalTables[$raw] = true;
            }
        }
    }

    public function isGlobalTable(BackedEnum|string $table): bool
    {
        $raw = $table instanceof BackedEnum ? (string) $table->value : $table;

        return isset($this->globalTables[$raw]);
    }

    public function switchSite(
        int $siteId,
        string $siteKey,
        string $host,
        string $tablePrefix,
        string $cacheNamespace = '',
        string $uploadSubdir = '',
        string $status = 'active',
    ): void {
        $this->siteId = max(0, $siteId);
        $this->siteKey = $siteKey !== '' ? $siteKey : 'default';
        $this->host = strtolower(trim($host)) !== '' ? strtolower(trim($host)) : 'localhost';
        $this->tablePrefix = (string) preg_replace('/[^a-zA-Z0-9_]/', '', $tablePrefix);
        $this->cacheNamespace = $cacheNamespace !== ''
            ? (string) preg_replace('/[^a-zA-Z0-9_-]/', '_', $cacheNamespace)
            : ($this->siteId > 0 ? 'site_' . $this->siteId : 'default');
        $this->uploadSubdir = trim($uploadSubdir !== '' ? $uploadSubdir : ($this->siteId > 0 ? 'sites/' . $this->siteId : ''), '/');
        $this->status = $status !== '' ? $status : 'active';
    }

    public function resetToPrimary(string $host = 'localhost'): void
    {
        $this->siteId = 0;
        $this->siteKey = 'default';
        $this->host = strtolower(trim($host)) !== '' ? strtolower(trim($host)) : 'localhost';
        $this->tablePrefix = '';
        $this->cacheNamespace = 'default';
        $this->uploadSubdir = '';
        $this->status = 'active';
    }

    public function withSite(
        int $siteId,
        string $siteKey,
        string $tablePrefix,
        callable $callback,
        string $host = 'localhost',
    ): mixed {
        $prev = [
            $this->siteId,
            $this->siteKey,
            $this->host,
            $this->tablePrefix,
            $this->cacheNamespace,
            $this->uploadSubdir,
            $this->status,
        ];

        $this->switchSite($siteId, $siteKey, $host, $tablePrefix);

        try {
            return $callback($this);
        } finally {
            [$this->siteId, $this->siteKey, $this->host, $this->tablePrefix, $this->cacheNamespace, $this->uploadSubdir, $this->status] = $prev;
        }
    }
}
