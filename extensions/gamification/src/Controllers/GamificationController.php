<?php

declare(strict_types=1);

namespace Extensions\Gamification\Controllers;

use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use Extensions\Gamification\Enums\GamificationLang;
use Extensions\Gamification\GamificationProvider;
use Extensions\Gamification\Services\GamificationService;
use Psr\Http\Message\ResponseInterface;

final readonly class GamificationController
{
    public const string PUBLIC_VIEW = 'pages/gamification-index.twig';

    public function __construct(
        private GamificationService $service,
        private ViewRendererInterface $view,
        private TranslatorInterface $translator,
    ) {}

    public function index(): ResponseInterface
    {
        $locale = $this->translator->locale();
        $data = $this->service->getLeaderboardData();

        return $this->view->renderResponse(self::PUBLIC_VIEW, [
            'page_title' => $this->translator->get(GamificationLang::UI_TITLE->value, [], $locale, GamificationProvider::VENDOR_NAMESPACE),
            'page_subtitle' => $this->translator->get(GamificationLang::UI_SUBTITLE->value, [], $locale, GamificationProvider::VENDOR_NAMESPACE),
            'badges' => $data['badges'],
            'profiles' => $data['profiles'],
            'locale' => $locale->value,
        ]);
    }
}
