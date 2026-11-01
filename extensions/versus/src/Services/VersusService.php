<?php

declare(strict_types=1);

namespace Extensions\Versus\Services;

use App\Contracts\ContentScreenerInterface;
use App\Contracts\SanitizerInterface;
use App\Contracts\TranslatorInterface;
use App\DTO\ContentScreeningSubject;
use App\Enums\LangKey;
use App\Enums\Locale;
use App\Exceptions\NotFoundException;
use App\Support\Sanitizer;
use Extensions\Versus\DTO\Request\DeleteVersusDuelRequest;
use Extensions\Versus\DTO\Request\StoreVersusDuelRequest;
use Extensions\Versus\DTO\Request\UpdateVersusDuelRequest;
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
        private ?ContentScreenerInterface $screener = null,
        private ?TranslatorInterface $translator = null,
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
            throw new NotFoundException(LangKey::ERROR_NOT_FOUND);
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
        $title = $this->sanitizer->cleanText($request->title);
        $optionA = $this->sanitizer->cleanText($request->option_a);
        $optionB = $this->sanitizer->cleanText($request->option_b);
        $screening = $this->screener?->screen(new ContentScreeningSubject(
            'versus.duel',
            ['title' => $title, 'option_a' => $optionA, 'option_b' => $optionB],
            $this->translator?->locale() ?? Locale::EN,
        ));
        if ($screening !== null) {
            if ($screening->isRejected()) {
                throw new \App\Exceptions\ValidationException(['title' => [LangKey::ERROR_VALIDATION->value]]);
            }
            $title = $screening->maskedField('title', $title);
            $optionA = $screening->maskedField('option_a', $optionA);
            $optionB = $screening->maskedField('option_b', $optionB);
        }
        $saved = $this->duels->save(new VersusDuel([
            VersusColumn::TITLE->value => $title,
            VersusColumn::OPTION_A->value => $optionA,
            VersusColumn::OPTION_B->value => $optionB,
            VersusColumn::VOTES_A->value => 0,
            VersusColumn::VOTES_B->value => 0,
            VersusColumn::IS_ACTIVE->value => 1,
        ]));

        return $this->formatDuel($saved);
    }

    public function updateDuel(UpdateVersusDuelRequest $request): array
    {
        $duel = $this->duels->findById($request->duel_id);
        if (!$duel instanceof VersusDuel || $duel->id() === null) {
            throw new NotFoundException(LangKey::ERROR_NOT_FOUND);
        }
        $duel->set(VersusColumn::TITLE, $this->sanitizer->cleanText($request->title));
        $duel->set(VersusColumn::OPTION_A, $this->sanitizer->cleanText($request->option_a));
        $duel->set(VersusColumn::OPTION_B, $this->sanitizer->cleanText($request->option_b));
        $duel->set(VersusColumn::IS_ACTIVE, $request->is_active === 0 ? 0 : 1);
        $saved = $this->duels->save($duel);

        return $this->formatDuel($saved);
    }

    public function deleteDuel(DeleteVersusDuelRequest $request): void
    {
        $duel = $this->duels->findById($request->duel_id);
        if (!$duel instanceof VersusDuel || $duel->id() === null) {
            throw new NotFoundException(LangKey::ERROR_NOT_FOUND);
        }
        $this->votes->deleteByDuelId((int) $duel->id());
        $this->duels->deleteDuel($duel);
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
