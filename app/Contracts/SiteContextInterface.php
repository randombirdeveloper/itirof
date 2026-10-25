<?php

declare(strict_types=1);

namespace App\Contracts;

use BackedEnum;

interface SiteContextInterface
{
    public function siteId(): int;

    public function siteKey(): string;

    public function host(): string;

    public function tablePrefix(): string;

    public function cacheNamespace(): string;

    public function uploadSubdir(): string;

    public function isPrimary(): bool;

    public function status(): string;

    public function prefixTable(BackedEnum|string $table): string;

    public function pinGlobalTable(BackedEnum|string ...$tables): void;

    public function isGlobalTable(BackedEnum|string $table): bool;

    public function switchSite(
        int $siteId,
        string $siteKey,
        string $host,
        string $tablePrefix,
        string $cacheNamespace = '',
        string $uploadSubdir = '',
        string $status = 'active',
    ): void;

    public function resetToPrimary(string $host = 'localhost'): void;

    public function withSite(
        int $siteId,
        string $siteKey,
        string $tablePrefix,
        callable $callback,
        string $host = 'localhost',
    ): mixed;
}
