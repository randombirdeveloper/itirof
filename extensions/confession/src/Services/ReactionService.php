<?php

declare(strict_types=1);

namespace Extensions\Confession\Services;

use App\Enums\Locale;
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
        private ?ConfessionService $confessionService = null,
    ) {}

    public function toggle(ToggleReactionRequest $dto, string $actorSeed): array
    {
        $targetType = ReactionTargetType::tryFrom($dto->target_type);
        $reactionType = ReactionType::tryFrom($dto->reaction_type) ?? ReactionType::UPVOTE;
        if ($targetType === null) {
            throw new ValidationException(['target_type' => [ConfessionLang::ERROR_INVALID_TARGET->value]]);
        }

        $actorHash = $this->actorHash($actorSeed);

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

            $effectiveDelta = $reactionType !== ReactionType::BOOKMARK ? $delta : 0;
            $newCount = $this->applyCountDelta($targetType, $dto->target_id, $effectiveDelta);
            $breakdown = $targetType === ReactionTargetType::CONFESSION
                ? $this->reactions->countBreakdownForTarget($targetType, $dto->target_id)
                : [];

            return [
                'target_type' => $targetType->value,
                'target_id' => $dto->target_id,
                'reaction_type' => $reactionType->value,
                'active' => $active,
                'count' => $newCount,
                'breakdown' => $breakdown,
            ];
        });

        $this->settings?->flushViewCache();

        return is_array($result) ? $result : [];
    }

    public function getBookmarkedConfessions(string $actorSeed, ?Locale $locale = null): array
    {
        $ids = $this->reactions->findBookmarkedConfessionIds($this->actorHash($actorSeed));
        if ($ids === [] || $this->confessionService === null) {
            return [];
        }

        $feed = $this->confessionService->getFeedByIds($ids, $locale);

        return is_array($feed['items'] ?? null) ? $feed['items'] : [];
    }

    public function actorHash(string $actorSeed): string
    {
        return hash_hmac('sha256', 'cf_actor:' . $actorSeed, 'confession-reaction-v1');
    }

    private function applyCountDelta(ReactionTargetType $targetType, int $targetId, int $delta): int
    {
        if ($targetType === ReactionTargetType::CONFESSION) {
            $confession = $this->confessions->findById($targetId);
            if ($confession === null) {
                throw new ValidationException(['target_id' => [ConfessionLang::ERROR_INVALID_TARGET->value]]);
            }

            return $delta === 0 ? $confession->upvoteCount() : $this->confessions->incrementUpvoteCount($targetId, $delta);
        }

        $comment = $this->comments->findById($targetId);
        if ($comment === null) {
            throw new ValidationException(['target_id' => [ConfessionLang::ERROR_INVALID_TARGET->value]]);
        }

        return $delta === 0 ? $comment->upvoteCount() : $this->comments->incrementUpvoteCount($targetId, $delta);
    }
}
