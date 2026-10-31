<?php

declare(strict_types=1);

namespace Extensions\Socialstudio\Controllers;

use App\Enums\HttpStatus;
use App\Http\Message\Response;
use Extensions\Socialstudio\Services\SocialstudioService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class SocialstudioController
{
    public function __construct(
        private SocialstudioService $service = new SocialstudioService(),
    ) {}

    public function card(ServerRequestInterface $request): ResponseInterface
    {
        $idAttr = $request->getAttribute('id');
        $targetId = is_numeric($idAttr) ? (int) $idAttr : 1;
        $query = $request->getQueryParams();
        $ratio = is_string($query['ratio'] ?? null) ? $query['ratio'] : '9:16';
        $quote = is_string($query['quote'] ?? null) ? $query['quote'] : '';
        $svg = $this->service->renderSvgCard($targetId, $ratio, $quote);

        return new Response(
            status: HttpStatus::OK->value,
            headers: ['Content-Type' => 'image/svg+xml; charset=utf-8'],
            body: $svg,
        );
    }
}
