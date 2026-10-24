<?php

declare(strict_types=1);

namespace App\Support;

use App\Config\ConfigRepository;
use App\Contracts\ConfigInterface;
use App\Contracts\HttpClientInterface;
use App\Enums\ConfigKey;
use App\Enums\HttpStatus;
use App\Enums\LangKey;
use App\Exceptions\SecurityException;
use Closure;

final class HttpClient implements HttpClientInterface
{
    private ?Closure $dnsResolver = null;
    private ?Closure $transport = null;

    public function __construct(
        private readonly ConfigInterface $config = new ConfigRepository(),
    ) {}

    public function setDnsResolver(Closure $resolver): void
    {
        $this->dnsResolver = $resolver;
    }

    public function setTransport(Closure $transport): void
    {
        $this->transport = $transport;
    }

    public function validateTargetUrl(string $url): string
    {
        $parts = parse_url(trim($url));
        if (!is_array($parts)) {
            throw new SecurityException(LangKey::ERROR_SSRF_BLOCKED, HttpStatus::BAD_REQUEST);
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (!in_array($scheme, ['https', 'http'], true)) {
            throw new SecurityException(LangKey::ERROR_SSRF_BLOCKED, HttpStatus::BAD_REQUEST);
        }

        $host = strtolower(trim((string) ($parts['host'] ?? ''), '[]'));
        if ($host === '') {
            throw new SecurityException(LangKey::ERROR_SSRF_BLOCKED, HttpStatus::BAD_REQUEST);
        }

        $allowedHosts = array_map(
            static fn(mixed $h): string => is_string($h) ? strtolower(trim($h)) : '',
            $this->config->getArray(ConfigKey::SECURITY_OUTBOUND_HOSTS),
        );
        if (!in_array($host, $allowedHosts, true)) {
            throw new SecurityException(LangKey::ERROR_SSRF_BLOCKED, HttpStatus::BAD_REQUEST, ['host' => $host]);
        }

        $ips = $this->resolveHostIps($host);
        if ($ips === []) {
            throw new SecurityException(LangKey::ERROR_SSRF_BLOCKED, HttpStatus::BAD_REQUEST);
        }

        foreach ($ips as $ip) {
            if (!is_string($ip) || !$this->isPublicIp($ip)) {
                throw new SecurityException(LangKey::ERROR_SSRF_BLOCKED, HttpStatus::BAD_REQUEST, ['ip' => $ip]);
            }
        }

        return trim($url);
    }

    public function get(string $url, array $headers = []): array
    {
        $validatedUrl = $this->validateTargetUrl($url);

        if ($this->transport !== null) {
            $result = ($this->transport)($validatedUrl, $headers);

            return is_array($result) ? $result : ['status' => 200, 'body' => ''];
        }

        $ch = curl_init($validatedUrl);
        if ($ch === false) {
            throw new SecurityException(LangKey::ERROR_SSRF_BLOCKED);
        }

        $formattedHeaders = [];
        foreach ($headers as $name => $val) {
            if (is_string($name) && is_scalar($val)) {
                $formattedHeaders[] = $name . ': ' . $val;
            }
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP,
            CURLOPT_HTTPHEADER => $formattedHeaders,
            CURLOPT_MAXFILESIZE => 1_048_576,
        ]);

        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

        return [
            'status' => $status,
            'body' => is_string($body) ? $body : '',
        ];
    }

    private function resolveHostIps(string $host): array
    {
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return [$host];
        }

        if ($this->dnsResolver !== null) {
            $resolved = ($this->dnsResolver)($host);

            return is_array($resolved) ? $resolved : [];
        }

        $records = gethostbynamel($host);

        return is_array($records) ? $records : [];
    }

    private function isPublicIp(string $ip): bool
    {
        if ($ip === '169.254.169.254' || str_starts_with($ip, '169.254.') || str_starts_with(strtolower($ip), 'fe80:')) {
            return false;
        }

        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE,
        ) !== false;
    }
}
