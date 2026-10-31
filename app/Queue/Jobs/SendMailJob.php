<?php

declare(strict_types=1);

namespace App\Queue\Jobs;

use App\Contracts\JobHandlerInterface;
use App\Contracts\MailerInterface;
use App\DTO\MailMessage;
use App\DTO\Queue\JobPayload;

final readonly class SendMailJob implements JobHandlerInterface
{
    public const string JOB_KEY = 'core.mail.send';

    public function __construct(
        private MailerInterface $mailer,
    ) {}

    public function key(): string
    {
        return self::JOB_KEY;
    }

    public function handle(JobPayload $job): void
    {
        $this->mailer->send(MailMessage::fromArray($job->payload));
    }
}
