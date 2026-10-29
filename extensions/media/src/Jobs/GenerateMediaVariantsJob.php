<?php

declare(strict_types=1);

namespace Extensions\Media\Jobs;

use App\Contracts\JobHandlerInterface;
use App\DTO\Queue\JobPayload;
use Extensions\Media\Services\MediaService;

final readonly class GenerateMediaVariantsJob implements JobHandlerInterface
{
    public const string JOB_KEY = 'media.generate_variants';

    public function __construct(
        private MediaService $service = new MediaService(),
    ) {}

    public function key(): string
    {
        return self::JOB_KEY;
    }

    public function handle(JobPayload $job): void
    {
        $itemId = is_int($job->payload['media_item_id'] ?? null) ? $job->payload['media_item_id'] : 0;
        if ($itemId > 0) {
            $this->service->generateVariantsForItem($itemId);
        }
    }
}
