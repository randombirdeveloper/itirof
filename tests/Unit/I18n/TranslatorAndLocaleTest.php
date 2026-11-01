<?php

declare(strict_types=1);

namespace Tests\Unit\I18n;

use App\Config\ConfigRepository;
use App\Config\FileConfig;
use App\Config\FileLoader;
use App\Enums\HttpMethod;
use App\Enums\LangKey;
use App\Enums\Locale;
use App\Enums\RouteName;
use App\Enums\TranslationParam;
use App\Http\Message\ServerRequest;
use App\Http\Message\Uri;
use App\Http\Routing\RouteDefinition;
use App\Http\Routing\Router;
use App\I18n\LocaleResolver;
use App\I18n\Translator;
use App\Support\Formatter;
use App\Support\LocalizedDate;
use PHPUnit\Framework\TestCase;

final class TranslatorAndLocaleTest extends TestCase
{
    public function test_all_locales_have_complete_identical_keys_matching_placeholders_and_unique_route_slugs(): void
    {
        $fileConfig = new FileConfig();
        $loader = new FileLoader($fileConfig);
        $translator = new Translator(new ConfigRepository(), $fileConfig, $loader);

        $enKeys = $translator->allKeys(Locale::EN);
        $trKeys = $translator->allKeys(Locale::TR);

        self::assertNotEmpty($enKeys);
        self::assertSame(array_keys($enKeys), array_keys($trKeys));

        foreach (LangKey::cases() as $langKey) {
            self::assertArrayHasKey($langKey->value, $enKeys, 'Missing EN key: ' . $langKey->value);
            self::assertArrayHasKey($langKey->value, $trKeys, 'Missing TR key: ' . $langKey->value);
        }

        foreach ($enKeys as $key => $enValue) {
            $trValue = $trKeys[$key] ?? '';
            self::assertIsString($enValue);
            self::assertIsString($trValue);
            self::assertNotSame('', trim($enValue), 'Empty EN translation for ' . $key);
            self::assertNotSame('', trim($trValue), 'Empty TR translation for ' . $key);

            preg_match_all('/:[a-zA-Z0-9_]+/', $enValue, $enMatches);
            preg_match_all('/:[a-zA-Z0-9_]+/', $trValue, $trMatches);
            $enPlaceholders = $enMatches[0];
            $trPlaceholders = $trMatches[0];
            sort($enPlaceholders);
            sort($trPlaceholders);

            self::assertSame($enPlaceholders, $trPlaceholders, 'Placeholder mismatch for key: ' . $key);
        }

        foreach (Locale::cases() as $locale) {
            $routesFile = $fileConfig->path(FileConfig::LANG, $locale->value . '/routes.php');
            $routeSlugs = $loader->loadPhpArray($routesFile);
            $values = array_values(array_filter($routeSlugs, 'is_string'));
            self::assertSame(count($values), count(array_unique($values)), 'Duplicate route slugs in locale ' . $locale->value);
        }

        foreach (['menu', 'pagebuilder', 'confession', 'auth', 'poll', 'announcement', 'wordfilter', 'aimoderation', 'report', 'ship', 'franchise'] as $extSlug) {
            $enExtRoutes = $loader->loadPhpArray($fileConfig->path(FileConfig::EXTENSIONS, $extSlug . '/resources/lang/en/routes.php'));
            $trExtRoutes = $loader->loadPhpArray($fileConfig->path(FileConfig::EXTENSIONS, $extSlug . '/resources/lang/tr/routes.php'));
            self::assertNotEmpty($enExtRoutes);
            self::assertSame(array_keys($enExtRoutes), array_keys($trExtRoutes));
            foreach (array_merge(array_values($enExtRoutes), array_values($trExtRoutes)) as $slugVal) {
                self::assertIsString($slugVal);
                self::assertStringStartsNotWith('admin/', $slugVal);
                self::assertStringStartsNotWith('yonetim/', $slugVal);
            }
            foreach (['en', 'tr'] as $loc) {
                $extPhpContent = (string) file_get_contents($fileConfig->path(FileConfig::EXTENSIONS, $extSlug . '/resources/lang/' . $loc . '/ext.php'));
                self::assertDoesNotMatchRegularExpression('/\.route\.|\'route\'\s*=>/', $extPhpContent);
            }
        }

        foreach (['default', 'admin-default', 'admin-ocean'] as $themeSlug) {
            $enTheme = $loader->loadPhpArray($fileConfig->path(FileConfig::THEMES, $themeSlug . '/resources/lang/en/theme.php'));
            $trTheme = $loader->loadPhpArray($fileConfig->path(FileConfig::THEMES, $themeSlug . '/resources/lang/tr/theme.php'));
            self::assertNotEmpty($enTheme);
            self::assertSame(array_keys($enTheme), array_keys($trTheme));
            foreach ($enTheme as $group => $enSub) {
                $trSub = $trTheme[$group] ?? null;
                if (is_array($enSub) && is_array($trSub)) {
                    self::assertSame(array_keys($enSub), array_keys($trSub));
                }
            }
        }

        $enPerms = $loader->loadPhpArray($fileConfig->path(FileConfig::THEMES, 'admin-default/resources/lang/en/permissions.php'));
        $trPerms = $loader->loadPhpArray($fileConfig->path(FileConfig::THEMES, 'admin-default/resources/lang/tr/permissions.php'));
        self::assertNotEmpty($enPerms);
        self::assertSame(array_keys($enPerms), array_keys($trPerms));
        self::assertArrayHasKey('theme.permissions', $enPerms);
        self::assertArrayHasKey('theme.permissions', $trPerms);
        if (is_array($enPerms['theme.permissions']) && is_array($trPerms['theme.permissions'])) {
            self::assertSame(array_keys($enPerms['theme.permissions']), array_keys($trPerms['theme.permissions']));
        }

        $shellTwig = (string) file_get_contents($fileConfig->path(FileConfig::THEMES, 'admin-default/views/components/admin/shell.twig'));
        self::assertStringContainsString('{{ admin_sidebar(', $shellTwig);
        self::assertDoesNotMatchRegularExpression('/<(?:ul|li)\b/i', $shellTwig);
    }

    public function test_translator_interpolates_parameters_and_supports_namespaces(): void
    {
        $translator = new Translator();
        $translator->setLocale(Locale::EN);

        self::assertSame(
            'Welcome, Ada',
            $translator->get(LangKey::COMMON_WELCOME, [TranslationParam::NAME->value => 'Ada']),
        );

        $translator->setLocale(Locale::TR);
        self::assertSame(
            'Hoş geldin, Ada',
            $translator->get(LangKey::COMMON_WELCOME, [TranslationParam::NAME->value => 'Ada']),
        );
    }

    public function test_locale_resolver_follows_documented_six_step_precedence(): void
    {
        $config = new ConfigRepository([
            'app.locale' => 'en',
            'app.supported_locales' => ['en', 'tr'],
            'routes.locked' => ['about' => 'en'],
        ]);
        $router = new Router($config);
        $router->add(new RouteDefinition(
            name: RouteName::ABOUT,
            method: HttpMethod::GET,
            slugKey: LangKey::ROUTE_ABOUT,
            controller: 'App\\Controllers\\SystemController',
            action: 'health',
            localized: true,
        ));

        $resolver = new LocaleResolver($config, $router);

        $lockedReq = new ServerRequest('GET', new Uri('http://localhost/en/about'), ['Accept-Language' => 'tr-TR']);
        self::assertSame(Locale::EN, $resolver->resolve($lockedReq));

        $prefixReq = new ServerRequest('GET', new Uri('http://localhost/tr/anasayfa'), ['Accept-Language' => 'en-US']);
        self::assertSame(Locale::TR, $resolver->resolve($prefixReq));

        $userPrefReq = (new ServerRequest('GET', new Uri('http://localhost/health'), ['Accept-Language' => 'en-US']))
            ->withAttribute('user_locale', 'tr');
        self::assertSame(Locale::TR, $resolver->resolve($userPrefReq));

        $cookieReq = (new ServerRequest('GET', new Uri('http://localhost/health'), ['Accept-Language' => 'en-US']))
            ->withCookieParams(['locale' => 'tr']);
        self::assertSame(Locale::TR, $resolver->resolve($cookieReq));

        $headerReq = new ServerRequest('GET', new Uri('http://localhost/health'), ['Accept-Language' => 'tr-TR,tr;q=0.9,en;q=0.8']);
        self::assertSame(Locale::TR, $resolver->resolve($headerReq));

        $invalidReq = (new ServerRequest('GET', new Uri('http://localhost/de/unknown'), ['Accept-Language' => 'fr-FR']))
            ->withCookieParams(['locale' => 'es']);
        self::assertSame(Locale::EN, $resolver->resolve($invalidReq));
    }

    public function test_localized_date_and_formatter_format_by_active_locale(): void
    {
        $translator = new Translator();
        $date = new LocalizedDate($translator);
        $formatter = new Formatter($translator);

        $translator->setLocale(Locale::EN);
        self::assertSame('2026-10-24 12:30', $date->format('2026-10-24T12:30:00+00:00'));
        self::assertSame('1,234.50', $formatter->number(1234.5, 2));
        self::assertSame('USD 99.95', $formatter->currency(99.95, 'USD'));
        self::assertSame('75%', $formatter->percent(0.75));

        $translator->setLocale(Locale::TR);
        self::assertSame('24.10.2026 12:30', $date->format('2026-10-24T12:30:00+00:00'));
        self::assertSame('1.234,50', $formatter->number(1234.5, 2));
        self::assertSame('99,95 TRY', $formatter->currency(99.95, 'TRY'));
        self::assertSame('%75', $formatter->percent(0.75));
    }
}
