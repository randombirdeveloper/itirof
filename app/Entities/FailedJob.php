<?php

declare(strict_types=1);

namespace App\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Enums\FailedJobColumn;
use App\Enums\QueueName;
use App\Enums\TableName;

#[Table(TableName::FAILED_JOBS)]
#[Fillable(
    FailedJobColumn::JOB_ID,
    FailedJobColumn::QUEUE,
    FailedJobColumn::JOB_KEY,
    FailedJobColumn::PAYLOAD_JSON,
    FailedJobColumn::ATTEMPTS,
    FailedJobColumn::MAX_ATTEMPTS,
    FailedJobColumn::ERROR_MESSAGE,
    FailedJobColumn::FAILED_AT,
)]
#[Hidden]
final class FailedJob extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public static function usesOptimisticLock(): bool
    {
        return false;
    }

    public function jobId(): string
    {
        $raw = $this->get(FailedJobColumn::JOB_ID);

        return is_string($raw) ? $raw : '';
    }

    public function queue(): QueueName
    {
        $raw = $this->get(FailedJobColumn::QUEUE);

        return is_string($raw) ? (QueueName::tryFrom($raw) ?? QueueName::DEFAULT) : QueueName::DEFAULT;
    }

    public function jobKey(): string
    {
        $raw = $this->get(FailedJobColumn::JOB_KEY);

        return is_string($raw) ? $raw : '';
    }

    public function payloadJson(): string
    {
        $raw = $this->get(FailedJobColumn::PAYLOAD_JSON);

        return is_string($raw) ? $raw : '{}';
    }

    public function decodedPayload(): array
    {
        $decoded = json_decode($this->payloadJson(), true, 64);

        return is_array($decoded) ? $decoded : [];
    }

    public function attempts(): int
    {
        $raw = $this->get(FailedJobColumn::ATTEMPTS);

        return is_numeric($raw) ? (int) $raw : 0;
    }

    public function maxAttempts(): int
    {
        $raw = $this->get(FailedJobColumn::MAX_ATTEMPTS);

        return is_numeric($raw) ? max(1, (int) $raw) : 3;
    }

    public function errorMessage(): string
    {
        $raw = $this->get(FailedJobColumn::ERROR_MESSAGE);

        return is_string($raw) ? $raw : '';
    }

    public function failedAt(): string
    {
        $raw = $this->get(FailedJobColumn::FAILED_AT);

        return is_string($raw) ? $raw : '';
    }
}
