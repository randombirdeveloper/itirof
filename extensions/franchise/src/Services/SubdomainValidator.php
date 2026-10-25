<?php

declare(strict_types=1);

namespace Extensions\Franchise\Services;

use App\Contracts\ContentScreenerInterface;
use App\DTO\ContentScreeningSubject;
use App\Enums\ScreeningDecision;
use Extensions\Franchise\Repositories\FranchiseSettingRepository;

final readonly class SubdomainValidator
{
    private const array BUILTIN_RESERVED = [
        'www',
        'admin',
        'yonetim',
        'api',
        'mail',
        'cdn',
        'assets',
        'static',
        'root',
        'master',
        'support',
        'ns1',
        'ns2',
        'smtp',
        'imap',
        'pop',
        'ftp',
        'dev',
        'staging',
        'test',
    ];

    public function __construct(
        private FranchiseSettingRepository $settings = new FranchiseSettingRepository(),
        private ?ContentScreenerInterface $screener = null,
    ) {}

    public function normalize(string $subdomain): string
    {
        return strtolower(trim($subdomain));
    }

    public function isValid(string $subdomain, string $title = ''): bool
    {
        $normalized = $this->normalize($subdomain);
        if (preg_match('/^[a-z0-9](?:[a-z0-9-]{0,28}[a-z0-9])$/', $normalized) !== 1) {
            return false;
        }
        if (str_contains($normalized, '--')) {
            return false;
        }
        if (in_array($normalized, $this->reservedSubdomains(), true)) {
            return false;
        }

        if ($this->screener !== null) {
            $result = $this->screener->screen(new ContentScreeningSubject(
                context: 'franchise_subdomain',
                fields: ['subdomain' => $normalized, 'title' => $title],
            ));
            if ($result->decision === ScreeningDecision::REJECTED) {
                return false;
            }
        }

        return true;
    }

    public function reservedSubdomains(): array
    {
        $customRaw = $this->settings->getValue('reserved_subdomains', '');
        $custom = array_filter(array_map(
            static fn(string $item): string => strtolower(trim($item)),
            explode(',', $customRaw),
        ));

        return array_values(array_unique(array_merge(self::BUILTIN_RESERVED, $custom)));
    }
}
