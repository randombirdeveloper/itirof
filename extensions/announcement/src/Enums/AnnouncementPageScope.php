<?php

declare(strict_types=1);

namespace Extensions\Announcement\Enums;

enum AnnouncementPageScope: string
{
    case ALL = 'all';
    case HOME = 'home';
    case SUBMIT = 'submit';
    case DETAIL = 'detail';
    case APPEAL = 'appeal';
    case KVKK = 'kvkk';

    public function label(): string
    {
        return match ($this) {
            self::ALL => 'ext.announcement.scope.all',
            self::HOME => 'ext.announcement.scope.home',
            self::SUBMIT => 'ext.announcement.scope.submit',
            self::DETAIL => 'ext.announcement.scope.detail',
            self::APPEAL => 'ext.announcement.scope.appeal',
            self::KVKK => 'ext.announcement.scope.kvkk',
        };
    }

    public function matchesPage(string $currentPage): bool
    {
        if ($this === self::ALL || $currentPage === '' || $currentPage === self::ALL->value) {
            return true;
        }

        if ($this->value === $currentPage) {
            return true;
        }

        return str_contains($currentPage, '.' . $this->value . '.');
    }
}
