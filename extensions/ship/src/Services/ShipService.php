<?php

declare(strict_types=1);

namespace Extensions\Ship\Services;

use App\Contracts\ContentScreenerInterface;
use App\DTO\ContentScreeningSubject;
use App\Enums\LangKey;
use App\Enums\Locale;
use App\Enums\ScreeningDecision;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Services\ContentScreener;
use Extensions\Ship\DTO\Request\CreateShipPairRequest;
use Extensions\Ship\DTO\Request\ToggleShipNameRequest;
use Extensions\Ship\DTO\Request\ToggleShipVoteRequest;
use Extensions\Ship\DTO\Request\UpdateShipSettingsRequest;
use Extensions\Ship\DTO\Request\UpdateShipStatusRequest;
use Extensions\Ship\Entities\ShipName;
use Extensions\Ship\Entities\ShipPair;
use Extensions\Ship\Entities\ShipVote;
use Extensions\Ship\Enums\ShipColumn;
use Extensions\Ship\Enums\ShipGender;
use Extensions\Ship\Enums\ShipLang;
use Extensions\Ship\Enums\ShipPageScope;
use Extensions\Ship\Enums\ShipStatus;
use Extensions\Ship\Repositories\ShipNameRepository;
use Extensions\Ship\Repositories\ShipPairRepository;
use Extensions\Ship\Repositories\ShipSettingRepository;
use Extensions\Ship\Repositories\ShipVoteRepository;

final readonly class ShipService
{
    public function __construct(
        private ShipNameRepository $names = new ShipNameRepository(),
        private ShipPairRepository $pairs = new ShipPairRepository(),
        private ShipVoteRepository $votes = new ShipVoteRepository(),
        private ShipSettingRepository $settings = new ShipSettingRepository(),
        private ContentScreenerInterface $screener = new ContentScreener(),
    ) {}

    public function createPair(CreateShipPairRequest $request, string $voterHash, ?Locale $locale = null, ?string $ip = null): array
    {
        $config = $this->getSettings();
        if (!$config['enabled']) {
            throw new ValidationException(['male_name_id' => ['Ship module disabled']], LangKey::ERROR_VALIDATION);
        }

        $male = $this->names->findById($request->male_name_id);
        $female = $this->names->findById($request->female_name_id);
        if (
            !$male instanceof ShipName || !$male->isActive() || $male->gender() !== ShipGender::MALE->value
            || !$female instanceof ShipName || !$female->isActive() || $female->gender() !== ShipGender::FEMALE->value
        ) {
            throw new ValidationException(['male_name_id' => [ShipLang::ERROR_INVALID_NAME->value]], LangKey::ERROR_VALIDATION);
        }

        $note = trim($request->note);
        $status = $config['require_moderation'] ? ShipStatus::PENDING->value : ShipStatus::APPROVED->value;
        if ($note !== '') {
            $screening = $this->screener->screen(new ContentScreeningSubject(
                context: 'ship',
                fields: ['note' => $note],
                locale: $locale ?? Locale::TR,
                actorId: null,
            ));
            if ($screening->isRejected()) {
                throw new ValidationException(['note' => [$screening->langKey ?? 'Rejected']], LangKey::ERROR_VALIDATION);
            }
            if ($screening->decision === ScreeningDecision::FLAGGED) {
                $status = ShipStatus::PENDING->value;
            }
        }

        $existing = $this->pairs->findByPair($request->male_name_id, $request->female_name_id);
        if ($existing instanceof ShipPair) {
            $pairId = (int) ($existing->id() ?? 0);
            if ($pairId > 0) {
                $existing = $this->pairs->transaction(function () use ($existing, $pairId, $voterHash): ShipPair {
                    if ($this->votes->findExisting($pairId, $voterHash) instanceof ShipVote) {
                        return $existing;
                    }
                    $this->votes->save(new ShipVote([
                        ShipColumn::SHIP_ID->value => $pairId,
                        ShipColumn::VOTER_HASH->value => substr($voterHash, 0, 64),
                        ShipColumn::VERSION->value => 1,
                    ]));

                    return $this->pairs->incrementVoteCount($pairId, 1) ?? $existing;
                });
            }

            return $this->formatPair($existing instanceof ShipPair ? $existing : new ShipPair());
        }

        $score = 65 + (abs(crc32($male->normalizedName() . ':' . $female->normalizedName())) % 35);
        $nickname = $this->buildPortmanteau($male->name(), $female->name());

        $pair = $this->pairs->transaction(function () use ($request, $male, $female, $nickname, $note, $score, $status, $voterHash): ShipPair {
            $created = $this->pairs->save(new ShipPair([
                ShipColumn::MALE_NAME_ID->value => $request->male_name_id,
                ShipColumn::FEMALE_NAME_ID->value => $request->female_name_id,
                ShipColumn::MALE_NAME_TEXT->value => $male->name(),
                ShipColumn::FEMALE_NAME_TEXT->value => $female->name(),
                ShipColumn::SHIP_NICKNAME->value => $nickname,
                ShipColumn::NOTE->value => mb_substr($note, 0, 160, 'UTF-8'),
                ShipColumn::COMPATIBILITY_SCORE->value => $score,
                ShipColumn::VOTE_COUNT->value => 1,
                ShipColumn::STATUS->value => $status,
                ShipColumn::VERSION->value => 1,
            ]));

            $pairId = (int) ($created->id() ?? 0);
            if ($pairId > 0) {
                $this->votes->save(new ShipVote([
                    ShipColumn::SHIP_ID->value => $pairId,
                    ShipColumn::VOTER_HASH->value => substr($voterHash, 0, 64),
                    ShipColumn::VERSION->value => 1,
                ]));
            }

            return $created;
        });

        return $this->formatPair($pair instanceof ShipPair ? $pair : new ShipPair());
    }

    public function toggleVote(ToggleShipVoteRequest $request, string $voterHash): array
    {
        $pair = $this->pairs->findById($request->ship_id);
        if (!$pair instanceof ShipPair || $pair->status() !== ShipStatus::APPROVED->value) {
            throw new NotFoundException(LangKey::ERROR_NOT_FOUND);
        }

        $result = $this->pairs->transaction(function () use ($request, $voterHash, $pair): array {
            $existing = $this->votes->findExisting($request->ship_id, $voterHash);
            $isDown = strtolower(trim($request->direction)) === 'down';
            $voted = true;
            $delta = $isDown ? -1 : 1;
            if ($existing instanceof ShipVote) {
                $this->votes->delete($existing);
                $voted = false;
                $delta = -1;
            } else {
                $this->votes->save(new ShipVote([
                    ShipColumn::SHIP_ID->value => $request->ship_id,
                    ShipColumn::VOTER_HASH->value => substr($voterHash, 0, 64),
                    ShipColumn::VERSION->value => 1,
                ]));
            }

            $saved = $this->pairs->incrementVoteCount($request->ship_id, $delta) ?? $pair;

            return ['ship_id' => (int) ($saved->id() ?? 0), 'voted' => $voted, 'vote_count' => max(0, $saved->voteCount())];
        });

        return is_array($result) ? $result : [];
    }

    public function listPublic(int $limit = 24, string $tab = 'top'): array
    {
        $cleanTab = in_array($tab, ['top', 'weekly', 'rising'], true) ? $tab : 'top';
        $pairs = [];
        foreach ($this->pairs->findApprovedLeaderboard($limit, $cleanTab) as $row) {
            if ($row instanceof ShipPair) {
                $pairs[] = $this->formatPair($row);
            }
        }

        $maleOptions = [];
        foreach ($this->names->findActiveByGender(ShipGender::MALE, 1000) as $m) {
            if ($m instanceof ShipName) {
                $maleOptions[] = ['value' => (string) ($m->id() ?? 0), 'label' => $m->name()];
            }
        }

        $femaleOptions = [];
        foreach ($this->names->findActiveByGender(ShipGender::FEMALE, 1000) as $f) {
            if ($f instanceof ShipName) {
                $femaleOptions[] = ['value' => (string) ($f->id() ?? 0), 'label' => $f->name()];
            }
        }

        return [
            'ships' => $pairs, 'active_tab' => $cleanTab,
            'male_options' => $maleOptions, 'female_options' => $femaleOptions,
            'male_total' => $this->names->countByGender(ShipGender::MALE),
            'female_total' => $this->names->countByGender(ShipGender::FEMALE),
            'settings' => $this->getSettings(),
        ];
    }

    public function listForComponent(int $limit, string $currentPage, string $componentScope): array
    {
        if ($componentScope !== ShipPageScope::ALL->value && $componentScope !== $currentPage) {
            return [];
        }
        $items = [];
        foreach ($this->pairs->findApprovedLeaderboard($limit) as $row) {
            if ($row instanceof ShipPair) {
                $items[] = $this->formatPair($row);
            }
        }

        return $items;
    }

    public function listForAdmin(): array
    {
        $ships = [];
        foreach ($this->pairs->findAllForAdmin(100) as $row) {
            if ($row instanceof ShipPair) {
                $ships[] = $this->formatPair($row);
            }
        }
        $names = [];
        foreach ($this->names->findAllForAdmin(100) as $name) {
            if ($name instanceof ShipName) {
                $names[] = [
                    'id' => (int) ($name->id() ?? 0), 'gender' => $name->gender(),
                    'name' => $name->name(), 'rank' => $name->popularityRank(), 'is_active' => $name->isActive(),
                ];
            }
        }

        return [
            'ships' => $ships, 'names' => $names,
            'male_total' => $this->names->countByGender(ShipGender::MALE),
            'female_total' => $this->names->countByGender(ShipGender::FEMALE),
            'settings' => $this->getSettings(),
        ];
    }

    public function updateStatus(UpdateShipStatusRequest $request): array
    {
        $pair = $this->pairs->findById($request->ship_id) ?? throw new NotFoundException(LangKey::ERROR_NOT_FOUND);
        $status = ShipStatus::tryFrom($request->status) ?? ShipStatus::APPROVED;
        $pair->fill([ShipColumn::STATUS->value => $status->value]);

        return $this->formatPair($this->pairs->save($pair));
    }

    public function toggleName(ToggleShipNameRequest $request): array
    {
        $name = $this->names->findById($request->name_id) ?? throw new NotFoundException(LangKey::ERROR_NOT_FOUND);
        $name->fill([ShipColumn::IS_ACTIVE->value => $name->isActive() ? 0 : 1]);
        $saved = $this->names->save($name);

        return ['id' => (int) ($saved->id() ?? 0), 'name' => $saved->name(), 'is_active' => $saved->isActive()];
    }

    public function getSettings(): array
    {
        $map = $this->settings->getMap();

        return [
            'enabled' => $this->settings->str($map, 'enabled', '1') === '1',
            'require_moderation' => $this->settings->str($map, 'require_moderation', '0') === '1',
        ];
    }

    public function updateSettings(UpdateShipSettingsRequest $request): array
    {
        $this->settings->upsert('enabled', $request->enabled === 1 ? '1' : '0');
        $this->settings->upsert('require_moderation', $request->require_moderation === 1 ? '1' : '0');

        return $this->getSettings();
    }

    private function buildPortmanteau(string $male, string $female): string
    {
        $mLen = max(2, (int) ceil(mb_strlen($male, 'UTF-8') / 2));
        $fHalf = max(1, (int) floor(mb_strlen($female, 'UTF-8') / 2));

        return mb_substr($male, 0, $mLen, 'UTF-8') . mb_strtolower(mb_substr($female, $fHalf, null, 'UTF-8'), 'UTF-8');
    }

    private function formatPair(ShipPair $pair): array
    {
        return [
            'id' => (int) ($pair->id() ?? 0),
            'male_name_id' => $pair->maleNameId(),
            'female_name_id' => $pair->femaleNameId(),
            'male_name' => $pair->maleNameText(),
            'female_name' => $pair->femaleNameText(),
            'ship_nickname' => $pair->shipNickname(),
            'note' => $pair->note(),
            'compatibility_score' => $pair->compatibilityScore(),
            'vote_count' => $pair->voteCount(),
            'status' => $pair->status(),
        ];
    }
}
