<?php

declare(strict_types=1);

namespace Extensions\Socialstudio\Controllers;

use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\Enums\HttpStatus;
use App\Http\JsonResponder;
use Extensions\Socialstudio\DTO\Request\DeleteSocialstudioTemplateRequest;
use Extensions\Socialstudio\DTO\Request\StoreSocialstudioTemplateRequest;
use Extensions\Socialstudio\DTO\Request\UpdateSocialstudioTemplateRequest;
use Extensions\Socialstudio\DTO\Response\SocialstudioActionResponse;
use Extensions\Socialstudio\Enums\SocialstudioLang;
use Extensions\Socialstudio\Enums\SocialstudioRoute;
use Extensions\Socialstudio\Services\SocialstudioService;
use Extensions\Socialstudio\SocialstudioProvider;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class SocialstudioAdminController
{
    public const string ADMIN_VIEW = 'admin/socialstudio-admin.twig';

    public function __construct(
        private SocialstudioService $service,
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
            'page_name' => SocialstudioRoute::ADMIN_INDEX->value,
            'page_title' => $this->translator->get(SocialstudioLang::ADMIN_TITLE->value, [], $locale, SocialstudioProvider::VENDOR_NAMESPACE),
            'page_subtitle' => $this->translator->get(SocialstudioLang::ADMIN_SUBTITLE->value, [], $locale, SocialstudioProvider::VENDOR_NAMESPACE),
            'page_icon' => SocialstudioRoute::ADMIN_INDEX->icon(),
            'templates' => $data['templates'],
            'locale' => $locale->value,
        ]);
    }

    public function store(StoreSocialstudioTemplateRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $saved = $this->service->storeTemplate($request);
        $message = $this->translator->get(SocialstudioLang::FLASH_TEMPLATE_SAVED->value, [], $locale, SocialstudioProvider::VENDOR_NAMESPACE);
        $dto = new SocialstudioActionResponse(SocialstudioRoute::ADMIN_STORE->value, $message, $saved);
        $url = $this->router !== null && isset($this->router->routes()[SocialstudioRoute::ADMIN_INDEX->value])
            ? $this->router->url(SocialstudioRoute::ADMIN_INDEX->value, [], $locale)
            : '';

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::CREATED, $url, $this->session, $message);
    }

    public function update(UpdateSocialstudioTemplateRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $saved = $this->service->updateTemplate($request);
        $message = $this->translator->get(SocialstudioLang::FLASH_TEMPLATE_SAVED->value, [], $locale, SocialstudioProvider::VENDOR_NAMESPACE);
        $dto = new SocialstudioActionResponse(SocialstudioRoute::ADMIN_UPDATE->value, $message, $saved);
        $url = $this->router !== null && isset($this->router->routes()[SocialstudioRoute::ADMIN_INDEX->value])
            ? $this->router->url(SocialstudioRoute::ADMIN_INDEX->value, [], $locale)
            : '';

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::OK, $url, $this->session, $message);
    }

    public function delete(DeleteSocialstudioTemplateRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $this->service->deleteTemplate($request);
        $message = $this->translator->get(SocialstudioLang::FLASH_TEMPLATE_DELETED->value, [], $locale, SocialstudioProvider::VENDOR_NAMESPACE);
        $dto = new SocialstudioActionResponse(SocialstudioRoute::ADMIN_DELETE->value, $message, ['id' => $request->template_id]);
        $url = $this->router !== null && isset($this->router->routes()[SocialstudioRoute::ADMIN_INDEX->value])
            ? $this->router->url(SocialstudioRoute::ADMIN_INDEX->value, [], $locale)
            : '';

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::OK, $url, $this->session, $message);
    }
}
