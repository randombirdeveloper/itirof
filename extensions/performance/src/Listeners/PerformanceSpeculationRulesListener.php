<?php

declare(strict_types=1);

namespace Extensions\Performance\Listeners;

use App\Contracts\FilterListenerInterface;
use App\Hooks\HookContext;
use Extensions\Performance\Services\SpeculationRulesService;

final readonly class PerformanceSpeculationRulesListener implements FilterListenerInterface
{
    public function __construct(
        private SpeculationRulesService $speculationService,
    ) {}

    public function filter(mixed $value, HookContext $context): mixed
    {
        $existing = is_string($value) ? $value : '';
        $nonce = is_string($context->get('nonce')) ? (string) $context->get('nonce') : null;
        $script = $this->speculationService->renderScript($nonce);

        if ($script === '') {
            return $value;
        }

        return $existing !== '' ? $existing . "\n" . $script : $script;
    }
}
