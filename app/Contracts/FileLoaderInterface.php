<?php

declare(strict_types=1);

namespace App\Contracts;

interface FileLoaderInterface
{
    public function resolveSafePath(string $path, bool $mustExist = true): string;

    public function exists(string $path): bool;

    public function readFile(string $path): string;

    public function writeFile(string $path, string $content): void;

    public function appendFile(string $path, string $content): void;

    public function loadPhpArray(string $path): array;

    public function loadPhpValue(string $path): mixed;

    public function loadJson(string $path): array;
}
