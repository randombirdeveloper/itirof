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

        $userAgent = $request->getHeaderLine('User-Agent');
        $path = is_string($body['path'] ?? null) ? $body['path'] : '/';

        if (isset($body['metrics']) && is_array($body['metrics'])) {
            foreach ($body['metrics'] as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $metric = is_string($item['metric'] ?? null) ? $item['metric'] : '';
                $rawVal = $item['value'] ?? null;
                $value = is_scalar($rawVal) ? (string) $rawVal : '0';
                $rating = is_string($item['rating'] ?? null) ? $item['rating'] : 'good';
                if ($metric !== '') {
                    $this->vitalsService->ingest($metric, $value, $rating, $path, $userAgent);
                }
            }
        } else {
            $metric = is_string($body['metric'] ?? null) ? $body['metric'] : '';
            $rawVal = $body['value'] ?? null;
            $value = is_scalar($rawVal) ? (string) $rawVal : '0';
            $rating = is_string($body['rating'] ?? null) ? $body['rating'] : 'good';
            if ($metric !== '') {
                $this->vitalsService->ingest($metric, $value, $rating, $path, $userAgent);
            }
        }

        $dto = new PerformanceActionResponse('record_metric', 'Metric recorded');

        return $this->responder->respond($dto, HttpStatus::OK);
    }
}
