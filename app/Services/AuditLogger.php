<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\AuditLoggerInterface;
use App\Contracts\LoggerFactoryInterface;
use App\Database\SchemaBuilder;
use App\Entities\AuditLog;
use App\Enums\LogChannel;
use App\Enums\PivotColumn;
use App\Enums\SecurityEvent;
use App\Enums\TableName;
use App\Logging\LoggerFactory;
use Throwable;

final readonly class AuditLogger implements AuditLoggerInterface
{
    public function __construct(
        private LoggerFactoryInterface $loggerFactory = new LoggerFactory(),
        private ?SchemaBuilder $schema = null,
    ) {}

    public function record(SecurityEvent $event, ?int $userId = null, array $context = [], ?string $ipAddress = null): void
    {
        $this->loggerFactory->channel(LogChannel::AUDIT)->info($event->value, array_merge($context, [
            'user_id' => $userId,
            'ip' => $ipAddress,
        ]));

        try {
            if ($this->schema !== null && $this->schema->hasTable(TableName::AUDIT_LOGS)) {
                $encoded = json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                (new AuditLog())->fill([
                    PivotColumn::USER_ID->value => $userId,
                    'event' => $event->value,
                    'context_json' => is_string($encoded) ? $encoded : '{}',
                    'ip_address' => $ipAddress,
                ])->save();
            }
        } catch (Throwable) {
        }
    }
}
