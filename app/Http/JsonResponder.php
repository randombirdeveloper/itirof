<?php

declare(strict_types=1);

namespace App\Http;

use App\Contracts\RedirectGuardInterface;
use App\Contracts\ResponseDtoInterface;
use App\Contracts\SessionInterface;
use App\Enums\HttpStatus;
use App\Http\Message\Response;
use App\Http\Message\Stream;
use App\Security\RedirectGuard;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class JsonResponder
{
    public function __construct(
        private RedirectGuardInterface $redirectGuard = new RedirectGuard(),
    ) {}

    public function respond(ResponseDtoInterface $dto, HttpStatus $status = HttpStatus::OK, array $headers = []): ResponseInterface
    {
        $encoded = json_encode($dto->toArray(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $body = is_string($encoded) ? $encoded : '{}';
        $mergedHeaders = array_merge(['Content-Type' => 'application/json; charset=utf-8'], $headers);

        return new Response($status->value, $mergedHeaders, new Stream($body));
    }

    public function wantsHtml(?ServerRequestInterface $request): bool
    {
        if ($request === null) {
            return false;
        }
        $accept = strtolower($request->getHeaderLine('Accept'));
        $xhr = strtolower($request->getHeaderLine('X-Requested-With'));

        return str_contains($accept, 'text/html')
            && !str_contains($accept, 'application/json')
            && $xhr !== 'xmlhttprequest';
    }

    public function respondOrRedirect(
        ?ServerRequestInterface $request,
        ResponseDtoInterface $dto,
        HttpStatus $status = HttpStatus::OK,
        string $redirectUrl = '',
        ?SessionInterface $session = null,
        ?string $flashMessage = null,
        string $flashType = 'success',
    ): ResponseInterface {
        if ($this->wantsHtml($request) && $redirectUrl !== '') {
            $data = $dto->toArray();
            $msg = $flashMessage ?? (is_string($data['message'] ?? null) ? $data['message'] : '');
            if ($session !== null && $msg !== '') {
                $session->flash($msg, $flashType);
            }
            $safeTarget = $this->redirectGuard->validateTarget($redirectUrl);

            return new Response(HttpStatus::FOUND->value, ['Location' => $safeTarget]);
        }

        return $this->respond($dto, $status);
    }
}
