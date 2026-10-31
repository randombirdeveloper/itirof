<?php

declare(strict_types=1);

namespace Extensions\Feed\Controllers;

use App\Contracts\HookDispatcherInterface;
use App\Http\Message\Response;
use Extensions\Feed\Services\OgImageGenerator;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class OgImageController
{
    public function __construct(
        private OgImageGenerator $generator,
        private HookDispatcherInterface $hooks,
    ) {}

    public function render(ServerRequestInterface $request, array $vars = []): ResponseInterface
    {
        if (!$this->generator->isEnabled()) {
            return new Response(404, ['Content-Type' => 'text/plain'], '');
        }

        $type = is_string($vars['type'] ?? null) ? $vars['type'] : 'share';
        $rawId = is_string($vars['id'] ?? null) ? $vars['id'] : 'default';
        $id = (string) preg_replace('/\.(webp|svg|png|jpg|jpeg)$/i', '', $rawId);

        $cardData = [
            'type' => $type,
            'id' => $id,
            'title' => ucfirst($type) . ' #' . $id,
            'subtitle' => null,
        ];

        $filterResult = $this->hooks->filter('og.card_data', $cardData);
        $title = is_array($filterResult) && isset($filterResult['title']) && is_string($filterResult['title'])
            ? $filterResult['title']
            : $cardData['title'];
        $subtitle = is_array($filterResult) && isset($filterResult['subtitle']) && is_string($filterResult['subtitle'])
            ? $filterResult['subtitle']
            : null;

        $result = $this->generator->generate($type, $id, $title, $subtitle);
        $mime = is_string($result['mime'] ?? null) ? $result['mime'] : 'image/svg+xml';
        $bytes = is_string($result['bytes'] ?? null) ? $result['bytes'] : '';

        return new Response(
            200,
            [
                'Content-Type' => $mime,
                'Cache-Control' => 'public, max-age=604800, immutable',
            ],
            $bytes,
        );
    }
}
