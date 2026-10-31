<?php

declare(strict_types=1);

namespace Extensions\Media\Controllers;

use App\Contracts\AuditLoggerInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\DTO\Request\RequestDtoFactory;
use App\Enums\HttpStatus;
use App\Enums\LangKey;
use App\Enums\SecurityEvent;
use App\Exceptions\UploadException;
use App\Http\JsonResponder;
use Extensions\Media\DTO\Request\DeleteMediaItemRequest;
use Extensions\Media\DTO\Request\UpdateMediaMetadataRequest;
use Extensions\Media\DTO\Request\UpdateMediaSettingsRequest;
use Extensions\Media\DTO\Request\UploadMediaItemRequest;
use Extensions\Media\DTO\Response\MediaActionResponse;
use Extensions\Media\Enums\MediaLang;
use Extensions\Media\Enums\MediaRoute;
use Extensions\Media\MediaProvider;
use Extensions\Media\Services\MediaService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UploadedFileInterface;

final readonly class MediaAdminController
{
    public const string ADMIN_VIEW = 'admin/media-admin.twig';

    public function __construct(
        private MediaService $service,
        private ViewRendererInterface $view,
        private TranslatorInterface $translator,
        private ?RouterInterface $router = null,
        private ?AuditLoggerInterface $audit = null,
        private JsonResponder $responder = new JsonResponder(),
        private ?SessionInterface $session = null,
        private RequestDtoFactory $dtoFactory = new RequestDtoFactory(),
    ) {}

    public function index(): ResponseInterface
    {
        $locale = $this->translator->locale();
        $data = $this->service->listForAdmin();

        return $this->view->renderResponse(
            self::ADMIN_VIEW,
            [
                'page_name' => MediaRoute::ADMIN_INDEX->value,
                'page_title' => $this->translator->get(MediaLang::ADMIN_TITLE->value, [], $locale, MediaProvider::VENDOR_NAMESPACE),
                'page_subtitle' => $this->translator->get(MediaLang::ADMIN_SUBTITLE->value, [], $locale, MediaProvider::VENDOR_NAMESPACE),
                'page_icon' => MediaRoute::ADMIN_INDEX->icon(),
                'items' => $data['items'],
                'settings' => $data['settings'],
                'locale' => $locale->value,
            ],
        );
    }

    public function upload(ServerRequestInterface $httpRequest, ?UploadMediaItemRequest $request = null): ResponseInterface
    {
        $files = $httpRequest->getUploadedFiles();
        $file = $files['file'] ?? null;
        if (!$file instanceof UploadedFileInterface) {
            throw new UploadException(LangKey::ERROR_UPLOAD_INVALID);
        }

        $dto = $request ?? $this->dtoFactory->fromRequest(UploadMediaItemRequest::class, $httpRequest);
        $meta = $dto instanceof UploadMediaItemRequest ? $dto->toArray() : [];
        $actorId = $this->actorId($httpRequest);
        $created = $this->service->upload($file, $actorId, $meta);
        $this->audit?->record(SecurityEvent::EXTENSION_ACTION, $actorId, ['action' => 'media.upload', 'id' => $created['id']]);

        $locale = $this->translator->locale();
        $msg = $this->translator->get(MediaLang::FLASH_UPLOADED->value, [], $locale, MediaProvider::VENDOR_NAMESPACE);
        $responseDto = new MediaActionResponse(MediaRoute::ADMIN_UPLOAD->value, $msg, $created);

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $responseDto,
            HttpStatus::CREATED,
            $this->url(MediaRoute::ADMIN_INDEX->value),
            $this->session,
            $msg,
        );
    }

    public function update(UpdateMediaMetadataRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $updated = $this->service->updateMetadata($request);
        $this->audit?->record(SecurityEvent::EXTENSION_ACTION, $this->actorId($httpRequest), ['action' => 'media.update', 'id' => $request->id]);

        $locale = $this->translator->locale();
        $msg = $this->translator->get(MediaLang::FLASH_UPDATED->value, [], $locale, MediaProvider::VENDOR_NAMESPACE);
        $dto = new MediaActionResponse(MediaRoute::ADMIN_UPDATE->value, $msg, $updated);

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::OK,
            $this->url(MediaRoute::ADMIN_INDEX->value),
            $this->session,
            $msg,
        );
    }

    public function delete(DeleteMediaItemRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $this->service->delete($request);
        $this->audit?->record(SecurityEvent::EXTENSION_ACTION, $this->actorId($httpRequest), ['action' => 'media.delete', 'id' => $request->id]);

        $locale = $this->translator->locale();
        $msg = $this->translator->get(MediaLang::FLASH_DELETED->value, [], $locale, MediaProvider::VENDOR_NAMESPACE);
        $dto = new MediaActionResponse(MediaRoute::ADMIN_DELETE->value, $msg, ['id' => $request->id]);

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::OK,
            $this->url(MediaRoute::ADMIN_INDEX->value),
            $this->session,
            $msg,
        );
    }

    public function updateSettings(UpdateMediaSettingsRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $settings = $this->service->updateSettings($request);
        $this->audit?->record(SecurityEvent::EXTENSION_ACTION, $this->actorId($httpRequest), ['action' => 'media.settings']);

        $locale = $this->translator->locale();
        $msg = $this->translator->get(MediaLang::FLASH_SETTINGS_SAVED->value, [], $locale, MediaProvider::VENDOR_NAMESPACE);
        $dto = new MediaActionResponse(MediaRoute::ADMIN_SETTINGS->value, $msg, $settings);

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::OK,
            $this->url(MediaRoute::ADMIN_INDEX->value),
            $this->session,
            $msg,
        );
    }

    private function actorId(ServerRequestInterface $request): ?int
    {
        $id = $request->getAttribute('auth_user_id');

        return is_int($id) && $id > 0 ? $id : null;
    }

    private function url(string $routeName, array $params = []): string
    {
        if ($this->router === null || !isset($this->router->routes()[$routeName])) {
            return '';
        }

        return $this->router->url($routeName, $params, $this->translator->locale());
    }
}
