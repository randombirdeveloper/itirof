<?php

declare(strict_types=1);

namespace App\Contracts;

use Closure;
use Psr\Container\ContainerInterface as PsrContainerInterface;

interface ContainerInterface extends PsrContainerInterface
{
    public function bind(string $id, Closure|string|null $concrete = null, bool $shared = true): void;

    public function singleton(string $id, Closure|string|null $concrete = null): void;

    public function factory(string $id, Closure|string|null $concrete = null): void;

    public function instance(string $id, object $instance): void;

    public function tag(string $tag, array $ids): void;

    public function tagged(string $tag): array;

    public function make(string $id, array $parameters = []): object;

    public function call(callable|array $callback, array $parameters = []): mixed;
}
