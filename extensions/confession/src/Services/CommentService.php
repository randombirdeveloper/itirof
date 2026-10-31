<?php

declare(strict_types=1);

namespace Extensions\Confession\Services;

use App\Contracts\AuditLoggerInterface;
use App\Contracts\ContentScreenerInterface;
use App\Contracts\ErrorHandlerInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SanitizerInterface;
use App\Contracts\TranslatorInterface;
use App\DTO\ContentScreeningSubject;
use App\Enums\LangKey;
use App\Enums\Locale;
use App\Enums\SecurityEvent;
use App\Exceptions\NotFoundException;
use Extensions\Confession\ConfessionProvider;
use Extensions\Confession\DTO\Request\CreateCommentRequest;
use Extensions\Confession\Entities\Comment;
use Extensions\Confession\Entities\Confession;
use Extensions\Confession\Enums\CommentStatus;
use Extensions\Confession\Enums\ConfessionColumn;
use Extensions\Confession\Enums\ConfessionRelation;
use Extensions\Confession\Enums\ConfessionRoute;
use Extensions\Confession\Enums\ConfessionStatus;
use Extensions\Confession\Repositories\CommentRepository;
use Extensions\Confession\Repositories\ConfessionRepository;
use Throwable;

final readonly class CommentService
{
    public function __construct(
        private CommentRepository $comments,
        private ConfessionRepository $confessions,
        private SanitizerInterface $sanitizer,
        private RouterInterface $router,
        private TranslatorInterface $translator,
        private AuditLoggerInterface $audit,
        private ?SettingService $settings = null,
        private ?ErrorHandlerInterface $errorHandler = null,
        private ?ContentScreenerInterface $screener = null,
    ) {}

    public function getThreadForConfession(int $confessionId, string $sort = 'oldest'): array
    {
        $all = $this->comments->findPublishedForConfession($confessionId);
        $roots = [];
        $repliesByParent = [];

        foreach ($all as $comment) {
            if (!$comment instanceof Comment) {
                continue;
            }
            $createdAt = $comment->get(ConfessionColumn::CREATED_AT);
            $rawBody = $comment->body();
            $hasSpoiler = str_contains($rawBody, '[spoiler]') && str_contains($rawBody, '[/spoiler]');
            $cleanDisplay = str_replace(['[spoiler]', '[/spoiler]'], '', $rawBody);
            $data = [
                'id' => $comment->id() ?? 0,
                'parent_id' => $comment->parentId(),
                'author_alias' => $comment->authorAlias(),
                'author_badge' => $comment->authorBadge() ?? '',
                'is_op_reply' => $comment->isOpReply(),
                'body' => $cleanDisplay,
                'is_spoiler' => $hasSpoiler,
                'upvote_count' => $comment->upvoteCount(),
                'created_at' => is_string($createdAt) ? $createdAt : '',
                'replies' => [],
            ];

            $parentId = $comment->parentId();
            if ($parentId !== null && $parentId > 0) {
                $repliesByParent[$parentId][] = $data;
            } else {
                $roots[] = $data;
            }
        }

        foreach ($roots as $idx => $root) {
            $rid = $root['id'];
            $roots[$idx]['replies'] = $repliesByParent[$rid] ?? [];
        }

        if ($sort === 'popular') {
            usort($roots, static fn(array $a, array $b): int => ($b['upvote_count'] <=> $a['upvote_count']) ?: ($b['id'] <=> $a['id']));
        } elseif ($sort === 'latest') {
            usort($roots, static fn(array $a, array $b): int => $b['id'] <=> $a['id']);
        }

        return $roots;
    }

    public function getRecentForSidebar(int $limit = 4, ?Locale $locale = null): array
    {
        $activeLocale = $locale ?? $this->translator->locale();
        $items = [];
        foreach ($this->comments->findRecentPublishedWithConfession($limit) as $comment) {
            if (!$comment instanceof Comment) {
                continue;
            }
            $confession = $comment->relation(ConfessionRelation::CONFESSION);
            $slug = $confession instanceof Confession ? $confession->slug() : '';
            $serial = $confession instanceof Confession ? $confession->serialCode() : '';
            $detailUrl = '#';
            if ($slug !== '') {
                try {
                    $detailUrl = $this->router->url(ConfessionRoute::DETAIL->value, ['slug' => $slug], $activeLocale);
                } catch (Throwable $exception) {
                    $this->errorHandler?->report($exception);
                }
            }

            $rawBody = str_replace(['[spoiler]', '[/spoiler]'], '', $comment->body());
            if (mb_strlen($rawBody) > 95) {
                $cut = mb_substr($rawBody, 0, 95);
                $lastSpace = mb_strrpos($cut, ' ');
                $rawBody = ($lastSpace !== false && $lastSpace > 50 ? mb_substr($cut, 0, $lastSpace) : $cut) . '...';
            }

            $items[] = [
                'id' => $comment->id() ?? 0,
                'author_alias' => $comment->authorAlias(),
                'excerpt' => $rawBody,
                'confession_serial' => $serial,
                'confession_url' => $detailUrl,
            ];
        }

        return $items;
    }

    public function create(int $confessionId, CreateCommentRequest $dto, ?int $userId = null, ?string $ip = null): Comment
    {
        $confession = $this->confessions->findById($confessionId);
        if ($confession === null || !in_array($confession->status(), [ConfessionStatus::PUBLISHED, ConfessionStatus::FEATURED], true)) {
            throw new NotFoundException(LangKey::ERROR_NOT_FOUND);
        }

        $parentId = $dto->parent_id > 0 ? $dto->parent_id : null;
        if ($parentId !== null) {
            $parent = $this->comments->findById($parentId);
            if ($parent === null || $parent->confessionId() !== $confessionId) {
                $parentId = null;
            } elseif ($parent->parentId() !== null && $parent->parentId() > 0) {
                $parentId = $parent->parentId();
            }
        }

        $cleanAlias = $this->sanitizer->cleanText($dto->author_alias);
        $cleanBody = $this->sanitizer->cleanText($dto->body);
        $screening = $this->screener?->screen(new ContentScreeningSubject(
            'comment.create',
            ['body' => $cleanBody, 'author_alias' => $cleanAlias],
            $this->translator->locale(),
            $userId,
        ));
        if ($screening !== null) {
            $cleanBody = $screening->maskedField('body', $cleanBody);
            $cleanAlias = $screening->maskedField('author_alias', $cleanAlias);
        }
        $requiresApproval = ($this->settings?->isModerationRequired() ?? false) || ($screening?->isFlagged() ?? false);
        $initialStatus = $requiresApproval ? CommentStatus::PENDING : CommentStatus::PUBLISHED;
        $expectedOpToken = hash_hmac('sha256', 'cf_op:' . $confessionId, 'itirof-op-token-v1');
        $validOpToken = $dto->op_token !== '' && hash_equals($expectedOpToken, trim($dto->op_token));
        $isOp = $validOpToken || ($userId !== null && $userId > 0 && $dto->is_op_reply > 0);

        $comment = $this->comments->save(new Comment([
            ConfessionColumn::CONFESSION_ID->value => $confessionId,
            ConfessionColumn::PARENT_ID->value => $parentId,
            ConfessionColumn::AUTHOR_ALIAS->value => $cleanAlias,
            ConfessionColumn::AUTHOR_BADGE->value => $isOp ? 'OP' : null,
            ConfessionColumn::IS_OP_REPLY->value => $isOp ? 1 : 0,
            ConfessionColumn::BODY->value => $cleanBody,
            ConfessionColumn::UPVOTE_COUNT->value => 1,
            ConfessionColumn::STATUS->value => $initialStatus->value,
            ConfessionColumn::VERSION->value => 1,
        ]));

        if ($initialStatus === CommentStatus::PUBLISHED) {
            $this->confessions->incrementCommentCount($confessionId, 1);
        }
        $this->settings?->flushViewCache();

        $this->audit->record(
            SecurityEvent::EXTENSION_ACTION,
            $userId,
            [
                'extension' => ConfessionProvider::VENDOR_NAMESPACE,
                'action' => 'comment.create',
                'confession_id' => $confessionId,
                'comment_id' => $comment->id() ?? 0,
            ],
            $ip,
        );

        return $comment;
    }
}
