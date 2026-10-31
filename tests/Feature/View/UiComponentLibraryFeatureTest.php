<?php

declare(strict_types=1);

namespace Tests\Feature\View;

use App\Config\FileConfig;
use App\Contracts\HttpKernelInterface;
use App\Contracts\ViewRendererInterface;
use App\Database\ConnectionManager;
use App\Database\MigrationRunner;
use App\Entities\BaseEntity;
use App\Enums\HttpMethod;
use App\Enums\HttpStatus;
use App\Enums\ViewName;
use App\Extensions\ExtensionManager;
use App\Http\Message\ServerRequest;
use App\Http\Message\Uri;
use App\Kernel\Application;
use PHPUnit\Framework\TestCase;

final class UiComponentLibraryFeatureTest extends TestCase
{
    public function test_custom_ui_components_render_interactive_shells_and_assets_across_themes(): void
    {
        $app = new Application();
        $app->boot();

        $conn = $app->container()->get(ConnectionManager::class);
        self::assertInstanceOf(ConnectionManager::class, $conn);
        BaseEntity::setConnection($conn);

        $runner = $app->container()->get(MigrationRunner::class);
        self::assertInstanceOf(MigrationRunner::class, $runner);
        $runner->migrate(FileConfig::resolve(FileConfig::MIGRATIONS));

        $manager = $app->container()->get(ExtensionManager::class);
        self::assertInstanceOf(ExtensionManager::class, $manager);
        foreach (['menu', 'pagebuilder', 'confession'] as $slug) {
            $manager->install($slug);
            $manager->attach($slug);
        }

        $view = $app->container()->get(ViewRendererInterface::class);
        self::assertInstanceOf(ViewRendererInterface::class, $view);

        $selectHtml = $view->render(ViewName::FORM_SELECT, [
            'name' => 'category_id',
            'options' => [
                '1' => 'Option One',
                '2' => 'Option Two',
                '3' => 'Option Three',
                '4' => 'Option Four',
                '5' => 'Option Five',
                '6' => 'Option Six',
            ],
            'selected' => '2',
        ]);
        self::assertStringContainsString('class="ui-select-shell"', $selectHtml);
        self::assertStringContainsString('data-module="UiSelect"', $selectHtml);
        self::assertStringContainsString('class="ui-select ui-select-native"', $selectHtml);
        self::assertStringContainsString('data-ui-select-trigger', $selectHtml);
        self::assertStringContainsString('data-ui-select-popover', $selectHtml);
        self::assertStringContainsString('data-ui-select-search', $selectHtml);
        self::assertStringContainsString('data-value="2" data-label="Option Two" aria-selected="true"', $selectHtml);
        self::assertStringContainsString('fa-solid fa-check ui-select-option-check', $selectHtml);

        $selectByValueHtml = $view->render(ViewName::FORM_SELECT, [
            'name' => 'require_for_admins',
            'options' => [
                ['value' => '0', 'label' => 'No'],
                ['value' => '1', 'label' => 'Yes'],
            ],
            'value' => '1',
        ]);
        self::assertStringContainsString('<option value="1" selected>Yes</option>', $selectByValueHtml);
        self::assertStringContainsString('data-value="1" data-label="Yes" aria-selected="true"', $selectByValueHtml);

        $pwdHtml = $view->render(ViewName::FORM_INPUT, ['type' => 'password', 'name' => 'secret']);
        self::assertStringContainsString('data-module="UiInput"', $pwdHtml);
        self::assertStringContainsString('fa-solid fa-lock', $pwdHtml);
        self::assertStringContainsString('data-ui-password-toggle', $pwdHtml);

        $numHtml = $view->render(ViewName::FORM_INPUT, ['type' => 'number', 'name' => 'qty', 'value' => 3, 'min' => 0, 'max' => 10]);
        self::assertStringContainsString('data-ui-step="-1"', $numHtml);
        self::assertStringContainsString('data-ui-step="1"', $numHtml);

        $searchHtml = $view->render(ViewName::FORM_INPUT, ['type' => 'search', 'name' => 'q', 'value' => 'hello']);
        self::assertStringContainsString('data-ui-input-clear', $searchHtml);

        $hiddenHtml = $view->render(ViewName::FORM_INPUT, ['type' => 'hidden', 'name' => '_csrf', 'value' => 'tok']);
        self::assertStringNotContainsString('ui-input-shell', $hiddenHtml);

        $textareaHtml = $view->render(ViewName::FORM_TEXTAREA, ['name' => 'body', 'value' => 'Hello', 'maxlength' => 500]);
        self::assertStringContainsString('data-module="UiTextarea"', $textareaHtml);
        self::assertStringContainsString('5 / 500', $textareaHtml);

        $checkHtml = $view->render(ViewName::FORM_CHECKBOX, ['name' => 'agree', 'checked' => true]);
        self::assertStringContainsString('ui-check-box', $checkHtml);
        self::assertStringContainsString('fa-solid fa-check ui-check-icon', $checkHtml);

        $switchHtml = $view->render(ViewName::FORM_CHECKBOX, ['name' => 'enabled', 'variant' => 'switch', 'checked' => true]);
        self::assertStringContainsString('ui-switch-track', $switchHtml);
        self::assertStringContainsString('ui-switch-thumb', $switchHtml);

        $switchFlagHtml = $view->render(ViewName::FORM_CHECKBOX, ['name' => 'allow_applications', 'switch' => true, 'checked' => true]);
        self::assertStringContainsString('ui-check-switch', $switchFlagHtml);
        self::assertStringContainsString('ui-switch-track', $switchFlagHtml);

        $composerHtml = $view->render('components/confession-composer.twig', [
            'data' => [
                'categories' => [['id' => 1, 'name' => 'General']],
                'roles' => [['id' => 1, 'name' => 'Student']],
            ],
        ]);
        self::assertStringContainsString('data-module="UiSelect"', $composerHtml);
        self::assertStringContainsString('data-module="UiInput"', $composerHtml);
        self::assertStringContainsString('data-module="UiTextarea"', $composerHtml);

        $kernel = $app->container()->get(HttpKernelInterface::class);
        self::assertInstanceOf(HttpKernelInterface::class, $kernel);
        $homeResp = $kernel->handle(new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost/tr/itiraflar')));
        self::assertSame(HttpStatus::OK->value, $homeResp->getStatusCode());
        $homeHtml = (string) $homeResp->getBody();
        self::assertStringContainsString('ui-controls.css', $homeHtml);
        self::assertStringContainsString('UiSelect.js', $homeHtml);
        self::assertStringContainsString('UiInput.js', $homeHtml);
        self::assertStringContainsString('UiTextarea.js', $homeHtml);
        self::assertStringContainsString('data-module="UiInput"', $homeHtml);

        foreach (['confession', 'pagebuilder', 'menu'] as $slug) {
            $manager->detach($slug);
            $manager->uninstall($slug);
        }
    }
}
