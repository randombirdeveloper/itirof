<?php

declare(strict_types=1);

namespace App\Security;

use App\Config\ConfigRepository;
use App\Contracts\ConfigInterface;
use App\Contracts\RedirectGuardInterface;
use App\Enums\ConfigKey;
use App\Enums\HttpStatus;
use App\Enums\LangKey;
use App\Exceptions\SecurityException;
use App\Http\Message\Response;
use Psr\Http\Message\ResponseInterface;

final readonly class RedirectGuard implements RedirectGuardInterface
{
    public function __construct(
        private ConfigInterface $config = new ConfigRepository(),
    ) {}

    public function validateTarget(string $target): string
    {
        $trimmed = trim($target);
        if (
            $trimmed === ''
            || str_contains($trimmed, "\r")
            || str_contains($trimmed, "\n")
            || str_contains($trimmed, "\0")
            || str_contains($trimmed, '\\')
        ) {
            throw new SecurityException(LangKey::ERROR_OPEN_REDIRECT, HttpStatus::BAD_REQUEST);
        }

        if (str_starts_with($trimmed, '/')) {
            if (str_starts_with($trimmed, '//')) {
                throw new SecurityException(LangKey::ERROR_OPEN_REDIRECT, HttpStatus::BAD_REQUEST);
            }

            return $trimmed;
        }

        $parts = parse_url($trimmed);
        if (!is_array($parts)) {
            throw new SecurityException(LangKey::ERROR_OPEN_REDIRECT, HttpStatus::BAD_REQUEST);
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw new SecurityException(LangKey::ERROR_OPEN_REDIRECT, HttpStatus::BAD_REQUEST);
        }

        $allowedHosts = array_map(
            static fn(mixed $h): string => is_string($h) ? strtolower(trim($h)) : '',
            $this->config->getArray(ConfigKey::SECURITY_ALLOWED_HOSTS),
        );

        if (!in_array($host, $allowedHosts, true)) {
            throw new SecurityException(LangKey::ERROR_OPEN_REDIRECT, HttpStatus::BAD_REQUEST, ['host' => $host]);
        }

        return $trimmed;
    }

    public function redirect(string $target, int $status = 302): ResponseInterface
    {
        $safeTarget = $this->validateTarget($target);

        return new Response($status, ['Location' => $safeTarget]);
    }
}
