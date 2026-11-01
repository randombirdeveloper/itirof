<?php

declare(strict_types=1);

namespace Extensions\Poll\Services;

use App\Contracts\AuditLoggerInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SanitizerInterface;
use App\Contracts\SluggerInterface;
use App\Contracts\TranslatorInterface;
use App\Enums\Locale;
use App\Enums\SecurityEvent;
use App\Exceptions\ValidationException;
use Extensions\Poll\DTO\Request\VotePollRequest;
use Extensions\Poll\Entities\Poll;
use Extensions\Poll\Entities\PollOption;
use Extensions\Poll\Enums\PollColumn;
use Extensions\Poll\Enums\PollLang;
use Extensions\Poll\Enums\PollPageScope;
use Extensions\Poll\Enums\PollPlacement;
use Extensions\Poll\Enums\PollRoute;
use Extensions\Poll\Enums\PollStatus;
use Extensions\Poll\PollProvider;
use Extensions\Poll\Repositories\PollOptionRepository;
use Extensions\Poll\Repositories\PollOptionTranslationRepository;
use Extensions\Poll\Repositories\PollRepository;
use Extensions\Poll\Repositories\PollTranslationRepository;
use Extensions\Poll\Repositories\PollVoteRepository;
use Throwable;

final readonly class PollService
{
    public function __construct(
        private PollRepository $polls,
        private PollTranslationRepository $pollTranslations,
        private PollOptionRepository $options,
        private PollOptionTranslationRepository $optionTranslations,
        private PollVoteRepository $votes,
        private SanitizerInterface $sanitizer,
        private SluggerInterface $slugger,
        private TranslatorInterface $translator,
        private AuditLoggerInterface $audit,
        private ?RouterInterface $router = null,
        private ?HookDispatcherInterface $hooks = null,
    ) {}

    public function getSidebarPoll(string $slug, string $currentPage, string $componentScope, Locale $locale, ?string $voterFingerprint = null): ?array
    {
        if (!$this->matchesPageScope(PollPageScope::ALL->value, $componentScope, $currentPage)) {
            return null;
        }

        $cleanSlug = trim($slug);
        if ($cleanSlug !== '' && $cleanSlug !== 'latest') {
            $poll = $this->polls->findBySlug($cleanSlug);
            if ($poll instanceof Poll && $poll->status() === PollStatus::ACTIVE && $this->matchesPageScope($poll->pageScope()->value, $componentScope, $currentPage)) {
                return $this->formatPoll($poll, $locale, $voterFingerprint);
            }
        }

        foreach ($this->polls->findActiveByPlacements([PollPlacement::SIDEBAR->value, PollPlacement::BOTH->value], 10) as $candidate) {
            if ($candidate instanceof Poll && $this->matchesPageScope($candidate->pageScope()->value, $componentScope, $currentPage)) {
                return $this->formatPoll($candidate, $locale, $voterFingerprint);
            }
        }

        return null;
    }

    public function getForumPolls(int $limit, string $currentPage, string $componentScope, Locale $locale, ?string $voterFingerprint = null): array
    {
        if (!$this->matchesPageScope(PollPageScope::ALL->value, $componentScope, $currentPage)) {
            return [];
        }

        $items = [];
        foreach ($this->polls->findActiveByPlacements([PollPlacement::FORUM->value, PollPlacement::BOTH->value], max(1, $limit * 2)) as $poll) {
            if ($poll instanceof Poll && $this->matchesPageScope($poll->pageScope()->value, $componentScope, $currentPage)) {
                $items[] = $this->formatPoll($poll, $locale, $voterFingerprint);
                if (count($items) >= $limit) {
                    break;
                }
            }
        }

        return $items;
    }

    public function getPollForConfession(int $confessionId, Locale $locale, ?string $voterFingerprint = null): ?array
    {
        $poll = $this->polls->findByConfessionId($confessionId);
        if (!$poll instanceof Poll || $poll->status() === PollStatus::DRAFT) {
            return null;
        }

        return $this->formatPoll($poll, $locale, $voterFingerprint);
    }

    public function getPollsForConfessions(array $confessionIds, Locale $locale, ?string $voterFingerprint = null): array
    {
        $pollMap = $this->polls->findByConfessionIds($confessionIds);
        $result = [];
        foreach ($pollMap as $cId => $poll) {
            if ($poll instanceof Poll && $poll->status() !== PollStatus::DRAFT) {
                $result[$cId] = $this->formatPoll($poll, $locale, $voterFingerprint);
            }
        }

        return $result;
    }

    public function vote(VotePollRequest $dto, string $voterFingerprint, ?int $userId = null, ?string $ip = null): array
    {
        $poll = $this->polls->findById($dto->poll_id);
        if (!$poll instanceof Poll) {
            throw new ValidationException(['poll_id' => [PollLang::ERROR_POLL_NOT_FOUND->value]]);
        }
        if ($poll->status() !== PollStatus::ACTIVE) {
            throw new ValidationException(['poll_id' => [PollLang::ERROR_POLL_CLOSED->value]]);
        }

        $option = $this->options->findById($dto->option_id);
        if (!$option instanceof PollOption || $option->pollId() !== ($poll->id() ?? 0)) {
            throw new ValidationException(['option_id' => [PollLang::ERROR_INVALID_OPTION->value]]);
        }

        $pollId = $poll->id() ?? 0;
        $optionId = $option->id() ?? 0;
        $fingerprint = $voterFingerprint !== '' ? $voterFingerprint : hash('sha256', ($ip ?? 'anon') . ':' . $pollId);

        $this->polls->transaction(function () use ($poll, $pollId, $optionId, $fingerprint): void {
            if ($poll->allowMultiple()) {
                if ($this->votes->hasVotedOption($pollId, $optionId, $fingerprint)) {
                    throw new ValidationException(['option_id' => [PollLang::ERROR_ALREADY_VOTED->value]]);
                }
            } elseif ($this->votes->findVotedOptionId($pollId, $fingerprint) !== null) {
                throw new ValidationException(['poll_id' => [PollLang::ERROR_ALREADY_VOTED->value]]);
            }

            $this->votes->recordVote($pollId, $optionId, $fingerprint);
            $this->options->incrementVoteCount($optionId, 1);
            $this->polls->incrementTotalVotes($pollId, 1);
        });

        $this->audit->record(
            SecurityEvent::EXTENSION_ACTION,
            $userId,
            ['extension' => PollProvider::VENDOR_NAMESPACE, 'action' => 'poll.vote', 'poll_id' => $pollId, 'option_id' => $optionId],
            $ip,
        );
        $this->hooks?->dispatch('poll.voted', ['poll_id' => $pollId, 'option_id' => $optionId]);

        $reloaded = $this->polls->findById($pollId) ?? $poll;

        return $this->formatPoll($reloaded, $this->translator->locale(), $fingerprint);
    }

    public function createFromConfession(int $confessionId, string $serialCode, string $question, array $rawOptions, Locale $locale, bool $isPublished = true): ?Poll
    {
        $cleanQuestion = mb_substr($this->sanitizer->cleanText($question), 0, 240);
        if ($confessionId <= 0 || mb_strlen($cleanQuestion) < 4) {
            return null;
        }

        $cleanOptions = [];
        foreach (array_slice($rawOptions, 0, 4) as $rawOpt) {
            if (is_string($rawOpt)) {
                $cleaned = mb_substr($this->sanitizer->cleanText($rawOpt), 0, 120);
                if ($cleaned !== '') {
                    $cleanOptions[] = $cleaned;
                }
            }
        }
        if (count($cleanOptions) < 2) {
            return null;
        }

        $slug = 'itiraf-anket-' . $confessionId . '-' . $this->slugger->slugify(mb_substr($cleanQuestion, 0, 48));
        $poll = $this->polls->save(new Poll([
            PollColumn::SLUG->value => $slug,
            PollColumn::CONFESSION_ID->value => $confessionId,
            PollColumn::PLACEMENT->value => PollPlacement::FORUM->value,
            PollColumn::PAGE_SCOPE->value => PollPageScope::ALL->value,
            PollColumn::STATUS->value => $isPublished ? PollStatus::ACTIVE->value : PollStatus::DRAFT->value,
            PollColumn::ALLOW_MULTIPLE->value => 0,
            PollColumn::IS_PINNED->value => 0,
            PollColumn::TOTAL_VOTES->value => 0,
            PollColumn::SORT_ORDER->value => 10,
            PollColumn::VERSION->value => 1,
        ]));

        $pollId = $poll->id() ?? 0;
        $badge = $serialCode !== '' ? $serialCode : 'FORUM';
        foreach (Locale::cases() as $loc) {
            $this->pollTranslations->saveTranslation($pollId, $loc, $cleanQuestion, '', $badge);
        }

        foreach ($cleanOptions as $idx => $optText) {
            $option = $this->options->save(new PollOption([
                PollColumn::POLL_ID->value => $pollId,
                PollColumn::VOTE_COUNT->value => 0,
                PollColumn::SORT_ORDER->value => $idx + 1,
                PollColumn::VERSION->value => 1,
            ]));
            $optId = $option->id() ?? 0;
            foreach (Locale::cases() as $loc) {
                $this->optionTranslations->saveTranslation($optId, $loc, $optText);
            }
        }

        return $poll;
    }

    public function formatPoll(Poll $poll, Locale $locale, ?string $voterFingerprint = null, bool $hideResultsUntilVoted = false): array
    {
        $pollId = $poll->id() ?? 0;
        $totalVotes = max(0, $poll->totalVotes());
        $votedOptionId = $voterFingerprint !== null && $voterFingerprint !== ''
            ? $this->votes->findVotedOptionId($pollId, $voterFingerprint)
            : null;
        $resultsHidden = $hideResultsUntilVoted && $votedOptionId === null && $poll->status() === PollStatus::ACTIVE;

        $optionItems = [];
        $optTrList = [];
        $optEnList = [];
        foreach ($this->options->findByPollIdOrdered($pollId) as $option) {
            if ($option instanceof PollOption) {
                $votes = $resultsHidden ? 0 : $option->voteCount();
                $percent = (!$resultsHidden && $totalVotes > 0) ? (int) round(($votes / $totalVotes) * 100) : 0;
                $lblTr = $this->options->resolveLabel($option, Locale::TR);
                $lblEn = $this->options->resolveLabel($option, Locale::EN);
                $optTrList[] = $lblTr;
                $optEnList[] = $lblEn;
                $optionItems[] = [
                    'id' => $option->id() ?? 0,
                    'label' => $this->options->resolveLabel($option, $locale),
                    'label_tr' => $lblTr,
                    'label_en' => $lblEn,
                    'vote_count' => $votes,
                    'percentage' => $percent,
                    'is_voted' => $votedOptionId !== null && $votedOptionId === ($option->id() ?? 0),
                ];
            }
        }

        $voteUrl = '';
        if ($this->router !== null) {
            try {
                $voteUrl = $this->router->url(PollRoute::VOTE->value, [], $locale);
            } catch (Throwable) {
                $voteUrl = '';
            }
        }

        return [
            'id' => $pollId, 'slug' => $poll->slug(), 'confession_id' => $poll->confessionId(),
            'placement' => $poll->placement()->value, 'placement_label' => 'ext.poll.placement.' . $poll->placement()->value,
            'page_scope' => $poll->pageScope()->value, 'page_scope_label' => 'ext.poll.scope.' . $poll->pageScope()->value,
            'status' => $poll->status()->value, 'status_label' => 'ext.poll.status.' . $poll->status()->value,
            'allow_multiple' => $poll->allowMultiple(),
            'is_pinned' => $poll->isPinned(), 'total_votes' => $resultsHidden ? 0 : $totalVotes,
            'results_hidden' => $resultsHidden,
            'question' => $this->polls->resolveQuestion($poll, $locale),
            'description' => $this->polls->resolveDescription($poll, $locale),
            'badge_label' => $this->polls->resolveBadgeLabel($poll, $locale),
            'question_tr' => $this->polls->resolveQuestion($poll, Locale::TR),
            'question_en' => $this->polls->resolveQuestion($poll, Locale::EN),
            'description_tr' => $this->polls->resolveDescription($poll, Locale::TR),
            'description_en' => $this->polls->resolveDescription($poll, Locale::EN),
            'badge_tr' => $this->polls->resolveBadgeLabel($poll, Locale::TR),
            'badge_en' => $this->polls->resolveBadgeLabel($poll, Locale::EN),
            'option_1_tr' => $optTrList[0] ?? '', 'option_1_en' => $optEnList[0] ?? '',
            'option_2_tr' => $optTrList[1] ?? '', 'option_2_en' => $optEnList[1] ?? '',
            'option_3_tr' => $optTrList[2] ?? '', 'option_3_en' => $optEnList[2] ?? '',
            'option_4_tr' => $optTrList[3] ?? '', 'option_4_en' => $optEnList[3] ?? '',
            'voted_option_id' => $votedOptionId, 'options' => $optionItems, 'vote_url' => $voteUrl,
        ];
    }

    public function matchesPageScope(string $pollScope, string $componentScope, string $currentPage): bool
    {
        $page = trim($currentPage) !== '' ? trim($currentPage) : PollPageScope::ALL->value;
        $compScope = trim($componentScope) !== '' ? trim($componentScope) : PollPageScope::ALL->value;
        if ($compScope !== PollPageScope::ALL->value && $page !== PollPageScope::ALL->value && $compScope !== $page) {
            return false;
        }
        $recordScope = trim($pollScope) !== '' ? trim($pollScope) : PollPageScope::ALL->value;

        return $recordScope === PollPageScope::ALL->value || $page === PollPageScope::ALL->value || $recordScope === $page;
    }
}
