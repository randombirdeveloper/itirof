<?php

declare(strict_types=1);

use App\Contracts\MigrationInterface;
use App\Database\SchemaBuilder;
use App\Enums\FailedJobColumn;
use App\Enums\QueueJobColumn;
use App\Enums\TableName;

return new class implements MigrationInterface {
    public function up(SchemaBuilder $schema): void
    {
        $schema->create(TableName::QUEUE_JOBS)
            ->id(QueueJobColumn::ID)
            ->string(QueueJobColumn::JOB_ID, 64)
            ->unique(QueueJobColumn::JOB_ID)
            ->string(QueueJobColumn::QUEUE, 64)
            ->string(QueueJobColumn::JOB_KEY, 150)
            ->longText(QueueJobColumn::PAYLOAD_JSON)
            ->string(QueueJobColumn::STATUS, 32)
            ->int(QueueJobColumn::ATTEMPTS, 0)
            ->int(QueueJobColumn::MAX_ATTEMPTS, 3)
            ->string(QueueJobColumn::AVAILABLE_AT, 40)
            ->nullableString(QueueJobColumn::RESERVED_AT, 40)
            ->longText(QueueJobColumn::LAST_ERROR, nullable: true)
            ->timestamps()
            ->index(QueueJobColumn::QUEUE, QueueJobColumn::STATUS, QueueJobColumn::AVAILABLE_AT)
            ->build();

        $schema->create(TableName::FAILED_JOBS)
            ->id(FailedJobColumn::ID)
            ->string(FailedJobColumn::JOB_ID, 64)
            ->unique(FailedJobColumn::JOB_ID)
            ->string(FailedJobColumn::QUEUE, 64)
            ->string(FailedJobColumn::JOB_KEY, 150)
            ->longText(FailedJobColumn::PAYLOAD_JSON)
            ->int(FailedJobColumn::ATTEMPTS, 1)
            ->int(FailedJobColumn::MAX_ATTEMPTS, 3)
            ->longText(FailedJobColumn::ERROR_MESSAGE)
            ->string(FailedJobColumn::FAILED_AT, 40)
            ->timestamps()
            ->index(FailedJobColumn::QUEUE)
            ->index(FailedJobColumn::FAILED_AT)
            ->build();
    }

    public function down(SchemaBuilder $schema): void
    {
        $schema->dropIfExists(TableName::FAILED_JOBS);
        $schema->dropIfExists(TableName::QUEUE_JOBS);
    }
};

