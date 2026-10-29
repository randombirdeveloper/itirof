<?php

declare(strict_types=1);

namespace Tests\Feature\Extensions;

use App\Config\FileConfig;
use App\Contracts\AuthServiceInterface;
use App\Contracts\CsrfGuardInterface;
use App\Contracts\HttpKernelInterface;
use App\Contracts\PermissionRepositoryInterface;
use App\Contracts\RoleRepositoryInterface;
use App\Contracts\SessionInterface;
use App\Contracts\UserRepositoryInterface;
use App\Database\ConnectionManager;
use App\Database\MigrationRunner;
use App\Entities\BaseEntity;
use App\Entities\Permission;
use App\Entities\Role;
use App\Entities\User;
use App\Enums\HttpMethod;
use App\Enums\HttpStatus;
use App\Enums\Locale;
use App\Enums\PermissionColumn;
use App\Enums\PermissionKey;
use App\Enums\RoleColumn;
use App\Enums\SessionKey;
use App\Enums\UserColumn;
use App\Enums\UserStatus;
use App\Extensions\ExtensionManager;
use App\Http\Message\ServerRequest;
use App\Http\Message\Stream;
use App\Http\Message\UploadedFile;
use App\Http\Message\Uri;
use App\Kernel\Application;
use Extensions\Media\Enums\MediaPermission;
use Extensions\Media\Services\MediaImageProcessor;
use Extensions\Media\Services\MediaOptionsSource;
use PHPUnit\Framework\TestCase;

final class MediaExtensionFeatureTest extends TestCase
{
    private Application $app;
    private HttpKernelInterface $kernel;
    private SessionInterface $session;
    private CsrfGuardInterface $csrf;

    protected function setUp(): void
    {
        $this->app = new Application();
        $this->app->boot();

        $conn = $this->app->container()->get(ConnectionManager::class);
        self::assertInstanceOf(ConnectionManager::class, $conn);
        BaseEntity::setConnection($conn);

        $runner = $this->app->container()->get(MigrationRunner::class);
        self::assertInstanceOf(MigrationRunner::class, $runner);
        $runner->migrate(FileConfig::resolve(FileConfig::MIGRATIONS));

        $extManager = $this->app->container()->get(ExtensionManager::class);
        self::assertInstanceOf(ExtensionManager::class, $extManager);
        $extManager->install('media');
        $extManager->attach('media');

        $kernel = $this->app->container()->get(HttpKernelInterface::class);
        self::assertInstanceOf(HttpKernelInterface::class, $kernel);
        $this->kernel = $kernel;

        $session = $this->app->container()->get(SessionInterface::class);
        self::assertInstanceOf(SessionInterface::class, $session);
        $this->session = $session;

        $csrf = $this->app->container()->get(CsrfGuardInterface::class);
        self::assertInstanceOf(CsrfGuardInterface::class, $csrf);
        $this->csrf = $csrf;
    }

    public function testMediaExifStrippingUploadMetadataOptionsSourceAndRbac(): void
    {
        $processor = new MediaImageProcessor();
        $jpegWithExif = "\xFF\xD8\xFF\xE1\x00\x08Exif\x00\x00\xFF\xDB\x00\x04\x00\x00\xFF\xD9";
        $stripped = $processor->stripJpegExif($jpegWithExif);
        self::assertStringNotContainsString('Exif', $stripped);
        self::assertStringStartsWith("\xFF\xD8\xFF\xDB", $stripped);

        $unprivileged = $this->createUserWithPermissions('viewer@example.com', [
            PermissionKey::ADMIN_ACCESS->value,
        ]);
        $this->loginAs($unprivileged);
        $forbidden = $this->kernel->handle(
            (new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost/en/admin/media')))
                ->withCookieParams(['sid' => $this->session->id()]),
        );
        self::assertSame(HttpStatus::FORBIDDEN->value, $forbidden->getStatusCode());

        $admin = $this->createUserWithPermissions('media-admin@example.com', [
            PermissionKey::ADMIN_ACCESS->value,
            MediaPermission::VIEW->value,
            MediaPermission::UPLOAD->value,
            MediaPermission::DELETE->value,
            MediaPermission::SETTINGS->value,
        ]);
        $this->loginAs($admin);

        $indexResp = $this->kernel->handle(
            (new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost/en/admin/media')))
                ->withCookieParams(['sid' => $this->session->id()]),
        );
        self::assertSame(HttpStatus::OK->value, $indexResp->getStatusCode());
        self::assertStringContainsString('Media Library Manager', (string) $indexResp->getBody());

        $pngBytes = (string) base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
            true,
        );
        $uploadedFile = new UploadedFile(
            new Stream($pngBytes),
            strlen($pngBytes),
            UPLOAD_ERR_OK,
            'sample-banner.png',
            'image/png',
        );

        $uploadReq = (new ServerRequest(HttpMethod::POST->value, new Uri('http://localhost/en/admin/media/upload')))
            ->withCookieParams(['sid' => $this->session->id()])
            ->withHeader('X-CSRF-Token', $this->csrf->token())
            ->withHeader('Accept', 'application/json')
            ->withUploadedFiles(['file' => $uploadedFile])
            ->withParsedBody([
                'alt_text_en' => 'Campus Banner',
                'alt_text_tr' => 'Kampus Afisi',
                'caption_en' => 'Welcome banner',
                'caption_tr' => 'Karsilama afisi',
            ]);

        $uploadResp = $this->kernel->handle($uploadReq);
        self::assertSame(HttpStatus::CREATED->value, $uploadResp->getStatusCode());
        $payload = json_decode((string) $uploadResp->getBody(), true);
        self::assertIsArray($payload);
        self::assertSame('ok', $payload['status'] ?? null);
        $item = $payload['data'] ?? [];
        self::assertIsArray($item);
        $itemId = is_int($item['id'] ?? null) ? $item['id'] : 0;
        self::assertGreaterThan(0, $itemId);
        self::assertSame('Campus Banner', $item['alt_text_en'] ?? null);
        self::assertSame('Kampus Afisi', $item['alt_text_tr'] ?? null);

        $optionsSource = $this->app->container()->get(MediaOptionsSource::class);
        self::assertInstanceOf(MediaOptionsSource::class, $optionsSource);
        self::assertSame('media.items', $optionsSource->key());
        $opts = $optionsSource->options();
        self::assertNotEmpty($opts);
        $firstOpt = $opts[0] ?? [];
        self::assertIsArray($firstOpt);
        self::assertSame('sample-banner.png', $firstOpt['label'] ?? null);

        $updateReq = (new ServerRequest(HttpMethod::POST->value, new Uri('http://localhost/en/admin/media/update')))
            ->withCookieParams(['sid' => $this->session->id()])
            ->withHeader('X-CSRF-Token', $this->csrf->token())
            ->withHeader('Accept', 'application/json')
            ->withParsedBody([
                'id' => $itemId,
                'alt_text_en' => 'Updated Banner',
                'alt_text_tr' => 'Guncel Afis',
                'caption_en' => 'Updated caption',
                'caption_tr' => 'Guncel aciklama',
            ]);
        $updateResp = $this->kernel->handle($updateReq);
        self::assertSame(HttpStatus::OK->value, $updateResp->getStatusCode());

        $settingsReq = (new ServerRequest(HttpMethod::POST->value, new Uri('http://localhost/en/admin/media/settings')))
            ->withCookieParams(['sid' => $this->session->id()])
            ->withHeader('X-CSRF-Token', $this->csrf->token())
            ->withHeader('Accept', 'application/json')
            ->withParsedBody([
                'max_size_kb' => 4096,
                'strip_exif' => 1,
                'generate_variants' => 1,
            ]);
        $settingsResp = $this->kernel->handle($settingsReq);
        self::assertSame(HttpStatus::OK->value, $settingsResp->getStatusCode());

        $deleteReq = (new ServerRequest(HttpMethod::POST->value, new Uri('http://localhost/en/admin/media/delete')))
            ->withCookieParams(['sid' => $this->session->id()])
            ->withHeader('X-CSRF-Token', $this->csrf->token())
            ->withHeader('Accept', 'application/json')
            ->withParsedBody(['id' => $itemId]);
        $deleteResp = $this->kernel->handle($deleteReq);
        self::assertSame(HttpStatus::OK->value, $deleteResp->getStatusCode());
    }

    private function createUserWithPermissions(string $email, array $permissionKeys): User
    {
        $auth = $this->app->container()->get(AuthServiceInterface::class);
        self::assertInstanceOf(AuthServiceInterface::class, $auth);
        $users = $this->app->container()->get(UserRepositoryInterface::class);
        self::assertInstanceOf(UserRepositoryInterface::class, $users);
        $roles = $this->app->container()->get(RoleRepositoryInterface::class);
        self::assertInstanceOf(RoleRepositoryInterface::class, $roles);
        $perms = $this->app->container()->get(PermissionRepositoryInterface::class);
        self::assertInstanceOf(PermissionRepositoryInterface::class, $perms);

        $user = $users->save(new User([
            UserColumn::NAME->value => 'Media Tester',
            UserColumn::EMAIL->value => $email,
            UserColumn::PASSWORD_HASH->value => $auth->hashPassword('Password123!'),
            UserColumn::STATUS->value => UserStatus::ACTIVE,
            UserColumn::LOCALE->value => Locale::EN,
        ]));

        $role = $roles->save(new Role([
            RoleColumn::SLUG->value => 'role_' . md5($email),
            RoleColumn::NAME_KEY->value => 'Role',
        ]));

        foreach ($permissionKeys as $key) {
            if (!is_string($key)) {
                continue;
            }
            $perm = $perms->findByKey($key) ?? $perms->save(new Permission([
                PermissionColumn::KEY_NAME->value => $key,
                PermissionColumn::EXTENSION->value => null,
            ]));
            if ($perm->id() !== null && $role->id() !== null) {
                $roles->grantPermission($role->id(), $perm->id());
            }
        }

        if ($user->id() !== null && $role->id() !== null) {
            $users->assignRole($user->id(), $role->id());
        }

        return $user;
    }

    private function loginAs(User $user): void
    {
        $cache = $this->app->container()->get(\App\Contracts\CacheStoreInterface::class);
        if ($cache instanceof \App\Contracts\CacheStoreInterface) {
            $cache->setContext('localhost', Locale::EN);
        }
        $this->session->start();
        $this->session->set(SessionKey::USER_ID, $user->id());
        $this->session->set(SessionKey::LAST_ACTIVE_AT, time());
        $this->session->set(SessionKey::CREATED_AT, time());
        $this->csrf->token();
    }
}
