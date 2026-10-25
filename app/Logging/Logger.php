<?php

declare(strict_types=1);

namespace App\Logging;

use App\Config\FileConfig;
use App\Config\FileLoader;
use App\Contracts\FileLoaderInterface;
use App\Enums\LogChannel;
use DateTimeImmutable;
use DateTimeZone;
use Psr\Log\AbstractLogger;
use Stringable;

final class Logger extends AbstractLogger
{
    private const array SENSITIVE_KEYS = [
        'password',
        'password_hash',
        'token',
        'reset_token',
        'verification_token',
        'csrf_token',
        'secret',
        'app_key',
        'api_key',
        'private_key',
        'signature',
        'session_id',
        'authorization',
        'cookie',
        'card',
        'cvv',
        'otp',
        'pin',
    ];

    private const string MASK = '[REDACTED]';

    private array $records = [];

    public function __construct(
        private readonly LogChannel $channel = LogChannel::APP,
        private readonly FileConfig $fileConfig = new FileConfig(),
        private readonly FileLoaderInterface $fileLoader = new FileLoader(),
        private readonly bool $persistToFile = true,
    ) {}

    public function log(mixed $level, string|Stringable $message, array $context = []): void
    {
        $sanitizedContext = $this->maskSensitiveData($context);
        $entry = [
            'timestamp' => (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format(DATE_ATOM),
            'channel' => $this->channel->value,
            'level' => is_scalar($level) ? (string) $level : 'info',
            'message' => (string) $message,
            'context' => $sanitizedContext,
        ];

        if (count($this->records) >= 1000) {
            array_shift($this->records);
        }
        $this->records[] = $entry;

        if (!$this->persistToFile) {
            return;
        }

        $logPath = $this->fileConfig->path(FileConfig::STORAGE_LOGS, $this->channel->value . '.log');
        $encoded = json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (is_string($encoded)) {
            $this->fileLoader->appendFile($logPath, $encoded . PHP_EOL);
        }
    }

    public function records(): array
    {
        return $this->records;
    }

    public function channel(): LogChannel
    {
        return $this->channel;
    }

    private function maskSensitiveData(array $context): array
    {
        $sanitized = [];
        foreach ($context as $key => $value) {
            if (is_string($key) && $this->isSensitiveKey($key)) {
                $sanitized[$key] = self::MASK;
                continue;
            }
            if (is_array($value)) {
                $sanitized[$key] = $this->maskSensitiveData($value);
                continue;
            }
            if (is_object($value)) {
                $sanitized[$key] = $this->maskSensitiveData(get_object_vars($value));
                continue;
            }
            $sanitized[$key] = $value;
        }

        return $sanitized;
    }

    private function isSensitiveKey(string $key): bool
    {
        $normalized = strtolower($key);
        foreach (self::SENSITIVE_KEYS as $sensitive) {
            if ($normalized === $sensitive || str_contains($normalized, $sensitive)) {
                return true;
            }
        }

        return false;
    }
}
