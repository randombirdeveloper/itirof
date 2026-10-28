<?php

declare(strict_types=1);

namespace App\Contracts;

interface ScheduledTaskInterface
{
    public function key(): string;

    public function cronExpression(): string;

    public function run(): void;
}
