<?php

declare(strict_types=1);

namespace Tests\Unit\View;

use App\Contracts\TranslatorInterface;
use App\Enums\Locale;
use App\View\NavigationMatcher;
use PHPUnit\Framework\TestCase;

final class NavigationMatcherTest extends TestCase
{
    private function createMatcher(Locale $locale = Locale::EN): NavigationMatcher
    {
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('locale')->willReturn($locale);

        return new NavigationMatcher($translator);
    }

    public function test_exact_path_is_active(): void
    {
        $matcher = $this->createMatcher();
        $matcher->setCurrentPath('/en/write-confession');

        self::assertTrue($matcher->isActive('/en/write-confession'));
        self::assertTrue($matcher->isActive('http://localhost:8081/en/write-confession'));
        self::assertTrue($matcher->isActive('/en/write-confession/'));
        self::assertFalse($matcher->isActive('/en/confessions'));
    }

    public function test_home_aliases_are_active(): void
    {
        $matcher = $this->createMatcher(Locale::EN);

        $matcher->setCurrentPath('/');
        self::assertTrue($matcher->isActive('/en/confessions'));
        self::assertTrue($matcher->isActive('/en'));

        $matcher->setCurrentPath('/en');
        self::assertTrue($matcher->isActive('/en/confessions'));
        self::assertTrue($matcher->isActive('/en/home'));

        $matcher->setCurrentPath('/en/confessions');
        self::assertTrue($matcher->isActive('/en/confessions'));
        self::assertTrue($matcher->isActive('/'));
        self::assertFalse($matcher->isActive('/en/appeal-removal'));
    }

    public function test_turkish_home_aliases_are_active(): void
    {
        $matcher = $this->createMatcher(Locale::TR);

        $matcher->setCurrentPath('/tr');
        self::assertTrue($matcher->isActive('/tr/itiraflar'));
        self::assertTrue($matcher->isActive('/tr/anasayfa'));

        $matcher->setCurrentPath('/tr/itiraflar');
        self::assertTrue($matcher->isActive('/tr/itiraflar'));
        self::assertFalse($matcher->isActive('/tr/itiraf-et'));
    }

    public function test_current_page_identifier_matches_home(): void
    {
        $matcher = $this->createMatcher(Locale::EN);
        $matcher->setCurrentPath('/custom-entry');
        $matcher->setCurrentPage('home');

        self::assertTrue($matcher->isActive('/en/confessions'));
        self::assertFalse($matcher->isActive('/en/privacy-kvkk'));
    }

    public function test_subpath_matching(): void
    {
        $matcher = $this->createMatcher(Locale::EN);
        $matcher->setCurrentPath('/en/confessions/page/2');

        self::assertTrue($matcher->isActive('/en/confessions'));
        self::assertFalse($matcher->isActive('/en/write-confession'));
    }

    public function test_empty_and_external_paths(): void
    {
        $matcher = $this->createMatcher(Locale::EN);
        $matcher->setCurrentPath('');

        self::assertTrue($matcher->isActive(''));
        self::assertFalse($matcher->isActive('#'));
        self::assertFalse($matcher->isActive('https://external.org'));
    }
}
