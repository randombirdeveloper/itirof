<?php

declare(strict_types=1);

namespace Extensions\Poll\Repositories;

use App\Repositories\BaseRepository;
use Extensions\Poll\Entities\PollVote;
use Extensions\Poll\Enums\PollColumn;

final class PollVoteRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return PollVote::class;
    }

    public function findVotedOptionId(int $pollId, string $voterFingerprint): ?int
    {
        if ($pollId <= 0 || $voterFingerprint === '') {
            return null;
        }
        $vote = $this->query()
            ->where(PollColumn::POLL_ID, $pollId)
            ->where(PollColumn::VOTER_FINGERPRINT, $voterFingerprint)
            ->first();

        return $vote instanceof PollVote ? $vote->optionId() : null;
    }

    public function hasVotedOption(int $pollId, int $optionId, string $voterFingerprint): bool
    {
        if ($pollId <= 0 || $optionId <= 0 || $voterFingerprint === '') {
            return false;
        }

        return $this->query()
            ->where(PollColumn::POLL_ID, $pollId)
            ->where(PollColumn::OPTION_ID, $optionId)
            ->where(PollColumn::VOTER_FINGERPRINT, $voterFingerprint)
            ->first() instanceof PollVote;
    }

    public function recordVote(int $pollId, int $optionId, string $voterFingerprint): PollVote
    {
        $vote = new PollVote([
            PollColumn::POLL_ID->value => $pollId,
            PollColumn::OPTION_ID->value => $optionId,
            PollColumn::VOTER_FINGERPRINT->value => $voterFingerprint,
        ]);

        return $vote->save();
    }

    public function deleteByPollId(int $pollId): void
    {
        $this->query()->where(PollColumn::POLL_ID, $pollId)->delete();
    }
}
