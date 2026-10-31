<?php

declare(strict_types=1);

namespace Extensions\Feed\Controllers;

use App\Http\Message\Response;
use Extensions\Feed\Services\FeedService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class FeedController
{
    public function __construct(
        private FeedService $feedService,
    ) {}

    public function rss(ServerRequestInterface $request, array $vars = []): ResponseInterface
    {
        if (!$this->feedService->isRssEnabled()) {
            return new Response(404, ['Content-Type' => 'text/plain'], '');
        }

        $locale = is_string($vars['locale'] ?? null) && $vars['locale'] !== '' ? $vars['locale'] : 'en';
        $xml = $this->feedService->renderRss($locale);

        return new Response(
            200,
            [
                'Content-Type' => 'application/rss+xml; charset=UTF-8',
                'Cache-Control' => 'public, max-age=300',
            ],
            $xml,
        );
    }

    public function json(ServerRequestInterface $request, array $vars = []): ResponseInterface
    {
        if (!$this->feedService->isJsonFeedEnabled()) {
            return new Response(404, ['Content-Type' => 'text/plain'], '');
        }

        $locale = is_string($vars['locale'] ?? null) && $vars['locale'] !== '' ? $vars['locale'] : 'en';
        $json = $this->feedService->renderJson($locale);

        return new Response(
            200,
            [
                'Content-Type' => 'application/feed+json; charset=UTF-8',
                'Cache-Control' => 'public, max-age=300',
            ],
            $json,
        );
    }
}
