<?php

declare(strict_types=1);

namespace App\Http;

use App\Contracts\ResponseDtoInterface;
use App\Enums\HttpStatus;
use App\Http\Message\Response;
use App\Http\Message\Stream;
use Psr\Http\Message\ResponseInterface;

final readonly class JsonResponder
{
    public function respond(ResponseDtoInterface $dto, HttpStatus $status = HttpStatus::OK, array $headers = []): ResponseInterface
    {
        $encoded = json_encode($dto->toArray(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $body = is_string($encoded) ? $encoded : '{}';
        $mergedHeaders = array_merge(['Content-Type' => 'application/json; charset=utf-8'], $headers);

        return new Response($status->value, $mergedHeaders, new Stream($body));
    }
}
