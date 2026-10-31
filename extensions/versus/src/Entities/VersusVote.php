<?php

declare(strict_types=1);

namespace Extensions\Versus\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Versus\Enums\VersusColumn;
use Extensions\Versus\Enums\VersusTable;

#[Table(VersusTable::VOTES)]
#[Fillable(
    VersusColumn::DUEL_ID,
    VersusColumn::VOTER_KEY,
    VersusColumn::SIDE,
)]
#[Hidden]
final class VersusVote extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public static function usesOptimisticLock(): bool
    {
        return false;
    }

    public function duelId(): int
    {
        $val = $this->get(VersusColumn::DUEL_ID);

        return is_numeric($val) ? (int) $val : 0;
    }

    public function voterKey(): string
    {
        $val = $this->get(VersusColumn::VOTER_KEY);

        return is_string($val) ? $val : '';
    }

    public function side(): string
    {
        $val = $this->get(VersusColumn::SIDE);

        return is_string($val) ? $val : 'a';
    }
}
