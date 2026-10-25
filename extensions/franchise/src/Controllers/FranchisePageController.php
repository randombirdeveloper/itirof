<?php

declare(strict_types=1);

namespace Extensions\Franchise\Controllers;

use App\Contracts\SiteContextInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use Extensions\Franchise\Enums\FranchiseLang;
use Extensions\Franchise\FranchiseProvider;
use Extensions\Franchise\Services\FranchiseService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class FranchisePageController
{
    public function __construct(
        private FranchiseService $service,
        private ViewRendererInterface $view,
        private TranslatorInterface $translator,
        private SiteContextInterface $siteContext,
    ) {}

    public function directory(ServerRequestInterface $request): ResponseInterface
    {
        $settings = $this->service->getSettings();
        $communities = $this->service->listSites(activeOnly: true);

        return $this->view->renderResponse('pages/franchise-directory.twig', [
            'page_title' => $this->translator->get(FranchiseLang::DIRECTORY_TITLE->value, [], null, FranchiseProvider::VENDOR_NAMESPACE),
            'settings' => $settings,
            'communities' => $communities,
            'current_site_key' => $this->siteContext->siteKey(),
            'is_primary_site' => $this->siteContext->isPrimary(),
            'csp_nonce' => $request->getAttribute('csp_nonce'),
        ]);
    }
}
