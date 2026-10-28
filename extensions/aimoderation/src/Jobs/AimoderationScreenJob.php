<?php

declare(strict_types=1);

namespace Extensions\Aimoderation\Jobs;

use App\Contracts\JobHandlerInterface;
use App\DTO\Queue\JobPayload;
use Extensions\Aimoderation\Services\AimoderationService;

final readonly class AimoderationScreenJob implements JobHandlerInterface
{
    public const string JOB_KEY = 'aimoderation.screen';

    public function __construct(
        private AimoderationService $service = new AimoderationService(),
    ) {}

    public function key(): string
    {
        return self::JOB_KEY;
    }

    public function handle(JobPayload $job): void
    {
        $this->service->evaluateQueuedJob($job->payload);
    }
}

