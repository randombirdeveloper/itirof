<?php

declare(strict_types=1);

namespace Extensions\Poll\Seeders;

use App\Contracts\SeederInterface;
use App\Database\SchemaBuilder;
use App\Enums\Locale;
use Extensions\Pagebuilder\Enums\PagebuilderTable;
use Extensions\Pagebuilder\Services\LayoutService;
use Extensions\Poll\Entities\Poll;
use Extensions\Poll\Entities\PollOption;
use Extensions\Poll\Enums\PollColumn;
use Extensions\Poll\Enums\PollPageScope;
use Extensions\Poll\Enums\PollPlacement;
use Extensions\Poll\Enums\PollStatus;
use Extensions\Poll\Repositories\PollOptionRepository;
use Extensions\Poll\Repositories\PollOptionTranslationRepository;
use Extensions\Poll\Repositories\PollRepository;
use Extensions\Poll\Repositories\PollTranslationRepository;

final class PollDatabaseSeeder implements SeederInterface
{
    public function __construct(
        private readonly PollRepository $polls = new PollRepository(),
        private readonly PollTranslationRepository $pollTranslations = new PollTranslationRepository(),
        private readonly PollOptionRepository $options = new PollOptionRepository(),
        private readonly PollOptionTranslationRepository $optionTranslations = new PollOptionTranslationRepository(),
        private readonly ?SchemaBuilder $schema = null,
        private readonly ?LayoutService $layoutService = null,
    ) {}

    public function run(): void
    {
        if ($this->polls->count() === 0) {
            $this->seedDefaultPolls();
        }

        if ($this->schema !== null && $this->layoutService !== null && $this->schema->hasTable(PagebuilderTable::LAYOUTS)) {
            $this->seedPagebuilderSlots($this->layoutService);
        }
    }

    private function seedDefaultPolls(): void
    {
        $this->seedPollRecord(
            slug: 'campus-night-study',
            confessionId: null,
            placement: PollPlacement::SIDEBAR,
            scope: PollPageScope::ALL,
            isPinned: true,
            sortOrder: 1,
            trQuestion: 'Vize haftasında gece çalışmak için favori mekanın hangisi?',
            enQuestion: 'Where is your favorite late-night study spot during midterms?',
            trDesc: 'Kampüs kütüphanesi 7/24 vize takvimi için topluluk nabzı',
            enDesc: 'Community pulse for the 24/7 campus library midterm schedule',
            trBadge: 'HAFTANIN ANKETİ',
            enBadge: 'POLL OF THE WEEK',
            options: [
                ['tr' => 'Merkez Kütüphane Sessiz Salon', 'en' => 'Central Library Silent Hall', 'votes' => 64],
                ['tr' => '7/24 Kampüs Çalışma Kafe', 'en' => '24/7 Campus Study Cafe', 'votes' => 42],
                ['tr' => 'Fakülte Okuma Odası & Amfi', 'en' => 'Faculty Reading Room & Hall', 'votes' => 27],
                ['tr' => 'Yurt / Ev Masası', 'en' => 'Dorm / Home Desk', 'votes' => 15],
            ],
        );

        $this->seedPollRecord(
            slug: 'clinical-shift-canteen',
            confessionId: 1,
            placement: PollPlacement::BOTH,
            scope: PollPageScope::ALL,
            isPinned: false,
            sortOrder: 2,
            trQuestion: 'Gece nöbeti ve kütüphane mesaisi için kantin saat 03:00\'e kadar açık kalmalı mı?',
            enQuestion: 'Should the campus canteen stay open until 03:00 AM for night shifts and library study?',
            trDesc: 'Forum topluluğu tarafından başlatılan kampüs yaşam oylaması',
            enDesc: 'Campus life poll initiated by the forum community',
            trBadge: 'FORUM ANKETİ',
            enBadge: 'FORUM POLL',
            options: [
                ['tr' => 'Kesinlikle, sıcak çorba ve kahve şart', 'en' => 'Definitely, hot soup and coffee are essential', 'votes' => 68],
                ['tr' => 'Sadece sınav ve nöbet haftalarında açık olsun', 'en' => 'Only during exam and clinical shift weeks', 'votes' => 16],
                ['tr' => 'Otomat kapasitesi artırılsa yeterli', 'en' => 'Expanding vending machines is enough', 'votes' => 8],
            ],
        );
    }

    private function seedPollRecord(
        string $slug,
        ?int $confessionId,
        PollPlacement $placement,
        PollPageScope $scope,
        bool $isPinned,
        int $sortOrder,
        string $trQuestion,
        string $enQuestion,
        string $trDesc,
        string $enDesc,
        string $trBadge,
        string $enBadge,
        array $options,
    ): void {
        $totalVotes = 0;
        foreach ($options as $opt) {
            if (is_array($opt) && is_int($opt['votes'] ?? null)) {
                $totalVotes += $opt['votes'];
            }
        }

        $poll = $this->polls->save(new Poll([
            PollColumn::SLUG->value => $slug,
            PollColumn::CONFESSION_ID->value => $confessionId,
            PollColumn::PLACEMENT->value => $placement->value,
            PollColumn::PAGE_SCOPE->value => $scope->value,
            PollColumn::STATUS->value => PollStatus::ACTIVE->value,
            PollColumn::ALLOW_MULTIPLE->value => 0,
            PollColumn::IS_PINNED->value => $isPinned ? 1 : 0,
            PollColumn::TOTAL_VOTES->value => $totalVotes,
            PollColumn::SORT_ORDER->value => $sortOrder,
            PollColumn::VERSION->value => 1,
        ]));

        $pollId = $poll->id() ?? 0;
        $this->pollTranslations->saveTranslation($pollId, Locale::TR, $trQuestion, $trDesc, $trBadge);
        $this->pollTranslations->saveTranslation($pollId, Locale::EN, $enQuestion, $enDesc, $enBadge);

        foreach (array_values($options) as $idx => $opt) {
            if (!is_array($opt)) {
                continue;
            }
            $votes = is_int($opt['votes'] ?? null) ? $opt['votes'] : 0;
            $optionEntity = $this->options->save(new PollOption([
                PollColumn::POLL_ID->value => $pollId,
                PollColumn::VOTE_COUNT->value => $votes,
                PollColumn::SORT_ORDER->value => $idx + 1,
                PollColumn::VERSION->value => 1,
            ]));
            $optId = $optionEntity->id() ?? 0;
            $this->optionTranslations->saveTranslation($optId, Locale::TR, is_string($opt['tr'] ?? null) ? $opt['tr'] : '');
            $this->optionTranslations->saveTranslation($optId, Locale::EN, is_string($opt['en'] ?? null) ? $opt['en'] : '');
        }
    }

    private function seedPagebuilderSlots(LayoutService $layoutService): void
    {
        $layoutService->ensureSlotNode('confession.home.sidebar', [
            'id' => 'n_600000000001',
            'type' => 'sidebar-poll-card',
            'props' => [
                'title' => [Locale::TR->value => 'Kampüs Nabzı Anketi', Locale::EN->value => 'Campus Pulse Poll'],
                'badge_label' => [Locale::TR->value => 'CANLI ANKET', Locale::EN->value => 'LIVE POLL'],
                'poll_slug' => 'latest',
                'page_scope' => PollPageScope::ALL->value,
                'show_results' => true,
            ],
            'children' => [],
        ], true);

        $layoutService->ensureSlotNode('confession.submit.sidebar', [
            'id' => 'n_600000000002',
            'type' => 'sidebar-poll-card',
            'props' => [
                'title' => [Locale::TR->value => 'Haftanın Kampüs Anketi', Locale::EN->value => 'Weekly Campus Poll'],
                'badge_label' => [Locale::TR->value => 'TOPLULUK OYLAMASI', Locale::EN->value => 'COMMUNITY VOTE'],
                'poll_slug' => 'latest',
                'page_scope' => PollPageScope::ALL->value,
                'show_results' => true,
            ],
            'children' => [],
        ], true);

        $layoutService->ensureSlotNode('confession.submit.main', [
            'id' => 'n_600000000003',
            'type' => 'forum-poll-board',
            'props' => [
                'title' => [Locale::TR->value => 'Aktif Forum Anketleri', Locale::EN->value => 'Active Forum Polls'],
                'subtitle' => [Locale::TR->value => 'Topluluk tarafından açılan güncel oylamalar', Locale::EN->value => 'Recent polls opened by the community'],
                'page_scope' => PollPageScope::ALL->value,
                'limit' => 4,
            ],
            'children' => [],
        ], false);
    }
}
