<?php

declare(strict_types=1);

namespace Extensions\Aimoderation\Listeners;

use App\DTO\ContentScreeningResult;
use App\DTO\ContentScreeningSubject;
use App\Hooks\HookContext;
use Extensions\Aimoderation\Services\AimoderationService;

final readonly class AimoderationScreenListener
{
    public function __construct(
        private AimoderationService $service = new AimoderationService(),
    ) {}

    public function __invoke(mixed $value, HookContext $context): mixed
    {
        $current = $value instanceof ContentScreeningResult ? $value : ContentScreeningResult::allowed();
        $subject = $context->get('subject');
        if (!$subject instanceof ContentScreeningSubject) {
            return $current;
        }

        return $this->service->screen($current, $subject);
    }
}
