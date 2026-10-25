<?php

declare(strict_types=1);

namespace Extensions\Wordfilter\Listeners;

use App\DTO\ContentScreeningResult;
use App\DTO\ContentScreeningSubject;
use App\Hooks\HookContext;
use Extensions\Wordfilter\Services\WordfilterService;

final readonly class WordfilterScreenListener
{
    public function __construct(
        private WordfilterService $service = new WordfilterService(),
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
