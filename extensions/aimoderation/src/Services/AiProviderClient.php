<?php

declare(strict_types=1);

namespace Extensions\Aimoderation\Services;

use App\Config\EnvironmentLoader;
use App\Contracts\HttpClientInterface;
use App\Support\HttpClient;
use Extensions\Aimoderation\Enums\AiProvider;
use Extensions\Aimoderation\Enums\ModerationCategory;

final readonly class AiProviderClient
{
    private const string SYSTEM_PROMPT = 'You are a strict content moderation engine. Evaluate the user text and respond ONLY with a JSON object containing integer scores from 0 to 100 under "scores": {"sexual":0,"sexual_minors":0,"harassment":0,"hate":0,"violence":0,"self_harm":0,"personal_data":0}.';

    public function __construct(
        private HttpClientInterface $http = new HttpClient(),
        private EnvironmentLoader $env = new EnvironmentLoader(),
    ) {}

    public function isKeyConfigured(AiProvider $provider): bool
    {
        return trim($this->resolveApiKey($provider)) !== '';
    }

    public function keyStatusList(): array
    {
        $items = [];
        foreach (AiProvider::cases() as $provider) {
            $items[] = [
                'provider' => $provider->value,
                'label_key' => $provider->label(),
                'env_key' => $provider->envKey(),
                'default_model' => $provider->defaultModel(),
                'configured' => $this->isKeyConfigured($provider),
            ];
        }

        return $items;
    }

    public function evaluate(AiProvider $provider, string $model, string $content, int $timeoutSeconds = 4): ?array
    {
        $apiKey = trim($this->resolveApiKey($provider));
        if ($apiKey === '') {
            return null;
        }
        $resolvedModel = trim($model) !== '' ? trim($model) : $provider->defaultModel();
        $this->http->allowHost($provider->host());

        $started = hrtime(true);
        $response = $this->http->postJson(
            $provider->endpoint($resolvedModel),
            $this->buildPayload($provider, $resolvedModel, $content),
            $this->buildHeaders($provider, $apiKey),
            max(1, min(15, $timeoutSeconds)),
        );
        $latencyMs = (int) round((hrtime(true) - $started) / 1_000_000);

        $status = is_int($response['status'] ?? null) ? $response['status'] : 0;
        $body = is_string($response['body'] ?? null) ? $response['body'] : '';
        if ($status < 200 || $status >= 300 || $body === '') {
            return null;
        }

        $scores = $this->extractScores($provider, $body);
        if ($scores === null) {
            return null;
        }

        return [
            'provider' => $provider->value,
            'model' => $resolvedModel,
            'scores' => $scores,
            'latency_ms' => max(1, $latencyMs),
        ];
    }

    private function resolveApiKey(AiProvider $provider): string
    {
        $secretName = strtolower($provider->envKey());

        return $this->env->secret($secretName, $this->env->get($provider->envKey(), ''));
    }

    private function buildHeaders(AiProvider $provider, string $apiKey): array
    {
        return match ($provider) {
            AiProvider::ANTHROPIC => [
                'x-api-key' => $apiKey,
                'anthropic-version' => '2023-06-01',
            ],
            AiProvider::GEMINI => [
                'x-goog-api-key' => $apiKey,
            ],
            default => [
                'Authorization' => 'Bearer ' . $apiKey,
            ],
        };
    }

    private function buildPayload(AiProvider $provider, string $model, string $content): array
    {
        $clipped = function_exists('mb_substr') ? mb_substr($content, 0, 2000, 'UTF-8') : substr($content, 0, 2000);

        return match ($provider) {
            AiProvider::ANTHROPIC => [
                'model' => $model,
                'max_tokens' => 256,
                'system' => self::SYSTEM_PROMPT,
                'messages' => [
                    ['role' => 'user', 'content' => $clipped],
                ],
            ],
            AiProvider::GEMINI => [
                'systemInstruction' => [
                    'parts' => [['text' => self::SYSTEM_PROMPT]],
                ],
                'contents' => [
                    ['role' => 'user', 'parts' => [['text' => $clipped]]],
                ],
                'generationConfig' => [
                    'temperature' => 0,
                    'responseMimeType' => 'application/json',
                ],
            ],
            default => [
                'model' => $model,
                'temperature' => 0,
                'messages' => [
                    ['role' => 'system', 'content' => self::SYSTEM_PROMPT],
                    ['role' => 'user', 'content' => $clipped],
                ],
            ],
        };
    }

    private function extractScores(AiProvider $provider, string $rawBody): ?array
    {
        $decoded = json_decode($rawBody, true);
        if (!is_array($decoded)) {
            return null;
        }

        $textContent = '';
        if ($provider === AiProvider::ANTHROPIC) {
            $contentList = is_array($decoded['content'] ?? null) ? $decoded['content'] : [];
            $firstBlock = is_array($contentList[0] ?? null) ? $contentList[0] : [];
            $textContent = is_string($firstBlock['text'] ?? null) ? $firstBlock['text'] : '';
        } elseif ($provider === AiProvider::GEMINI) {
            $candidates = is_array($decoded['candidates'] ?? null) ? $decoded['candidates'] : [];
            $firstCand = is_array($candidates[0] ?? null) ? $candidates[0] : [];
            $contentObj = is_array($firstCand['content'] ?? null) ? $firstCand['content'] : [];
            $parts = is_array($contentObj['parts'] ?? null) ? $contentObj['parts'] : [];
            $firstPart = is_array($parts[0] ?? null) ? $parts[0] : [];
            $textContent = is_string($firstPart['text'] ?? null) ? $firstPart['text'] : '';
        } else {
            $choices = is_array($decoded['choices'] ?? null) ? $decoded['choices'] : [];
            $firstChoice = is_array($choices[0] ?? null) ? $choices[0] : [];
            $message = is_array($firstChoice['message'] ?? null) ? $firstChoice['message'] : [];
            $textContent = is_string($message['content'] ?? null) ? $message['content'] : '';
        }

        $jsonCandidate = trim($textContent);
        if (preg_match('/\{.*\}/s', $jsonCandidate, $matches) === 1) {
            $jsonCandidate = $matches[0];
        }
        $parsed = json_decode($jsonCandidate, true);
        if (!is_array($parsed)) {
            return null;
        }
        $rawScores = is_array($parsed['scores'] ?? null) ? $parsed['scores'] : $parsed;

        $normalized = [];
        foreach (ModerationCategory::cases() as $category) {
            $val = $rawScores[$category->value] ?? 0;
            $score = is_numeric($val) ? (int) round((float) $val) : 0;
            $normalized[$category->value] = max(0, min(100, $score));
        }

        return $normalized;
    }
}
