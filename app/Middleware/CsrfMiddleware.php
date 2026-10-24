<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Attributes\MiddlewareMeta;
use App\Contracts\CsrfGuardInterface;
use App\Enums\MiddlewareGroup;
use App\Enums\MiddlewareName;
use App\Security\CsrfGuard;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

#[MiddlewareMeta(name: MiddlewareName::CSRF, priority: 60, group: MiddlewareGroup::WEB)]
final readonly class CsrfMiddleware implements MiddlewareInterface
{
    public function __construct(
        private CsrfGuardInterface $csrfGuard = new CsrfGuard(),
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $this->csrfGuard->verifyRequest($request);

        return $handler->handle($request->withAttribute('csrf_token', $this->csrfGuard->token()));
    }
}
