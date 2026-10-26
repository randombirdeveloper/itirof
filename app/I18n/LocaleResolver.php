<?php

declare(strict_types=1);

namespace App\I18n;

use App\Config\ConfigRepository;
use App\Contracts\ConfigInterface;
use App\Contracts\LocaleResolverInterface;
use App\Enums\HttpMethod;
use App\Enums\Locale;
use App\Http\Routing\RouteMatch;
use App\Http\Routing\Router;
use Psr\Http\Message\ServerRequestInterface;

final readonly class LocaleResolver implements LocaleResolverInterface
{
    public function __construct(
        private ConfigInterface $config = new ConfigRepository(),
        private ?Router $router = null,
    ) {}

    public function resolve(ServerRequestInterface $request, ?RouteMatch $routeMatch = null): Locale
    {
        $attrMatch = $request->getAttribute('route_match');
        $match = $routeMatch ?? ($attrMatch instanceof RouteMatch ? $attrMatch : null);
        if ($match === null && $this->router !== null) {
            $method = HttpMethod::tryFrom(strtoupper($request->getMethod())) ?? HttpMethod::GET;
            $match = $this->router->matchOrNull($method, $request->getUri()->getPath());
        }

        if ($match !== null && $match->lockedLocale !== null) {
            return $match->lockedLocale;
        }

        $prefixLocale = $this->fromUrlPrefix($request->getUri()->getPath());
        if ($prefixLocale !== null) {
            return $prefixLocale;
        }
        if ($match !== null && $match->route->localized && trim($request->getUri()->getPath(), '/') !== '') {
            return $match->locale;
        }

        $userPref = $request->getAttribute('user_locale');
        if ($userPref instanceof Locale) {
            return $userPref;
        }
        if (is_string($userPref)) {
            $parsedUserPref = Locale::tryFrom(strtolower(trim($userPref)));
            if ($parsedUserPref !== null) {
                return $parsedUserPref;
            }
        }

        $cookies = $request->getCookieParams();
        $cookieVal = $cookies['locale'] ?? null;
        if (is_string($cookieVal)) {
            $parsedCookie = Locale::tryFrom(strtolower(trim($cookieVal)));
            if ($parsedCookie !== null) {
                return $parsedCookie;
            }
        }

        $headerLocale = $this->fromAcceptLanguage($request->getHeaderLine('Accept-Language'));
        if ($headerLocale !== null) {
            return $headerLocale;
        }

        return $this->config->defaultLocale();
    }

    private function fromUrlPrefix(string $path): ?Locale
    {
        $trimmed = trim($path, '/');
        if ($trimmed === '') {
            return null;
        }

        $segments = explode('/', $trimmed);
        $first = strtolower($segments[0]);

        return Locale::tryFrom($first);
    }

    private function fromAcceptLanguage(string $header): ?Locale
    {
        if (trim($header) === '') {
            return null;
        }

        $parts = explode(',', $header);
        foreach ($parts as $part) {
            $tag = trim(explode(';', $part)[0]);
            if ($tag === '') {
                continue;
            }
            $primary = strtolower(explode('-', str_replace('_', '-', $tag))[0]);
            $locale = Locale::tryFrom($primary);
            if ($locale !== null) {
                return $locale;
            }
        }

        return null;
    }
}
