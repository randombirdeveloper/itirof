<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\HookDispatcherInterface;
use App\Contracts\MailerInterface;
use App\Contracts\QueueInterface;
use App\DTO\MailMessage;
use App\Enums\HookName;
use App\Enums\QueueName;
use App\Queue\Jobs\SendMailJob;

final class MailerService implements MailerInterface
{
    private array $sent = [];

    public function __construct(
        private readonly ?QueueInterface $queue = null,
        private readonly ?HookDispatcherInterface $hooks = null,
    ) {}

    public function send(MailMessage $message): bool
    {
        $cleanTo = strtolower(trim($message->to));
        if ($cleanTo === '' || filter_var($cleanTo, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }
        $this->sent[] = $message;
        $this->hooks?->dispatch(HookName::MAIL_SEND, $message->toArray());

        return true;
    }

    public function queue(MailMessage $message): string
    {
        if ($this->queue !== null) {
            return $this->queue->push(SendMailJob::JOB_KEY, $message->toArray(), QueueName::NOTIFICATIONS);
        }
        $this->send($message);

        return 'sync';
    }

    public function sentMessages(): array
    {
        return $this->sent;
    }
}
