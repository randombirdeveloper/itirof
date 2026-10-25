<?php

declare(strict_types=1);

namespace Extensions\Ship\Controllers;

use App\Contracts\RouterInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use Extensions\Ship\Enums\ShipLang;
use Extensions\Ship\Enums\ShipRoute;
use Extensions\Ship\Services\ShipService;
use Extensions\Ship\ShipProvider;
use Psr\Http\Message\ResponseInterface;

final readonly class ShipPageController
{
    public const string INDEX_VIEW = 'pages/ship-index.twig';

    public function __construct(
        private ShipService $service,
        private ViewRendererInterface $view,
        private TranslatorInterface $translator,
        private ?RouterInterface $router = null,
    ) {}

    public function index(): ResponseInterface
    {
        $locale = $this->translator->locale();
        $data = $this->service->listPublic(36);

        return $this->view->renderResponse(
            self::INDEX_VIEW,
            [
                'page_name' => ShipRoute::INDEX->value,
                'page_title' => $this->translator->get(ShipLang::PUBLIC_TITLE->value, [], $locale, ShipProvider::VENDOR_NAMESPACE),
                'ships' => $data['ships'] ?? [],
                'male_options' => $data['male_options'] ?? [],
                'female_options' => $data['female_options'] ?? [],
                'male_total' => $data['male_total'] ?? 1000,
                'female_total' => $data['female_total'] ?? 1000,
                'ship_create_url' => $this->url(ShipRoute::CREATE->value),
                'ship_vote_url' => $this->url(ShipRoute::VOTE->value),
            ],
        );
    }

    private function url(string $routeName, array $params = []): string
    {
        if ($this->router === null || !isset($this->router->routes()[$routeName])) {
            return '';
        }

        return $this->router->url($routeName, $params, $this->translator->locale());
    }
}
