<?php

declare(strict_types=1);

namespace App\Mappers;

use App\DTO\Response\SystemStatusResponse;

final readonly class SystemStatusMapper
{
    public function toResponse(array $statusData): SystemStatusResponse
    {
        return new SystemStatusResponse(
            status: isset($statusData['status']) && is_string($statusData['status']) ? $statusData['status'] : '',
            environment: isset($statusData['environment']) && is_string($statusData['environment']) ? $statusData['environment'] : '',
            locale: isset($statusData['locale']) && is_string($statusData['locale']) ? $statusData['locale'] : '',
        );
    }
}
