<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use App\DTO\Request\RegisterUserRequest;
use App\DTO\Request\RequestDtoFactory;
use App\Enums\HttpMethod;
use App\Enums\LangKey;
use App\Enums\Locale;
use App\Enums\RouteName;
use App\Enums\RouteParam;
use App\Exceptions\ValidationException;
use App\Http\Message\HttpFactory;
use App\Http\Routing\RouteDefinition;
use App\Http\Routing\Router;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\UploadedFileInterface;

final class Psr7MessageAndRouterTest extends TestCase
{
    public function test_psr7_and_psr17_messages_work_immutably(): void
    {
        $factory = new HttpFactory();
        $uri = $factory->createUri('https://example.com:8443/en/about?foo=bar#top');

        self::assertSame('https', $uri->getScheme());
        self::assertSame('example.com', $uri->getHost());
        self::assertSame(8443, $uri->getPort());
        self::assertSame('/en/about', $uri->getPath());
        self::assertSame('foo=bar', $uri->getQuery());
        self::assertSame('top', $uri->getFragment());

        $request = $factory->createServerRequest('POST', $uri)
            ->withHeader('X-Custom', 'one')
            ->withAddedHeader('x-custom', 'two')
            ->withAttribute(RouteParam::ID->value, 42);

        self::assertSame('POST', $request->getMethod());
        self::assertSame('one, two', $request->getHeaderLine('X-CUSTOM'));
        self::assertSame(42, $request->getAttribute(RouteParam::ID->value));

        $response = $factory->createResponse(201)->withBody($factory->createStream('created'));
        self::assertSame(201, $response->getStatusCode());
        self::assertSame('created', (string) $response->getBody());

        $tmpFile = tempnam(sys_get_temp_dir(), 'upl_');
        self::assertIsString($tmpFile);
        file_put_contents($tmpFile, 'hello-upload');
        $prevFiles = $_FILES;
        $_FILES = [
            'avatar' => [
                'name' => 'avatar.png',
                'type' => 'image/png',
                'tmp_name' => $tmpFile,
                'error' => UPLOAD_ERR_OK,
                'size' => 12,
            ],
            'gallery' => [
                'name' => ['first.jpg', 'second.jpg'],
                'type' => ['image/jpeg', 'image/jpeg'],
                'tmp_name' => [$tmpFile, ''],
                'error' => [UPLOAD_ERR_OK, UPLOAD_ERR_NO_FILE],
                'size' => [12, 0],
            ],
        ];

        try {
            $globalReq = HttpFactory::fromGlobals();
            $uploaded = $globalReq->getUploadedFiles();
            self::assertArrayHasKey('avatar', $uploaded);
            self::assertInstanceOf(UploadedFileInterface::class, $uploaded['avatar']);
            self::assertSame('avatar.png', $uploaded['avatar']->getClientFilename());
            self::assertSame('hello-upload', (string) $uploaded['avatar']->getStream());
            self::assertIsArray($uploaded['gallery']);
            self::assertCount(2, $uploaded['gallery']);
            self::assertInstanceOf(UploadedFileInterface::class, $uploaded['gallery'][0]);
            self::assertInstanceOf(UploadedFileInterface::class, $uploaded['gallery'][1]);
            self::assertSame('first.jpg', $uploaded['gallery'][0]->getClientFilename());
            self::assertSame(UPLOAD_ERR_NO_FILE, $uploaded['gallery'][1]->getError());
        } finally {
            $_FILES = $prevFiles;
            if (is_file($tmpFile)) {
                unlink($tmpFile);
            }
        }
    }

    public function test_router_compiles_localized_and_locked_routes_and_matches_params(): void
    {
        $router = new Router();
        $router->setLocaleSlugs(Locale::EN, [
            'about' => 'about',
            'user.profile' => 'profile/{id}',
        ]);
        $router->setLocaleSlugs(Locale::TR, [
            'about' => 'hakkimizda',
            'user.profile' => 'profil/{id}',
        ]);

        $router->add(new RouteDefinition(
            name: RouteName::USER_PROFILE,
            method: HttpMethod::GET,
            slugKey: LangKey::ROUTE_USER_PROFILE,
            controller: 'App\\Controllers\\UserController',
            action: 'show',
            constraints: [RouteParam::ID->value => '\d+'],
        ));

        $router->add(new RouteDefinition(
            name: RouteName::ABOUT,
            method: HttpMethod::GET,
            slugKey: LangKey::ROUTE_ABOUT,
            controller: 'App\\Controllers\\SystemController',
            action: 'health',
            lockedLocale: Locale::EN,
        ));

        $trMatch = $router->match(HttpMethod::GET, '/tr/profil/99');
        self::assertSame(RouteName::USER_PROFILE->value, $trMatch->route->routeName);
        self::assertSame(Locale::TR, $trMatch->locale);
        self::assertSame('99', $trMatch->parameters['id']);

        self::assertSame('/tr/profil/99', $router->url(RouteName::USER_PROFILE, ['id' => 99], Locale::TR));
        self::assertSame('/en/about', $router->url(RouteName::ABOUT, [], Locale::TR));

        $router->add(new RouteDefinition(
            name: 'ext.sample.admin',
            method: HttpMethod::GET,
            slugKey: 'ext.sample.route.admin',
            controller: 'App\\Controllers\\SystemController',
            action: 'health',
            isAdmin: true,
            pageName: 'ext.sample.admin',
        ));
        $router->setLocaleSlugs(Locale::EN, [
            'admin' => 'admin',
            'about' => 'about',
            'user.profile' => 'profile/{id}',
            'ext.sample.route.admin' => 'sample',
        ]);
        $router->setLocaleSlugs(Locale::TR, [
            'admin' => 'yonetim',
            'about' => 'hakkimizda',
            'user.profile' => 'profil/{id}',
            'ext.sample.route.admin' => 'ornek',
        ]);

        self::assertSame('/en/admin/sample', $router->url('ext.sample.admin', [], Locale::EN));
        self::assertSame('/tr/yonetim/ornek', $router->url('ext.sample.admin', [], Locale::TR));
        self::assertCount(1, $router->adminRoutes());
        $adminMatch = $router->match(HttpMethod::GET, '/tr/yonetim/ornek');
        self::assertTrue($adminMatch->route->isAdmin);
        self::assertSame('ext.sample.admin', $adminMatch->route->pageName);

        $cacheFile = $router->cacheCompiledRoutes();
        self::assertFileExists($cacheFile);
    }

    public function test_request_dto_factory_validates_rules_and_rejects_unknown_fields(): void
    {
        $factory = new RequestDtoFactory();

        $valid = $factory->fromArray(RegisterUserRequest::class, [
            'email' => 'alice@example.com',
            'password' => 'strong-password-123',
            'locale' => 'tr',
            'name' => 'Alice',
        ]);

        self::assertInstanceOf(RegisterUserRequest::class, $valid);
        self::assertSame(Locale::TR, $valid->locale);

        try {
            $factory->fromArray(RegisterUserRequest::class, [
                'email' => 'not-an-email',
                'password' => 'short',
                'locale' => 'de',
                'is_admin' => true,
            ]);
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('email', $exception->errors);
            self::assertArrayHasKey('password', $exception->errors);
            self::assertArrayHasKey('locale', $exception->errors);
            self::assertArrayHasKey('is_admin', $exception->errors);
            self::assertIsArray($exception->errors['is_admin']);
            self::assertContains(LangKey::VALIDATION_UNKNOWN_FIELD->value, $exception->errors['is_admin']);
        }
    }
}
