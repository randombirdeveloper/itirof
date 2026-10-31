<?php

declare(strict_types=1);

namespace Extensions\Askbox\Controllers;

use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\Enums\HttpStatus;
use App\Http\JsonResponder;
use Extensions\Askbox\AskboxProvider;
use Extensions\Askbox\DTO\Request\SubmitAskboxAnswerRequest;
use Extensions\Askbox\DTO\Response\AskboxActionResponse;
use Extensions\Askbox\Enums\AskboxLang;
use Extensions\Askbox\Enums\AskboxRoute;
use Extensions\Askbox\Services\AskboxService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class AskboxController
{
    public const string PUBLIC_VIEW = 'pages/askbox-index.twig';

    public function __construct(
        private AskboxService $service,
        private ViewRendererInterface $view,
        private TranslatorInterface $translator,
        private ?RouterInterface $router = null,
        private JsonResponder $responder = new JsonResponder(),
        private ?SessionInterface $session = null,
    ) {}

    public function index(): ResponseInterface
    {
        $locale = $this->translator->locale();
        $data = $this->service->getPublicPageData();

        return $this->view->renderResponse(self::PUBLIC_VIEW, [
            'page_title' => $this->translator->get(AskboxLang::UI_TITLE->value, [], $locale, AskboxProvider::VENDOR_NAMESPACE),
            'page_subtitle' => $this->translator->get(AskboxLang::UI_SUBTITLE->value, [], $locale, AskboxProvider::VENDOR_NAMESPACE),
            'active_question' => $data['active_question'],
            'answers' => $data['answers'],
            'locale' => $locale->value,
        ]);
    }

    public function submitAnswer(SubmitAskboxAnswerRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $saved = $this->service->submitAnswer($request);
        $message = $this->translator->get(AskboxLang::FLASH_ANSWER_SAVED->value, [], $locale, AskboxProvider::VENDOR_NAMESPACE);
        $dto = new AskboxActionResponse(AskboxRoute::ANSWER->value, $message, $saved);
        $url = $this->router !== null && isset($this->router->routes()[AskboxRoute::INDEX->value])
            ? $this->router->url(AskboxRoute::INDEX->value, [], $locale)
            : '';

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::CREATED, $url, $this->session, $message);
    }
}
