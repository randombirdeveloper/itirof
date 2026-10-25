<?php

declare(strict_types=1);

namespace App\I18n;

use App\Config\ConfigRepository;
use App\Contracts\ConfigInterface;
use App\Contracts\ErrorHandlerInterface;
use App\Contracts\LocaleResolverInterface;
use App\Enums\HttpMethod;
use App\Enums\Locale;
use App\Http\Routing\RouteMatch;
use App\Http\Routing\Router;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

final readonly class LocaleResolver implements LocaleResolverInterface
{
    public function __construct(
        private ConfigInterface $config = new ConfigRepository(),
        private ?Router $router = null,
        private ?ErrorHandlerInterface $errorHandler = null,
    ) {}

    public function resolve(ServerRequestInterface $request, ?RouteMatch $routeMatch = null): Locale
    {
        $match = $routeMatch;
        if ($match === null && $this->router !== null) {
            $method = HttpMethod::tryFrom(strtoupper($request->getMethod())) ?? HttpMethod::GET;
            try {
                $match = $this->router->match($method, $request->getUri()->getPath());
            } catch (Throwable $exception) {
                $this->errorHandler?->report($exception);
                $match = null;
            }
        }

        if ($match !== null && $match->lockedLocale !== null) {
            return $match->lockedLocale;
        }

        $prefixLocale = $this->fromUrlPrefix($request->getUri()->getPath());
        if ($prefixLocale !== null) {
            return $prefixLocale;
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
