<?php

declare(strict_types=1);

namespace Extensions\Menu\Tests\Unit;

use App\Contracts\RouterInterface;
use App\Enums\RouteName;
use App\Exceptions\ValidationException;
use App\Kernel\Application;
use App\Security\RedirectGuard;
use Extensions\Menu\Enums\MenuLang;
use Extensions\Menu\Enums\MenuTargetType;
use Extensions\Menu\Services\MenuTargetValidator;
use PHPUnit\Framework\TestCase;

final class MenuTargetValidatorTest extends TestCase
{
    private MenuTargetValidator $validator;

    protected function setUp(): void
    {
        $app = new Application();
        $app->boot();

        $router = $app->container()->get(RouterInterface::class);
        self::assertInstanceOf(RouterInterface::class, $router);
        $redirectGuard = $app->container()->get(RedirectGuard::class);
        self::assertInstanceOf(RedirectGuard::class, $redirectGuard);

        $this->validator = new MenuTargetValidator($router, $redirectGuard);
    }

    public function test_route_target_must_exist_in_router(): void
    {
        self::assertSame(
            RouteName::ABOUT->value,
            $this->validator->validate(MenuTargetType::ROUTE, RouteName::ABOUT->value),
        );
        self::assertNull($this->validator->relAttributeFor(MenuTargetType::ROUTE));

        $this->assertTargetRejected(MenuTargetType::ROUTE, 'nonexistent.route');
        $this->assertTargetRejected(MenuTargetType::ROUTE, '');
    }

    public function test_path_target_allows_internal_paths_only_and_rejects_external_or_protocol_relative(): void
    {
        self::assertSame('/en/about', $this->validator->validate(MenuTargetType::PATH, '/en/about'));
        self::assertNull($this->validator->relAttributeFor(MenuTargetType::PATH));

        $this->assertTargetRejected(MenuTargetType::PATH, '//evil.example.com/phish');
        $this->assertTargetRejected(MenuTargetType::PATH, 'https://example.com/path');
        $this->assertTargetRejected(MenuTargetType::PATH, 'javascript:alert(1)');
        $this->assertTargetRejected(MenuTargetType::PATH, 'data:text/html,<script>alert(1)</script>');
        $this->assertTargetRejected(MenuTargetType::PATH, '/bad\\slash');
        $this->assertTargetRejected(MenuTargetType::PATH, "/crlf\r\nInjected: 1");
        $this->assertTargetRejected(MenuTargetType::PATH, 'relative/no-leading-slash');
    }

    public function test_external_target_requires_https_and_supplies_noopener_noreferrer(): void
    {
        self::assertSame(
            'https://example.com/docs?ref=menu',
            $this->validator->validate(MenuTargetType::EXTERNAL, 'https://example.com/docs?ref=menu'),
        );
        self::assertSame(
            MenuTargetValidator::EXTERNAL_REL,
            $this->validator->relAttributeFor(MenuTargetType::EXTERNAL),
        );

        $this->assertTargetRejected(MenuTargetType::EXTERNAL, 'http://example.com/insecure');
        $this->assertTargetRejected(MenuTargetType::EXTERNAL, '//example.com/protocol-relative');
        $this->assertTargetRejected(MenuTargetType::EXTERNAL, 'javascript:alert(document.cookie)');
        $this->assertTargetRejected(MenuTargetType::EXTERNAL, 'data:text/html;base64,PHNjcmlwdD4=');
        $this->assertTargetRejected(MenuTargetType::EXTERNAL, '/internal-path');
        $this->assertTargetRejected(MenuTargetType::EXTERNAL, 'https:///no-host');
    }

    private function assertTargetRejected(MenuTargetType $type, string $value): void
    {
        try {
            $this->validator->validate($type, $value);
            self::fail('Expected target to be rejected: ' . $value);
        } catch (ValidationException $e) {
            self::assertSame(MenuLang::ERROR_INVALID_TARGET->value, $e->errors['target_value'] ?? null);
        }
    }
}
