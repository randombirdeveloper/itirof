<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\ViewRendererInterface;
use App\DTO\Request\ShowUserRequest;
use App\Enums\ViewKey;
use App\Enums\ViewName;
use App\Services\UserService;
use App\View\TwigRenderer;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class UserController
{
    public function __construct(
        private UserService $userService = new UserService(),
        private ViewRendererInterface $view = new TwigRenderer(),
    ) {}

    public function show(ShowUserRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $actorAttr = $httpRequest->getAttribute('user_id');
        $actorId = is_numeric($actorAttr) ? (int) $actorAttr : 0;

        $dto = $this->userService->getProfile($actorId, $request->id);

        return $this->view->renderResponse(ViewName::USER_SHOW, [
            ViewKey::USER->value => $dto,
        ]);
    }
}
