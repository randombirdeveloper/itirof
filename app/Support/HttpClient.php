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
    private const int MAX_RESPONSE_BYTES = 1_048_576;

    private ?Closure $dnsResolver = null;
    private ?Closure $transport = null;
    private string $lastResolveEntry = '';
    private array $extraAllowedHosts = [];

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

    public function allowHost(string $host): void
    {
        $clean = strtolower(trim($host));
        if ($clean !== '' && !in_array($clean, $this->extraAllowedHosts, true)) {
            $this->extraAllowedHosts[] = $clean;
        }
    }

    public function lastResolveEntry(): string
    {
        return $this->lastResolveEntry;
    }

    public function validateTargetUrl(string $url): string
    {
        $trimmed = trim($url);
        $parts = parse_url($trimmed);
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

        $allowedHosts = array_merge(
            array_map(
                static fn(mixed $h): string => is_string($h) ? strtolower(trim($h)) : '',
                $this->config->getArray(ConfigKey::SECURITY_OUTBOUND_HOSTS),
            ),
            $this->extraAllowedHosts,
        );
        if (!in_array($host, $allowedHosts, true)) {
            throw new SecurityException(LangKey::ERROR_SSRF_BLOCKED, HttpStatus::BAD_REQUEST, ['host' => $host]);
        }

        $ips = $this->resolveHostIps($host);
        if ($ips === []) {
            throw new SecurityException(LangKey::ERROR_SSRF_BLOCKED, HttpStatus::BAD_REQUEST);
        }

        $checkedIp = '';
        foreach ($ips as $ip) {
            if (!is_string($ip) || !$this->isPublicIp($ip)) {
                throw new SecurityException(LangKey::ERROR_SSRF_BLOCKED, HttpStatus::BAD_REQUEST, ['ip' => $ip]);
            }
            if ($checkedIp === '') {
                $checkedIp = $ip;
            }
        }

        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);
        if (!in_array((int) $port, [80, 443], true)) {
            throw new SecurityException(LangKey::ERROR_SSRF_BLOCKED, HttpStatus::BAD_REQUEST);
        }
        $formattedIp = str_contains($checkedIp, ':') ? '[' . $checkedIp . ']' : $checkedIp;
        $this->lastResolveEntry = $host . ':' . $port . ':' . $formattedIp;

        return $trimmed;
    }

    public function get(string $url, array $headers = []): array
    {
        return $this->sendRequest('GET', $url, null, $headers, 5);
    }

    public function postJson(string $url, array $payload, array $headers = [], int $timeoutSeconds = 5): array
    {
        $encoded = json_encode($payload, JSON_UNESCAPED_UNICODE);
        if (!is_string($encoded)) {
            throw new SecurityException(LangKey::ERROR_SSRF_BLOCKED, HttpStatus::BAD_REQUEST);
        }
        $mergedHeaders = array_merge(
            ['Content-Type' => 'application/json', 'Accept' => 'application/json'],
            $headers,
        );

        return $this->sendRequest('POST', $url, $encoded, $mergedHeaders, max(1, min(15, $timeoutSeconds)));
    }

    private function sendRequest(
        string $method,
        string $url,
        ?string $bodyPayload,
        array $headers,
        int $timeoutSeconds,
    ): array {
        $validatedUrl = $this->validateTargetUrl($url);

        $buffer = '';
        $exceeded = false;
        $writeCallback = static function (mixed $ch, string $chunk) use (&$buffer, &$exceeded): int {
            if (strlen($buffer) + strlen($chunk) > self::MAX_RESPONSE_BYTES) {
                $exceeded = true;

                return 0;
            }
            $buffer .= $chunk;

            return strlen($chunk);
        };

        if ($this->transport !== null) {
            $result = ($this->transport)(
                $validatedUrl,
                $headers,
                $this->lastResolveEntry,
                $writeCallback,
                $method,
                $bodyPayload,
                $timeoutSeconds,
            );
            if ($exceeded) {
                throw new SecurityException(LangKey::ERROR_SSRF_BLOCKED, HttpStatus::BAD_REQUEST);
            }
            if (is_array($result)) {
                $body = is_string($result['body'] ?? null) ? $result['body'] : $buffer;
                if (strlen($body) > self::MAX_RESPONSE_BYTES) {
                    throw new SecurityException(LangKey::ERROR_SSRF_BLOCKED, HttpStatus::BAD_REQUEST);
                }

                return [
                    'status' => is_numeric($result['status'] ?? null) ? (int) $result['status'] : 200,
                    'body' => $body,
                ];
            }

            return ['status' => 200, 'body' => $buffer];
        }

        $ch = curl_init($validatedUrl);
        if ($ch === false) {
            throw new SecurityException(LangKey::ERROR_SSRF_BLOCKED);
        }

        $formattedHeaders = [];
        foreach ($headers as $name => $val) {
            if (is_string($name) && is_scalar($val)) {
                $cleanName = str_replace(["\r", "\n", "\0"], '', $name);
                $cleanVal = str_replace(["\r", "\n", "\0"], '', (string) $val);
                if ($cleanName !== '') {
                    $formattedHeaders[] = $cleanName . ': ' . $cleanVal;
                }
            }
        }

        $options = [
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_CONNECTTIMEOUT => min(3, $timeoutSeconds),
            CURLOPT_TIMEOUT => $timeoutSeconds,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP,
            CURLOPT_HTTPHEADER => $formattedHeaders,
            CURLOPT_MAXFILESIZE => self::MAX_RESPONSE_BYTES,
            CURLOPT_RESOLVE => [$this->lastResolveEntry],
            CURLOPT_WRITEFUNCTION => $writeCallback,
        ];
        if ($method === 'POST') {
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = $bodyPayload ?? '';
        }

        curl_setopt_array($ch, $options);
        curl_exec($ch);
        if ($exceeded) {
            throw new SecurityException(LangKey::ERROR_SSRF_BLOCKED, HttpStatus::BAD_REQUEST);
        }

        return [
            'status' => (int) curl_getinfo($ch, CURLINFO_HTTP_CODE),
            'body' => $buffer,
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
        $lower = strtolower(trim($ip));
        if (
            $lower === '169.254.169.254'
            || str_starts_with($lower, '169.254.')
            || str_starts_with($lower, '::ffff:')
            || preg_match('/^fe[89ab][0-9a-f]:/', $lower) === 1
        ) {
            return false;
        }

        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE,
        ) !== false;
    }
}
