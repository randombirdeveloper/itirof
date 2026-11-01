<?php

declare(strict_types=1);

namespace Extensions\Poll\Services;

use App\Contracts\AuditLoggerInterface;
use App\Contracts\SanitizerInterface;
use App\Contracts\SluggerInterface;
use App\Contracts\TranslatorInterface;
use App\Enums\Locale;
use App\Enums\SecurityEvent;
use App\Exceptions\ValidationException;
use Extensions\Poll\DTO\Request\CreatePollRequest;
use Extensions\Poll\DTO\Request\DeletePollRequest;
use Extensions\Poll\DTO\Request\UpdatePollStatusRequest;
use Extensions\Poll\Entities\Poll;
use Extensions\Poll\Entities\PollOption;
use Extensions\Poll\Enums\PollColumn;
use Extensions\Poll\Enums\PollLang;
use Extensions\Poll\Enums\PollPageScope;
use Extensions\Poll\Enums\PollPlacement;
use Extensions\Poll\Enums\PollStatus;
use Extensions\Poll\PollProvider;
use Extensions\Poll\Repositories\PollOptionRepository;
use Extensions\Poll\Repositories\PollOptionTranslationRepository;
use Extensions\Poll\Repositories\PollRepository;
use Extensions\Poll\Repositories\PollTranslationRepository;
use Extensions\Poll\Repositories\PollVoteRepository;

final readonly class PollAdminService
{
    public function __construct(
        private PollRepository $polls,
        private PollTranslationRepository $pollTranslations,
        private PollOptionRepository $options,
        private PollOptionTranslationRepository $optionTranslations,
        private PollVoteRepository $votes,
        private PollService $pollService,
        private SanitizerInterface $sanitizer,
        private SluggerInterface $slugger,
        private TranslatorInterface $translator,
        private AuditLoggerInterface $audit,
    ) {}

    public function dashboardData(?Locale $locale = null): array
    {
        $activeLocale = $locale ?? $this->translator->locale();
        $items = [];
        $activeCount = 0;
        $sidebarCount = 0;
        $forumCount = 0;
        $totalVotesSum = 0;

        foreach ($this->polls->findAllOrdered() as $poll) {
            if (!$poll instanceof Poll) {
                continue;
            }
            $items[] = $this->pollService->formatPoll($poll, $activeLocale);
            $totalVotesSum += $poll->totalVotes();
            $activeCount += $poll->status() === PollStatus::ACTIVE ? 1 : 0;
            $sidebarCount += in_array($poll->placement(), [PollPlacement::SIDEBAR, PollPlacement::BOTH], true) ? 1 : 0;
            $forumCount += in_array($poll->placement(), [PollPlacement::FORUM, PollPlacement::BOTH], true) ? 1 : 0;
        }

        return [
            'polls' => $items,
            'stats' => [
                'total_polls' => count($items), 'active_polls' => $activeCount,
                'sidebar_polls' => $sidebarCount, 'forum_polls' => $forumCount, 'total_votes' => $totalVotesSum,
            ],
            'placements' => $this->enumOptions(PollPlacement::cases(), $activeLocale),
            'page_scopes' => $this->enumOptions(PollPageScope::cases(), $activeLocale),
            'statuses' => $this->enumOptions(PollStatus::cases(), $activeLocale),
        ];
    }

    public function createPoll(CreatePollRequest $dto, ?int $userId = null, ?string $ip = null): Poll
    {
        $placement = PollPlacement::tryFrom($dto->placement) ?? PollPlacement::SIDEBAR;
        $scope = PollPageScope::tryFrom($dto->page_scope) ?? PollPageScope::ALL;
        $status = PollStatus::tryFrom($dto->status) ?? PollStatus::ACTIVE;

        $rawOptionPairs = [
            [trim($this->sanitizer->cleanText($dto->option_1_tr)), trim($this->sanitizer->cleanText($dto->option_1_en))],
            [trim($this->sanitizer->cleanText($dto->option_2_tr)), trim($this->sanitizer->cleanText($dto->option_2_en))],
            [trim($this->sanitizer->cleanText($dto->option_3_tr)), trim($this->sanitizer->cleanText($dto->option_3_en))],
            [trim($this->sanitizer->cleanText($dto->option_4_tr)), trim($this->sanitizer->cleanText($dto->option_4_en))],
        ];
        $optionPairs = array_map(static fn(array $p): array => [$p[0] !== '' ? $p[0] : $p[1], $p[1] !== '' ? $p[1] : $p[0]], $rawOptionPairs);
        $validPairs = array_values(array_filter($optionPairs, static fn(array $pair): bool => $pair[0] !== '' && $pair[1] !== ''));
        if (count($validPairs) < 2) {
            throw new ValidationException(['option_1_tr' => [PollLang::ERROR_INSUFFICIENT_OPTIONS->value]]);
        }

        $rawQTr = trim($this->sanitizer->cleanText($dto->question_tr));
        $rawQEn = trim($this->sanitizer->cleanText($dto->question_en));
        $qTr = $rawQTr !== '' ? $rawQTr : $rawQEn;
        $qEn = $rawQEn !== '' ? $rawQEn : $rawQTr;
        if (mb_strlen($qTr) < 5) {
            throw new ValidationException(['question_tr' => [PollLang::ERROR_INSUFFICIENT_OPTIONS->value]]);
        }
        $slugBase = $this->slugger->slugify(mb_substr($qEn !== '' ? $qEn : $qTr, 0, 56));
        $slug = ($slugBase !== '' ? $slugBase : 'poll') . '-' . substr(bin2hex(random_bytes(2)), 0, 4);

        $poll = $this->polls->save(new Poll([
            PollColumn::SLUG->value => $slug, PollColumn::CONFESSION_ID->value => $dto->confession_id > 0 ? $dto->confession_id : null,
            PollColumn::PLACEMENT->value => $placement->value, PollColumn::PAGE_SCOPE->value => $scope->value,
            PollColumn::STATUS->value => $status->value, PollColumn::ALLOW_MULTIPLE->value => $dto->allow_multiple === 1 ? 1 : 0,
            PollColumn::IS_PINNED->value => $dto->is_pinned === 1 ? 1 : 0, PollColumn::TOTAL_VOTES->value => 0,
            PollColumn::SORT_ORDER->value => $dto->is_pinned === 1 ? 1 : 10, PollColumn::VERSION->value => 1,
        ]));

        $pollId = $poll->id() ?? 0;
        $descTr = trim($this->sanitizer->cleanText($dto->description_tr));
        $descEn = trim($this->sanitizer->cleanText($dto->description_en));
        $rawBadgeTr = trim($this->sanitizer->cleanText($dto->badge_tr));
        $rawBadgeEn = trim($this->sanitizer->cleanText($dto->badge_en));
        $badgeTr = $rawBadgeTr !== '' ? $rawBadgeTr : ($rawBadgeEn !== '' ? $rawBadgeEn : 'TOPLULUK ANKETİ');
        $badgeEn = $rawBadgeEn !== '' ? $rawBadgeEn : ($rawBadgeTr !== '' ? $rawBadgeTr : 'COMMUNITY POLL');
        $this->pollTranslations->saveTranslation($pollId, Locale::TR, $qTr, $descTr !== '' ? $descTr : $descEn, $badgeTr);
        $this->pollTranslations->saveTranslation($pollId, Locale::EN, $qEn, $descEn !== '' ? $descEn : $descTr, $badgeEn);

        foreach ($validPairs as $idx => $pair) {
            $opt = $this->options->save(new PollOption([
                PollColumn::POLL_ID->value => $pollId, PollColumn::VOTE_COUNT->value => 0,
                PollColumn::SORT_ORDER->value => $idx + 1, PollColumn::VERSION->value => 1,
            ]));
            $optId = $opt->id() ?? 0;
            $this->optionTranslations->saveTranslation($optId, Locale::TR, $pair[0]);
            $this->optionTranslations->saveTranslation($optId, Locale::EN, $pair[1]);
        }

        $this->audit->record(SecurityEvent::EXTENSION_ACTION, $userId, ['extension' => PollProvider::VENDOR_NAMESPACE, 'action' => 'poll.create', 'poll_id' => $pollId, 'slug' => $slug], $ip);

        return $this->polls->findById($pollId) ?? $poll;
    }

    public function updateStatus(UpdatePollStatusRequest $dto, ?int $userId = null, ?string $ip = null): Poll
    {
        $poll = $this->polls->findById($dto->poll_id);
        if (!$poll instanceof Poll) {
            throw new ValidationException(['poll_id' => [PollLang::ERROR_POLL_NOT_FOUND->value]]);
        }
        $status = PollStatus::tryFrom($dto->status);
        if ($status === null) {
            throw new ValidationException(['status' => [PollLang::ERROR_POLL_NOT_FOUND->value]]);
        }

        $updates = [PollColumn::STATUS->value => $status->value];
        $placement = PollPlacement::tryFrom($dto->placement);
        if ($placement !== null) {
            $updates[PollColumn::PLACEMENT->value] = $placement->value;
        }
        $scope = PollPageScope::tryFrom($dto->page_scope);
        if ($scope !== null) {
            $updates[PollColumn::PAGE_SCOPE->value] = $scope->value;
        }
        $hasOptionFields = $dto->option_1_tr !== null || $dto->option_1_en !== null
            || $dto->option_2_tr !== null || $dto->option_2_en !== null
            || $dto->option_3_tr !== null || $dto->option_3_en !== null
            || $dto->option_4_tr !== null || $dto->option_4_en !== null;
        $hasContentFields = $dto->question_tr !== null || $dto->question_en !== null
            || $dto->description_tr !== null || $dto->description_en !== null
            || $dto->badge_tr !== null || $dto->badge_en !== null || $hasOptionFields;

        if ($dto->is_pinned !== null || $hasContentFields) {
            $pinned = ($dto->is_pinned ?? 0) === 1 ? 1 : 0;
            $updates[PollColumn::IS_PINNED->value] = $pinned;
            $updates[PollColumn::SORT_ORDER->value] = $pinned === 1 ? 1 : 10;
        }
        if ($dto->allow_multiple !== null || $hasContentFields) {
            $updates[PollColumn::ALLOW_MULTIPLE->value] = ($dto->allow_multiple ?? 0) === 1 ? 1 : 0;
        }

        $poll->fill($updates);
        $saved = $this->polls->save($poll);
        $pollId = $saved->id() ?? $dto->poll_id;

        if ($hasContentFields && $pollId > 0) {
            $hasQ = $dto->question_tr !== null || $dto->question_en !== null;
            $rawQTr = $hasQ ? trim($this->sanitizer->cleanText($dto->question_tr ?? '')) : $this->polls->resolveQuestion($poll, Locale::TR);
            $rawQEn = $hasQ ? trim($this->sanitizer->cleanText($dto->question_en ?? '')) : $this->polls->resolveQuestion($poll, Locale::EN);
            $qTr = $rawQTr !== '' ? $rawQTr : ($rawQEn !== '' ? $rawQEn : $this->polls->resolveQuestion($poll, Locale::TR));
            $qEn = $rawQEn !== '' ? $rawQEn : $qTr;

            $hasDesc = $dto->description_tr !== null || $dto->description_en !== null;
            $descTr = $hasDesc ? trim($this->sanitizer->cleanText($dto->description_tr ?? '')) : $this->polls->resolveDescription($poll, Locale::TR);
            $descEn = $hasDesc ? trim($this->sanitizer->cleanText($dto->description_en ?? '')) : $this->polls->resolveDescription($poll, Locale::EN);

            $hasBadge = $dto->badge_tr !== null || $dto->badge_en !== null;
            $badgeTr = $hasBadge ? trim($this->sanitizer->cleanText($dto->badge_tr ?? '')) : $this->polls->resolveBadgeLabel($poll, Locale::TR);
            $badgeEn = $hasBadge ? trim($this->sanitizer->cleanText($dto->badge_en ?? '')) : $this->polls->resolveBadgeLabel($poll, Locale::EN);

            if ($qTr !== '') {
                $this->pollTranslations->saveTranslation($pollId, Locale::TR, $qTr, $descTr !== '' ? $descTr : $descEn, $badgeTr !== '' ? $badgeTr : $badgeEn);
                $this->pollTranslations->saveTranslation($pollId, Locale::EN, $qEn, $descEn !== '' ? $descEn : $descTr, $badgeEn !== '' ? $badgeEn : $badgeTr);
            }
            if ($hasOptionFields) {
                $this->syncEditedOptions($pollId, [
                    [$dto->option_1_tr, $dto->option_1_en], [$dto->option_2_tr, $dto->option_2_en],
                    [$dto->option_3_tr, $dto->option_3_en], [$dto->option_4_tr, $dto->option_4_en],
                ]);
            }
            $saved = $this->polls->findById($pollId) ?? $saved;
        }

        $this->audit->record(
            SecurityEvent::EXTENSION_ACTION,
            $userId,
            ['extension' => PollProvider::VENDOR_NAMESPACE, 'action' => 'poll.update', 'poll_id' => $pollId, 'status' => $status->value],
            $ip,
        );

        return $saved;
    }

    public function deletePoll(DeletePollRequest $dto, ?int $userId = null, ?string $ip = null): void
    {
        $poll = $this->polls->findById($dto->poll_id);
        if (!$poll instanceof Poll) {
            throw new ValidationException(['poll_id' => [PollLang::ERROR_POLL_NOT_FOUND->value]]);
        }
        $pollId = $poll->id() ?? 0;
        $optionIds = [];
        foreach ($this->options->findByPollIdOrdered($pollId) as $opt) {
            if ($opt instanceof PollOption && $opt->id() !== null) {
                $optionIds[] = $opt->id();
            }
        }
        $this->optionTranslations->deleteByOptionIds($optionIds);
        $this->options->deleteByPollId($pollId);
        $this->votes->deleteByPollId($pollId);
        $this->pollTranslations->deleteByPollId($pollId);
        $this->polls->deleteById($pollId);

        $this->audit->record(
            SecurityEvent::EXTENSION_ACTION,
            $userId,
            ['extension' => PollProvider::VENDOR_NAMESPACE, 'action' => 'poll.delete', 'poll_id' => $pollId],
            $ip,
        );
    }

    private function syncEditedOptions(int $pollId, array $rawPairs): void
    {
        $existing = [];
        foreach ($this->options->findByPollIdOrdered($pollId) as $opt) {
            if ($opt instanceof PollOption) {
                $existing[] = $opt;
            }
        }
        foreach ($rawPairs as $idx => $pair) {
            if (!is_array($pair) || ($pair[0] === null && $pair[1] === null)) {
                continue;
            }
            $tr = trim($this->sanitizer->cleanText(is_string($pair[0] ?? null) ? $pair[0] : ''));
            $en = trim($this->sanitizer->cleanText(is_string($pair[1] ?? null) ? $pair[1] : ''));
            $finalTr = $tr !== '' ? $tr : $en;
            $finalEn = $en !== '' ? $en : $tr;
            if ($finalTr === '') {
                continue;
            }
            $opt = $existing[$idx] ?? $this->options->save(new PollOption([
                PollColumn::POLL_ID->value => $pollId, PollColumn::VOTE_COUNT->value => 0,
                PollColumn::SORT_ORDER->value => (int) $idx + 1, PollColumn::VERSION->value => 1,
            ]));
            $optId = $opt->id() ?? 0;
            if ($optId > 0) {
                $this->optionTranslations->saveTranslation($optId, Locale::TR, $finalTr);
                $this->optionTranslations->saveTranslation($optId, Locale::EN, $finalEn);
            }
        }
    }

    private function enumOptions(array $cases, Locale $locale): array
    {
        $list = [];
        foreach ($cases as $case) {
            if ($case instanceof \BackedEnum && method_exists($case, 'label')) {
                $rawLabel = $case->label();
                $key = is_string($rawLabel) ? $rawLabel : (string) $case->value;
                $list[] = ['value' => (string) $case->value, 'label' => $this->translator->get($key, [], $locale, PollProvider::VENDOR_NAMESPACE)];
            }
        }

        return $list;
    }
}
