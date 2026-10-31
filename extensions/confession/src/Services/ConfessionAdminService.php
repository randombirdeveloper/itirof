<?php

declare(strict_types=1);

namespace Extensions\Confession\Services;

use App\Contracts\AuditLoggerInterface;
use App\Contracts\AuthServiceInterface;
use App\Contracts\TranslatorInterface;
use App\Enums\LangKey;
use App\Enums\Locale;
use App\Enums\SecurityEvent;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use Extensions\Confession\DTO\Request\BulkModerateRequest;
use Extensions\Confession\DTO\Request\ModerateCommentRequest;
use Extensions\Confession\DTO\Request\ModerateConfessionRequest;
use Extensions\Confession\DTO\Request\ResolveAppealRequest;
use Extensions\Confession\DTO\Request\UpdateConfessionSettingRequest;
use Extensions\Confession\Entities\Appeal;
use Extensions\Confession\Entities\Comment;
use Extensions\Confession\Entities\Confession;
use Extensions\Confession\Entities\Setting;
use Extensions\Confession\Enums\AppealStatus;
use Extensions\Confession\Enums\CommentStatus;
use Extensions\Confession\Enums\ConfessionColumn;
use Extensions\Confession\Enums\ConfessionLang;
use Extensions\Confession\Enums\ConfessionRelation;
use Extensions\Confession\Enums\ConfessionStatus;
use Extensions\Confession\Repositories\AppealRepository;
use Extensions\Confession\Repositories\CommentRepository;
use Extensions\Confession\Repositories\ConfessionRepository;
use Throwable;

final readonly class ConfessionAdminService
{
    public function __construct(
        private ConfessionRepository $confessions,
        private CommentRepository $comments,
        private AppealRepository $appeals,
        private SettingService $settings,
        private TranslatorInterface $translator,
        private ?AuditLoggerInterface $audit = null,
        private ?AuthServiceInterface $auth = null,
    ) {}

    public function dashboardData(?string $statusFilter = null): array
    {
        $filter = $statusFilter !== null && $statusFilter !== '' ? $statusFilter : null;
        $confessionItems = [];
        foreach ($this->confessions->findRecentForAdmin(25, $filter !== null ? ConfessionStatus::tryFrom($filter) : null) as $confession) {
            if ($confession instanceof Confession) {
                $confessionItems[] = [
                    'id' => $confession->id() ?? 0, 'serial_code' => $confession->serialCode(), 'slug' => $confession->slug(),
                    'author_alias' => $confession->authorAlias(),
                    'title' => $confession->title() !== '' ? $confession->title() : $confession->excerpt(),
                    'body' => $confession->body(),
                    'status' => $confession->status()->value, 'status_label' => $this->translator->get($confession->status()->label()),
                    'view_count' => $confession->viewCount(), 'upvote_count' => $confession->upvoteCount(), 'comment_count' => $confession->commentCount(),
                ];
            }
        }

        $commentItems = [];
        foreach ($this->comments->findRecentForAdmin(25, $filter !== null ? CommentStatus::tryFrom($filter) : null) as $comment) {
            if ($comment instanceof Comment) {
                $parent = $comment->relation(ConfessionRelation::CONFESSION);
                $commentItems[] = [
                    'id' => $comment->id() ?? 0, 'confession_id' => $comment->confessionId(),
                    'confession_serial' => $parent instanceof Confession ? $parent->serialCode() : '',
                    'author_alias' => $comment->authorAlias(), 'body' => $comment->body(),
                    'status' => $comment->status()->value, 'status_label' => $this->translator->get($comment->status()->label()),
                ];
            }
        }

        $appealItems = [];
        foreach ($this->appeals->findRecentForAdmin(25, $filter !== null ? AppealStatus::tryFrom($filter) : null) as $appeal) {
            if ($appeal instanceof Appeal) {
                $appealItems[] = [
                    'id' => $appeal->id() ?? 0, 'tracking_code' => $appeal->trackingCode(), 'confession_ref' => $appeal->confessionRef(),
                    'reason' => $appeal->reason(), 'contact_email' => $appeal->contactEmail(),
                    'status' => $appeal->status()->value, 'status_label' => $this->translator->get($appeal->status()->label()),
                ];
            }
        }

        return [
            'confessions' => $confessionItems, 'comments' => $commentItems, 'appeals' => $appealItems,
            'active_status_filter' => $filter ?? '',
            'settings' => $this->settings->all(), 'require_approval' => $this->settings->isModerationRequired(),
            'confession_statuses' => array_map(fn(ConfessionStatus $s): array => ['value' => $s->value, 'label' => $this->translator->get($s->label())], ConfessionStatus::cases()),
            'comment_statuses' => array_map(fn(CommentStatus $s): array => ['value' => $s->value, 'label' => $this->translator->get($s->label())], CommentStatus::cases()),
            'appeal_statuses' => array_map(fn(AppealStatus $s): array => ['value' => $s->value, 'label' => $this->translator->get($s->label())], AppealStatus::cases()),
        ];
    }

    public function moderateConfession(ModerateConfessionRequest $dto, ?string $ipAddress = null): Confession
    {
        $status = ConfessionStatus::tryFrom(strtolower(trim($dto->status)))
            ?? throw new ValidationException(['status' => [ConfessionLang::ERROR_INVALID_TARGET->value]]);
        $confession = $this->confessions->findById($dto->id)
            ?? throw new NotFoundException(LangKey::ERROR_NOT_FOUND, ['confession' => ConfessionLang::ERROR_NOT_FOUND->value]);

        $moderatorId = $this->auth?->currentUser()?->id();
        $confession->set(ConfessionColumn::STATUS, $status->value);
        if ($moderatorId !== null) {
            $confession->set(ConfessionColumn::MODERATED_BY, $moderatorId);
        }
        if (in_array($status, [ConfessionStatus::PUBLISHED, ConfessionStatus::FEATURED], true) && $confession->publishedAt() === null) {
            $confession->set(ConfessionColumn::PUBLISHED_AT, gmdate('Y-m-d H:i:s'));
        }
        $confession->set(ConfessionColumn::IS_FEATURED, $status === ConfessionStatus::FEATURED ? 1 : ($confession->isFeatured() ? 1 : 0));

        $saved = $this->confessions->save($confession);
        $this->settings->flushViewCache();
        $this->audit?->record(SecurityEvent::EXTENSION_ACTION, $moderatorId, ['action' => 'confession.moderate', 'confession_id' => $saved->id(), 'status' => $status->value], $ipAddress);

        return $saved;
    }

    public function moderateComment(ModerateCommentRequest $dto, ?string $ipAddress = null): Comment
    {
        $status = CommentStatus::tryFrom(strtolower(trim($dto->status)))
            ?? throw new ValidationException(['status' => [ConfessionLang::ERROR_INVALID_TARGET->value]]);
        $comment = $this->comments->findById($dto->id)
            ?? throw new NotFoundException(LangKey::ERROR_NOT_FOUND);

        $comment->set(ConfessionColumn::STATUS, $status->value);
        $saved = $this->comments->save($comment);

        $confession = $this->confessions->findById($saved->confessionId());
        if ($confession !== null) {
            $confession->set(ConfessionColumn::COMMENT_COUNT, $this->comments->countPublishedForConfession($saved->confessionId()));
            $this->confessions->save($confession);
        }

        $this->settings->flushViewCache();
        $this->audit?->record(SecurityEvent::EXTENSION_ACTION, $this->auth?->currentUser()?->id(), ['action' => 'comment.moderate', 'comment_id' => $saved->id(), 'status' => $status->value], $ipAddress);

        return $saved;
    }

    public function bulkModerate(BulkModerateRequest $dto, ?string $ipAddress = null): int
    {
        $rawIds = array_filter(array_map('trim', explode(',', $dto->ids)), 'ctype_digit');
        $count = 0;
        foreach (array_slice($rawIds, 0, 50) as $rawId) {
            $id = (int) $rawId;
            try {
                if ($dto->target_type === 'comment') {
                    $this->moderateComment(new ModerateCommentRequest($id, $dto->status), $ipAddress);
                } else {
                    $this->moderateConfession(new ModerateConfessionRequest($id, $dto->status), $ipAddress);
                }
                $count++;
            } catch (Throwable) {
                continue;
            }
        }

        return $count;
    }

    public function resolveAppeal(ResolveAppealRequest $dto, ?string $ipAddress = null): Appeal
    {
        $status = AppealStatus::tryFrom(strtolower(trim($dto->status)))
            ?? throw new ValidationException(['status' => [ConfessionLang::ERROR_INVALID_TARGET->value]]);
        $appeal = $this->appeals->findById($dto->id)
            ?? throw new NotFoundException(LangKey::ERROR_NOT_FOUND);

        $appeal->set(ConfessionColumn::STATUS, $status->value);
        $saved = $this->appeals->save($appeal);
        $this->settings->flushViewCache();
        $this->audit?->record(SecurityEvent::EXTENSION_ACTION, $this->auth?->currentUser()?->id(), [
            'action' => 'appeal.resolve', 'appeal_id' => $saved->id(), 'tracking_code' => $saved->trackingCode(), 'status' => $status->value,
        ], $ipAddress);

        return $saved;
    }

    public function updateSetting(UpdateConfessionSettingRequest $dto, ?string $ipAddress = null): Setting
    {
        $keyName = trim($dto->key_name);
        $locale = $keyName === SettingService::KEY_REQUIRE_APPROVAL
            ? null
            : ($dto->locale !== '' ? Locale::tryFrom(strtolower(trim($dto->locale))) : null);
        $groupKey = trim($dto->group_key) !== '' ? trim($dto->group_key) : 'general';
        $saved = $this->settings->set($keyName, $dto->value_text, $locale, $groupKey);
        $this->audit?->record(SecurityEvent::EXTENSION_ACTION, $this->auth?->currentUser()?->id(), [
            'action' => 'setting.update', 'key_name' => $keyName, 'locale' => $locale !== null ? $locale->value : 'all',
        ], $ipAddress);

        return $saved;
    }

    public function resolveReportTarget(string $targetType, int $targetId): ?array
    {
        if ($targetId <= 0) {
            return null;
        }
        if ($targetType === 'confession') {
            $item = $this->confessions->findById($targetId);

            return $item === null ? null : [
                'exists' => true, 'target_type' => 'confession', 'target_id' => $targetId, 'reference' => $item->serialCode(),
                'excerpt' => $item->excerpt() !== '' ? $item->excerpt() : mb_substr($item->body(), 0, 180), 'status' => $item->status()->value,
            ];
        }
        if ($targetType === 'comment') {
            $item = $this->comments->findById($targetId);

            return $item === null ? null : [
                'exists' => true, 'target_type' => 'comment', 'target_id' => $targetId, 'reference' => '#' . $targetId . ' (' . $item->authorAlias() . ')',
                'excerpt' => mb_substr($item->body(), 0, 180), 'status' => $item->status()->value,
            ];
        }

        return null;
    }

    public function moderateReportTarget(string $targetType, int $targetId, string $action): bool
    {
        if ($targetId <= 0) {
            return false;
        }
        if ($targetType === 'confession' && $this->confessions->findById($targetId) !== null) {
            $status = match ($action) {
                'pending', 'hide' => ConfessionStatus::PENDING->value,
                'remove' => ConfessionStatus::REMOVED->value,
                'publish' => ConfessionStatus::PUBLISHED->value,
                default => '',
            };
            if ($status !== '') {
                $this->moderateConfession(new ModerateConfessionRequest($targetId, $status));

                return true;
            }
        }
        if ($targetType === 'comment' && $this->comments->findById($targetId) !== null) {
            $status = match ($action) {
                'pending', 'hide' => CommentStatus::PENDING->value,
                'remove' => CommentStatus::REJECTED->value,
                'publish' => CommentStatus::PUBLISHED->value,
                default => '',
            };
            if ($status !== '') {
                $this->moderateComment(new ModerateCommentRequest($targetId, $status));

                return true;
            }
        }

        return false;
    }

    public function applyScreenResolution(string $context, array $fields, string $decision, ?int $targetId = null): bool
    {
        $action = $decision === 'rejected' ? 'remove' : ($decision === 'allowed' && !$this->settings->isModerationRequired() ? 'publish' : '');
        if ($action === '') {
            return false;
        }

        if ($context === 'confession.create') {
            $resolvedId = $targetId !== null && $targetId > 0 ? $targetId : null;
            if ($resolvedId === null) {
                $title = is_string($fields['title'] ?? null) ? trim($fields['title']) : '';
                $body = is_string($fields['body'] ?? null) ? trim($fields['body']) : '';
                $resolvedId = ($title !== '' && $body !== '') ? $this->confessions->findLatestPendingByTitleAndBody($title, $body)?->id() : null;
            }

            return $resolvedId !== null ? $this->moderateReportTarget('confession', $resolvedId, $action) : false;
        }

        if ($context === 'comment.create') {
            $resolvedId = $targetId !== null && $targetId > 0 ? $targetId : null;
            if ($resolvedId === null) {
                $body = is_string($fields['body'] ?? null) ? trim($fields['body']) : '';
                $resolvedId = $body !== '' ? $this->comments->findLatestPendingByBody($body)?->id() : null;
            }

            return $resolvedId !== null ? $this->moderateReportTarget('comment', $resolvedId, $action) : false;
        }

        return false;
    }
}
