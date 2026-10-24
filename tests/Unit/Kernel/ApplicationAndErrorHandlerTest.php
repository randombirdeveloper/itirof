<?php

declare(strict_types=1);

namespace Tests\Unit\Kernel;

use App\Contracts\ConfigInterface;
use App\Contracts\ErrorHandlerInterface;
use App\Contracts\LoggerFactoryInterface;
use App\Enums\ConfigKey;
use App\Enums\Environment;
use App\Enums\HttpStatus;
use App\Enums\LangKey;
use App\Enums\LogChannel;
use App\Exceptions\AuthenticationException;
use App\Exceptions\ValidationException;
use App\Kernel\Application;
use App\Logging\Logger;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ApplicationAndErrorHandlerTest extends TestCase
{
    public function test_application_boots_providers_and_masks_sensitive_log_context(): void
    {
        $app = new Application();
        $app->boot();

        self::assertTrue($app->isBooted());

        $loggerFactory = $app->container()->get(LoggerFactoryInterface::class);
        self::assertInstanceOf(LoggerFactoryInterface::class, $loggerFactory);

        $securityLogger = $loggerFactory->channel(LogChannel::SECURITY);
        self::assertInstanceOf(Logger::class, $securityLogger);

        $securityLogger->warning(LangKey::AUTH_LOGIN_FAILED->value, [
            'email' => 'user@example.test',
            'password' => 'super-secret-password',
            'nested' => ['csrf_token' => 'secret-token'],
        ]);

        $records = $securityLogger->records();
        self::assertCount(1, $records);
        self::assertIsArray($records[0]);
        self::assertSame('security', $records[0]['channel']);
        self::assertIsArray($records[0]['context']);
        self::assertSame('[REDACTED]', $records[0]['context']['password']);
        self::assertIsArray($records[0]['context']['nested']);
        self::assertSame('[REDACTED]', $records[0]['context']['nested']['csrf_token']);
    }

    public function test_error_handler_maps_exceptions_and_hides_internals_in_production(): void
    {
        $app = new Application();
        $app->boot();

        $config = $app->container()->get(ConfigInterface::class);
        self::assertInstanceOf(ConfigInterface::class, $config);
        $config->set(ConfigKey::APP_ENV, Environment::PRODUCTION->value);
        $config->set(ConfigKey::APP_DEBUG, false);

        $handler = $app->container()->get(ErrorHandlerInterface::class);
        self::assertInstanceOf(ErrorHandlerInterface::class, $handler);

        $validationEx = new ValidationException(['email' => [LangKey::VALIDATION_EMAIL->value]]);
        $payload = $handler->toSafePayload($validationEx, 'Invalid input');

        self::assertSame(HttpStatus::UNPROCESSABLE_ENTITY->value, $payload['status']);
        self::assertSame(LangKey::ERROR_VALIDATION->value, $payload['error']);
        self::assertArrayNotHasKey('exception', $payload);

        $authEx = new AuthenticationException(LangKey::AUTH_LOGIN_FAILED);
        $handler->report($authEx, 'req-123');
        self::assertSame(HttpStatus::UNAUTHORIZED, $handler->resolveStatus($authEx));

        $unknownEx = new RuntimeException('internal-db-detail');
        self::assertSame(LangKey::ERROR_INTERNAL, $handler->resolveLangKey($unknownEx));
        self::assertSame(HttpStatus::INTERNAL_SERVER_ERROR, $handler->resolveStatus($unknownEx));
    }
}
