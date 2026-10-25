<?php

declare(strict_types=1);

namespace App\Security;

use App\Contracts\CsrfGuardInterface;
use App\Contracts\SessionInterface;
use App\Enums\HttpMethod;
use App\Enums\LangKey;
use App\Enums\SessionKey;
use App\Exceptions\CsrfException;
use Psr\Http\Message\ServerRequestInterface;

final readonly class CsrfGuard implements CsrfGuardInterface
{
    public function __construct(
        private SessionInterface $session,
    ) {}

    public function token(): string
    {
        $existing = $this->session->get(SessionKey::CSRF_TOKEN);
        if (is_string($existing) && strlen($existing) === 64) {
            return $existing;
        }

        return $this->rotateToken();
    }

    public function rotateToken(): string
    {
        $token = bin2hex(random_bytes(32));
        $this->session->set(SessionKey::CSRF_TOKEN, $token);

        return $token;
    }

    public function verifyRequest(ServerRequestInterface $request): void
    {
        $method = HttpMethod::tryFrom(strtoupper($request->getMethod()));
        if ($method !== null && !in_array($method, [HttpMethod::POST, HttpMethod::PUT, HttpMethod::PATCH, HttpMethod::DELETE], true)) {
            return;
        }

        $expected = $this->session->get(SessionKey::CSRF_TOKEN);
        if (!is_string($expected) || strlen($expected) !== 64) {
            throw new CsrfException(LangKey::ERROR_CSRF_INVALID);
        }

        $parsedBody = $request->getParsedBody();
        $bodyToken = is_array($parsedBody) && is_string($parsedBody['_csrf'] ?? null)
            ? $parsedBody['_csrf']
            : '';
        $headerToken = $request->getHeaderLine('X-CSRF-Token');
        $validBody = $bodyToken !== '' && hash_equals($expected, $bodyToken);
        $validHeader = $headerToken !== '' && hash_equals($expected, $headerToken);

        if (!$validBody && !$validHeader) {
            throw new CsrfException(LangKey::ERROR_CSRF_INVALID);
        }
    }
}
