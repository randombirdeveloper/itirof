<?php

declare(strict_types=1);

namespace App\Controllers;

use App\DTO\Request\HealthCheckRequest;
use App\Http\JsonResponder;
use App\Mappers\SystemStatusMapper;
use App\Services\SystemStatusService;
use Psr\Http\Message\ResponseInterface;

final readonly class SystemController
{
    public function __construct(
        private SystemStatusService $statusService,
        private SystemStatusMapper $mapper = new SystemStatusMapper(),
        private JsonResponder $responder = new JsonResponder(),
    ) {}

    public function health(HealthCheckRequest $request): ResponseInterface
    {
        $data = $this->statusService->check($request->locale);

        return $this->responder->respond($this->mapper->toResponse($data));
    }
}
