<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Contracts\SupportRegistryInterface;
use App\Enums\LangKey;
use App\Enums\Locale;
use App\Enums\RouteName;
use App\Exceptions\SecurityException;
use App\Exceptions\UploadException;
use App\Http\Message\Stream;
use App\Http\Message\UploadedFile;
use App\Kernel\Application;
use App\Support\HttpClient;
use PHPUnit\Framework\TestCase;

final class SupportServicesAndSecurityTest extends TestCase
{
    public function test_support_registry_auto_discovers_and_resolves_all_contract_services(): void
    {
        $app = new Application();
        $app->boot();

        $registry = $app->container()->get(SupportRegistryInterface::class);
        self::assertInstanceOf(SupportRegistryInterface::class, $registry);

        $sanitizer = $registry->sanitizer();
        $slugger = $registry->slugger();
        $seo = $registry->seo();

        self::assertSame('Hello World', $sanitizer->cleanText("<b>Hello</b> \x00World"));
        self::assertSame('&lt;script&gt;', $sanitizer->escapeHtml('<script>'));
        self::assertSame('', $sanitizer->sanitizeUrl('javascript:alert(1)'));
        self::assertSame('', $sanitizer->sanitizeUrl('data:text/html,<script>alert(1)</script>'));
        self::assertSame('https://example.com/a&amp;b', $sanitizer->sanitizeUrl('https://example.com/a&b'));

        self::assertSame('cagdas-ogrenci-isleri', $slugger->slugify('Çağdaş Öğrenci İşleri!', Locale::TR));

        $seo->setTitle('Platform')
            ->setDescription('Modular PHP Framework')
            ->setCanonical('https://example.com/en/home')
            ->setRobots('index, follow')
            ->setOpenGraph('website', 'https://example.com/cover.webp', 'MySite', 'en_US')
            ->setTwitterCard('summary_large_image', 'https://example.com/tw.webp')
            ->setPaginationLinks('https://example.com/page/1', 'https://example.com/page/3')
            ->setRouteAlternates(RouteName::HOME)
            ->addSchemaGraph(['@type' => 'WebSite', 'name' => 'Platform'])
            ->addSitemapEntry('https://example.com/en/home', '2026-10-24');

        $metaHtml = $seo->renderMetaTags();
        self::assertStringContainsString('<title>Platform</title>', $metaHtml);
        self::assertStringContainsString('name="description"', $metaHtml);
        self::assertStringContainsString('name="robots" content="index, follow"', $metaHtml);
        self::assertStringContainsString('property="og:image"', $metaHtml);
        self::assertStringContainsString('name="twitter:card"', $metaHtml);
        self::assertStringContainsString('rel="prev"', $metaHtml);
        self::assertStringContainsString('rel="next"', $metaHtml);
        self::assertStringContainsString('hreflang="en"', $metaHtml);
        self::assertStringContainsString('hreflang="tr"', $metaHtml);
        self::assertStringContainsString('hreflang="x-default"', $metaHtml);
        self::assertCount(1, $seo->sitemapEntries());

        $jsonLd = $seo->renderJsonLd('test-nonce');
        self::assertStringContainsString('application/ld+json', $jsonLd);
        self::assertStringContainsString('nonce="test-nonce"', $jsonLd);
        self::assertStringContainsString('"@type":"WebSite"', $jsonLd);

        $allHtml = $seo->renderAll(null, false);
        self::assertStringNotContainsString('<title>', $allHtml);
        self::assertStringContainsString('application/ld+json', $allHtml);
    }

    public function test_uploader_enforces_size_magic_bytes_double_extension_and_random_storage_outside_web_root(): void
    {
        $app = new Application();
        $app->boot();

        $registry = $app->container()->get(SupportRegistryInterface::class);
        self::assertInstanceOf(SupportRegistryInterface::class, $registry);
        $uploader = $registry->uploader();

        $pngBytes = "\x89PNG\r\n\x1a\n" . str_repeat("\x00", 32);
        $validPng = new UploadedFile(new Stream($pngBytes), strlen($pngBytes), UPLOAD_ERR_OK, 'avatar.png', 'image/png');
        $stored = $uploader->store($validPng, 1024);
        $storedName = $stored['filename'] ?? null;
        self::assertIsString($storedName);
        self::assertArrayNotHasKey('path', $stored);

        $fileConfig = $app->container()->get(\App\Config\FileConfig::class);
        self::assertInstanceOf(\App\Config\FileConfig::class, $fileConfig);
        $storedPath = $fileConfig->path(\App\Config\FileConfig::STORAGE_UPLOADS, $storedName);

        self::assertStringEndsWith('.png', $storedName);
        self::assertNotSame('avatar.png', $storedName);
        self::assertStringContainsString('/storage/uploads/', $storedPath);
        self::assertFileExists($storedPath);
        unlink($storedPath);

        try {
            $tooLarge = new UploadedFile(new Stream($pngBytes), 10_000, UPLOAD_ERR_OK, 'big.png', 'image/png');
            $uploader->store($tooLarge, 100);
            self::fail('Expected oversize upload rejection');
        } catch (UploadException $exception) {
            self::assertSame(LangKey::ERROR_UPLOAD_TOO_LARGE, $exception->langKey);
        }

        $badFiles = [
            new UploadedFile(new Stream($pngBytes), strlen($pngBytes), UPLOAD_ERR_OK, 'shell.php.png', 'image/png'),
            new UploadedFile(new Stream($pngBytes), strlen($pngBytes), UPLOAD_ERR_OK, '../outside.png', 'image/png'),
            new UploadedFile(new Stream('<?php system($_GET["c"]);'), 25, UPLOAD_ERR_OK, 'disguised.png', 'image/png'),
        ];

        foreach ($badFiles as $badFile) {
            try {
                $uploader->store($badFile, 1024);
                self::fail('Expected invalid upload rejection');
            } catch (UploadException $exception) {
                self::assertSame(LangKey::ERROR_UPLOAD_INVALID, $exception->langKey);
            }
        }
    }

    public function test_http_client_blocks_ssrf_and_dns_rebinding_and_redirect_guard_blocks_open_redirects(): void
    {
        $app = new Application();
        $app->boot();

        $client = $app->container()->get(HttpClient::class);
        self::assertInstanceOf(HttpClient::class, $client);

        $client->setDnsResolver(static fn(string $host): array => match ($host) {
            'api.example.com' => ['93.184.216.34'],
            default => ['127.0.0.1'],
        });
        $client->setTransport(static fn(string $url): array => ['status' => 200, 'body' => 'ok:' . $url]);

        $res = $client->get('https://api.example.com/v1/ping');
        self::assertSame(200, $res['status']);
        self::assertSame('api.example.com:443:93.184.216.34', $client->lastResolveEntry());

        $client->setTransport(static function (string $url, array $headers, string $resolve, \Closure $write): array {
            $chunk = str_repeat('A', 600_000);
            $write(null, $chunk);
            $write(null, $chunk);

            return ['status' => 200, 'body' => ''];
        });
        try {
            $client->get('https://api.example.com/v1/huge-stream');
            self::fail('Expected streaming response exceeding 1MB to be aborted');
        } catch (SecurityException $exception) {
            self::assertSame(LangKey::ERROR_SSRF_BLOCKED, $exception->langKey);
        }
        $client->setTransport(static fn(string $url): array => ['status' => 200, 'body' => 'ok:' . $url]);

        $ssrfUrls = [
            'https://unlisted.example.com/data',
            'file:///etc/passwd',
            'gopher://api.example.com:70/_',
        ];
        foreach ($ssrfUrls as $badUrl) {
            try {
                $client->get($badUrl);
                self::fail('Expected SSRF rejection for ' . $badUrl);
            } catch (SecurityException $exception) {
                self::assertSame(LangKey::ERROR_SSRF_BLOCKED, $exception->langKey);
            }
        }

        foreach (['127.0.0.1', '10.0.0.1', '192.168.1.1', '169.254.169.254', '::1'] as $privateIp) {
            $client->setDnsResolver(static fn(): array => [$privateIp]);
            try {
                $client->get('https://api.example.com/rebinding');
                self::fail('Expected DNS rebinding rejection for IP ' . $privateIp);
            } catch (SecurityException $exception) {
                self::assertSame(LangKey::ERROR_SSRF_BLOCKED, $exception->langKey);
            }
        }

        $registry = $app->container()->get(SupportRegistryInterface::class);
        self::assertInstanceOf(SupportRegistryInterface::class, $registry);
        $guard = $registry->redirectGuard();

        self::assertSame('/en/home', $guard->validateTarget('/en/home'));
        self::assertSame('http://localhost/en/home', $guard->validateTarget('http://localhost/en/home'));

        foreach (['https://evil.tld/login', '//evil.tld/path', '/\\evil.tld', 'javascript:alert(1)'] as $openRedirect) {
            try {
                $guard->validateTarget($openRedirect);
                self::fail('Expected open redirect rejection for ' . $openRedirect);
            } catch (SecurityException $exception) {
                self::assertSame(LangKey::ERROR_OPEN_REDIRECT, $exception->langKey);
            }
        }
    }

    public function test_content_screener_and_http_client_post_json(): void
    {
        $app = new Application();
        $app->boot();

        $screener = $app->container()->get(\App\Contracts\ContentScreenerInterface::class);
        self::assertInstanceOf(\App\Contracts\ContentScreenerInterface::class, $screener);

        $subject = new \App\DTO\ContentScreeningSubject('confession.create', ['body' => 'clean text'], Locale::TR);
        $allowed = $screener->screen($subject);
        self::assertSame(\App\Enums\ScreeningDecision::ALLOWED, $allowed->decision);
        self::assertFalse($allowed->isFlagged());
        self::assertFalse($allowed->isRejected());

        $hooks = $app->container()->get(\App\Contracts\HookDispatcherInterface::class);
        self::assertInstanceOf(\App\Contracts\HookDispatcherInterface::class, $hooks);

        $hooks->addFilter(
            \App\Enums\HookName::CONTENT_SCREEN,
            static fn(mixed $val): \App\DTO\ContentScreeningResult => \App\DTO\ContentScreeningResult::flagged('test-ai', 'body'),
            50,
            'Extensions\\TestFlag',
        );
        $flagged = $screener->screen($subject);
        self::assertTrue($flagged->isFlagged());
        self::assertSame('test-ai', $flagged->source);
        $hooks->removeByExtension('Extensions\\TestFlag');

        $hooks->addFilter(
            \App\Enums\HookName::CONTENT_SCREEN,
            static fn(mixed $val): \App\DTO\ContentScreeningResult => \App\DTO\ContentScreeningResult::rejected(
                'body',
                LangKey::ERROR_CONTENT_REJECTED->value,
                'test-word',
            ),
            10,
            'Extensions\\TestReject',
        );
        try {
            $screener->screen($subject);
            self::fail('Expected ValidationException on rejected content');
        } catch (\App\Exceptions\ValidationException $exception) {
            self::assertArrayHasKey('body', $exception->errors);
            self::assertIsArray($exception->errors['body']);
            self::assertContains(LangKey::ERROR_CONTENT_REJECTED->value, $exception->errors['body']);
        } finally {
            $hooks->removeByExtension('Extensions\\TestReject');
        }

        $client = $app->container()->get(HttpClient::class);
        self::assertInstanceOf(HttpClient::class, $client);
        $client->allowHost('api.moderation-provider.test');
        $client->setDnsResolver(static fn(string $host): array => ['93.184.216.34']);
        $capturedMethod = '';
        $capturedPayload = '';
        $client->setTransport(static function (
            string $url,
            array $headers,
            string $resolve,
            \Closure $write,
            string $method = 'GET',
            ?string $body = null,
        ) use (&$capturedMethod, &$capturedPayload): array {
            $capturedMethod = $method;
            $capturedPayload = (string) $body;

            return ['status' => 200, 'body' => '{"ok":true}'];
        });

        $postRes = $client->postJson('https://api.moderation-provider.test/v1/check', ['text' => 'merhaba'], ['Authorization' => 'Bearer secret'], 4);
        self::assertSame(200, $postRes['status']);
        self::assertSame('POST', $capturedMethod);
        self::assertSame('{"text":"merhaba"}', $capturedPayload);
    }
}
