<?php

declare(strict_types=1);

namespace Tests\Feature\Extensions;

use App\Config\FileConfig;
use App\Contracts\ConnectionInterface;
use App\Contracts\ViewRendererInterface;
use App\Database\MigrationRunner;
use App\Entities\BaseEntity;
use App\Enums\ViewName;
use App\Extensions\ExtensionManager;
use App\Kernel\Application;
use Extensions\Media\Services\MediaImageProcessor;
use PHPUnit\Framework\TestCase;

final class MediaResponsivePictureFeatureTest extends TestCase
{
    private Application $app;

    protected function setUp(): void
    {
        $this->app = new Application();
        $this->app->boot();

        $conn = $this->app->container()->get(ConnectionInterface::class);
        self::assertInstanceOf(ConnectionInterface::class, $conn);
        BaseEntity::setConnection($conn);

        $runner = $this->app->container()->get(MigrationRunner::class);
        self::assertInstanceOf(MigrationRunner::class, $runner);
        $runner->migrate(FileConfig::resolve(FileConfig::MIGRATIONS));

        $extManager = $this->app->container()->get(ExtensionManager::class);
        self::assertInstanceOf(ExtensionManager::class, $extManager);
        $extManager->install('media');
        $extManager->attach('media');
    }

    public function test_media_image_processor_generates_responsive_variants(): void
    {
        $fileConfig = new FileConfig();
        $uploadDir = $fileConfig->path(FileConfig::UPLOAD_DIR);
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $testFile = 'test-card.png';
        $fullPath = $uploadDir . '/' . $testFile;
        file_put_contents($fullPath, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));

        try {
            $processor = new MediaImageProcessor();
            $variants = $processor->generateResponsiveVariants($testFile, 'image/png');

            self::assertCount(4, $variants);
            $keys = array_column($variants, 'key');
            self::assertContains('thumb', $keys);
            self::assertContains('medium', $keys);
            self::assertContains('large', $keys);
            self::assertContains('xlarge', $keys);

            foreach ($variants as $v) {
                if (!is_array($v)) {
                    continue;
                }
                self::assertSame('image/webp', $v['mime'] ?? null);
                self::assertGreaterThanOrEqual(1, is_int($v['width'] ?? null) ? $v['width'] : 0);
                self::assertGreaterThanOrEqual(1, is_int($v['height'] ?? null) ? $v['height'] : 0);
                self::assertGreaterThanOrEqual(1, is_int($v['size'] ?? null) ? $v['size'] : 0);
            }
        } finally {
            if (is_file($fullPath)) {
                unlink($fullPath);
            }
        }
    }

    public function test_ui_picture_renders_responsive_markup(): void
    {
        $view = $this->app->container()->get(ViewRendererInterface::class);
        self::assertInstanceOf(ViewRendererInterface::class, $view);

        $html = $view->render(ViewName::MEDIA_PICTURE, [
            'src' => '/uploads/banner.jpg',
            'webp_src' => '/uploads/banner.webp',
            'srcset_webp' => '/uploads/banner_thumb.webp 320w, /uploads/banner_medium.webp 640w',
            'sizes' => '(max-width: 640px) 100vw, 640px',
            'alt' => 'Campus Hero Banner',
            'width' => 1280,
            'height' => 720,
            'loading' => 'eager',
            'decoding' => 'async',
            'fetchpriority' => 'high',
            'class' => 'hero-banner-img',
            'picture_class' => 'hero-picture-wrapper',
        ]);

        self::assertStringContainsString('<picture class="hero-picture-wrapper">', $html);
        self::assertStringContainsString('<source type="image/webp" srcset="/uploads/banner_thumb.webp 320w, /uploads/banner_medium.webp 640w" sizes="(max-width: 640px) 100vw, 640px">', $html);
        self::assertStringContainsString('<img', $html);
        self::assertStringContainsString('src="/uploads/banner.jpg"', $html);
        self::assertStringContainsString('alt="Campus Hero Banner"', $html);
        self::assertStringContainsString('width="1280"', $html);
        self::assertStringContainsString('height="720"', $html);
        self::assertStringContainsString('loading="eager"', $html);
        self::assertStringContainsString('decoding="async"', $html);
        self::assertStringContainsString('fetchpriority="high"', $html);
        self::assertStringContainsString('class="hero-banner-img"', $html);
    }
}
