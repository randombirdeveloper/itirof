<?php

declare(strict_types=1);

namespace Extensions\Confession\Services;

use App\Exceptions\ValidationException;
use Extensions\Confession\DTO\Request\ToggleReactionRequest;
use Extensions\Confession\Entities\Reaction;
use Extensions\Confession\Enums\ConfessionColumn;
use Extensions\Confession\Enums\ConfessionLang;
use Extensions\Confession\Enums\ReactionTargetType;
use Extensions\Confession\Enums\ReactionType;
use Extensions\Confession\Repositories\CommentRepository;
use Extensions\Confession\Repositories\ConfessionRepository;
use Extensions\Confession\Repositories\ReactionRepository;

final readonly class ReactionService
{
    public function __construct(
        private ReactionRepository $reactions,
        private ConfessionRepository $confessions,
        private CommentRepository $comments,
        private ?SettingService $settings = null,
    ) {}

    public function toggle(ToggleReactionRequest $dto, string $actorSeed): array
    {
        $targetType = ReactionTargetType::tryFrom($dto->target_type);
        $reactionType = ReactionType::tryFrom($dto->reaction_type) ?? ReactionType::UPVOTE;
        if ($targetType === null) {
            throw new ValidationException(['target_type' => [ConfessionLang::ERROR_INVALID_TARGET->value]]);
        }

        $actorHash = hash_hmac('sha256', 'cf_actor:' . $actorSeed, 'confession-reaction-v1');

        $result = $this->reactions->transaction(function () use ($targetType, $dto, $reactionType, $actorHash): array {
            $existing = $this->reactions->findExisting($targetType, $dto->target_id, $reactionType, $actorHash);
            $delta = 1;
            $active = true;

            if ($existing !== null) {
                $this->reactions->delete($existing);
                $delta = -1;
                $active = false;
            } else {
                $this->reactions->save(new Reaction([
                    ConfessionColumn::TARGET_TYPE->value => $targetType->value,
                    ConfessionColumn::TARGET_ID->value => $dto->target_id,
                    ConfessionColumn::REACTION_TYPE->value => $reactionType->value,
                    ConfessionColumn::ACTOR_HASH->value => $actorHash,
                ]));
            }

            $effectiveDelta = $reactionType === ReactionType::UPVOTE ? $delta : 0;
            $newCount = $this->applyCountDelta($targetType, $dto->target_id, $effectiveDelta);

            return [
                'target_type' => $targetType->value,
                'target_id' => $dto->target_id,
                'reaction_type' => $reactionType->value,
                'active' => $active,
                'count' => $newCount,
            ];
        });

        $this->settings?->flushViewCache();

        return is_array($result) ? $result : [];
    }

    private function applyCountDelta(ReactionTargetType $targetType, int $targetId, int $delta): int
    {
        if ($targetType === ReactionTargetType::CONFESSION) {
            $confession = $this->confessions->findById($targetId);
            if ($confession === null) {
                throw new ValidationException(['target_id' => [ConfessionLang::ERROR_INVALID_TARGET->value]]);
            }
            if ($delta === 0) {
                return $confession->upvoteCount();
            }
            $updated = max(0, $confession->upvoteCount() + $delta);
            $confession->set(ConfessionColumn::UPVOTE_COUNT, $updated);
            $this->confessions->save($confession);

            return $updated;
        }

        $comment = $this->comments->findById($targetId);
        if ($comment === null) {
            throw new ValidationException(['target_id' => [ConfessionLang::ERROR_INVALID_TARGET->value]]);
        }
        if ($delta === 0) {
            return $comment->upvoteCount();
        }
        $updated = max(0, $comment->upvoteCount() + $delta);
        $comment->set(ConfessionColumn::UPVOTE_COUNT, $updated);
        $this->comments->save($comment);

        return $updated;
    }
}
