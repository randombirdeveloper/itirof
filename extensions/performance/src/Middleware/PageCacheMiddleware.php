<?php

declare(strict_types=1);

namespace Extensions\Performance\Middleware;

use App\Attributes\MiddlewareMeta;
use App\Contracts\SessionInterface;
use App\Enums\HttpStatus;
use App\Enums\MiddlewareGroup;
use App\Enums\MiddlewareName;
use App\Enums\SessionKey;
use App\Http\Message\Response;
use App\Http\Message\Stream;
use Extensions\Performance\Services\PageCacheService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

#[MiddlewareMeta(name: MiddlewareName::PAGE_CACHE, priority: 85, group: MiddlewareGroup::GLOBAL)]
final readonly class PageCacheMiddleware implements MiddlewareInterface
{
    public function __construct(
        private PageCacheService $pageCache,
        private ?SessionInterface $session = null,
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (!$this->pageCache->shouldCache($request, $this->session)) {
            return $handler->handle($request);
        }

        $key = $this->pageCache->resolveCacheKey($request);
        $nonce = is_string($request->getAttribute('csp_nonce')) ? (string) $request->getAttribute('csp_nonce') : null;
        $cachedHtml = $this->pageCache->getCached($key, $this->session, $nonce);

        if ($cachedHtml !== null) {
            return new Response(HttpStatus::OK->value, [
                'Content-Type' => 'text/html; charset=utf-8',
                'X-Page-Cache' => 'HIT',
            ], new Stream($cachedHtml));
        }

        $response = $handler->handle($request);

        if (
            $response->getStatusCode() === HttpStatus::OK->value
            && str_contains($response->getHeaderLine('Content-Type'), 'text/html')
            && $this->session?->get(SessionKey::FLASH_MESSAGE) === null
        ) {
            $body = (string) $response->getBody();
            $this->pageCache->store($key, $body, $this->session, $nonce);

            return $response->withHeader('X-Page-Cache', 'MISS');
        }

        return $response;
    }
}
