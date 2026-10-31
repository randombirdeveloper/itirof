<?php

declare(strict_types=1);

namespace Extensions\Versus\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Versus\Enums\VersusColumn;
use Extensions\Versus\Enums\VersusTable;

#[Table(VersusTable::DUELS)]
#[Fillable(
    VersusColumn::TITLE,
    VersusColumn::OPTION_A,
    VersusColumn::OPTION_B,
    VersusColumn::VOTES_A,
    VersusColumn::VOTES_B,
    VersusColumn::IS_ACTIVE,
)]
#[Hidden]
final class VersusDuel extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public static function usesOptimisticLock(): bool
    {
        return false;
    }

    public function title(): string
    {
        $val = $this->get(VersusColumn::TITLE);

        return is_string($val) ? $val : '';
    }

    public function optionA(): string
    {
        $val = $this->get(VersusColumn::OPTION_A);

        return is_string($val) ? $val : '';
    }

    public function optionB(): string
    {
        $val = $this->get(VersusColumn::OPTION_B);

        return is_string($val) ? $val : '';
    }

    public function votesA(): int
    {
        $val = $this->get(VersusColumn::VOTES_A);

        return is_numeric($val) ? (int) $val : 0;
    }

    public function votesB(): int
    {
        $val = $this->get(VersusColumn::VOTES_B);

        return is_numeric($val) ? (int) $val : 0;
    }

    public function isActive(): bool
    {
        $val = $this->get(VersusColumn::IS_ACTIVE);

        return (is_numeric($val) ? (int) $val : 0) === 1;
    }
}
