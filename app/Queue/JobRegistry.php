<?php

declare(strict_types=1);

namespace App\Queue;

use App\Contracts\ContainerInterface;
use App\Contracts\JobHandlerInterface;
use App\Contracts\JobRegistryInterface;
use App\DTO\Queue\JobPayload;
use App\Enums\LangKey;
use App\Exceptions\ValidationException;
use App\Kernel\Container;

final class JobRegistry implements JobRegistryInterface
{
    private array $handlers = [];

    public function __construct(
        private readonly ContainerInterface $container = new Container(),
    ) {}

    public function register(string $key, JobHandlerInterface|string $handler, ?string $extensionNamespace = null): void
    {
        JobPayload::assertSafeJobKey($key);
        if (is_string($handler) && $handler === '') {
            throw new ValidationException([
                'handler' => [LangKey::VALIDATION_REQUIRED->value],
            ]);
        }

        $this->handlers[$key] = [
            'handler' => $handler,
            'extension' => $extensionNamespace,
        ];
    }

    public function resolve(string $key): JobHandlerInterface
    {
        JobPayload::assertSafeJobKey($key);
        $entry = $this->handlers[$key] ?? null;
        if (!is_array($entry)) {
            throw new ValidationException([
                'job_key' => [LangKey::VALIDATION_REQUIRED->value],
            ]);
        }

        $raw = $entry['handler'] ?? null;
        if ($raw instanceof JobHandlerInterface) {
            return $raw;
        }

        if (is_string($raw) && class_exists($raw)) {
            $instance = $this->container->get($raw);
            if ($instance instanceof JobHandlerInterface) {
                return $instance;
            }
        }

        throw new ValidationException([
            'job_key' => [LangKey::VALIDATION_REQUIRED->value],
        ]);
    }

    public function has(string $key): bool
    {
        return isset($this->handlers[$key]);
    }

    public function removeByExtension(string $extensionNamespace): void
    {
        if ($extensionNamespace === '') {
            return;
        }

        foreach ($this->handlers as $key => $entry) {
            if (is_array($entry) && ($entry['extension'] ?? null) === $extensionNamespace) {
                unset($this->handlers[$key]);
            }
        }
    }
}
