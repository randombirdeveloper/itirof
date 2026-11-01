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
use Extensions\Askbox\DTO\Request\DeleteAskboxQuestionRequest;
use Extensions\Askbox\DTO\Request\StoreAskboxQuestionRequest;
use Extensions\Askbox\DTO\Request\ToggleAskboxQuestionRequest;
use Extensions\Askbox\DTO\Request\UpdateAskboxQuestionRequest;
use Extensions\Askbox\DTO\Response\AskboxActionResponse;
use Extensions\Askbox\Enums\AskboxLang;
use Extensions\Askbox\Enums\AskboxRoute;
use Extensions\Askbox\Services\AskboxService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class AskboxAdminController
{
    public const string ADMIN_VIEW = 'admin/askbox-admin.twig';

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
        $data = $this->service->listForAdmin();

        return $this->view->renderResponse(self::ADMIN_VIEW, [
            'page_name' => AskboxRoute::ADMIN_INDEX->value,
            'page_title' => $this->translator->get(AskboxLang::ADMIN_TITLE->value, [], $locale, AskboxProvider::VENDOR_NAMESPACE),
            'page_subtitle' => $this->translator->get(AskboxLang::ADMIN_SUBTITLE->value, [], $locale, AskboxProvider::VENDOR_NAMESPACE),
            'page_icon' => AskboxRoute::ADMIN_INDEX->icon(),
            'questions' => $data['questions'],
            'locale' => $locale->value,
        ]);
    }

    public function store(StoreAskboxQuestionRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $saved = $this->service->storeQuestion($request);
        $message = $this->translator->get(AskboxLang::FLASH_QUESTION_SAVED->value, [], $locale, AskboxProvider::VENDOR_NAMESPACE);
        $dto = new AskboxActionResponse(AskboxRoute::ADMIN_STORE->value, $message, $saved);

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::CREATED, $this->adminUrl(), $this->session, $message);
    }

    public function toggle(ToggleAskboxQuestionRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $saved = $this->service->toggleQuestion($request);
        $message = $this->translator->get(AskboxLang::FLASH_QUESTION_SAVED->value, [], $locale, AskboxProvider::VENDOR_NAMESPACE);
        $dto = new AskboxActionResponse(AskboxRoute::ADMIN_TOGGLE->value, $message, $saved);

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::OK, $this->adminUrl(), $this->session, $message);
    }

    public function update(UpdateAskboxQuestionRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $saved = $this->service->updateQuestion($request);
        $message = $this->translator->get(AskboxLang::FLASH_QUESTION_SAVED->value, [], $locale, AskboxProvider::VENDOR_NAMESPACE);
        $dto = new AskboxActionResponse(AskboxRoute::ADMIN_UPDATE->value, $message, $saved);

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::OK, $this->adminUrl(), $this->session, $message);
    }

    public function delete(DeleteAskboxQuestionRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $this->service->deleteQuestion($request);
        $message = $this->translator->get(AskboxLang::FLASH_QUESTION_DELETED->value, [], $locale, AskboxProvider::VENDOR_NAMESPACE);
        $dto = new AskboxActionResponse(AskboxRoute::ADMIN_DELETE->value, $message, ['id' => $request->question_id]);

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::OK, $this->adminUrl(), $this->session, $message);
    }

    private function adminUrl(): string
    {
        if ($this->router === null || !isset($this->router->routes()[AskboxRoute::ADMIN_INDEX->value])) {
            return '';
        }

        return $this->router->url(AskboxRoute::ADMIN_INDEX->value, [], $this->translator->locale());
    }
}
