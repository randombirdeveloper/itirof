<?php

declare(strict_types=1);

namespace App\Scheduling;

use App\Contracts\ContainerInterface;
use App\Contracts\ErrorHandlerInterface;
use App\Contracts\ScheduledTaskInterface;
use App\Contracts\SchedulerInterface;
use App\Enums\LangKey;
use App\Enums\LogChannel;
use App\Exceptions\ValidationException;
use App\Kernel\Container;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

final class Scheduler implements SchedulerInterface
{
    private array $tasks = [];

    public function __construct(
        private readonly ContainerInterface $container = new Container(),
        private readonly ?ErrorHandlerInterface $errorHandler = null,
    ) {}

    public function register(ScheduledTaskInterface|string $task, ?string $extensionNamespace = null): void
    {
        $resolved = $this->resolveTask($task);
        CronExpression::validate($resolved->cronExpression());

        $this->tasks[$resolved->key()] = [
            'task' => $task,
            'extension' => $extensionNamespace,
        ];
    }

    public function runDue(?DateTimeImmutable $now = null): array
    {
        $timestamp = $now ?? new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $executed = [];

        foreach ($this->tasks as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $rawTask = $entry['task'] ?? '';
            if (!is_string($rawTask) && !$rawTask instanceof ScheduledTaskInterface) {
                continue;
            }
            try {
                $task = $this->resolveTask($rawTask);
                if (!CronExpression::isDue($task->cronExpression(), $timestamp)) {
                    continue;
                }
                $task->run();
                $executed[] = $task->key();
            } catch (Throwable $exception) {
                $this->errorHandler?->report($exception, LogChannel::QUEUE->value);
            }
        }

        return $executed;
    }

    public function removeByExtension(string $extensionNamespace): void
    {
        if ($extensionNamespace === '') {
            return;
        }

        foreach ($this->tasks as $key => $entry) {
            if (is_array($entry) && ($entry['extension'] ?? null) === $extensionNamespace) {
                unset($this->tasks[$key]);
            }
        }
    }

    private function resolveTask(ScheduledTaskInterface|string $task): ScheduledTaskInterface
    {
        if ($task instanceof ScheduledTaskInterface) {
            return $task;
        }

        if ($task !== '' && class_exists($task)) {
            $instance = $this->container->get($task);
            if ($instance instanceof ScheduledTaskInterface) {
                return $instance;
            }
        }

        throw new ValidationException([
            'task' => [LangKey::VALIDATION_REQUIRED->value],
        ]);
    }
}
