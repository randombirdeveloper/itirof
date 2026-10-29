<?php

declare(strict_types=1);

namespace Extensions\Performance\Listeners;

use App\Contracts\FilterListenerInterface;
use App\Hooks\HookContext;
use Extensions\Performance\Services\WebVitalsService;

final readonly class PerformanceBeaconScriptListener implements FilterListenerInterface
{
    public function __construct(
        private WebVitalsService $vitalsService,
    ) {}

    public function filter(mixed $value, HookContext $context): mixed
    {
        if (!$this->vitalsService->isEnabled()) {
            return $value;
        }

        $existing = is_string($value) ? $value : '';
        $nonce = is_string($context->get('nonce')) ? (string) $context->get('nonce') : null;
        $nonceAttr = $nonce !== null && $nonce !== '' ? ' nonce="' . htmlspecialchars($nonce, ENT_QUOTES, 'UTF-8') . '"' : '';
        $tag = '<script src="/assets/dist/modules/WebVitalsCollector.js" defer' . $nonceAttr . '></script>';

        return $existing !== '' ? $existing . "\n" . $tag : $tag;
    }
}
