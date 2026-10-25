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
        $confessionStatus = $statusFilter !== null && $statusFilter !== ''
            ? ConfessionStatus::tryFrom($statusFilter)
            : null;
        $commentStatus = $statusFilter !== null && $statusFilter !== ''
            ? CommentStatus::tryFrom($statusFilter)
            : null;
        $appealStatus = $statusFilter !== null && $statusFilter !== ''
            ? AppealStatus::tryFrom($statusFilter)
            : null;

        $confessionItems = [];
        foreach ($this->confessions->findRecentForAdmin(25, $confessionStatus) as $confession) {
            if (!$confession instanceof Confession) {
                continue;
            }
            $confessionItems[] = [
                'id' => $confession->id() ?? 0,
                'serial_code' => $confession->serialCode(),
                'slug' => $confession->slug(),
                'author_alias' => $confession->authorAlias(),
                'title' => $confession->title() !== '' ? $confession->title() : $confession->excerpt(),
                'status' => $confession->status()->value,
                'status_label' => $this->translator->get($confession->status()->label()),
                'view_count' => $confession->viewCount(),
                'upvote_count' => $confession->upvoteCount(),
                'comment_count' => $confession->commentCount(),
            ];
        }

        $commentItems = [];
        foreach ($this->comments->findRecentForAdmin(25, $commentStatus) as $comment) {
            if (!$comment instanceof Comment) {
                continue;
            }
            $parent = $comment->relation(ConfessionRelation::CONFESSION);
            $commentItems[] = [
                'id' => $comment->id() ?? 0,
                'confession_id' => $comment->confessionId(),
                'confession_serial' => $parent instanceof Confession ? $parent->serialCode() : '',
                'author_alias' => $comment->authorAlias(),
                'body' => $comment->body(),
                'status' => $comment->status()->value,
                'status_label' => $this->translator->get($comment->status()->label()),
            ];
        }

        $appealItems = [];
        foreach ($this->appeals->findRecentForAdmin(25, $appealStatus) as $appeal) {
            if (!$appeal instanceof Appeal) {
                continue;
            }
            $appealItems[] = [
                'id' => $appeal->id() ?? 0,
                'tracking_code' => $appeal->trackingCode(),
                'confession_ref' => $appeal->confessionRef(),
                'reason' => $appeal->reason(),
                'contact_email' => $appeal->contactEmail(),
                'status' => $appeal->status()->value,
                'status_label' => $this->translator->get($appeal->status()->label()),
            ];
        }

        return [
            'confessions' => $confessionItems,
            'comments' => $commentItems,
            'appeals' => $appealItems,
            'settings' => $this->settings->all(),
            'require_approval' => $this->settings->isModerationRequired(),
            'confession_statuses' => array_map(
                fn(ConfessionStatus $s): array => ['value' => $s->value, 'label' => $this->translator->get($s->label())],
                ConfessionStatus::cases(),
            ),
            'comment_statuses' => array_map(
                fn(CommentStatus $s): array => ['value' => $s->value, 'label' => $this->translator->get($s->label())],
                CommentStatus::cases(),
            ),
            'appeal_statuses' => array_map(
                fn(AppealStatus $s): array => ['value' => $s->value, 'label' => $this->translator->get($s->label())],
                AppealStatus::cases(),
            ),
        ];
    }

    public function moderateConfession(ModerateConfessionRequest $dto, ?string $ipAddress = null): Confession
    {
        $status = ConfessionStatus::tryFrom(strtolower(trim($dto->status)));
        if ($status === null) {
            throw new ValidationException(['status' => [ConfessionLang::ERROR_INVALID_TARGET->value]]);
        }

        $confession = $this->confessions->findById($dto->id);
        if ($confession === null) {
            throw new NotFoundException(LangKey::ERROR_NOT_FOUND, ['confession' => ConfessionLang::ERROR_NOT_FOUND->value]);
        }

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

        $this->audit?->record(SecurityEvent::EXTENSION_ACTION, $moderatorId, [
            'action' => 'confession.moderate',
            'confession_id' => $saved->id(),
            'status' => $status->value,
        ], $ipAddress);

        return $saved;
    }

    public function moderateComment(ModerateCommentRequest $dto, ?string $ipAddress = null): Comment
    {
        $status = CommentStatus::tryFrom(strtolower(trim($dto->status)));
        if ($status === null) {
            throw new ValidationException(['status' => [ConfessionLang::ERROR_INVALID_TARGET->value]]);
        }

        $comment = $this->comments->findById($dto->id);
        if ($comment === null) {
            throw new NotFoundException(LangKey::ERROR_NOT_FOUND);
        }

        $comment->set(ConfessionColumn::STATUS, $status->value);
        $saved = $this->comments->save($comment);

        $confession = $this->confessions->findById($saved->confessionId());
        if ($confession !== null) {
            $publishedCount = $this->comments->countPublishedForConfession($saved->confessionId());
            $confession->set(ConfessionColumn::COMMENT_COUNT, $publishedCount);
            $this->confessions->save($confession);
        }

        $this->settings->flushViewCache();
        $moderatorId = $this->auth?->currentUser()?->id();
        $this->audit?->record(SecurityEvent::EXTENSION_ACTION, $moderatorId, [
            'action' => 'comment.moderate',
            'comment_id' => $saved->id(),
            'status' => $status->value,
        ], $ipAddress);

        return $saved;
    }

    public function resolveAppeal(ResolveAppealRequest $dto, ?string $ipAddress = null): Appeal
    {
        $status = AppealStatus::tryFrom(strtolower(trim($dto->status)));
        if ($status === null) {
            throw new ValidationException(['status' => [ConfessionLang::ERROR_INVALID_TARGET->value]]);
        }

        $appeal = $this->appeals->findById($dto->id);
        if ($appeal === null) {
            throw new NotFoundException(LangKey::ERROR_NOT_FOUND);
        }

        $appeal->set(ConfessionColumn::STATUS, $status->value);
        $saved = $this->appeals->save($appeal);
        $this->settings->flushViewCache();

        $moderatorId = $this->auth?->currentUser()?->id();
        $this->audit?->record(SecurityEvent::EXTENSION_ACTION, $moderatorId, [
            'action' => 'appeal.resolve',
            'appeal_id' => $saved->id(),
            'tracking_code' => $saved->trackingCode(),
            'status' => $status->value,
        ], $ipAddress);

        return $saved;
    }

    public function updateSetting(UpdateConfessionSettingRequest $dto, ?string $ipAddress = null): Setting
    {
        $locale = $dto->locale !== '' ? Locale::tryFrom(strtolower(trim($dto->locale))) : null;
        $groupKey = trim($dto->group_key) !== '' ? trim($dto->group_key) : 'general';
        $saved = $this->settings->set(trim($dto->key_name), $dto->value_text, $locale, $groupKey);

        $moderatorId = $this->auth?->currentUser()?->id();
        $this->audit?->record(SecurityEvent::EXTENSION_ACTION, $moderatorId, [
            'action' => 'setting.update',
            'key_name' => trim($dto->key_name),
            'locale' => $locale !== null ? $locale->value : 'all',
        ], $ipAddress);

        return $saved;
    }
}
