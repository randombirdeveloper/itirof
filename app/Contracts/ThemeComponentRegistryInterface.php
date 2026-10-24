<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Extensions\ComponentDefinition;

interface ThemeComponentRegistryInterface
{
    public function all(): array;

    public function find(string $name): ?ComponentDefinition;

    public function registerExtension(string $extensionNamespace, ComponentDefinition $definition, array $viewDirectories = []): void;

    public function removeByExtension(string $extensionNamespace): void;

    public function rebuild(): void;
}
