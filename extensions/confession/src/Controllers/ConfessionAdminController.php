<?php

declare(strict_types=1);

namespace Extensions\Confession\Controllers;

use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\Enums\HttpStatus;
use App\Http\JsonResponder;
use Extensions\Confession\DTO\Request\BulkModerateRequest;
use Extensions\Confession\DTO\Request\DeleteAppealRequest;
use Extensions\Confession\DTO\Request\DeleteCommentRequest;
use Extensions\Confession\DTO\Request\DeleteConfessionRequest;
use Extensions\Confession\DTO\Request\ModerateCommentRequest;
use Extensions\Confession\DTO\Request\ModerateConfessionRequest;
use Extensions\Confession\DTO\Request\ResolveAppealRequest;
use Extensions\Confession\DTO\Request\UpdateConfessionSettingRequest;
use Extensions\Confession\DTO\Response\ConfessionActionResponse;
use Extensions\Confession\Enums\ConfessionLang;
use Extensions\Confession\Enums\ConfessionRoute;
use Extensions\Confession\Services\ConfessionAdminService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class ConfessionAdminController
{
    public const string ADMIN_VIEW = 'pages/admin.twig';

    public function __construct(
        private ConfessionAdminService $admin,
        private ViewRendererInterface $view,
        private TranslatorInterface $translator,
        private ?RouterInterface $router = null,
        private JsonResponder $responder = new JsonResponder(),
        private ?SessionInterface $session = null,
    ) {}

    public function index(?ServerRequestInterface $request = null): ResponseInterface
    {
        $query = $request?->getQueryParams() ?? [];
        $statusFilter = isset($query['status']) && is_string($query['status'])
            ? (preg_replace('/[^a-z]/', '', strtolower(trim($query['status']))) ?: null)
            : null;
        $data = $this->admin->dashboardData($statusFilter);

        return $this->view->renderResponse(
            self::ADMIN_VIEW,
            array_merge($data, [
                'page_name' => ConfessionRoute::ADMIN_INDEX->value,
                'page_title' => $this->translator->get(ConfessionLang::PAGE_ADMIN_TITLE->value),
                'status_filter' => $statusFilter ?? '',
                'home_url' => $this->url(ConfessionRoute::HOME->value),
                'admin_url' => $this->url(ConfessionRoute::ADMIN_INDEX->value),
                'confession_status_url' => $this->url(ConfessionRoute::ADMIN_CONFESSION_STATUS->value),
                'confession_delete_url' => $this->url(ConfessionRoute::ADMIN_CONFESSION_DELETE->value),
                'comment_status_url' => $this->url(ConfessionRoute::ADMIN_COMMENT_STATUS->value),
                'comment_delete_url' => $this->url(ConfessionRoute::ADMIN_COMMENT_DELETE->value),
                'appeal_status_url' => $this->url(ConfessionRoute::ADMIN_APPEAL_STATUS->value),
                'appeal_delete_url' => $this->url(ConfessionRoute::ADMIN_APPEAL_DELETE->value),
                'settings_update_url' => $this->url(ConfessionRoute::ADMIN_SETTINGS_UPDATE->value),
                'bulk_moderate_url' => $this->url(ConfessionRoute::ADMIN_BULK_MODERATE->value),
            ]),
        );
    }

    public function bulkModerate(BulkModerateRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $count = $this->admin->bulkModerate($request, $this->clientIp($httpRequest));
        $message = $this->translator->get(ConfessionLang::MSG_BULK_MODERATED->value);
        $dto = new ConfessionActionResponse(
            action: 'confession.bulk_moderate',
            message: $message,
            payload: ['count' => $count, 'target_type' => $request->target_type, 'status' => $request->status],
        );

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::OK,
            $this->url(ConfessionRoute::ADMIN_INDEX->value),
            $this->session,
            $message,
        );
    }

    public function updateConfessionStatus(ModerateConfessionRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $confession = $this->admin->moderateConfession($request, $this->clientIp($httpRequest));
        $message = $this->translator->get(ConfessionLang::MSG_CONFESSION_MODERATED->value);
        $dto = new ConfessionActionResponse(
            action: 'confession.moderate',
            message: $message,
            payload: [
                'id' => $confession->id() ?? 0,
                'serial_code' => $confession->serialCode(),
                'status' => $confession->status()->value,
            ],
        );

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::OK,
            $this->url(ConfessionRoute::ADMIN_INDEX->value),
            $this->session,
            $message,
        );
    }

    public function deleteConfession(DeleteConfessionRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $this->admin->deleteConfession($request->id, $this->clientIp($httpRequest));
        $message = $this->translator->get(ConfessionLang::MSG_CONFESSION_DELETED->value);
        $dto = new ConfessionActionResponse(
            action: 'confession.delete',
            message: $message,
            payload: ['id' => $request->id],
        );

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::OK,
            $this->url(ConfessionRoute::ADMIN_INDEX->value),
            $this->session,
            $message,
        );
    }

    public function updateCommentStatus(ModerateCommentRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $comment = $this->admin->moderateComment($request, $this->clientIp($httpRequest));
        $message = $this->translator->get(ConfessionLang::MSG_COMMENT_MODERATED->value);
        $dto = new ConfessionActionResponse(
            action: 'comment.moderate',
            message: $message,
            payload: [
                'id' => $comment->id() ?? 0,
                'confession_id' => $comment->confessionId(),
                'status' => $comment->status()->value,
            ],
        );

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::OK,
            $this->url(ConfessionRoute::ADMIN_INDEX->value),
            $this->session,
            $message,
        );
    }

    public function deleteComment(DeleteCommentRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $this->admin->deleteComment($request->id, $this->clientIp($httpRequest));
        $message = $this->translator->get(ConfessionLang::MSG_COMMENT_DELETED->value);
        $dto = new ConfessionActionResponse(
            action: 'comment.delete',
            message: $message,
            payload: ['id' => $request->id],
        );

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::OK,
            $this->url(ConfessionRoute::ADMIN_INDEX->value),
            $this->session,
            $message,
        );
    }

    public function updateAppealStatus(ResolveAppealRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $appeal = $this->admin->resolveAppeal($request, $this->clientIp($httpRequest));
        $message = $this->translator->get(ConfessionLang::MSG_APPEAL_MODERATED->value);
        $dto = new ConfessionActionResponse(
            action: 'appeal.moderate',
            message: $message,
            payload: [
                'id' => $appeal->id() ?? 0,
                'tracking_code' => $appeal->trackingCode(),
                'status' => $appeal->status()->value,
            ],
        );

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::OK,
            $this->url(ConfessionRoute::ADMIN_INDEX->value),
            $this->session,
            $message,
        );
    }

    public function deleteAppeal(DeleteAppealRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $this->admin->deleteAppeal($request->id, $this->clientIp($httpRequest));
        $message = $this->translator->get(ConfessionLang::MSG_APPEAL_DELETED->value);
        $dto = new ConfessionActionResponse(
            action: 'appeal.delete',
            message: $message,
            payload: ['id' => $request->id],
        );

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::OK,
            $this->url(ConfessionRoute::ADMIN_INDEX->value),
            $this->session,
            $message,
        );
    }

    public function updateSettings(UpdateConfessionSettingRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $setting = $this->admin->updateSetting($request, $this->clientIp($httpRequest));
        $message = $this->translator->get(ConfessionLang::MSG_SETTING_UPDATED->value);
        $dto = new ConfessionActionResponse(
            action: 'setting.update',
            message: $message,
            payload: [
                'id' => $setting->id() ?? 0,
                'key_name' => $setting->keyName(),
                'value_text' => $request->value_text,
            ],
        );

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::OK,
            $this->url(ConfessionRoute::ADMIN_INDEX->value),
            $this->session,
            $message,
        );
    }

    private function url(string $routeName, array $params = []): string
    {
        if ($this->router === null || !isset($this->router->routes()[$routeName])) {
            return '';
        }

        return $this->router->url($routeName, $params, $this->translator->locale());
    }

    private function clientIp(ServerRequestInterface $request): ?string
    {
        $attrIp = $request->getAttribute('client_ip');
        if (is_string($attrIp) && $attrIp !== '') {
            return $attrIp;
        }
        $server = $request->getServerParams();
        $ip = $server['REMOTE_ADDR'] ?? null;

        return is_string($ip) ? $ip : null;
    }
}
