<?php

declare(strict_types=1);

namespace App\Http\Message;

use App\Enums\HttpStatus;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;

final class Response implements ResponseInterface
{
    use MessageTrait;

    private int $statusCode;
    private string $reasonPhrase;

    public function __construct(
        int $status = 200,
        array $headers = [],
        StreamInterface|string|null $body = null,
        string $reason = '',
    ) {
        $this->statusCode = $status;
        $statusEnum = HttpStatus::tryFrom($status);
        $this->reasonPhrase = $reason !== '' ? $reason : ($statusEnum !== null ? $statusEnum->name : 'OK');
        $this->body = $body instanceof StreamInterface ? $body : new Stream((string) ($body ?? ''));

        foreach ($headers as $name => $value) {
            if (is_string($name)) {
                $this->setHeaderInternal($name, $value);
            }
        }
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function withStatus(int $code, string $reasonPhrase = ''): ResponseInterface
    {
        $clone = clone $this;
        $clone->statusCode = $code;
        $statusEnum = HttpStatus::tryFrom($code);
        $clone->reasonPhrase = $reasonPhrase !== '' ? $reasonPhrase : ($statusEnum !== null ? $statusEnum->name : 'OK');

        return $clone;
    }

    public function getReasonPhrase(): string
    {
        return $this->reasonPhrase;
    }
}
