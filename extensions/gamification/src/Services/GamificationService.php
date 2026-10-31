<?php

declare(strict_types=1);

namespace Extensions\Gamification\Services;

use App\Contracts\SanitizerInterface;
use App\Contracts\SluggerInterface;
use App\Support\Sanitizer;
use App\Support\Slugger;
use Extensions\Gamification\DTO\Request\StoreGamificationBadgeRequest;
use Extensions\Gamification\Entities\GamificationBadge;
use Extensions\Gamification\Entities\GamificationProfile;
use Extensions\Gamification\Enums\GamificationColumn;
use Extensions\Gamification\Enums\GamificationRoute;
use Extensions\Gamification\Repositories\GamificationBadgeRepository;
use Extensions\Gamification\Repositories\GamificationProfileRepository;

final readonly class GamificationService
{
    public function __construct(
        private GamificationBadgeRepository $badges = new GamificationBadgeRepository(),
        private GamificationProfileRepository $profiles = new GamificationProfileRepository(),
        private SanitizerInterface $sanitizer = new Sanitizer(),
        private SluggerInterface $slugger = new Slugger(),
    ) {}

    public function getLeaderboardData(): array
    {
        $badgeList = [];
        foreach ($this->badges->findAllOrdered() as $badge) {
            if ($badge instanceof GamificationBadge) {
                $badgeList[] = [
                    'id' => (int) ($badge->id() ?? 0),
                    'slug' => $badge->slug(),
                    'title' => $badge->title(),
                    'icon_class' => $badge->iconClass(),
                    'min_karma' => $badge->minKarma(),
                ];
            }
        }

        $profileList = [];
        foreach ($this->profiles->findTopKarma(25) as $profile) {
            if ($profile instanceof GamificationProfile) {
                $profileList[] = [
                    'id' => (int) ($profile->id() ?? 0),
                    'alias_name' => $profile->aliasName(),
                    'karma_points' => $profile->karmaPoints(),
                    'streak_days' => $profile->streakDays(),
                    'badge_slug' => $profile->badgeSlug(),
                ];
            }
        }

        return ['badges' => $badgeList, 'profiles' => $profileList];
    }

    public function storeBadge(StoreGamificationBadgeRequest $request): array
    {
        $title = $this->sanitizer->cleanText($request->title);
        $slug = 'badge-' . time() . '-' . $this->slugger->slugify(mb_substr($title, 0, 40));
        $saved = $this->badges->save(new GamificationBadge([
            GamificationColumn::SLUG->value => $slug,
            GamificationColumn::TITLE->value => $title,
            GamificationColumn::ICON_CLASS->value => GamificationRoute::ADMIN_STORE_BADGE->icon(),
            GamificationColumn::MIN_KARMA->value => max(0, $request->min_karma),
        ]));

        return [
            'id' => (int) ($saved->id() ?? 0),
            'slug' => $saved->slug(),
            'title' => $saved->title(),
            'min_karma' => $saved->minKarma(),
        ];
    }

    public function awardKarma(string $aliasName, int $points = 10): ?GamificationProfile
    {
        $cleanAlias = $this->sanitizer->cleanText($aliasName);
        if ($cleanAlias === '') {
            return null;
        }

        $profile = $this->profiles->findByAliasName($cleanAlias);
        $newKarma = ($profile instanceof GamificationProfile ? $profile->karmaPoints() : 0) + max(1, $points);
        $bestBadge = $profile instanceof GamificationProfile ? $profile->badgeSlug() : 'newcomer';

        foreach ($this->badges->findAllOrdered() as $badge) {
            if ($badge instanceof GamificationBadge && $badge->minKarma() <= $newKarma) {
                $bestBadge = $badge->slug();
            }
        }

        if ($profile instanceof GamificationProfile) {
            $profile->fill([
                GamificationColumn::KARMA_POINTS->value => $newKarma,
                GamificationColumn::BADGE_SLUG->value => $bestBadge,
            ]);

            return $this->profiles->save($profile);
        }

        return $this->profiles->save(new GamificationProfile([
            GamificationColumn::ALIAS_NAME->value => $cleanAlias,
            GamificationColumn::KARMA_POINTS->value => $newKarma,
            GamificationColumn::STREAK_DAYS->value => 1,
            GamificationColumn::BADGE_SLUG->value => $bestBadge,
        ]));
    }
}
