<?php

declare(strict_types=1);

namespace Extensions\Menu;

use App\Contracts\ContainerInterface;
use App\Contracts\ExtensionProviderInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\PropOptionsSourceInterface;
use App\Contracts\ThemeComponentRegistryInterface;
use App\Enums\PropType;
use App\Extensions\ComponentDefinition;
use App\Extensions\PropDefinition;
use App\Hooks\HookContext;
use Extensions\Menu\Enums\MenuHook;
use Extensions\Menu\Enums\MenuLang;
use Extensions\Menu\Enums\MenuOrientation;
use Extensions\Menu\Repositories\MenuItemRepository;
use Extensions\Menu\Repositories\MenuItemTranslationRepository;
use Extensions\Menu\Repositories\MenuRepository;
use Extensions\Menu\Services\MenuOptionsSource;
use Extensions\Menu\Services\MenuRenderer;
use Extensions\Menu\Services\MenuTargetValidator;
use Extensions\Menu\Services\MenuTreeService;

final class MenuProvider implements ExtensionProviderInterface
{
    public const string EXTENSION_NAMESPACE = 'Extensions\\Menu';
    public const string COMPONENT_NAME = 'menu';

    public function register(ContainerInterface $container): void
    {
        $container->singleton(MenuRepository::class);
        $container->singleton(MenuItemRepository::class);
        $container->singleton(MenuItemTranslationRepository::class);
        $container->singleton(MenuTargetValidator::class);
        $container->singleton(MenuTreeService::class);
        $container->singleton(MenuOptionsSource::class);
        $container->singleton(MenuRenderer::class);
        $container->tag(PropOptionsSourceInterface::class, [MenuOptionsSource::class]);
    }

    public function boot(ContainerInterface $container, HookDispatcherInterface $hooks): void
    {
        $registry = $container->get(ThemeComponentRegistryInterface::class);
        $optionsSource = $container->get(MenuOptionsSource::class);
        if ($registry instanceof ThemeComponentRegistryInterface && $optionsSource instanceof MenuOptionsSource) {
            $registry->registerOptionsSource(self::EXTENSION_NAMESPACE, $optionsSource);
            $registry->registerExtension(self::EXTENSION_NAMESPACE, $this->menuComponentDefinition());
        }

        $hooks->addAction(
            MenuHook::RENDER->value,
            static function (HookContext $context) use ($container): string {
                $renderer = $container->get(MenuRenderer::class);
                if (!$renderer instanceof MenuRenderer) {
                    return '';
                }
                $slug = $context->get('menu', '');
                $orientation = $context->get('orientation', MenuOrientation::HORIZONTAL->value);

                return $renderer->render(
                    is_string($slug) ? $slug : '',
                    is_string($orientation) ? $orientation : MenuOrientation::HORIZONTAL->value,
                );
            },
            10,
            self::EXTENSION_NAMESPACE,
        );
    }

    public function detach(ContainerInterface $container, HookDispatcherInterface $hooks): void {}

    private function menuComponentDefinition(): ComponentDefinition
    {
        return new ComponentDefinition(
            name: self::COMPONENT_NAME,
            label: MenuLang::COMPONENT_MENU->value,
            view: MenuRenderer::VIEW_TEMPLATE,
            accepts: [],
            props: [
                'menu' => new PropDefinition(
                    name: 'menu',
                    type: PropType::CHOICE,
                    label: MenuLang::COMPONENT_PROP_MENU->value,
                    required: true,
                    source: MenuOptionsSource::SOURCE_KEY,
                ),
                'orientation' => new PropDefinition(
                    name: 'orientation',
                    type: PropType::ENUM,
                    label: MenuLang::COMPONENT_PROP_ORIENTATION->value,
                    required: false,
                    default: MenuOrientation::HORIZONTAL->value,
                    options: [
                        MenuOrientation::HORIZONTAL->value,
                        MenuOrientation::VERTICAL->value,
                    ],
                ),
            ],
            origin: 'extension.menu',
        );
    }
}
