<?php

declare(strict_types=1);

namespace Extensions\Poll\Scheduling;

use App\Contracts\ScheduledTaskInterface;
use Extensions\Poll\Entities\Poll;
use Extensions\Poll\Enums\PollColumn;
use Extensions\Poll\Enums\PollStatus;
use Extensions\Poll\Repositories\PollRepository;

final readonly class CloseExpiredPollsTask implements ScheduledTaskInterface
{
    public const string TASK_KEY = 'poll.close_expired';

    public function __construct(
        private PollRepository $polls = new PollRepository(),
    ) {}

    public function key(): string
    {
        return self::TASK_KEY;
    }

    public function cronExpression(): string
    {
        return '0 * * * *';
    }

    public function run(): void
    {
        $now = time();
        foreach ($this->polls->findActiveOrdered() as $poll) {
            if (!$poll instanceof Poll || $poll->isPinned()) {
                continue;
            }
            $createdAt = $poll->get(PollColumn::CREATED_AT);
            $ts = is_string($createdAt) && $createdAt !== '' ? (strtotime($createdAt) ?: $now) : $now;
            if (($now - $ts) > 604800) {
                $poll->set(PollColumn::STATUS, PollStatus::CLOSED->value);
                $this->polls->save($poll);
            }
        }
    }
}
