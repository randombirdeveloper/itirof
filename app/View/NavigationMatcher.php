<?php

declare(strict_types=1);

namespace App\View;

use App\Contracts\TranslatorInterface;

final class NavigationMatcher
{
    private ?string $currentPath = null;
    private ?string $currentPage = null;

    public function __construct(private readonly TranslatorInterface $translator) {}

    public function setCurrentPath(?string $path): void
    {
        $this->currentPath = $path;
    }

    public function setCurrentPage(?string $page): void
    {
        $this->currentPage = $page;
    }

    public function currentPath(): string
    {
        return $this->currentPath ?? '';
    }

    public function currentPage(): ?string
    {
        return $this->currentPage;
    }

    public function isActive(string $url): bool
    {
        $current = rtrim($this->currentPath ?? '', '/');
        $parsed = parse_url($url, PHP_URL_PATH);
        $target = rtrim(is_string($parsed) ? $parsed : $url, '/');

        if ($target === '' && $current === '') {
            return true;
        }

        if ($target !== '' && $current === $target) {
            return true;
        }

        $locale = $this->translator->locale()->value;
        $homePaths = [
            '',
            '/' . $locale,
            '/' . $locale . '/home',
            '/' . $locale . '/anasayfa',
            '/' . $locale . '/confessions',
            '/' . $locale . '/itiraflar',
        ];

        $isCurrentHome = $this->currentPage === 'home' || in_array($current, $homePaths, true);
        $isTargetHome = in_array($target, $homePaths, true);

        if ($isCurrentHome && $isTargetHome) {
            return true;
        }

        return $target !== '' && $target !== '/' && str_starts_with($current, $target . '/');
    }
}
