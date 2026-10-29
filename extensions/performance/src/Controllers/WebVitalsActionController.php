<?php

declare(strict_types=1);

namespace Extensions\Performance\Controllers;

use App\Enums\HttpStatus;
use App\Http\JsonResponder;
use Extensions\Performance\DTO\PerformanceActionResponse;
use Extensions\Performance\Services\WebVitalsService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class WebVitalsActionController
{
    public function __construct(
        private WebVitalsService $vitalsService,
        private JsonResponder $responder = new JsonResponder(),
    ) {}

    public function record(ServerRequestInterface $request): ResponseInterface
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        if ($body === []) {
            $raw = (string) $request->getBody();
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $body = $decoded;
            }
        }

        $metric = is_string($body['metric'] ?? null) ? $body['metric'] : '';
        $rawVal = $body['value'] ?? null;
        $value = is_scalar($rawVal) ? (string) $rawVal : '0';
        $rating = is_string($body['rating'] ?? null) ? $body['rating'] : 'good';
        $path = is_string($body['path'] ?? null) ? $body['path'] : '/';
        $userAgent = $request->getHeaderLine('User-Agent');

        if ($metric !== '') {
            $this->vitalsService->ingest($metric, $value, $rating, $path, $userAgent);
        }

        $dto = new PerformanceActionResponse('record_metric', 'Metric recorded');

        return $this->responder->respond($dto, HttpStatus::OK);
    }
}
