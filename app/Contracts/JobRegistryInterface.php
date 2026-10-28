<?php

declare(strict_types=1);

namespace App\Contracts;

interface JobRegistryInterface
{
    public function register(string $key, JobHandlerInterface|string $handler, ?string $extensionNamespace = null): void;

    public function resolve(string $key): JobHandlerInterface;

    public function has(string $key): bool;

    public function removeByExtension(string $extensionNamespace): void;
}
