<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Assets\AssetLoader;
use App\Attributes\MiddlewareMeta;
use App\Contracts\AssetLoaderInterface;
use App\Contracts\ErrorHandlerInterface;
use App\Contracts\LocaleResolverInterface;
use App\Contracts\RouterInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\DTO\Response\ErrorResponse;
use App\Enums\HttpStatus;
use App\Enums\Locale;
use App\Enums\MiddlewareGroup;
use App\Enums\MiddlewareName;
use App\Enums\RouteName;
use App\Enums\ViewName;
use App\Exceptions\RateLimitException;
use App\Exceptions\ValidationException;
use App\Http\JsonResponder;
use App\Http\Routing\RouteDefinition;
use App\Http\Routing\Router;
use App\I18n\LocaleResolver;
use App\I18n\Translator;
use App\View\TwigRenderer;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Throwable;

#[MiddlewareMeta(name: MiddlewareName::ERROR_HANDLING, priority: 10, group: MiddlewareGroup::GLOBAL)]
final readonly class ErrorHandlingMiddleware implements MiddlewareInterface
{
    public function __construct(
        private ErrorHandlerInterface $errorHandler,
        private JsonResponder $responder = new JsonResponder(),
        private TranslatorInterface $translator = new Translator(),
        private ?ViewRendererInterface $view = null,
        private LocaleResolverInterface $localeResolver = new LocaleResolver(),
        private RouterInterface $router = new Router(),
        private AssetLoaderInterface $assets = new AssetLoader(),
        private ViewRendererInterface $fallbackView = new TwigRenderer(),
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $requestId = $request->getAttribute('request_id');
        if (!is_string($requestId) || $requestId === '') {
            $requestId = bin2hex(random_bytes(8));
            $request = $request->withAttribute('request_id', $requestId);
        }

        try {
            return $handler->handle($request);
        } catch (Throwable $exception) {
            $this->errorHandler->report($exception, $requestId);

            $status = $this->errorHandler->resolveStatus($exception);
            $langKey = $this->errorHandler->resolveLangKey($exception);
            $locale = $this->localeResolver->resolve($request);
            $this->translator->setLocale($locale);
            $translator = $request->getAttribute('translator') ?? $this->translator;
            if ($translator instanceof TranslatorInterface) {
                $translator->setLocale($locale);
            }
            $translated = is_object($translator) && method_exists($translator, 'get')
                ? $translator->get($langKey)
                : null;
            $message = is_string($translated) ? $translated : $langKey->value;

            if ($this->wantsHtml($request)) {
                $response = $this->renderHtmlError($status, $langKey->value, $message, $locale, $request->getUri()->getPath());
            } else {
                $errors = $exception instanceof ValidationException ? $exception->errors : [];
                $dto = new ErrorResponse($status->value, $langKey->value, $message, $errors);
                $response = $this->responder->respond($dto, $status);
            }

            $response = $response
                ->withHeader('X-Content-Type-Options', 'nosniff')
                ->withHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
                ->withHeader('Cross-Origin-Opener-Policy', 'same-origin')
                ->withHeader('Cross-Origin-Resource-Policy', 'same-origin')
                ->withHeader('X-Frame-Options', 'DENY')
                ->withHeader('Cache-Control', 'no-store, private');

            if ($exception instanceof RateLimitException) {
                return $response->withHeader('Retry-After', (string) $exception->retryAfter);
            }

            return $response;
        }
    }

    private function wantsHtml(ServerRequestInterface $request): bool
    {
        $accept = strtolower($request->getHeaderLine('Accept'));
        $xhr = strtolower($request->getHeaderLine('X-Requested-With'));

        return str_contains($accept, 'text/html')
            && !str_contains($accept, 'application/json')
            && $xhr !== 'xmlhttprequest';
    }

    private function renderHtmlError(HttpStatus $status, string $errorCode, string $message, Locale $locale, string $requestPath = ''): ResponseInterface
    {
        $this->assets->enableCondition('admin', false);
        $nonce = bin2hex(random_bytes(16));
        $routes = $this->router->routes();
        $otherLocale = $locale === Locale::EN ? Locale::TR : Locale::EN;
        $homeUrl = isset($routes[RouteName::HOME->value])
            ? $this->router->url(RouteName::HOME, [], $locale)
            : '/' . $locale->value;
        $switchLocaleUrl = isset($routes[RouteName::HOME->value])
            ? $this->router->url(RouteName::HOME, [], $otherLocale)
            : '/' . $otherLocale->value;
        $isAdminPath = preg_match('#^/(?:[a-z]{2}/)?(?:admin|yonetim)(?:/|$)#i', $requestPath) === 1;
        $publicLoginRoute = null;
        foreach ($routes as $rName => $rDef) {
            if (is_string($rName) && $rDef instanceof RouteDefinition && $rName !== RouteName::ADMIN_LOGIN->value && str_ends_with($rName, '.login') && $rDef->method->value === 'GET') {
                $publicLoginRoute = $rName;
                break;
            }
        }
        if ($isAdminPath && isset($routes[RouteName::ADMIN_LOGIN->value])) {
            $baseLoginUrl = $this->router->url(RouteName::ADMIN_LOGIN, [], $locale);
            $loginUrl = (!str_contains($requestPath, 'sign-in') && !str_contains($requestPath, 'oturum-ac'))
                ? $baseLoginUrl . '?redirect=' . urlencode($requestPath)
                : $baseLoginUrl;
        } elseif ($publicLoginRoute !== null) {
            $loginUrl = $this->router->url($publicLoginRoute, [], $locale);
        } elseif (isset($routes[RouteName::ADMIN_LOGIN->value])) {
            $loginUrl = $this->router->url(RouteName::ADMIN_LOGIN, [], $locale);
        } else {
            $loginUrl = null;
        }

        $renderer = $this->view ?? $this->fallbackView;
        $csp = "default-src 'self'; script-src 'self' 'nonce-" . $nonce . "'; style-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'self'; object-src 'none'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'";

        return $renderer->renderResponse(
            ViewName::ERROR_PAGE,
            [
                'status_code' => $status->value,
                'error_code' => $errorCode,
                'error_title' => $message,
                'error_message' => $message,
                'csp_nonce' => $nonce,
                'home_url' => $homeUrl,
                'login_url' => $loginUrl,
                'switch_locale_url' => $switchLocaleUrl,
                'switch_locale_label' => strtoupper($otherLocale->value),
                'current_page' => 'error',
            ],
            $status->value,
        )->withHeader('Content-Security-Policy', $csp);
    }
}
