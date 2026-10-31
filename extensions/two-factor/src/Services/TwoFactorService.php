<?php

declare(strict_types=1);

namespace Extensions\TwoFactor\Services;

use App\Contracts\AuditLoggerInterface;
use App\Contracts\CsrfGuardInterface;
use App\Contracts\SessionInterface;
use App\Enums\LangKey;
use App\Enums\SecurityEvent;
use App\Enums\SessionKey;
use App\Exceptions\ValidationException;
use Extensions\TwoFactor\DTO\Request\ResetUserTwoFactorRequest;
use Extensions\TwoFactor\DTO\Request\UpdateTwoFactorSettingsRequest;
use Extensions\TwoFactor\Entities\TwoFactorRecoveryCode;
use Extensions\TwoFactor\Entities\TwoFactorSecret;
use Extensions\TwoFactor\Enums\TwoFactorColumn;
use Extensions\TwoFactor\Repositories\TwoFactorRecoveryCodeRepository;
use Extensions\TwoFactor\Repositories\TwoFactorSecretRepository;
use Extensions\TwoFactor\Repositories\TwoFactorSettingRepository;

final readonly class TwoFactorService
{
    private const array ARGON_OPTIONS = [
        'memory_cost' => 19456,
        'time_cost' => 2,
        'threads' => 1,
    ];

    public function __construct(
        private TwoFactorSecretRepository $secrets,
        private TwoFactorRecoveryCodeRepository $recoveryCodes,
        private TwoFactorSettingRepository $settings,
        private TotpCipher $cipher,
        private AuditLoggerInterface $audit,
        private ?SessionInterface $session = null,
        private ?CsrfGuardInterface $csrf = null,
    ) {}

    public function isChallengeRequired(int $userId): bool
    {
        if ($userId <= 0) {
            return false;
        }

        return $this->secrets->findConfirmedByUser($userId) !== null;
    }

    public function enrollUser(int $userId, string $accountLabel = 'user', string $verificationCode = ''): array
    {
        $existing = $this->secrets->findByUser($userId);
        if ($verificationCode !== '' && $existing instanceof TwoFactorSecret) {
            $plain = $this->cipher->decryptSecret($existing->secretCipher());
            $window = $plain !== null ? $this->cipher->verifyCode($plain, $verificationCode, $existing->lastUsedWindow()) : null;
            if ($window === null) {
                throw new ValidationException(['code' => [LangKey::ERROR_VALIDATION->value]]);
            }
            $existing->fill([
                TwoFactorColumn::IS_CONFIRMED->value => 1,
                TwoFactorColumn::LAST_USED_WINDOW->value => $window,
                TwoFactorColumn::CONFIRMED_AT->value => gmdate('Y-m-d H:i:s'),
            ]);
            $this->secrets->save($existing);

            return [
                'user_id' => $userId,
                'is_confirmed' => true,
                'unused_recovery_codes' => $this->recoveryCodes->countUnusedForUser($userId),
            ];
        }

        $base32Secret = $this->cipher->generateSecret();
        $encrypted = $this->cipher->encryptSecret($base32Secret);
        $now = gmdate('Y-m-d H:i:s');

        if ($existing instanceof TwoFactorSecret) {
            $existing->fill([
                TwoFactorColumn::SECRET_CIPHER->value => $encrypted,
                TwoFactorColumn::IS_CONFIRMED->value => 1,
                TwoFactorColumn::LAST_USED_WINDOW->value => 0,
                TwoFactorColumn::CONFIRMED_AT->value => $now,
            ]);
            $this->secrets->save($existing);
        } else {
            $this->secrets->save((new TwoFactorSecret())->fill([
                TwoFactorColumn::USER_ID->value => $userId,
                TwoFactorColumn::SECRET_CIPHER->value => $encrypted,
                TwoFactorColumn::IS_CONFIRMED->value => 1,
                TwoFactorColumn::LAST_USED_WINDOW->value => 0,
                TwoFactorColumn::CONFIRMED_AT->value => $now,
            ]));
        }

        $plainCodes = $this->regenerateRecoveryCodes($userId);
        $settings = $this->settingsMap();
        $issuer = is_string($settings['issuer'] ?? null) ? $settings['issuer'] : 'itirof';

        $this->audit->record(SecurityEvent::EXTENSION_ACTION, $userId, [
            'extension' => 'vendor/two-factor',
            'action' => 'enroll',
        ]);

        return [
            'user_id' => $userId,
            'secret' => $base32Secret,
            'otpauth_uri' => $this->cipher->otpauthUri($issuer, $accountLabel, $base32Secret),
            'recovery_codes' => $plainCodes,
            'is_confirmed' => true,
        ];
    }

    public function verifyForUser(int $userId, string $code, ?int $timestamp = null): bool
    {
        $secret = $this->secrets->findConfirmedByUser($userId);
        if ($secret === null) {
            return false;
        }

        $plainSecret = $this->cipher->decryptSecret($secret->secretCipher());
        if ($plainSecret !== null) {
            $matchedWindow = $this->cipher->verifyCode($plainSecret, $code, $secret->lastUsedWindow(), $timestamp);
            if ($matchedWindow !== null) {
                $secret->fill([TwoFactorColumn::LAST_USED_WINDOW->value => $matchedWindow]);
                $this->secrets->save($secret);
                $this->completePendingSession($userId);

                return true;
            }
        }

        $normalizedCode = strtoupper(trim($code));
        if ($normalizedCode === '') {
            return false;
        }

        foreach ($this->recoveryCodes->findUnusedForUser($userId) as $recovery) {
            if ($recovery instanceof TwoFactorRecoveryCode && password_verify($normalizedCode, $recovery->codeHash())) {
                $recovery->fill([
                    TwoFactorColumn::IS_USED->value => 1,
                    TwoFactorColumn::USED_AT->value => gmdate('Y-m-d H:i:s'),
                ]);
                $this->recoveryCodes->save($recovery);
                $this->completePendingSession($userId);

                return true;
            }
        }

        return false;
    }

    public function disableForUser(int $userId): void
    {
        $this->secrets->deleteForUser($userId);
        $this->recoveryCodes->deleteAllForUser($userId);
        $this->audit->record(SecurityEvent::EXTENSION_ACTION, $userId, [
            'extension' => 'vendor/two-factor',
            'action' => 'disable',
        ]);
    }

    public function adminSummary(): array
    {
        $confirmed = $this->secrets->listConfirmed(50);
        $userIds = [];
        foreach ($confirmed as $row) {
            if ($row instanceof TwoFactorSecret) {
                $userIds[] = $row->userId();
            }
        }
        $unusedCounts = $this->recoveryCodes->countUnusedByUserIds($userIds);

        $enrolled = [];
        foreach ($confirmed as $row) {
            if ($row instanceof TwoFactorSecret) {
                $uid = $row->userId();
                $enrolled[] = [
                    'id' => (int) ($row->id() ?? 0),
                    'user_id' => $uid,
                    'confirmed_at' => $row->confirmedAt() ?? $row->createdAt(),
                    'unused_recovery_codes' => $unusedCounts[$uid] ?? 0,
                ];
            }
        }

        return [
            'enrolled_users' => $enrolled,
            'enrolled_count' => $this->secrets->countConfirmed(),
            'settings' => $this->settingsMap(),
        ];
    }

    public function saveSettings(?int $actorId, UpdateTwoFactorSettingsRequest $dto): array
    {
        $issuer = trim($dto->issuer) !== '' ? trim($dto->issuer) : 'itirof';
        $requireAdmins = in_array(strtolower($dto->require_for_admins), ['1', 'true', 'yes', 'on'], true) ? '1' : '0';
        $count = max(4, min(16, $dto->recovery_code_count));

        $this->settings->upsert('issuer', $issuer);
        $this->settings->upsert('require_for_admins', $requireAdmins);
        $this->settings->upsert('recovery_code_count', (string) $count);

        $this->audit->record(SecurityEvent::EXTENSION_ACTION, $actorId, [
            'extension' => 'vendor/two-factor',
            'action' => 'update_settings',
        ]);

        return $this->settingsMap();
    }

    public function adminResetUser(?int $actorId, ResetUserTwoFactorRequest $dto): void
    {
        if ($dto->user_id <= 0) {
            throw new ValidationException(['user_id' => [LangKey::ERROR_VALIDATION->value]]);
        }
        $this->secrets->deleteForUser($dto->user_id);
        $this->recoveryCodes->deleteAllForUser($dto->user_id);

        $this->audit->record(SecurityEvent::EXTENSION_ACTION, $actorId, [
            'extension' => 'vendor/two-factor',
            'action' => 'admin_reset_user',
            'target_user_id' => $dto->user_id,
        ]);
    }

    public function settingsMap(): array
    {
        $stored = $this->settings->allKeyValue();

        return [
            'issuer' => is_string($stored['issuer'] ?? null) ? $stored['issuer'] : 'itirof',
            'require_for_admins' => is_string($stored['require_for_admins'] ?? null) ? $stored['require_for_admins'] : '0',
            'recovery_code_count' => is_string($stored['recovery_code_count'] ?? null) ? $stored['recovery_code_count'] : '8',
        ];
    }

    public function countEnrolled(): int
    {
        return $this->secrets->countConfirmed();
    }

    private function regenerateRecoveryCodes(int $userId): array
    {
        $this->recoveryCodes->deleteAllForUser($userId);
        $settings = $this->settingsMap();
        $rawCount = $settings['recovery_code_count'] ?? '8';
        $count = max(4, min(16, is_numeric($rawCount) ? (int) $rawCount : 8));
        $plainCodes = [];

        for ($i = 0; $i < $count; $i++) {
            $code = strtoupper(bin2hex(random_bytes(4)) . '-' . bin2hex(random_bytes(4)));
            $plainCodes[] = $code;
            $this->recoveryCodes->save((new TwoFactorRecoveryCode())->fill([
                TwoFactorColumn::USER_ID->value => $userId,
                TwoFactorColumn::CODE_HASH->value => password_hash($code, PASSWORD_ARGON2ID, self::ARGON_OPTIONS),
                TwoFactorColumn::IS_USED->value => 0,
            ]));
        }

        return $plainCodes;
    }

    private function completePendingSession(int $userId): void
    {
        if ($this->session === null) {
            return;
        }
        $pending = $this->session->get(SessionKey::AUTH_PENDING_USER);
        if (is_numeric($pending) && (int) $pending === $userId) {
            $this->session->remove(SessionKey::AUTH_PENDING_USER);
            $this->session->set(SessionKey::USER_ID, $userId);
            $this->session->regenerateId();
            $this->csrf?->rotateToken();
            $this->audit->record(SecurityEvent::LOGIN_SUCCESS, $userId, ['two_factor' => true]);
        }
    }
}
