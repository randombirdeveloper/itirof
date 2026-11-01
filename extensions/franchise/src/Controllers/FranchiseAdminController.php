<?php

declare(strict_types=1);

namespace Extensions\Franchise\Controllers;

use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\SiteContextInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\Enums\AdminSidebarState;
use App\Enums\HttpStatus;
use App\Enums\LangKey;
use App\Exceptions\AuthorizationException;
use App\Http\JsonResponder;
use App\Http\Message\Response;
use Extensions\Franchise\DTO\Request\DeleteFranchiseApplicationRequest;
use Extensions\Franchise\DTO\Request\DeleteFranchiseSiteRequest;
use Extensions\Franchise\DTO\Request\GenerateFranchiseSsoRequest;
use Extensions\Franchise\DTO\Request\ReviewFranchiseApplicationRequest;
use Extensions\Franchise\DTO\Request\StoreFranchiseSiteRequest;
use Extensions\Franchise\DTO\Request\UpdateFranchiseSetupRequest;
use Extensions\Franchise\DTO\Request\UpdateFranchiseSiteRequest;
use Extensions\Franchise\DTO\Request\UpdateFranchiseSiteStatusRequest;
use Extensions\Franchise\DTO\Response\FranchiseActionResponse;
use Extensions\Franchise\Enums\FranchiseLang;
use Extensions\Franchise\Enums\FranchiseNetworkMode;
use Extensions\Franchise\Enums\FranchiseRoute;
use Extensions\Franchise\Enums\FranchiseSiteStatus;
use Extensions\Franchise\FranchiseProvider;
use Extensions\Franchise\Services\FranchiseService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class FranchiseAdminController
{
    public function __construct(
        private FranchiseService $service,
        private ViewRendererInterface $view,
        private TranslatorInterface $translator,
        private RouterInterface $router,
        private SiteContextInterface $siteContext,
        private JsonResponder $json = new JsonResponder(),
        private ?SessionInterface $session = null,
    ) {}

    public function index(ServerRequestInterface $request): ResponseInterface
    {
        $this->assertPrimarySite();

        $networkModes = [];
        foreach (FranchiseNetworkMode::cases() as $mode) {
            $networkModes[$mode->value] = $this->t($mode->label());
        }

        $statusOptions = [
            FranchiseSiteStatus::ACTIVE->value => $this->t(FranchiseSiteStatus::ACTIVE->label()),
            FranchiseSiteStatus::SUSPENDED->value => $this->t(FranchiseSiteStatus::SUSPENDED->label()),
            FranchiseSiteStatus::CLOSED->value => $this->t(FranchiseSiteStatus::CLOSED->label()),
        ];

        return $this->view->renderResponse('pages/franchise-admin.twig', [
            'page_title' => $this->t(FranchiseLang::ADMIN_TITLE),
            'page_name' => FranchiseRoute::ADMIN_INDEX->value,
            'sidebar_state' => AdminSidebarState::EXPANDED->value,
            'settings' => $this->service->getSettings(),
            'sites' => $this->service->listSites(),
            'applications' => $this->service->listApplications(),
            'network_modes' => $networkModes,
            'status_options' => $statusOptions,
            'current_user' => $request->getAttribute('auth_user'),
            'csp_nonce' => $request->getAttribute('csp_nonce'),
        ]);
    }

    public function saveSetup(UpdateFranchiseSetupRequest $dto, ServerRequestInterface $request): ResponseInterface
    {
        $this->assertPrimarySite();
        $this->service->saveSetup(
            $dto->root_domain,
            $dto->network_mode,
            in_array(strtolower($dto->allow_applications), ['1', 'true', 'on', 'yes'], true),
            $dto->reserved_subdomains,
            $this->actorId($request),
        );

        return $this->respondOrRedirect($request, true, $this->t(FranchiseLang::MSG_SETUP_SAVED));
    }

    public function storeSite(StoreFranchiseSiteRequest $dto, ServerRequestInterface $request): ResponseInterface
    {
        $this->assertPrimarySite();
        $result = $this->service->createAndProvisionSite(
            $dto->subdomain,
            $dto->title,
            $dto->description,
            $dto->owner_email,
            $dto->owner_password,
            $this->actorId($request),
        );

        $ok = ($result['ok'] ?? false) === true;
        $lang = ($result['lang'] ?? null) instanceof FranchiseLang ? $result['lang'] : FranchiseLang::ERR_SUBDOMAIN_INVALID;

        return $this->respondOrRedirect($request, $ok, $this->t($lang), [
            'site_id' => $result['site_id'] ?? 0,
            'subdomain' => $result['subdomain'] ?? '',
            'table_prefix' => $result['table_prefix'] ?? '',
        ]);
    }

    public function updateSite(UpdateFranchiseSiteRequest $dto, ServerRequestInterface $request): ResponseInterface
    {
        $this->assertPrimarySite();
        $result = $this->service->updateSite(
            $dto->site_id,
            $dto->subdomain,
            $dto->title,
            $dto->description,
            $dto->owner_email,
            $this->actorId($request),
        );

        $ok = ($result['ok'] ?? false) === true;
        $lang = ($result['lang'] ?? null) instanceof FranchiseLang ? $result['lang'] : FranchiseLang::ERR_SITE_NOT_FOUND;

        return $this->respondOrRedirect($request, $ok, $this->t($lang));
    }

    public function deleteSite(DeleteFranchiseSiteRequest $dto, ServerRequestInterface $request): ResponseInterface
    {
        $this->assertPrimarySite();
        $result = $this->service->deleteSite($dto->site_id, $this->actorId($request));
        $ok = ($result['ok'] ?? false) === true;
        $lang = ($result['lang'] ?? null) instanceof FranchiseLang ? $result['lang'] : FranchiseLang::ERR_SITE_NOT_FOUND;

        return $this->respondOrRedirect($request, $ok, $this->t($lang));
    }

    public function updateStatus(UpdateFranchiseSiteStatusRequest $dto, ServerRequestInterface $request): ResponseInterface
    {
        $this->assertPrimarySite();
        $result = $this->service->updateSiteStatus($dto->site_id, $dto->status, $this->actorId($request));
        $ok = ($result['ok'] ?? false) === true;
        $lang = ($result['lang'] ?? null) instanceof FranchiseLang ? $result['lang'] : FranchiseLang::ERR_SITE_NOT_FOUND;

        return $this->respondOrRedirect($request, $ok, $this->t($lang));
    }

    public function reviewApplication(ReviewFranchiseApplicationRequest $dto, ServerRequestInterface $request): ResponseInterface
    {
        $this->assertPrimarySite();
        $result = $this->service->reviewApplication(
            $dto->application_id,
            $dto->decision,
            $dto->owner_password,
            $this->actorId($request),
        );

        $ok = ($result['ok'] ?? false) === true;
        $lang = ($result['lang'] ?? null) instanceof FranchiseLang ? $result['lang'] : FranchiseLang::ERR_SITE_NOT_FOUND;

        return $this->respondOrRedirect($request, $ok, $this->t($lang));
    }

    public function deleteApplication(DeleteFranchiseApplicationRequest $dto, ServerRequestInterface $request): ResponseInterface
    {
        $this->assertPrimarySite();
        $result = $this->service->deleteApplication($dto->application_id, $this->actorId($request));
        $ok = ($result['ok'] ?? false) === true;
        $lang = ($result['lang'] ?? null) instanceof FranchiseLang ? $result['lang'] : FranchiseLang::ERR_SITE_NOT_FOUND;

        return $this->respondOrRedirect($request, $ok, $this->t($lang));
    }

    public function generateSso(GenerateFranchiseSsoRequest $dto, ServerRequestInterface $request): ResponseInterface
    {
        $this->assertPrimarySite();
        $actorId = $this->actorId($request) ?? 1;
        $issued = $this->service->generateSsoToken($dto->site_id, $actorId);

        if ($issued === null) {
            return $this->respondOrRedirect($request, false, $this->t(FranchiseLang::ERR_SITE_NOT_FOUND));
        }

        $consumePath = $this->router->url(FranchiseRoute::SSO_CONSUME->value);
        $scheme = $request->getUri()->getScheme() !== '' ? $request->getUri()->getScheme() : 'https';
        $subdomain = is_string($issued['subdomain'] ?? null) ? $issued['subdomain'] : '';
        $rootDomain = is_string($issued['root_domain'] ?? null) ? $issued['root_domain'] : 'itirof.com';
        $rawToken = is_string($issued['token'] ?? null) ? $issued['token'] : '';
        $ssoUrl = $scheme . '://' . $subdomain . '.' . $rootDomain . $consumePath . '?token=' . rawurlencode($rawToken);

        if ($this->wantsJson($request)) {
            return $this->json->respond(
                new FranchiseActionResponse(true, $this->t(FranchiseLang::MSG_SSO_AUTHENTICATED), [
                    'token' => $rawToken,
                    'sso_url' => $ssoUrl,
                    'subdomain' => $subdomain,
                ]),
                HttpStatus::OK,
            );
        }

        return new Response(HttpStatus::FOUND->value, ['Location' => $ssoUrl]);
    }

    private function t(FranchiseLang|string $key): string
    {
        $raw = $key instanceof FranchiseLang ? $key->value : $key;

        return $this->translator->get($raw, [], null, FranchiseProvider::VENDOR_NAMESPACE);
    }

    private function assertPrimarySite(): void
    {
        if (!$this->siteContext->isPrimary()) {
            throw new AuthorizationException(LangKey::ERROR_FORBIDDEN);
        }
    }

    private function actorId(ServerRequestInterface $request): ?int
    {
        $attrId = $request->getAttribute('auth_user_id');
        if (is_int($attrId) && $attrId > 0) {
            return $attrId;
        }
        $user = $request->getAttribute('auth_user');

        return is_object($user) && method_exists($user, 'id') && is_int($user->id()) ? $user->id() : null;
    }

    private function respondOrRedirect(ServerRequestInterface $request, bool $ok, string $message, array $data = []): ResponseInterface
    {
        if ($this->wantsJson($request)) {
            return $this->json->respond(
                new FranchiseActionResponse($ok, $message, $data),
                $ok ? HttpStatus::OK : HttpStatus::UNPROCESSABLE_ENTITY,
            );
        }

        if ($message !== '') {
            $this->session?->flash($message, $ok ? 'success' : 'danger');
        }

        return new Response(HttpStatus::FOUND->value, [
            'Location' => $this->router->url(FranchiseRoute::ADMIN_INDEX->value),
        ]);
    }

    private function wantsJson(ServerRequestInterface $request): bool
    {
        $accept = strtolower($request->getHeaderLine('Accept'));
        $xhr = strtolower($request->getHeaderLine('X-Requested-With'));

        return str_contains($accept, 'application/json') || $xhr === 'xmlhttprequest';
    }
}
