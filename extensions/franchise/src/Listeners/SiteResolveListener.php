<?php

declare(strict_types=1);

namespace Extensions\Franchise\Listeners;

use App\Contracts\FilterListenerInterface;
use App\Contracts\SiteContextInterface;
use App\Contracts\TranslatorInterface;
use App\Database\SchemaBuilder;
use App\Enums\HttpStatus;
use App\Hooks\HookContext;
use App\Http\Message\Response;
use Extensions\Franchise\Entities\FranchiseSite;
use Extensions\Franchise\Enums\FranchiseLang;
use Extensions\Franchise\Enums\FranchiseNetworkMode;
use Extensions\Franchise\Enums\FranchiseSiteStatus;
use Extensions\Franchise\Enums\FranchiseTable;
use Extensions\Franchise\Repositories\FranchiseSettingRepository;
use Extensions\Franchise\Repositories\FranchiseSiteRepository;
use Psr\Http\Message\ServerRequestInterface;

final readonly class SiteResolveListener implements FilterListenerInterface
{
    public function __construct(
        private FranchiseSiteRepository $sites = new FranchiseSiteRepository(),
        private FranchiseSettingRepository $settings = new FranchiseSettingRepository(),
        private SchemaBuilder $schema = new SchemaBuilder(),
        private ?SiteContextInterface $siteContext = null,
        private ?TranslatorInterface $translator = null,
    ) {}

    public function filter(mixed $value, HookContext $context): mixed
    {
        $payload = is_array($value) ? $value : [];
        $host = is_string($payload['host'] ?? null) ? strtolower(trim($payload['host'])) : 'localhost';
        $ctx = ($payload['site_context'] ?? null) instanceof SiteContextInterface
            ? $payload['site_context']
            : $this->siteContext;

        if (!$ctx instanceof SiteContextInterface || !$this->schema->hasTable(FranchiseTable::SITES)) {
            return $payload;
        }

        $rootDomain = strtolower(trim($this->settings->getValue('root_domain', 'itirof.com')));
        $subdomain = $this->extractSubdomain($host, $rootDomain);

        if ($subdomain === null || $subdomain === 'www') {
            $ctx->resetToPrimary($host);
            $redirect = $this->checkDirectoryOnlyRedirect($payload['request'] ?? null);
            if ($redirect !== null) {
                $payload['abort_response'] = $redirect;
            }

            return $payload;
        }

        $site = $this->sites->findBySubdomain($subdomain);
        if (!$site instanceof FranchiseSite || $site->id() === null) {
            $payload['abort_response'] = $this->statusResponse(
                HttpStatus::NOT_FOUND->value,
                $this->t(FranchiseLang::ERR_SITE_NOT_FOUND),
            );

            return $payload;
        }

        if ($site->status() === FranchiseSiteStatus::SUSPENDED) {
            $payload['abort_response'] = $this->statusResponse(
                HttpStatus::SERVICE_UNAVAILABLE->value,
                $this->t(FranchiseLang::ERR_SITE_SUSPENDED),
            );

            return $payload;
        }

        if ($site->status() === FranchiseSiteStatus::CLOSED) {
            $payload['abort_response'] = $this->statusResponse(
                410,
                $this->t(FranchiseLang::ERR_SITE_CLOSED),
            );

            return $payload;
        }

        $ctx->switchSite(
            $site->id(),
            $site->subdomain(),
            $host,
            $site->tablePrefix(),
            'site_' . $site->id(),
            'sites/' . $site->id(),
            $site->status()->value,
        );

        return $payload;
    }

    private function extractSubdomain(string $host, string $rootDomain): ?string
    {
        if ($host === '' || $host === 'localhost' || $host === '127.0.0.1' || $host === $rootDomain) {
            return null;
        }
        $suffix = '.' . $rootDomain;
        if ($rootDomain !== '' && str_ends_with($host, $suffix)) {
            $sub = substr($host, 0, -strlen($suffix));

            return $sub !== '' && !str_contains($sub, '.') ? $sub : null;
        }
        if (str_ends_with($host, '.localhost')) {
            $sub = substr($host, 0, -strlen('.localhost'));

            return $sub !== '' && !str_contains($sub, '.') ? $sub : null;
        }

        return null;
    }

    private function checkDirectoryOnlyRedirect(mixed $request): ?Response
    {
        if (!$request instanceof ServerRequestInterface || strtoupper($request->getMethod()) !== 'GET') {
            return null;
        }
        $mode = $this->settings->getValue('network_mode', FranchiseNetworkMode::GENERAL_HUB->value);
        if ($mode !== FranchiseNetworkMode::DIRECTORY_ONLY->value) {
            return null;
        }
        $path = rtrim($request->getUri()->getPath(), '/');
        if (in_array($path, ['/tr/itiraflar', '/tr/anasayfa'], true)) {
            return new Response(HttpStatus::FOUND->value, ['Location' => '/tr/topluluklar']);
        }
        if (in_array($path, ['/en/confessions', '/en/home'], true)) {
            return new Response(HttpStatus::FOUND->value, ['Location' => '/en/communities']);
        }

        return null;
    }

    private function statusResponse(int $code, string $message): Response
    {
        $escaped = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
        $body = '<!doctype html><html lang="tr"><head><meta charset="utf-8"><title>' . $code . '</title></head>'
            . '<body><main class="container"><h1>' . $code . '</h1><p>' . $escaped . '</p></main></body></html>';

        return new Response($code, ['Content-Type' => 'text/html; charset=utf-8'], $body);
    }

    private function t(FranchiseLang $key): string
    {
        return $this->translator !== null
            ? $this->translator->get($key->value, [], null, \Extensions\Franchise\FranchiseProvider::VENDOR_NAMESPACE)
            : $key->value;
    }
}
