<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Entities\QueueJob;
use App\Enums\JobStatus;
use App\Enums\QueueJobColumn;
use App\Enums\QueueName;
use App\Enums\SortDirection;
use App\Enums\SqlOperator;
use DateTimeImmutable;
use DateTimeZone;

final class QueueJobRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return QueueJob::class;
    }

    public function save(QueueJob $job): QueueJob
    {
        return $job->save();
    }

    public function findByJobId(string $jobId): ?QueueJob
    {
        $entity = $this->query()
            ->where(QueueJobColumn::JOB_ID, $jobId)
            ->first();

        return $entity instanceof QueueJob ? $entity : null;
    }

    public function reserveNextDue(QueueName $queue, ?string $nowAtom = null): ?QueueJob
    {
        $now = $nowAtom ?? (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format(DATE_ATOM);

        $reserved = $this->transaction(function () use ($queue, $now): ?QueueJob {
            $candidate = $this->query()
                ->where(QueueJobColumn::QUEUE, $queue->value)
                ->where(QueueJobColumn::STATUS, JobStatus::PENDING->value)
                ->where(QueueJobColumn::AVAILABLE_AT, $now, SqlOperator::LTE)
                ->orderBy(QueueJobColumn::ID, SortDirection::ASC)
                ->first();

            if (!$candidate instanceof QueueJob || $candidate->id() === null) {
                return null;
            }

            $nextAttempts = $candidate->attempts() + 1;
            $updated = $this->query()
                ->where(QueueJobColumn::ID, $candidate->id())
                ->where(QueueJobColumn::STATUS, JobStatus::PENDING->value)
                ->updateValues([
                    QueueJobColumn::STATUS->value => JobStatus::RESERVED->value,
                    QueueJobColumn::ATTEMPTS->value => $nextAttempts,
                    QueueJobColumn::RESERVED_AT->value => $now,
                    QueueJobColumn::UPDATED_AT->value => $now,
                ]);

            if ($updated === 0) {
                return null;
            }

            $candidate->set(QueueJobColumn::STATUS, JobStatus::RESERVED);
            $candidate->set(QueueJobColumn::ATTEMPTS, $nextAttempts);
            $candidate->set(QueueJobColumn::RESERVED_AT, $now);

            return $candidate;
        });

        return $reserved instanceof QueueJob ? $reserved : null;
    }

    public function deleteByJobId(string $jobId): int
    {
        return $this->query()
            ->where(QueueJobColumn::JOB_ID, $jobId)
            ->forceDelete();
    }

    public function releaseJob(string $jobId, string $availableAt, string $error = ''): bool
    {
        $now = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format(DATE_ATOM);

        return $this->query()
            ->where(QueueJobColumn::JOB_ID, $jobId)
            ->updateValues([
                QueueJobColumn::STATUS->value => JobStatus::PENDING->value,
                QueueJobColumn::AVAILABLE_AT->value => $availableAt,
                QueueJobColumn::RESERVED_AT->value => null,
                QueueJobColumn::LAST_ERROR->value => $error !== '' ? $error : null,
                QueueJobColumn::UPDATED_AT->value => $now,
            ]) > 0;
    }

    public function countPending(?QueueName $queue = null): int
    {
        $query = $this->query()
            ->where(QueueJobColumn::STATUS, JobStatus::PENDING->value);

        if ($queue !== null) {
            $query->where(QueueJobColumn::QUEUE, $queue->value);
        }

        return $query->count();
    }
}
