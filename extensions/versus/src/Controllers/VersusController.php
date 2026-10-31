<?php

declare(strict_types=1);

namespace Extensions\Versus\Controllers;

use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\Enums\HttpStatus;
use App\Http\JsonResponder;
use Extensions\Versus\DTO\Request\VoteVersusDuelRequest;
use Extensions\Versus\DTO\Response\VersusActionResponse;
use Extensions\Versus\Enums\VersusLang;
use Extensions\Versus\Enums\VersusRoute;
use Extensions\Versus\Services\VersusService;
use Extensions\Versus\VersusProvider;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class VersusController
{
    public const string PUBLIC_VIEW = 'pages/versus-index.twig';

    public function __construct(
        private VersusService $service,
        private ViewRendererInterface $view,
        private TranslatorInterface $translator,
        private ?RouterInterface $router = null,
        private JsonResponder $responder = new JsonResponder(),
        private ?SessionInterface $session = null,
    ) {}

    public function index(): ResponseInterface
    {
        $locale = $this->translator->locale();
        $data = $this->service->listDuels();

        return $this->view->renderResponse(self::PUBLIC_VIEW, [
            'page_title' => $this->translator->get(VersusLang::UI_TITLE->value, [], $locale, VersusProvider::VENDOR_NAMESPACE),
            'page_subtitle' => $this->translator->get(VersusLang::UI_SUBTITLE->value, [], $locale, VersusProvider::VENDOR_NAMESPACE),
            'duels' => $data['duels'],
            'locale' => $locale->value,
        ]);
    }

    public function vote(VoteVersusDuelRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $server = $httpRequest->getServerParams();
        $ip = is_string($server['REMOTE_ADDR'] ?? null) ? $server['REMOTE_ADDR'] : '127.0.0.1';
        $voterKey = substr(hash('sha256', 'vs:' . $ip), 0, 40);
        $updated = $this->service->vote($request, $voterKey);
        $message = $this->translator->get(VersusLang::FLASH_VOTED->value, [], $locale, VersusProvider::VENDOR_NAMESPACE);
        $dto = new VersusActionResponse(VersusRoute::VOTE->value, $message, $updated);
        $url = $this->router !== null && isset($this->router->routes()[VersusRoute::INDEX->value])
            ? $this->router->url(VersusRoute::INDEX->value, [], $locale)
            : '';

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::OK, $url, $this->session, $message);
    }
}
