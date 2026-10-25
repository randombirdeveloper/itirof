<?php

declare(strict_types=1);

namespace Extensions\Menu\Services;

use App\Contracts\RedirectGuardInterface;
use App\Contracts\RouterInterface;
use App\Exceptions\ValidationException;
use App\Http\Routing\RouteDefinition;
use Extensions\Menu\Enums\MenuLang;
use Extensions\Menu\Enums\MenuTargetType;
use Throwable;

final readonly class MenuTargetValidator
{
    private const int MAX_TARGET_LENGTH = 512;
    public const string EXTERNAL_REL = 'noopener noreferrer';

    public function __construct(
        private RouterInterface $router,
        private RedirectGuardInterface $redirectGuard,
    ) {}

    public function validate(MenuTargetType $targetType, string $targetValue): string
    {
        $trimmed = trim($targetValue);
        if ($trimmed === '' || strlen($trimmed) > self::MAX_TARGET_LENGTH) {
            throw new ValidationException(['target_value' => MenuLang::ERROR_INVALID_TARGET->value]);
        }

        return match ($targetType) {
            MenuTargetType::ROUTE => $this->validateRouteTarget($trimmed),
            MenuTargetType::PATH => $this->validatePathTarget($trimmed),
            MenuTargetType::EXTERNAL => $this->validateExternalTarget($trimmed),
        };
    }

    public function relAttributeFor(MenuTargetType $targetType): ?string
    {
        return $targetType === MenuTargetType::EXTERNAL ? self::EXTERNAL_REL : null;
    }

    private function validateRouteTarget(string $routeName): string
    {
        foreach ($this->router->routes() as $route) {
            if ($route instanceof RouteDefinition && $route->routeName === $routeName) {
                return $routeName;
            }
        }

        throw new ValidationException(['target_value' => MenuLang::ERROR_INVALID_TARGET->value]);
    }

    private function validatePathTarget(string $path): string
    {
        if (!str_starts_with($path, '/') || preg_match('#^/[\s/\\\\]#', $path) === 1 || preg_match('/[\x00-\x1F\x7F]/', $path) === 1) {
            throw new ValidationException(['target_value' => MenuLang::ERROR_INVALID_TARGET->value]);
        }

        try {
            return $this->redirectGuard->validateTarget($path);
        } catch (Throwable $exception) {
            throw new ValidationException(['target_value' => MenuLang::ERROR_INVALID_TARGET->value], previous: $exception);
        }
    }

    private function validateExternalTarget(string $url): string
    {
        if (
            preg_match('/[\x00-\x1F\x7F\\\\]/', $url) === 1
            || !str_starts_with(strtolower($url), 'https://')
        ) {
            throw new ValidationException(['target_value' => MenuLang::ERROR_INVALID_TARGET->value]);
        }

        $parts = parse_url($url);
        if (!is_array($parts) || isset($parts['user']) || isset($parts['pass'])) {
            throw new ValidationException(['target_value' => MenuLang::ERROR_INVALID_TARGET->value]);
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = trim((string) ($parts['host'] ?? ''));
        if ($scheme !== 'https' || $host === '') {
            throw new ValidationException(['target_value' => MenuLang::ERROR_INVALID_TARGET->value]);
        }

        return $url;
    }
}
