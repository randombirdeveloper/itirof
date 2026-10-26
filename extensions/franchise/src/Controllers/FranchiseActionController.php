<?php

declare(strict_types=1);

namespace Extensions\Franchise\Controllers;

use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\SiteContextInterface;
use App\Contracts\TranslatorInterface;
use App\Enums\HttpStatus;
use App\Enums\RouteName;
use App\Enums\SessionKey;
use App\Http\JsonResponder;
use App\Http\Message\Response;
use Extensions\Franchise\DTO\Request\SubmitFranchiseApplicationRequest;
use Extensions\Franchise\DTO\Response\FranchiseActionResponse;
use Extensions\Franchise\Enums\FranchiseLang;
use Extensions\Franchise\Enums\FranchiseRoute;
use Extensions\Franchise\FranchiseProvider;
use Extensions\Franchise\Services\FranchiseService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class FranchiseActionController
{
    public function __construct(
        private FranchiseService $service,
        private TranslatorInterface $translator,
        private RouterInterface $router,
        private SessionInterface $session,
        private SiteContextInterface $siteContext,
        private JsonResponder $json = new JsonResponder(),
    ) {}

    public function apply(SubmitFranchiseApplicationRequest $dto, ServerRequestInterface $request): ResponseInterface
    {
        $attrIp = $request->getAttribute('client_ip');
        $params = $request->getServerParams();
        $ip = is_string($attrIp) && $attrIp !== ''
            ? $attrIp
            : (is_string($params['REMOTE_ADDR'] ?? null) ? $params['REMOTE_ADDR'] : '127.0.0.1');
        $ipHash = hash('sha256', 'franchise_apply|' . $ip);

        $result = $this->service->submitApplication(
            $dto->subdomain,
            $dto->title,
            $dto->applicant_name,
            $dto->applicant_email,
            $dto->message,
            $ipHash,
        );

        $ok = ($result['ok'] ?? false) === true;
        $lang = ($result['lang'] ?? null) instanceof FranchiseLang ? $result['lang'] : FranchiseLang::ERR_SUBDOMAIN_INVALID;
        $message = $this->translator->get($lang->value, [], null, FranchiseProvider::VENDOR_NAMESPACE);

        if ($this->wantsJson($request)) {
            return $this->json->respond(
                new FranchiseActionResponse($ok, $message, [
                    'application_id' => $result['application_id'] ?? 0,
                ]),
                $ok ? HttpStatus::CREATED : HttpStatus::UNPROCESSABLE_ENTITY,
            );
        }

        $this->session->flash($message, $ok ? 'success' : 'danger');

        return new Response(HttpStatus::FOUND->value, [
            'Location' => $this->router->url(FranchiseRoute::DIRECTORY->value),
        ]);
    }

    public function consumeSso(ServerRequestInterface $request): ResponseInterface
    {
        $query = $request->getQueryParams();
        $rawToken = is_string($query['token'] ?? null) ? trim($query['token']) : '';
        $activeSiteId = $this->siteContext->siteId();

        $tenantUserId = $this->service->consumeSsoToken($rawToken, $activeSiteId);
        if ($tenantUserId === null || $tenantUserId <= 0) {
            $msg = $this->translator->get(FranchiseLang::ERR_SSO_INVALID->value, [], null, FranchiseProvider::VENDOR_NAMESPACE);
            if ($this->wantsJson($request)) {
                return $this->json->respond(new FranchiseActionResponse(false, $msg), HttpStatus::FORBIDDEN);
            }

            return new Response(HttpStatus::FORBIDDEN->value, ['Content-Type' => 'text/plain; charset=utf-8'], $msg);
        }

        $now = time();
        $this->session->regenerateId($now);
        $this->session->set(SessionKey::USER_ID, $tenantUserId);
        $this->session->set(SessionKey::CREATED_AT, $now);
        $this->session->set(SessionKey::LAST_ACTIVE_AT, $now);

        if ($this->wantsJson($request)) {
            return $this->json->respond(
                new FranchiseActionResponse(true, $this->translator->get(FranchiseLang::MSG_SSO_AUTHENTICATED->value, [], null, FranchiseProvider::VENDOR_NAMESPACE), [
                    'site_id' => $activeSiteId,
                    'user_id' => $tenantUserId,
                ]),
                HttpStatus::OK,
            );
        }

        return new Response(HttpStatus::FOUND->value, [
            'Location' => $this->router->url(RouteName::ADMIN_DASHBOARD),
        ]);
    }

    private function wantsJson(ServerRequestInterface $request): bool
    {
        $accept = strtolower($request->getHeaderLine('Accept'));
        $xhr = strtolower($request->getHeaderLine('X-Requested-With'));

        return str_contains($accept, 'application/json') || $xhr === 'xmlhttprequest';
    }
}
