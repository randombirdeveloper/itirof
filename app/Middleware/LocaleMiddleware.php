<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Attributes\MiddlewareMeta;
use App\Cache\RedisCache;
use App\Contracts\CacheStoreInterface;
use App\Contracts\LocaleResolverInterface;
use App\Contracts\TranslatorInterface;
use App\Enums\MiddlewareGroup;
use App\Enums\MiddlewareName;
use App\Enums\RouteParam;
use App\I18n\LocaleResolver;
use App\I18n\Translator;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

#[MiddlewareMeta(name: MiddlewareName::LOCALE, priority: 30, group: MiddlewareGroup::GLOBAL)]
final readonly class LocaleMiddleware implements MiddlewareInterface
{
    public function __construct(
        private LocaleResolverInterface $localeResolver = new LocaleResolver(),
        private TranslatorInterface $translator = new Translator(),
        private CacheStoreInterface $cache = new RedisCache(),
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $locale = $this->localeResolver->resolve($request);
        $this->translator->setLocale($locale);
        $this->cache->setContext($request->getUri()->getHost(), $locale);

        $localizedRequest = $request
            ->withAttribute(RouteParam::LOCALE->value, $locale->value)
            ->withAttribute('translator', $this->translator);

        return $handler->handle($localizedRequest);
    }
}
