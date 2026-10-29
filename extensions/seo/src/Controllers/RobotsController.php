<?php

declare(strict_types=1);

namespace Extensions\Seo\Controllers;

use App\Http\Message\Response;
use Extensions\Seo\Services\RobotsService;
use Psr\Http\Message\ResponseInterface;

final readonly class RobotsController
{
    public function __construct(
        private RobotsService $robotsService,
    ) {}

    public function index(): ResponseInterface
    {
        $txt = $this->robotsService->generate();

        return new Response(
            200,
            ['Content-Type' => 'text/plain; charset=UTF-8'],
            $txt,
        );
    }
}
