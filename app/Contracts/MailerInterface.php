<?php

declare(strict_types=1);

namespace App\Contracts;

use App\DTO\MailMessage;

interface MailerInterface
{
    public function send(MailMessage $message): bool;

    public function queue(MailMessage $message): string;

    public function sentMessages(): array;
}
