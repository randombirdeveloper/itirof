<?php

declare(strict_types=1);

namespace App\Contracts;

interface AssetLoaderInterface
{
    public function registerStyle(
        string $handle,
        string $path,
        array $dependencies = [],
        ?string $version = null,
        ?string $integrity = null,
        ?string $condition = null,
        ?string $extensionNamespace = null,
    ): void;

    public function registerScript(
        string $handle,
        string $path,
        array $dependencies = [],
        ?string $version = null,
        ?string $integrity = null,
        bool $defer = true,
        bool $async = false,
        ?string $condition = null,
        ?string $extensionNamespace = null,
    ): void;

    public function registerPreload(string $path, string $as = 'font', ?string $type = null, bool $crossorigin = true): void;

    public function enableCondition(string $condition, bool $enabled = true): void;

    public function removeByExtension(string $extensionNamespace): void;

    public function url(string $path, ?string $version = null): string;

    public function computeSri(string $relativeDistPath): ?string;

    public function renderPreloads(?string $nonce = null): string;

    public function renderStyles(?string $nonce = null): string;

    public function renderScripts(?string $nonce = null): string;
}
