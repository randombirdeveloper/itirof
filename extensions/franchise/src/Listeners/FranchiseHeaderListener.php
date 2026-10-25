<?php

declare(strict_types=1);

namespace Extensions\Franchise\Listeners;

use App\Contracts\ActionListenerInterface;
use App\Contracts\SiteContextInterface;
use App\Contracts\ViewRendererInterface;
use App\Hooks\HookContext;
use Extensions\Franchise\Services\FranchiseService;

final readonly class FranchiseHeaderListener implements ActionListenerInterface
{
    public function __construct(
        private FranchiseService $service,
        private ViewRendererInterface $view,
        private SiteContextInterface $siteContext,
    ) {}

    public function handle(HookContext $context): string
    {
        $settings = $this->service->getSettings();
        $sites = $this->service->listSites(activeOnly: true);

        return $this->view->render('components/community-switcher.twig', [
            'current_site_key' => $this->siteContext->siteKey(),
            'is_primary_site' => $this->siteContext->isPrimary(),
            'root_domain' => $settings['root_domain'],
            'network_mode' => $settings['network_mode'],
            'communities' => array_slice($sites, 0, 12),
        ]);
    }
}
