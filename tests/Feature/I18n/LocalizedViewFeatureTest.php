<?php

declare(strict_types=1);

namespace Tests\Feature\I18n;

use App\Contracts\ConfigInterface;
use App\Contracts\ViewRendererInterface;
use App\Enums\ConfigKey;
use App\Enums\HttpStatus;
use App\Enums\ViewName;
use App\Http\Message\ServerRequest;
use App\Http\Message\Uri;
use App\Kernel\Application;
use PHPUnit\Framework\TestCase;

final class LocalizedViewFeatureTest extends TestCase
{
    public function test_same_page_renders_in_english_and_turkish_with_localized_slugs(): void
    {
        $app = new Application();
        $app->boot();

        $enResponse = $app->handle(new ServerRequest('GET', new Uri('http://localhost/en/home')));
        self::assertSame(HttpStatus::OK->value, $enResponse->getStatusCode());
        $enHtml = (string) $enResponse->getBody();
        self::assertStringContainsString('About the Platform', $enHtml);
        self::assertStringContainsString('/en/about', $enHtml);

        $trResponse = $app->handle(new ServerRequest('GET', new Uri('http://localhost/tr/anasayfa')));
        self::assertSame(HttpStatus::OK->value, $trResponse->getStatusCode());
        $trHtml = (string) $trResponse->getBody();
        self::assertStringContainsString('Platform Hakkında', $trHtml);
        self::assertStringContainsString('/tr/hakkimizda', $trHtml);
    }

    public function test_locked_route_keeps_its_slug_language_and_twig_autoescapes_variables(): void
    {
        $app = new Application();
        $app->boot();

        $config = $app->container()->get(ConfigInterface::class);
        self::assertInstanceOf(ConfigInterface::class, $config);
        $config->set(ConfigKey::ROUTES_LOCKED, ['home' => 'en']);

        $lockedEn = $app->handle(new ServerRequest('GET', new Uri('http://localhost/en/home')));
        self::assertSame(HttpStatus::OK->value, $lockedEn->getStatusCode());

        $unlockedTr = $app->handle(new ServerRequest('GET', new Uri('http://localhost/tr/anasayfa')));
        self::assertSame(HttpStatus::NOT_FOUND->value, $unlockedTr->getStatusCode());

        $renderer = $app->container()->get(ViewRendererInterface::class);
        self::assertInstanceOf(ViewRendererInterface::class, $renderer);

        $escapedHtml = $renderer->render(ViewName::HOME, [
            'status' => ['environment' => '<script>alert(1)</script>', 'status' => 'ok'],
            'csp_nonce' => 'test-nonce-123',
        ]);
        self::assertStringNotContainsString('<script>alert(1)</script>', $escapedHtml);
        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $escapedHtml);

        $seo = $app->container()->get(\App\Contracts\SeoInterface::class);
        self::assertInstanceOf(\App\Contracts\SeoInterface::class, $seo);
        $seo->setDescription('Feature Test Description');

        $htmlWithSeo = $renderer->render(ViewName::HOME, [
            'status' => ['environment' => 'testing', 'status' => 'ok'],
            'csp_nonce' => 'test-nonce-123',
        ]);
        self::assertStringContainsString('name="description" content="Feature Test Description"', $htmlWithSeo);
        self::assertStringContainsString('<meta name="csrf-token"', $escapedHtml);
        self::assertStringContainsString('nonce="test-nonce-123"', $escapedHtml);

        $fallbackTwig = (string) file_get_contents(\App\Config\FileConfig::resolve(\App\Config\FileConfig::VIEWS, ViewName::LAYOUT->value));
        self::assertStringContainsString('name="csrf-token"', $fallbackTwig);
        self::assertStringContainsString('asset_styles(', $fallbackTwig);
        self::assertStringContainsString('asset_scripts(', $fallbackTwig);
        self::assertStringNotContainsString("default('en')", $fallbackTwig);
    }
}
