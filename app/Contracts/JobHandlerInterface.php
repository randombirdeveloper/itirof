<?php

declare(strict_types=1);

namespace App\Contracts;

use App\DTO\Queue\JobPayload;

interface JobHandlerInterface
{
    public function key(): string;

    public function handle(JobPayload $job): void;
}
