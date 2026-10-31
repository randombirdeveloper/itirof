<?php

declare(strict_types=1);

namespace Extensions\Versus\Seeders;

use App\Contracts\SeederInterface;
use Extensions\Versus\Entities\VersusDuel;
use Extensions\Versus\Enums\VersusColumn;
use Extensions\Versus\Repositories\VersusDuelRepository;

final readonly class VersusDatabaseSeeder implements SeederInterface
{
    public function __construct(
        private VersusDuelRepository $duels = new VersusDuelRepository(),
    ) {}

    public function run(): void
    {
        if (count($this->duels->findAllOrdered(1)) > 0) {
            return;
        }

        $this->duels->save(new VersusDuel([
            VersusColumn::TITLE->value => 'Gece Calisma Tercihi',
            VersusColumn::OPTION_A->value => 'Merkez Kutuphane',
            VersusColumn::OPTION_B->value => 'Kampus Kafe',
            VersusColumn::VOTES_A->value => 14,
            VersusColumn::VOTES_B->value => 9,
            VersusColumn::IS_ACTIVE->value => 1,
        ]));
    }
}
