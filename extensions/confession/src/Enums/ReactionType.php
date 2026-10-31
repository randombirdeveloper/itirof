<?php

declare(strict_types=1);

namespace Extensions\Confession\Enums;

enum ReactionType: string
{
    case UPVOTE = 'upvote';
    case HELPFUL = 'helpful';
    case FUNNY = 'funny';
    case SURPRISED = 'surprised';
    case EMPATHY = 'empathy';
    case SAD = 'sad';
    case BOOKMARK = 'bookmark';

    public function label(): string
    {
        return $this->value;
    }

    public function icon(): ConfessionIcon
    {
        return match ($this) {
            self::UPVOTE => ConfessionIcon::HEART,
            self::HELPFUL => ConfessionIcon::THUMBS_UP,
            self::FUNNY => ConfessionIcon::FACE_LAUGH,
            self::SURPRISED => ConfessionIcon::BOLT,
            self::EMPATHY => ConfessionIcon::HAND_HOLDING_HEART,
            self::SAD => ConfessionIcon::CLOUD_RAIN,
            self::BOOKMARK => ConfessionIcon::BOOKMARK,
        };
    }
}
