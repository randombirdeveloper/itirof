<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\ViewRendererInterface;
use App\DTO\Request\HealthCheckRequest;
use App\Enums\Locale;
use App\Enums\RouteParam;
use App\Enums\ViewKey;
use App\Enums\ViewName;
use App\Http\JsonResponder;
use App\Mappers\SystemStatusMapper;
use App\Services\InstallService;
use App\Services\SystemStatusService;
use App\View\TwigRenderer;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class SystemController
{
    public function __construct(
        private SystemStatusService $statusService,
        private SystemStatusMapper $mapper = new SystemStatusMapper(),
        private JsonResponder $responder = new JsonResponder(),
        private ViewRendererInterface $view = new TwigRenderer(),
        private ?InstallService $installService = null,
    ) {}

    public function health(HealthCheckRequest $request): ResponseInterface
    {
        $data = $this->statusService->check($request->locale);

        return $this->responder->respond($this->mapper->toResponse($data));
    }

    public function home(ServerRequestInterface $request): ResponseInterface
    {
        $rawLocale = $request->getAttribute(RouteParam::LOCALE->value);
        $locale = is_string($rawLocale) ? (Locale::tryFrom($rawLocale) ?? Locale::EN) : Locale::EN;
        $data = $this->statusService->check($locale);
        $dto = $this->mapper->toResponse($data);
        $installer = $this->installService ?? new InstallService();

        return $this->view->renderResponse(ViewName::HOME, [
            ViewKey::STATUS->value => $dto,
            ViewKey::LOCALE->value => $locale->value,
            'is_installed' => $installer->isInstalled(),
        ]);
    }
}
