<?php

declare(strict_types=1);

namespace Extensions\Franchise\Services;

use App\Config\ConfigRepository;
use App\Contracts\AuditLoggerInterface;
use App\Contracts\ConfigInterface;
use App\Enums\ConfigKey;
use App\Enums\SecurityEvent;
use DateTimeImmutable;
use DateTimeZone;
use Extensions\Franchise\Entities\FranchiseApplication;
use Extensions\Franchise\Entities\FranchiseSite;
use Extensions\Franchise\Entities\FranchiseToken;
use Extensions\Franchise\Enums\FranchiseApplicationStatus;
use Extensions\Franchise\Enums\FranchiseColumn;
use Extensions\Franchise\Enums\FranchiseLang;
use Extensions\Franchise\Enums\FranchiseNetworkMode;
use Extensions\Franchise\Enums\FranchiseSiteStatus;
use Extensions\Franchise\Repositories\FranchiseApplicationRepository;
use Extensions\Franchise\Repositories\FranchiseSettingRepository;
use Extensions\Franchise\Repositories\FranchiseSiteRepository;
use Extensions\Franchise\Repositories\FranchiseTokenRepository;

final readonly class FranchiseService
{
    public function __construct(
        private FranchiseSiteRepository $sites = new FranchiseSiteRepository(),
        private FranchiseApplicationRepository $applications = new FranchiseApplicationRepository(),
        private FranchiseTokenRepository $tokens = new FranchiseTokenRepository(),
        private FranchiseSettingRepository $settings = new FranchiseSettingRepository(),
        private SubdomainValidator $validator = new SubdomainValidator(),
        private ?FranchiseProvisioner $provisioner = null,
        private ?AuditLoggerInterface $audit = null,
        private ConfigInterface $config = new ConfigRepository(),
    ) {}

    public function getSettings(): array
    {
        $modeRaw = $this->settings->getValue('network_mode', FranchiseNetworkMode::GENERAL_HUB->value);
        $mode = FranchiseNetworkMode::tryFrom($modeRaw) ?? FranchiseNetworkMode::GENERAL_HUB;

        return [
            'root_domain' => $this->settings->getValue('root_domain', 'itirof.com'),
            'network_mode' => $mode->value,
            'allow_applications' => $this->settings->getValue('allow_applications', '1') === '1',
            'reserved_subdomains' => $this->settings->getValue('reserved_subdomains', 'www,admin,yonetim,api,mail,cdn,assets,static,root,master,support'),
            'wizard_completed' => $this->settings->getValue('wizard_completed', '0') === '1',
        ];
    }

    public function saveSetup(string $rootDomain, string $networkMode, bool $allowApplications, string $reservedSubdomains, ?int $actorId = null): void
    {
        $cleanDomain = strtolower((string) preg_replace('/[^a-zA-Z0-9.-]/', '', trim($rootDomain)));
        $mode = FranchiseNetworkMode::tryFrom($networkMode) ?? FranchiseNetworkMode::GENERAL_HUB;

        $this->settings->setValue('root_domain', $cleanDomain !== '' ? $cleanDomain : 'itirof.com');
        $this->settings->setValue('network_mode', $mode->value);
        $this->settings->setValue('allow_applications', $allowApplications ? '1' : '0');
        $this->settings->setValue('reserved_subdomains', trim($reservedSubdomains));
        $this->settings->setValue('wizard_completed', '1');
        $this->recordAudit($actorId, 'setup_updated', ['network_mode' => $mode->value, 'root_domain' => $cleanDomain]);
    }

    public function listSites(bool $activeOnly = false, int $limit = 100): array
    {
        $rows = $activeOnly ? $this->sites->findActiveOrdered($limit) : $this->sites->allOrdered($limit);
        $rootDomain = $this->settings->getValue('root_domain', 'itirof.com');
        $items = [];
        foreach ($rows as $row) {
            if ($row instanceof FranchiseSite && $row->id() !== null) {
                $items[] = [
                    'id' => $row->id(), 'subdomain' => $row->subdomain(), 'fqdn' => $row->subdomain() . '.' . $rootDomain,
                    'table_prefix' => $row->tablePrefix(), 'title' => $row->title(), 'description' => $row->description(),
                    'owner_user_id' => $row->ownerUserId(), 'owner_email' => $row->ownerEmail(),
                    'status' => $row->status()->value, 'status_label' => $row->status()->label(),
                    'provisioning_step' => $row->provisioningStep(), 'closed_at' => $row->closedAt(),
                ];
            }
        }

        return $items;
    }

    public function listApplications(): array
    {
        $items = [];
        foreach ($this->applications->allOrdered(100) as $row) {
            if ($row instanceof FranchiseApplication && $row->id() !== null) {
                $items[] = [
                    'id' => $row->id(), 'subdomain' => $row->subdomain(), 'title' => $row->title(),
                    'applicant_name' => $row->applicantName(), 'applicant_email' => $row->applicantEmail(),
                    'message' => $row->message(), 'status' => $row->status()->value, 'status_label' => $row->status()->label(),
                ];
            }
        }

        return $items;
    }

    public function submitApplication(string $subdomain, string $title, string $applicantName, string $applicantEmail, string $message, string $ipHash): array
    {
        if ($this->settings->getValue('allow_applications', '1') !== '1') {
            return ['ok' => false, 'lang' => FranchiseLang::ERR_APPLICATIONS_DISABLED];
        }
        $normalized = $this->validator->normalize($subdomain);
        if (!$this->validator->isValid($normalized, $title)) {
            return ['ok' => false, 'lang' => FranchiseLang::ERR_SUBDOMAIN_INVALID];
        }
        if ($this->sites->findBySubdomain($normalized) !== null || $this->applications->hasPendingForSubdomain($normalized)) {
            return ['ok' => false, 'lang' => FranchiseLang::ERR_SUBDOMAIN_TAKEN];
        }
        $created = $this->applications->create([
            FranchiseColumn::SUBDOMAIN->value => $normalized, FranchiseColumn::TITLE->value => mb_substr(trim($title), 0, 160),
            FranchiseColumn::APPLICANT_NAME->value => mb_substr(trim($applicantName), 0, 120),
            FranchiseColumn::APPLICANT_EMAIL->value => strtolower(trim($applicantEmail)),
            FranchiseColumn::MESSAGE->value => mb_substr(trim($message), 0, 1000),
            FranchiseColumn::STATUS->value => FranchiseApplicationStatus::PENDING->value, FranchiseColumn::IP_HASH->value => $ipHash,
        ]);

        return ['ok' => true, 'lang' => FranchiseLang::MSG_APPLICATION_SUBMITTED, 'application_id' => $created->id() ?? 0];
    }

    public function createAndProvisionSite(string $subdomain, string $title, string $description, string $ownerEmail, string $ownerPassword = '', ?int $actorId = null): array
    {
        $normalized = $this->validator->normalize($subdomain);
        if (!$this->validator->isValid($normalized, $title)) {
            return ['ok' => false, 'lang' => FranchiseLang::ERR_SUBDOMAIN_INVALID];
        }
        if ($this->sites->findBySubdomain($normalized) !== null) {
            return ['ok' => false, 'lang' => FranchiseLang::ERR_SUBDOMAIN_TAKEN];
        }
        $site = $this->sites->create([
            FranchiseColumn::SUBDOMAIN->value => $normalized, FranchiseColumn::TABLE_PREFIX->value => 's_tmp_' . bin2hex(random_bytes(4)) . '_',
            FranchiseColumn::TITLE->value => mb_substr(trim($title), 0, 160), FranchiseColumn::DESCRIPTION->value => mb_substr(trim($description), 0, 1000),
            FranchiseColumn::OWNER_EMAIL->value => strtolower(trim($ownerEmail)),
            FranchiseColumn::STATUS->value => FranchiseSiteStatus::PROVISIONING->value, FranchiseColumn::PROVISIONING_STEP->value => 'allocating',
        ]);
        $siteId = (int) ($site->id() ?? 0);
        $tablePrefix = 's' . $siteId . '_';
        $rootDomain = $this->settings->getValue('root_domain', 'itirof.com');
        $ownerUserId = $this->provisioner !== null ? $this->provisioner->provision($siteId, $normalized, $tablePrefix, $ownerEmail, $ownerPassword, $rootDomain) : 1;

        $this->sites->updateAttributes($siteId, [
            FranchiseColumn::TABLE_PREFIX->value => $tablePrefix, FranchiseColumn::OWNER_USER_ID->value => $ownerUserId > 0 ? $ownerUserId : null,
            FranchiseColumn::STATUS->value => FranchiseSiteStatus::ACTIVE->value, FranchiseColumn::PROVISIONING_STEP->value => 'completed',
        ]);
        $this->recordAudit($actorId, 'site_provisioned', ['site_id' => $siteId, 'subdomain' => $normalized, 'table_prefix' => $tablePrefix]);

        return ['ok' => true, 'lang' => FranchiseLang::MSG_SITE_CREATED, 'site_id' => $siteId, 'subdomain' => $normalized, 'table_prefix' => $tablePrefix];
    }

    public function updateSite(int $siteId, string $subdomain, string $title, string $description, string $ownerEmail, ?int $actorId = null): array
    {
        $site = $this->sites->find($siteId);
        if (!$site instanceof FranchiseSite) {
            return ['ok' => false, 'lang' => FranchiseLang::ERR_SITE_NOT_FOUND];
        }
        $normalized = $this->validator->normalize($subdomain);
        if (!$this->validator->isValid($normalized, $title)) {
            return ['ok' => false, 'lang' => FranchiseLang::ERR_SUBDOMAIN_INVALID];
        }
        $existing = $this->sites->findBySubdomain($normalized);
        if ($existing instanceof FranchiseSite && $existing->id() !== $siteId) {
            return ['ok' => false, 'lang' => FranchiseLang::ERR_SUBDOMAIN_TAKEN];
        }
        $this->sites->updateAttributes($siteId, [
            FranchiseColumn::SUBDOMAIN->value => $normalized, FranchiseColumn::TITLE->value => mb_substr(trim($title), 0, 160),
            FranchiseColumn::DESCRIPTION->value => mb_substr(trim($description), 0, 1000), FranchiseColumn::OWNER_EMAIL->value => strtolower(trim($ownerEmail)),
        ]);
        $this->recordAudit($actorId, 'site_updated', ['site_id' => $siteId, 'subdomain' => $normalized]);

        return ['ok' => true, 'lang' => FranchiseLang::MSG_SITE_UPDATED];
    }

    public function updateSiteStatus(int $siteId, string $statusRaw, ?int $actorId = null): array
    {
        $site = $this->sites->find($siteId);
        $status = FranchiseSiteStatus::tryFrom($statusRaw);
        if (!$site instanceof FranchiseSite || $status === null) {
            return ['ok' => false, 'lang' => FranchiseLang::ERR_SITE_NOT_FOUND];
        }
        $now = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format(DATE_ATOM);
        $this->sites->updateAttributes($siteId, [
            FranchiseColumn::STATUS->value => $status->value,
            FranchiseColumn::CLOSED_AT->value => $status === FranchiseSiteStatus::CLOSED ? $now : null,
        ]);
        $this->recordAudit($actorId, 'site_status_' . $status->value, ['site_id' => $siteId, 'subdomain' => $site->subdomain()]);

        return ['ok' => true, 'lang' => FranchiseLang::MSG_STATUS_UPDATED];
    }

    public function reviewApplication(int $applicationId, string $decision, string $ownerPassword = '', ?int $actorId = null): array
    {
        $app = $this->applications->find($applicationId);
        $status = FranchiseApplicationStatus::tryFrom($decision);
        if (!$app instanceof FranchiseApplication || $status === null || $status === FranchiseApplicationStatus::PENDING) {
            return ['ok' => false, 'lang' => FranchiseLang::ERR_SITE_NOT_FOUND];
        }
        if ($status === FranchiseApplicationStatus::APPROVED) {
            $provisioned = $this->createAndProvisionSite($app->subdomain(), $app->title(), $app->message(), $app->applicantEmail(), $ownerPassword, $actorId);
            if (($provisioned['ok'] ?? false) !== true) {
                return $provisioned;
            }
        }
        $this->applications->updateAttributes($applicationId, [
            FranchiseColumn::STATUS->value => $status->value,
            FranchiseColumn::REVIEWED_BY->value => $actorId,
        ]);

        return ['ok' => true, 'lang' => FranchiseLang::MSG_APPLICATION_REVIEWED];
    }

    public function deleteSite(int $siteId, ?int $actorId = null): array
    {
        $site = $this->sites->find($siteId);
        if (!$site instanceof FranchiseSite) {
            return ['ok' => false, 'lang' => FranchiseLang::ERR_SITE_NOT_FOUND];
        }
        $this->sites->deleteById($siteId);
        $this->recordAudit($actorId, 'site_deleted', ['site_id' => $siteId, 'subdomain' => $site->subdomain()]);

        return ['ok' => true, 'lang' => FranchiseLang::MSG_SITE_DELETED];
    }

    public function deleteApplication(int $applicationId, ?int $actorId = null): array
    {
        $app = $this->applications->find($applicationId);
        if (!$app instanceof FranchiseApplication) {
            return ['ok' => false, 'lang' => FranchiseLang::ERR_SITE_NOT_FOUND];
        }
        $this->applications->deleteById($applicationId);
        $this->recordAudit($actorId, 'application_deleted', ['application_id' => $applicationId, 'subdomain' => $app->subdomain()]);

        return ['ok' => true, 'lang' => FranchiseLang::MSG_APPLICATION_DELETED];
    }

    public function generateSsoToken(int $siteId, int $operatorUserId): ?array
    {
        $site = $this->sites->find($siteId);
        if (!$site instanceof FranchiseSite || $site->id() === null) {
            return null;
        }
        $rawToken = bin2hex(random_bytes(32));
        $expiresAt = (new DateTimeImmutable('+60 seconds', new DateTimeZone('UTC')))->format(DATE_ATOM);
        $this->tokens->create([FranchiseColumn::SITE_ID->value => $siteId, FranchiseColumn::OPERATOR_USER_ID->value => $operatorUserId, FranchiseColumn::TOKEN_HASH->value => hash('sha256', $rawToken), FranchiseColumn::EXPIRES_AT->value => $expiresAt]);
        $this->recordAudit($operatorUserId, 'sso_issued', ['site_id' => $siteId, 'subdomain' => $site->subdomain()]);

        return ['token' => $rawToken, 'site_id' => $siteId, 'subdomain' => $site->subdomain(), 'root_domain' => $this->settings->getValue('root_domain', 'itirof.com')];
    }

    public function consumeSsoToken(string $rawToken, int $activeSiteId): ?int
    {
        $token = $rawToken !== '' && $activeSiteId > 0 ? $this->tokens->findByHash(hash('sha256', $rawToken)) : null;
        if (!$token instanceof FranchiseToken || $token->id() === null || $token->siteId() !== $activeSiteId || $token->usedAt() !== null) {
            return null;
        }
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $expires = DateTimeImmutable::createFromFormat(DATE_ATOM, $token->expiresAt());
        if ($expires === false || $now > $expires || !$this->tokens->consumeUnused($token->id(), $now->format(DATE_ATOM))) {
            return null;
        }
        $site = $this->sites->find($activeSiteId);
        $tenantOwnerId = $site instanceof FranchiseSite && $site->ownerUserId() !== null ? $site->ownerUserId() : 1;
        $this->recordAudit($tenantOwnerId, 'sso_consumed', ['site_id' => $activeSiteId, 'operator_user_id' => $token->operatorUserId()]);

        return $tenantOwnerId;
    }

    public function getCrossCampusPulse(int $limit = 6): array
    {
        $sites = $this->listSites(true, max(1, $limit));

        return ['active_campuses' => count($sites), 'campuses' => $sites];
    }

    public function verifyCampusStudentEmail(string $email): ?array
    {
        $clean = strtolower(trim($email));
        if (!filter_var($clean, FILTER_VALIDATE_EMAIL) || (!str_ends_with($clean, '.edu.tr') && !str_ends_with($clean, '.edu'))) {
            return null;
        }
        $rawKey = trim($this->config->getString(ConfigKey::APP_KEY, ''));
        $signingKey = hash_hkdf('sha256', $rawKey !== '' ? $rawKey : 'itirof-edu-badge-v1', 32, 'itirof-edu-badge-v1');

        return ['verified' => true, 'campus_domain' => substr(strrchr($clean, '@') ?: '', 1), 'email_hash' => hash_hmac('sha256', $clean, $signingKey)];
    }

    private function recordAudit(?int $actorId, string $action, array $meta): void
    {
        $this->audit?->record(SecurityEvent::EXTENSION_ACTION, $actorId, array_merge(['extension' => 'vendor/franchise', 'action' => $action], $meta));
    }
}
