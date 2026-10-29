<?php

declare(strict_types=1);

namespace Extensions\Seo\Controllers;

use App\Http\Message\Response;
use Extensions\Seo\Services\SitemapService;
use Psr\Http\Message\ResponseInterface;

final readonly class SitemapController
{
    public function __construct(
        private SitemapService $sitemapService,
    ) {}

    public function index(): ResponseInterface
    {
        $xml = $this->sitemapService->generate();

        return new Response(
            200,
            ['Content-Type' => 'application/xml; charset=UTF-8'],
            $xml,
        );
    }
}
