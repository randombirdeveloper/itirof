<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Enums\SecurityEvent;

interface AuditLoggerInterface
{
    public function record(SecurityEvent $event, ?int $userId = null, array $context = [], ?string $ipAddress = null): void;
}
