<?php

declare(strict_types=1);

namespace Extensions\Backup\Controllers;

use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\Enums\HttpStatus;
use App\Http\JsonResponder;
use Extensions\Backup\BackupProvider;
use Extensions\Backup\DTO\Request\CreateBackupRequest;
use Extensions\Backup\DTO\Request\DeleteBackupRequest;
use Extensions\Backup\DTO\Request\UpdateBackupSettingsRequest;
use Extensions\Backup\DTO\Response\BackupActionResponse;
use Extensions\Backup\Enums\BackupLang;
use Extensions\Backup\Enums\BackupRoute;
use Extensions\Backup\Services\BackupService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class BackupAdminController
{
    public const string ADMIN_VIEW = 'admin/backup-admin.twig';

    public function __construct(
        private BackupService $backup,
        private ViewRendererInterface $view,
        private TranslatorInterface $translator,
        private ?RouterInterface $router = null,
        private JsonResponder $responder = new JsonResponder(),
        private ?SessionInterface $session = null,
    ) {}

    public function index(): ResponseInterface
    {
        $locale = $this->translator->locale();
        $data = $this->backup->listForAdmin();

        return $this->view->renderResponse(self::ADMIN_VIEW, [
            'page_name' => BackupRoute::ADMIN_INDEX->value,
            'page_title' => $this->translator->get(BackupLang::ADMIN_TITLE->value, [], $locale, BackupProvider::VENDOR_NAMESPACE),
            'page_subtitle' => $this->translator->get(BackupLang::ADMIN_SUBTITLE->value, [], $locale, BackupProvider::VENDOR_NAMESPACE),
            'page_icon' => BackupRoute::ADMIN_INDEX->icon(),
            'archives' => $data['archives'],
            'archive_count' => $data['archive_count'],
            'settings' => $data['settings'],
            'locale' => $locale->value,
        ]);
    }

    public function create(CreateBackupRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $actorId = $this->actorId($httpRequest);
        $locale = $this->translator->locale();
        $archive = $this->backup->createArchive($request->label, $actorId);
        $message = $this->translator->get(BackupLang::FLASH_CREATED->value, [], $locale, BackupProvider::VENDOR_NAMESPACE);
        $dto = new BackupActionResponse(BackupRoute::ADMIN_CREATE->value, $message, [
            'id' => (int) ($archive->id() ?? 0),
            'filename' => $archive->filename(),
            'checksum_sha256' => $archive->checksumSha256(),
            'size_bytes' => $archive->sizeBytes(),
            'record_count' => $archive->recordCount(),
        ]);

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::CREATED,
            $this->url(BackupRoute::ADMIN_INDEX->value),
            $this->session,
            $message,
        );
    }

    public function delete(DeleteBackupRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $actorId = $this->actorId($httpRequest);
        $locale = $this->translator->locale();
        $deleted = $this->backup->deleteById($request->id, $actorId);
        $message = $this->translator->get(BackupLang::FLASH_DELETED->value, [], $locale, BackupProvider::VENDOR_NAMESPACE);
        $dto = new BackupActionResponse(BackupRoute::ADMIN_DELETE->value, $message, ['deleted' => $deleted]);

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::OK,
            $this->url(BackupRoute::ADMIN_INDEX->value),
            $this->session,
            $message,
        );
    }

    public function saveSettings(UpdateBackupSettingsRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $actorId = $this->actorId($httpRequest);
        $locale = $this->translator->locale();
        $settings = $this->backup->saveSettings($actorId, $request);
        $message = $this->translator->get(BackupLang::FLASH_SETTINGS_SAVED->value, [], $locale, BackupProvider::VENDOR_NAMESPACE);
        $dto = new BackupActionResponse(BackupRoute::ADMIN_SETTINGS->value, $message, ['settings' => $settings]);

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::OK,
            $this->url(BackupRoute::ADMIN_INDEX->value),
            $this->session,
            $message,
        );
    }

    private function actorId(ServerRequestInterface $request): ?int
    {
        $id = $request->getAttribute('user_id') ?? $request->getAttribute('auth_user_id');

        return is_int($id) && $id > 0 ? $id : null;
    }

    private function url(string $routeName): string
    {
        if ($this->router === null || !isset($this->router->routes()[$routeName])) {
            return '';
        }

        return $this->router->url($routeName, [], $this->translator->locale());
    }
}
