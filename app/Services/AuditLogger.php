<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\AuditLoggerInterface;
use App\Contracts\AuditLogRepositoryInterface;
use App\Contracts\ErrorHandlerInterface;
use App\Contracts\LoggerFactoryInterface;
use App\Database\SchemaBuilder;
use App\Entities\AuditLog;
use App\Enums\AuditLogColumn;
use App\Enums\LogChannel;
use App\Enums\SecurityEvent;
use App\Enums\TableName;
use App\Logging\LoggerFactory;
use App\Repositories\AuditLogRepository;
use Throwable;

final readonly class AuditLogger implements AuditLoggerInterface
{
    public function __construct(
        private LoggerFactoryInterface $loggerFactory = new LoggerFactory(),
        private ?SchemaBuilder $schema = new SchemaBuilder(),
        private AuditLogRepositoryInterface $logs = new AuditLogRepository(),
        private ?ErrorHandlerInterface $errorHandler = null,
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
                $this->logs->save((new AuditLog())->fill([
                    AuditLogColumn::USER_ID->value => $userId,
                    AuditLogColumn::EVENT->value => $event->value,
                    AuditLogColumn::CONTEXT_JSON->value => is_string($encoded) ? $encoded : '{}',
                    AuditLogColumn::IP_ADDRESS->value => $ipAddress,
                ]));
            }
        } catch (Throwable $exception) {
            $this->errorHandler?->report($exception);
        }
    }
}
