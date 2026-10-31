<?php

declare(strict_types=1);

namespace Extensions\Socialstudio\Controllers;

use App\DTO\Request\RequestDtoFactory;
use App\Enums\HttpStatus;
use App\Http\Message\Response;
use Extensions\Socialstudio\DTO\Request\RenderSocialstudioCardRequest;
use Extensions\Socialstudio\Services\SocialstudioService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class SocialstudioController
{
    public function __construct(
        private SocialstudioService $service = new SocialstudioService(),
        private RequestDtoFactory $dtoFactory = new RequestDtoFactory(),
    ) {}

    public function card(ServerRequestInterface $request, ?RenderSocialstudioCardRequest $dto = null): ResponseInterface
    {
        $resolved = $dto;
        if (!$resolved instanceof RenderSocialstudioCardRequest) {
            $fromReq = $this->dtoFactory->fromRequest(RenderSocialstudioCardRequest::class, $request);
            $resolved = $fromReq instanceof RenderSocialstudioCardRequest ? $fromReq : new RenderSocialstudioCardRequest();
        }

        $routeParams = $request->getAttribute('route_params');
        $idAttr = $request->getAttribute('id') ?? (is_array($routeParams) ? ($routeParams['id'] ?? null) : null);
        $targetId = is_numeric($idAttr) ? (int) $idAttr : max(1, $resolved->id);
        $svg = $this->service->renderSvgCard($targetId, $resolved->ratio, $resolved->quote);

        return new Response(
            status: HttpStatus::OK->value,
            headers: ['Content-Type' => 'image/svg+xml; charset=utf-8'],
            body: $svg,
        );
    }
}
