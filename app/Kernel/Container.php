<?php

declare(strict_types=1);

namespace App\Kernel;

use App\Contracts\ContainerInterface;
use App\Enums\LangKey;
use App\Exceptions\ContainerException;
use App\Exceptions\ServiceNotFoundException;
use Closure;
use Psr\Container\ContainerInterface as PsrContainerInterface;
use ReflectionClass;
use ReflectionFunction;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionUnionType;

final class Container implements ContainerInterface
{
    private array $bindings = [];
    private array $instances = [];
    private array $tags = [];
    private array $resolving = [];

    public function __construct()
    {
        $this->instance(self::class, $this);
        $this->instance(ContainerInterface::class, $this);
        $this->instance(PsrContainerInterface::class, $this);
    }

    public function bind(string $id, Closure|string|null $concrete = null, bool $shared = true): void
    {
        unset($this->instances[$id]);
        $this->bindings[$id] = [
            'concrete' => $concrete ?? $id,
            'shared' => $shared,
        ];
    }

    public function singleton(string $id, Closure|string|null $concrete = null): void
    {
        $this->bind($id, $concrete, true);
    }

    public function factory(string $id, Closure|string|null $concrete = null): void
    {
        $this->bind($id, $concrete, false);
    }

    public function instance(string $id, object $instance): void
    {
        $this->instances[$id] = $instance;
    }

    public function tag(string $tag, array $ids): void
    {
        $existing = $this->tags[$tag] ?? [];
        if (!is_array($existing)) {
            $existing = [];
        }

        foreach ($ids as $id) {
            if (is_string($id) && !in_array($id, $existing, true)) {
                $existing[] = $id;
            }
        }

        $this->tags[$tag] = $existing;
    }

    public function tagged(string $tag): array
    {
        $services = [];
        $ids = $this->tags[$tag] ?? [];
        if (!is_array($ids)) {
            return [];
        }

        foreach ($ids as $id) {
            if (is_string($id)) {
                $services[] = $this->get($id);
            }
        }

        return $services;
    }

    public function has(string $id): bool
    {
        if (isset($this->instances[$id]) || isset($this->bindings[$id])) {
            return true;
        }

        if (!class_exists($id)) {
            return false;
        }

        return (new ReflectionClass($id))->isInstantiable();
    }

    public function get(string $id): mixed
    {
        if (isset($this->instances[$id])) {
            return $this->instances[$id];
        }

        return $this->resolve($id);
    }

    public function make(string $id, array $parameters = []): object
    {
        if ($parameters === [] && isset($this->instances[$id])) {
            $existing = $this->instances[$id];
            if (is_object($existing)) {
                return $existing;
            }
        }

        $resolved = $this->resolve($id, $parameters, $parameters === []);
        if (!is_object($resolved)) {
            throw new ContainerException(LangKey::ERROR_CONTAINER_UNRESOLVABLE, ['id' => $id]);
        }

        return $resolved;
    }

    public function call(callable|array $callback, array $parameters = []): mixed
    {
        if (!is_callable($callback)) {
            throw new ContainerException(LangKey::ERROR_CONTAINER_UNRESOLVABLE);
        }

        $reflection = new ReflectionFunction(Closure::fromCallable($callback));
        $args = $this->resolveParameters($reflection->getParameters(), $parameters);

        return $callback(...$args);
    }

    private function resolve(string $id, array $parameters = [], bool $allowCache = true): mixed
    {
        if (isset($this->resolving[$id])) {
            throw new ContainerException(LangKey::ERROR_CONTAINER_CIRCULAR, ['id' => $id]);
        }

        $binding = $this->bindings[$id] ?? null;
        $concrete = is_array($binding) ? ($binding['concrete'] ?? $id) : $id;
        $shared = is_array($binding) ? (bool) ($binding['shared'] ?? true) : true;

        $this->resolving[$id] = true;

        try {
            if ($concrete instanceof Closure) {
                $object = $concrete($this, $parameters);
            } elseif (is_string($concrete) && $concrete !== $id) {
                $object = $parameters === [] ? $this->get($concrete) : $this->make($concrete, $parameters);
            } elseif (is_string($concrete)) {
                $object = $this->buildClass($concrete, $parameters);
            } else {
                throw new ServiceNotFoundException(LangKey::ERROR_CONTAINER_NOT_FOUND, ['id' => $id]);
            }
        } finally {
            unset($this->resolving[$id]);
        }

        if ($shared && $allowCache && is_object($object)) {
            $this->instances[$id] = $object;
        }

        return $object;
    }

    private function buildClass(string $class, array $parameters = []): object
    {
        if (!class_exists($class)) {
            throw new ServiceNotFoundException(LangKey::ERROR_CONTAINER_NOT_FOUND, ['id' => $class]);
        }

        $reflection = new ReflectionClass($class);
        if (!$reflection->isInstantiable()) {
            throw new ContainerException(LangKey::ERROR_CONTAINER_UNRESOLVABLE, ['id' => $class]);
        }

        $constructor = $reflection->getConstructor();
        if ($constructor === null) {
            return new $class();
        }

        $dependencies = $this->resolveParameters($constructor->getParameters(), $parameters);

        return $reflection->newInstanceArgs($dependencies);
    }

    private function resolveParameters(array $reflectionParams, array $provided): array
    {
        $resolved = [];
        foreach ($reflectionParams as $param) {
            if (!$param instanceof ReflectionParameter) {
                continue;
            }
            $name = $param->getName();
            if (array_key_exists($name, $provided)) {
                $resolved[] = $provided[$name];
                continue;
            }

            $resolved[] = $this->resolveSingleParameter($param, $provided);
        }

        return $resolved;
    }

    private function resolveSingleParameter(ReflectionParameter $param, array $provided): mixed
    {
        $type = $param->getType();

        if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
            $typeName = $type->getName();
            if (array_key_exists($typeName, $provided)) {
                return $provided[$typeName];
            }
            if ($this->has($typeName)) {
                return $this->get($typeName);
            }
        }

        if ($type instanceof ReflectionUnionType) {
            foreach ($type->getTypes() as $subType) {
                if ($subType instanceof ReflectionNamedType && !$subType->isBuiltin() && $this->has($subType->getName())) {
                    return $this->get($subType->getName());
                }
            }
        }

        if ($param->isDefaultValueAvailable()) {
            return $param->getDefaultValue();
        }

        if ($type !== null && $type->allowsNull()) {
            return null;
        }

        throw new ContainerException(LangKey::ERROR_CONTAINER_UNRESOLVABLE, ['parameter' => $param->getName()]);
    }
}
