<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Contracts\CommandInterface;
use App\Contracts\QueueInterface;
use App\Contracts\TranslatorInterface;
use App\Enums\CommandName;
use App\Enums\FailedJobColumn;
use App\Enums\LangKey;
use App\Enums\QueueName;
use App\Enums\TranslationParam;
use App\I18n\Translator;
use App\Queue\DatabaseQueue;
use App\Queue\QueueWorker;

final readonly class QueueCommand implements CommandInterface
{
    public function __construct(
        private CommandName $commandName = CommandName::QUEUE_WORK,
        private QueueInterface $queue = new DatabaseQueue(),
        private QueueWorker $worker = new QueueWorker(),
        private TranslatorInterface $translator = new Translator(),
    ) {}

    public function name(): CommandName
    {
        return $this->commandName;
    }

    public function execute(array $arguments = []): string
    {
        return match ($this->commandName) {
            CommandName::QUEUE_WORK => $this->work($arguments),
            CommandName::QUEUE_RETRY => $this->retry($arguments),
            CommandName::QUEUE_FAILED => $this->failed($arguments),
            CommandName::QUEUE_PRUNE => $this->prune($arguments),
            default => '',
        };
    }

    private function work(array $arguments): string
    {
        $rawQueue = is_string($arguments[0] ?? null) ? trim($arguments[0]) : '';
        $maxJobs = is_numeric($arguments[1] ?? null) ? max(1, (int) $arguments[1]) : 50;

        if ($rawQueue !== '' && QueueName::tryFrom($rawQueue) !== null) {
            $processed = $this->worker->workBatch(QueueName::from($rawQueue), $maxJobs);
        } else {
            $processed = 0;
            foreach (QueueName::cases() as $queueName) {
                $remaining = $maxJobs - $processed;
                if ($remaining <= 0) {
                    break;
                }
                $processed += $this->worker->workBatch($queueName, $remaining);
            }
        }

        return $this->translator->get(LangKey::CLI_QUEUE_WORK_DONE, [
            TranslationParam::COUNT->value => (string) $processed,
        ]);
    }

    private function retry(array $arguments): string
    {
        $failedId = is_string($arguments[0] ?? null) ? trim($arguments[0]) : null;
        $requeued = $this->queue->retryFailed($failedId !== '' ? $failedId : null);

        return $this->translator->get(LangKey::CLI_QUEUE_RETRY_DONE, [
            TranslationParam::COUNT->value => (string) $requeued,
        ]);
    }

    private function failed(array $arguments): string
    {
        $limit = is_numeric($arguments[0] ?? null) ? max(1, (int) $arguments[0]) : 50;
        $count = $this->queue->failedCount();
        $summary = $this->translator->get(LangKey::CLI_QUEUE_FAILED_LIST, [
            TranslationParam::COUNT->value => (string) $count,
        ]);

        $lines = [$summary];
        foreach ($this->queue->failedJobs($limit) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $jobId = is_string($row[FailedJobColumn::JOB_ID->value] ?? null) ? $row[FailedJobColumn::JOB_ID->value] : '';
            $jobKey = is_string($row[FailedJobColumn::JOB_KEY->value] ?? null) ? $row[FailedJobColumn::JOB_KEY->value] : '';
            $err = is_string($row[FailedJobColumn::ERROR_MESSAGE->value] ?? null) ? $row[FailedJobColumn::ERROR_MESSAGE->value] : '';
            $lines[] = sprintf('[%s] %s: %s', $jobId, $jobKey, $err);
        }

        return implode(PHP_EOL, $lines);
    }

    private function prune(array $arguments): string
    {
        $olderThan = is_numeric($arguments[0] ?? null) ? max(0, (int) $arguments[0]) : 604800;
        $pruned = $this->queue->pruneFailed($olderThan);

        return $this->translator->get(LangKey::CLI_QUEUE_PRUNE_DONE, [
            TranslationParam::COUNT->value => (string) $pruned,
        ]);
    }
}
