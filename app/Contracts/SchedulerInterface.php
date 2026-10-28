<?php

declare(strict_types=1);

namespace App\Contracts;

use DateTimeImmutable;

interface SchedulerInterface
{
    public function register(ScheduledTaskInterface|string $task, ?string $extensionNamespace = null): void;

    public function runDue(?DateTimeImmutable $now = null): array;

    public function removeByExtension(string $extensionNamespace): void;
}
