<?php

declare(strict_types=1);

namespace App\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\DTO\Queue\JobPayload;
use App\Enums\JobStatus;
use App\Enums\QueueJobColumn;
use App\Enums\QueueName;
use App\Enums\TableName;

#[Table(TableName::QUEUE_JOBS)]
#[Fillable(
    QueueJobColumn::JOB_ID,
    QueueJobColumn::QUEUE,
    QueueJobColumn::JOB_KEY,
    QueueJobColumn::PAYLOAD_JSON,
    QueueJobColumn::STATUS,
    QueueJobColumn::ATTEMPTS,
    QueueJobColumn::MAX_ATTEMPTS,
    QueueJobColumn::AVAILABLE_AT,
    QueueJobColumn::RESERVED_AT,
    QueueJobColumn::LAST_ERROR,
)]
#[Hidden]
final class QueueJob extends BaseEntity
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
        $raw = $this->get(QueueJobColumn::JOB_ID);

        return is_string($raw) ? $raw : '';
    }

    public function queue(): QueueName
    {
        $raw = $this->get(QueueJobColumn::QUEUE);

        return is_string($raw) ? (QueueName::tryFrom($raw) ?? QueueName::DEFAULT) : QueueName::DEFAULT;
    }

    public function jobKey(): string
    {
        $raw = $this->get(QueueJobColumn::JOB_KEY);

        return is_string($raw) ? $raw : '';
    }

    public function payloadJson(): string
    {
        $raw = $this->get(QueueJobColumn::PAYLOAD_JSON);

        return is_string($raw) ? $raw : '{}';
    }

    public function decodedPayload(): array
    {
        $decoded = json_decode($this->payloadJson(), true, 64);

        return is_array($decoded) ? $decoded : [];
    }

    public function status(): JobStatus
    {
        $raw = $this->get(QueueJobColumn::STATUS);

        return is_string($raw) ? (JobStatus::tryFrom($raw) ?? JobStatus::PENDING) : JobStatus::PENDING;
    }

    public function attempts(): int
    {
        $raw = $this->get(QueueJobColumn::ATTEMPTS);

        return is_numeric($raw) ? (int) $raw : 0;
    }

    public function maxAttempts(): int
    {
        $raw = $this->get(QueueJobColumn::MAX_ATTEMPTS);

        return is_numeric($raw) ? max(1, (int) $raw) : 3;
    }

    public function availableAt(): string
    {
        $raw = $this->get(QueueJobColumn::AVAILABLE_AT);

        return is_string($raw) ? $raw : '';
    }

    public function createdAt(): string
    {
        $raw = $this->get(QueueJobColumn::CREATED_AT);

        return is_string($raw) ? $raw : '';
    }

    public function toJobPayload(): JobPayload
    {
        return new JobPayload(
            id: $this->jobId(),
            jobKey: $this->jobKey(),
            queue: $this->queue(),
            payload: $this->decodedPayload(),
            attempts: $this->attempts(),
            maxAttempts: $this->maxAttempts(),
            availableAt: $this->availableAt(),
            createdAt: $this->createdAt(),
        );
    }
}
