<?php

declare(strict_types=1);

namespace Extensions\Ship\Controllers;

use App\Contracts\TranslatorInterface;
use App\Enums\HttpStatus;
use App\Http\JsonResponder;
use Extensions\Ship\DTO\Request\CreateShipPairRequest;
use Extensions\Ship\DTO\Request\ToggleShipVoteRequest;
use Extensions\Ship\DTO\Response\ShipActionResponse;
use Extensions\Ship\Enums\ShipLang;
use Extensions\Ship\Enums\ShipRoute;
use Extensions\Ship\Services\ShipService;
use Extensions\Ship\ShipProvider;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class ShipActionController
{
    public function __construct(
        private ShipService $service,
        private TranslatorInterface $translator,
        private JsonResponder $responder = new JsonResponder(),
    ) {}

    public function create(CreateShipPairRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $ip = $this->clientIp($httpRequest) ?? '127.0.0.1';
        $voterHash = hash_hmac('sha256', 'sh_voter:' . $ip, 'ship-voter-v1');

        $pair = $this->service->createPair($request, $voterHash, $locale, $ip);
        $dto = new ShipActionResponse(
            action: ShipRoute::CREATE->value,
            message: $this->translator->get(ShipLang::MSG_CREATED->value, [], $locale, ShipProvider::VENDOR_NAMESPACE),
            payload: $pair,
        );

        return $this->responder->respond($dto, HttpStatus::CREATED);
    }

    public function vote(ToggleShipVoteRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $ip = $this->clientIp($httpRequest) ?? '127.0.0.1';
        $voterHash = hash_hmac('sha256', 'sh_voter:' . $ip, 'ship-voter-v1');

        $result = $this->service->toggleVote($request, $voterHash);
        $dto = new ShipActionResponse(
            action: ShipRoute::VOTE->value,
            message: $this->translator->get(ShipLang::MSG_VOTE_TOGGLED->value, [], $locale, ShipProvider::VENDOR_NAMESPACE),
            payload: $result,
        );

        return $this->responder->respond($dto, HttpStatus::OK);
    }

    private function clientIp(ServerRequestInterface $request): ?string
    {
        $attrIp = $request->getAttribute('client_ip');
        if (is_string($attrIp) && $attrIp !== '') {
            return $attrIp;
        }
        $server = $request->getServerParams();
        $ip = $server['REMOTE_ADDR'] ?? null;

        return is_string($ip) ? $ip : null;
    }
}
