<?php

declare(strict_types=1);

namespace App\Http;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class MiddlewarePipeline implements RequestHandlerInterface
{
    private int $index = 0;

    public function __construct(
        private readonly array $middlewares,
        private readonly RequestHandlerInterface $fallbackHandler,
    ) {}

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $current = $this->middlewares[$this->index] ?? null;
        if (!$current instanceof MiddlewareInterface) {
            return $this->fallbackHandler->handle($request);
        }

        $next = clone $this;
        $next->index++;

        return $current->process($request, $next);
    }
}
