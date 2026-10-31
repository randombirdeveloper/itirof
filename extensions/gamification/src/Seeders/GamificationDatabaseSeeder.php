<?php

declare(strict_types=1);

namespace Extensions\Gamification\Seeders;

use App\Contracts\SeederInterface;
use Extensions\Gamification\Entities\GamificationBadge;
use Extensions\Gamification\Entities\GamificationProfile;
use Extensions\Gamification\Enums\GamificationColumn;
use Extensions\Gamification\Enums\GamificationRoute;
use Extensions\Gamification\Repositories\GamificationBadgeRepository;
use Extensions\Gamification\Repositories\GamificationProfileRepository;

final readonly class GamificationDatabaseSeeder implements SeederInterface
{
    public function __construct(
        private GamificationBadgeRepository $badges = new GamificationBadgeRepository(),
        private GamificationProfileRepository $profiles = new GamificationProfileRepository(),
    ) {}

    public function run(): void
    {
        if (count($this->badges->findAllOrdered()) > 0) {
            return;
        }

        $this->badges->save(new GamificationBadge([
            GamificationColumn::SLUG->value => 'night-owl',
            GamificationColumn::TITLE->value => 'GeceBaykusu',
            GamificationColumn::ICON_CLASS->value => GamificationRoute::ADMIN_STORE_BADGE->icon(),
            GamificationColumn::MIN_KARMA->value => 10,
        ]));
        $this->badges->save(new GamificationBadge([
            GamificationColumn::SLUG->value => 'campus-legend',
            GamificationColumn::TITLE->value => 'KampusEfsanesi',
            GamificationColumn::ICON_CLASS->value => GamificationRoute::INDEX->icon(),
            GamificationColumn::MIN_KARMA->value => 100,
        ]));

        $this->profiles->save(new GamificationProfile([
            GamificationColumn::ALIAS_NAME->value => 'AnonimGezgin',
            GamificationColumn::KARMA_POINTS->value => 125,
            GamificationColumn::STREAK_DAYS->value => 7,
            GamificationColumn::BADGE_SLUG->value => 'campus-legend',
        ]));
    }
}
