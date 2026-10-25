<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use App\Contracts\RouterInterface;
use App\Controllers\SystemController;
use App\Enums\HttpMethod;
use App\Enums\HttpStatus;
use App\Enums\LangKey;
use App\Enums\MiddlewareGroup;
use App\Enums\MiddlewareName;
use App\Http\Message\ServerRequest;
use App\Http\MiddlewareRegistry;
use App\Http\Routing\RouteDefinition;
use App\Kernel\Application;
use PHPUnit\Framework\TestCase;

final class HttpPipelineFeatureTest extends TestCase
{
    public function test_health_route_passes_through_pipeline_dto_service_and_returns_response_dto(): void
    {
        $app = new Application();
        $app->boot();

        $request = new ServerRequest('GET', '/health', [], null, [], [], ['locale' => 'tr']);
        $response = $app->handle($request);

        self::assertSame(HttpStatus::OK->value, $response->getStatusCode());
        self::assertTrue($response->hasHeader('X-Request-Id'));

        $payload = json_decode((string) $response->getBody(), true);
        self::assertIsArray($payload);
        self::assertSame(LangKey::COMMON_STATUS_OK->value, $payload['status']);
        self::assertSame('testing', $payload['environment']);
        self::assertSame('tr', $payload['locale']);

        $router = $app->container()->get(RouterInterface::class);
        self::assertInstanceOf(RouterInterface::class, $router);
        $router->add(new RouteDefinition(
            name: 'api.ping',
            method: HttpMethod::POST,
            slugKey: 'api/ping',
            controller: SystemController::class,
            action: 'health',
            group: MiddlewareGroup::API,
            localized: false,
        ));

        $apiPostResponse = $app->handle(new ServerRequest('POST', '/api/ping'));
        self::assertSame(HttpStatus::OK->value, $apiPostResponse->getStatusCode());
    }

    public function test_rejects_unknown_query_fields_and_returns_422_error_response(): void
    {
        $app = new Application();
        $app->boot();

        $request = new ServerRequest('GET', '/health', [], null, [], [], ['unexpected' => '1']);
        $response = $app->handle($request);

        self::assertSame(HttpStatus::UNPROCESSABLE_ENTITY->value, $response->getStatusCode());
        $payload = json_decode((string) $response->getBody(), true);
        self::assertIsArray($payload);
        self::assertSame(LangKey::ERROR_VALIDATION->value, $payload['error']);
        self::assertIsArray($payload['errors']);
        self::assertArrayHasKey('unexpected', $payload['errors']);
    }

    public function test_unknown_route_returns_404_and_inactive_middleware_is_skipped(): void
    {
        $app = new Application();
        $app->boot();

        $registry = $app->container()->get(MiddlewareRegistry::class);
        self::assertInstanceOf(MiddlewareRegistry::class, $registry);
        $registry->setActive(MiddlewareName::LOGGING, false);

        $request = new ServerRequest('GET', '/en/non-existent-route');
        $response = $app->handle($request);

        self::assertSame(HttpStatus::NOT_FOUND->value, $response->getStatusCode());
        self::assertFalse($response->hasHeader('X-Request-Id'));

        $payload = json_decode((string) $response->getBody(), true);
        self::assertIsArray($payload);
        self::assertSame(LangKey::ERROR_NOT_FOUND->value, $payload['error']);
    }
}
