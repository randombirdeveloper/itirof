<?php

declare(strict_types=1);

namespace Extensions\Performance\Listeners;

use App\Assets\AssetLoader;
use App\Contracts\AssetLoaderInterface;
use App\Contracts\FilterListenerInterface;
use App\Contracts\RouterInterface;
use App\Contracts\TranslatorInterface;
use App\Hooks\HookContext;
use Extensions\Performance\Enums\PerformanceRoute;
use Extensions\Performance\Services\WebVitalsService;
use Throwable;

final readonly class PerformanceBeaconScriptListener implements FilterListenerInterface
{
    public function __construct(
        private WebVitalsService $vitalsService,
        private AssetLoaderInterface $assets = new AssetLoader(),
        private ?RouterInterface $router = null,
        private ?TranslatorInterface $translator = null,
    ) {}

    public function filter(mixed $value, HookContext $context): mixed
    {
        if (!$this->vitalsService->isEnabled()) {
            return $value;
        }

        $existing = is_string($value) ? $value : '';
        $nonce = is_string($context->get('nonce')) ? (string) $context->get('nonce') : null;
        $nonceAttr = $nonce !== null && $nonce !== '' ? ' nonce="' . htmlspecialchars($nonce, ENT_QUOTES, 'UTF-8') . '"' : '';
        $src = htmlspecialchars($this->assets->url('modules/WebVitalsCollector.js'), ENT_QUOTES, 'UTF-8');
        $endpoint = '';
        if ($this->router !== null) {
            try {
                $endpoint = $this->router->url(PerformanceRoute::ACTIONS_BEACON->value, [], $this->translator?->locale());
            } catch (Throwable) {
                $endpoint = '';
            }
        }
        $endpointAttr = $endpoint !== '' ? ' data-endpoint="' . htmlspecialchars($endpoint, ENT_QUOTES, 'UTF-8') . '"' : '';
        $tag = '<script src="' . $src . '" defer' . $endpointAttr . $nonceAttr . '></script>';

        return $existing !== '' ? $existing . "\n" . $tag : $tag;
    }
}
