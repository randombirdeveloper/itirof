<?php

declare(strict_types=1);

namespace Extensions\Franchise\Controllers;

use App\Contracts\SeoInterface;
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
        private ?SeoInterface $seo = null,
    ) {}

    public function directory(ServerRequestInterface $request): ResponseInterface
    {
        $settings = $this->service->getSettings();
        $communities = $this->service->listSites(activeOnly: true);
        $title = $this->translator->get(FranchiseLang::DIRECTORY_TITLE->value, [], null, FranchiseProvider::VENDOR_NAMESPACE);

        if ($this->seo !== null) {
            $this->seo->setTitle($title)
                ->setDescription('Browse our network of campus and community confession platforms')
                ->setOpenGraph('website', null, null, $this->translator->locale()->value);

            $elements = [];
            $pos = 1;
            foreach ($communities as $site) {
                if (!is_array($site)) {
                    continue;
                }
                $name = is_string($site['name'] ?? null) ? $site['name'] : (is_string($site['subdomain'] ?? null) ? $site['subdomain'] : '');
                $url = is_string($site['url'] ?? null) ? $site['url'] : '';
                if ($name !== '' && $url !== '') {
                    $elements[] = [
                        '@type' => 'ListItem',
                        'position' => $pos++,
                        'name' => $name,
                        'url' => $url,
                    ];
                }
            }
            if ($elements !== []) {
                $this->seo->addSchemaGraph([
                    '@context' => 'https://schema.org',
                    '@type' => 'ItemList',
                    'name' => 'Campus Communities Directory',
                    'itemListElement' => $elements,
                ]);
            }
        }

        return $this->view->renderResponse('pages/franchise-directory.twig', [
            'page_title' => $title,
            'settings' => $settings,
            'communities' => $communities,
            'current_site_key' => $this->siteContext->siteKey(),
            'is_primary_site' => $this->siteContext->isPrimary(),
            'csp_nonce' => $request->getAttribute('csp_nonce'),
        ]);
    }
}
