<?php

declare(strict_types=1);

namespace Extensions\Versus\Services;

use App\Contracts\SanitizerInterface;
use App\Support\Sanitizer;
use Extensions\Versus\DTO\Request\StoreVersusDuelRequest;
use Extensions\Versus\DTO\Request\VoteVersusDuelRequest;
use Extensions\Versus\Entities\VersusDuel;
use Extensions\Versus\Entities\VersusVote;
use Extensions\Versus\Enums\VersusColumn;
use Extensions\Versus\Repositories\VersusDuelRepository;
use Extensions\Versus\Repositories\VersusVoteRepository;

final readonly class VersusService
{
    public function __construct(
        private VersusDuelRepository $duels = new VersusDuelRepository(),
        private VersusVoteRepository $votes = new VersusVoteRepository(),
        private SanitizerInterface $sanitizer = new Sanitizer(),
    ) {}

    public function listDuels(): array
    {
        $items = [];
        foreach ($this->duels->findAllOrdered(30) as $duel) {
            if ($duel instanceof VersusDuel) {
                $items[] = $this->formatDuel($duel);
            }
        }

        return ['duels' => $items];
    }

    public function vote(VoteVersusDuelRequest $request, string $voterKey): array
    {
        $duel = $this->duels->findById($request->duel_id);
        if (!$duel instanceof VersusDuel || !$duel->isActive()) {
            return [];
        }
        $side = strtolower(trim($request->side)) === 'b' ? 'b' : 'a';
        $did = (int) ($duel->id() ?? 0);
        if ($this->votes->findByDuelAndVoter($did, $voterKey) === null) {
            $this->votes->save(new VersusVote([
                VersusColumn::DUEL_ID->value => $did,
                VersusColumn::VOTER_KEY->value => $voterKey,
                VersusColumn::SIDE->value => $side,
            ]));
            $this->duels->incrementSide($did, $side);
            $duel = $this->duels->findById($did) ?? $duel;
        }

        return $this->formatDuel($duel);
    }

    public function storeDuel(StoreVersusDuelRequest $request): array
    {
        $saved = $this->duels->save(new VersusDuel([
            VersusColumn::TITLE->value => $this->sanitizer->cleanText($request->title),
            VersusColumn::OPTION_A->value => $this->sanitizer->cleanText($request->option_a),
            VersusColumn::OPTION_B->value => $this->sanitizer->cleanText($request->option_b),
            VersusColumn::VOTES_A->value => 0,
            VersusColumn::VOTES_B->value => 0,
            VersusColumn::IS_ACTIVE->value => 1,
        ]));

        return $this->formatDuel($saved);
    }

    private function formatDuel(VersusDuel $duel): array
    {
        $a = $duel->votesA();
        $b = $duel->votesB();
        $total = max(1, $a + $b);

        return [
            'id' => (int) ($duel->id() ?? 0),
            'title' => $duel->title(),
            'option_a' => $duel->optionA(),
            'option_b' => $duel->optionB(),
            'votes_a' => $a,
            'votes_b' => $b,
            'percent_a' => (int) round(($a / $total) * 100),
            'percent_b' => (int) round(($b / $total) * 100),
            'is_active' => $duel->isActive(),
        ];
    }
}
