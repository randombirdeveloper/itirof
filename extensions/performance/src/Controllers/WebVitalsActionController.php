<?php

declare(strict_types=1);

namespace Extensions\Performance\Controllers;

use App\DTO\Request\RequestDtoFactory;
use App\Enums\HttpStatus;
use App\Http\JsonResponder;
use Extensions\Performance\DTO\PerformanceActionResponse;
use Extensions\Performance\DTO\Request\RecordWebVitalsRequest;
use Extensions\Performance\Services\WebVitalsService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class WebVitalsActionController
{
    public function __construct(
        private WebVitalsService $vitalsService,
        private JsonResponder $responder = new JsonResponder(),
        private RequestDtoFactory $dtoFactory = new RequestDtoFactory(),
    ) {}

    public function record(ServerRequestInterface $request, ?RecordWebVitalsRequest $dto = null): ResponseInterface
    {
        $resolved = $dto;
        if (!$resolved instanceof RecordWebVitalsRequest || ($resolved->metric === '' && $resolved->metrics === [])) {
            $raw = (string) $request->getBody();
            $decoded = $raw !== '' ? json_decode($raw, true) : null;
            if (is_array($decoded)) {
                $allowed = array_intersect_key($decoded, array_flip(['path', 'metric', 'value', 'rating', 'metrics']));
                $fromJson = $this->dtoFactory->fromArray(RecordWebVitalsRequest::class, $allowed);
                if ($fromJson instanceof RecordWebVitalsRequest) {
                    $resolved = $fromJson;
                }
            } elseif (!$resolved instanceof RecordWebVitalsRequest) {
                $fromReq = $this->dtoFactory->fromRequest(RecordWebVitalsRequest::class, $request);
                if ($fromReq instanceof RecordWebVitalsRequest) {
                    $resolved = $fromReq;
                }
            }
        }

        if ($resolved instanceof RecordWebVitalsRequest) {
            $this->vitalsService->ingestBeacon($resolved, $request->getHeaderLine('User-Agent'));
        }

        $responseDto = new PerformanceActionResponse('record_metric', 'Metric recorded');

        return $this->responder->respond($responseDto, HttpStatus::OK);
    }
}
