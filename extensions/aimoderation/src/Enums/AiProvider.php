<?php

declare(strict_types=1);

namespace Extensions\Aimoderation\Enums;

enum AiProvider: string
{
    case DEEPSEEK = 'deepseek';
    case OPENAI = 'openai';
    case XAI = 'xai';
    case MISTRAL = 'mistral';
    case ANTHROPIC = 'anthropic';
    case GEMINI = 'gemini';

    public function label(): string
    {
        return match ($this) {
            self::DEEPSEEK => AimoderationLang::PROVIDER_DEEPSEEK->value,
            self::OPENAI => AimoderationLang::PROVIDER_OPENAI->value,
            self::XAI => AimoderationLang::PROVIDER_XAI->value,
            self::MISTRAL => AimoderationLang::PROVIDER_MISTRAL->value,
            self::ANTHROPIC => AimoderationLang::PROVIDER_ANTHROPIC->value,
            self::GEMINI => AimoderationLang::PROVIDER_GEMINI->value,
        };
    }

    public function defaultModel(): string
    {
        return match ($this) {
            self::DEEPSEEK => 'deepseek-chat',
            self::OPENAI => 'gpt-4o-mini',
            self::XAI => 'grok-2-latest',
            self::MISTRAL => 'mistral-small-latest',
            self::ANTHROPIC => 'claude-3-5-haiku-latest',
            self::GEMINI => 'gemini-2.0-flash',
        };
    }

    public function envKey(): string
    {
        return match ($this) {
            self::DEEPSEEK => 'AI_MODERATION_DEEPSEEK_API_KEY',
            self::OPENAI => 'AI_MODERATION_OPENAI_API_KEY',
            self::XAI => 'AI_MODERATION_XAI_API_KEY',
            self::MISTRAL => 'AI_MODERATION_MISTRAL_API_KEY',
            self::ANTHROPIC => 'AI_MODERATION_ANTHROPIC_API_KEY',
            self::GEMINI => 'AI_MODERATION_GEMINI_API_KEY',
        };
    }

    public function host(): string
    {
        return match ($this) {
            self::DEEPSEEK => 'api.deepseek.com',
            self::OPENAI => 'api.openai.com',
            self::XAI => 'api.x.ai',
            self::MISTRAL => 'api.mistral.ai',
            self::ANTHROPIC => 'api.anthropic.com',
            self::GEMINI => 'generativelanguage.googleapis.com',
        };
    }

    public function endpoint(string $model = ''): string
    {
        $resolvedModel = trim($model) !== '' ? trim($model) : $this->defaultModel();
        $safeModel = (string) preg_replace('/[^a-zA-Z0-9._\-]/', '', $resolvedModel);

        return match ($this) {
            self::DEEPSEEK => 'https://api.deepseek.com/v1/chat/completions',
            self::OPENAI => 'https://api.openai.com/v1/chat/completions',
            self::XAI => 'https://api.x.ai/v1/chat/completions',
            self::MISTRAL => 'https://api.mistral.ai/v1/chat/completions',
            self::ANTHROPIC => 'https://api.anthropic.com/v1/messages',
            self::GEMINI => 'https://generativelanguage.googleapis.com/v1beta/models/' . $safeModel . ':generateContent',
        };
    }
}
