<?php

declare(strict_types=1);

namespace Extensions\Pagebuilder\Services;

use App\Contracts\AuditLoggerInterface;
use App\Contracts\CacheStoreInterface;
use App\Enums\CacheKey;
use App\Enums\HttpStatus;
use App\Enums\LangKey;
use App\Enums\SecurityEvent;
use App\Exceptions\DatabaseException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use Extensions\Pagebuilder\Entities\Layout;
use Extensions\Pagebuilder\Entities\LayoutVersion;
use Extensions\Pagebuilder\Enums\PagebuilderColumn;
use Extensions\Pagebuilder\Enums\PagebuilderLang;
use Extensions\Pagebuilder\Repositories\LayoutRepository;
use Extensions\Pagebuilder\Repositories\LayoutVersionRepository;
use JsonException;

final readonly class LayoutService
{
    public const string SLOT_REGEX = '/^[a-z0-9._-]{1,64}$/';
    public const string VENDOR_NAMESPACE = 'vendor/pagebuilder';
    public const string SLOT_VERSION_CACHE_PREFIX = 'pb_slot_version:';
    private const int MAX_NOTE_LENGTH = 255;

    public function __construct(
        private LayoutRepository $layouts,
        private LayoutVersionRepository $versions,
        private NodeTreeValidator $validator,
        private CacheStoreInterface $cache,
        private AuditLoggerInterface $auditLogger,
    ) {}

    public function createSlot(string $slot, ?int $userId = null, ?string $ip = null): Layout
    {
        $trimmed = trim($slot);
        if (preg_match(self::SLOT_REGEX, $trimmed) !== 1) {
            throw new ValidationException(['slot' => PagebuilderLang::ERROR_INVALID_SLOT->value]);
        }

        if ($this->layouts->existsBySlot($trimmed)) {
            throw new ValidationException(['slot' => PagebuilderLang::ERROR_SLOT_TAKEN->value]);
        }

        $layout = $this->layouts->save(new Layout([
            PagebuilderColumn::SLOT->value => $trimmed,
            PagebuilderColumn::DRAFT_TREE->value => '[]',
            PagebuilderColumn::PUBLISHED_VERSION_ID->value => null,
            PagebuilderColumn::VERSION->value => 1,
        ]));

        $this->audit('layout.create_slot', [
            'layout_id' => $layout->id() ?? 0,
            'slot' => $layout->slot(),
        ], $userId, $ip);

        return $layout;
    }

    public function seedPublishedSlotIfAbsent(string $slot, array $tree, string $note = ''): void
    {
        $encoded = (string) json_encode($tree, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $existing = $this->layouts->findBySlot($slot);
        if ($existing !== null) {
            if ($existing->version() <= 2 && $existing->draftTree() !== $encoded && $existing->id() !== null) {
                $this->layouts->save($existing->set(PagebuilderColumn::DRAFT_TREE, $encoded));
                $pubId = $existing->publishedVersionId();
                $version = $pubId !== null ? $this->versions->findForLayout($existing->id(), $pubId) : null;
                if ($version !== null) {
                    $this->versions->save($version->set(PagebuilderColumn::TREE, $encoded));
                }
                $this->cache->deleteScoped(CacheKey::VIEW, self::SLOT_VERSION_CACHE_PREFIX . $slot);
            }

            return;
        }
        $layout = $this->layouts->save(new Layout([
            PagebuilderColumn::SLOT->value => $slot,
            PagebuilderColumn::DRAFT_TREE->value => $encoded,
            PagebuilderColumn::PUBLISHED_VERSION_ID->value => null,
            PagebuilderColumn::VERSION->value => 1,
        ]));
        if ($layout->id() === null) {
            return;
        }
        $version = $this->versions->save(new LayoutVersion([
            PagebuilderColumn::LAYOUT_ID->value => $layout->id(),
            PagebuilderColumn::VERSION_NO->value => 1,
            PagebuilderColumn::TREE->value => $encoded,
            PagebuilderColumn::CREATED_BY->value => 0,
            PagebuilderColumn::NOTE->value => $note,
        ]));
        $this->layouts->save($layout->set(PagebuilderColumn::PUBLISHED_VERSION_ID, $version->id()));
        $this->cache->deleteScoped(CacheKey::VIEW, self::SLOT_VERSION_CACHE_PREFIX . $slot);
    }

    public function ensureSlotNode(string $slot, array $node, bool $prepend = false): void
    {
        $existing = $this->layouts->findBySlot($slot);
        if ($existing === null) {
            $this->seedPublishedSlotIfAbsent($slot, [$node], 'Extension widget slot seed');

            return;
        }
        $nodeId = is_string($node['id'] ?? null) ? $node['id'] : '';
        $draftTree = $this->decodeDraftTree($existing);
        $inDraft = false;
        foreach ($draftTree as $item) {
            if (is_array($item) && ($item['id'] ?? null) === $nodeId) {
                $inDraft = true;
                break;
            }
        }
        if (!$inDraft) {
            $draftTree = $prepend ? array_merge([$node], $draftTree) : array_merge($draftTree, [$node]);
            $this->layouts->save($existing->set(PagebuilderColumn::DRAFT_TREE, (string) json_encode($draftTree, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)));
        }
        if ($existing->id() !== null && $existing->publishedVersionId() !== null) {
            $version = $this->versions->findForLayout($existing->id(), $existing->publishedVersionId());
            if ($version !== null) {
                $decoded = json_decode($version->tree(), true, 32);
                $pubTree = is_array($decoded) && array_is_list($decoded) ? $decoded : [];
                $inPub = false;
                foreach ($pubTree as $item) {
                    if (is_array($item) && ($item['id'] ?? null) === $nodeId) {
                        $inPub = true;
                        break;
                    }
                }
                if (!$inPub) {
                    $pubTree = $prepend ? array_merge([$node], $pubTree) : array_merge($pubTree, [$node]);
                    $this->versions->save($version->set(PagebuilderColumn::TREE, (string) json_encode($pubTree, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)));
                }
            }
        }
        $this->cache->deleteScoped(CacheKey::VIEW, self::SLOT_VERSION_CACHE_PREFIX . $slot);
    }

    public function saveDraft(
        int $layoutId,
        array $tree,
        int $expectedVersion,
        ?int $userId = null,
        ?string $ip = null,
    ): Layout {
        $layout = $this->requireLayout($layoutId);
        if ($layout->version() !== $expectedVersion) {
            throw new DatabaseException(LangKey::ERROR_OPTIMISTIC_LOCK, HttpStatus::CONFLICT);
        }

        $normalized = $this->validator->validateAndNormalizeTree($tree);
        $encoded = $this->encodeTree($normalized);

        $layout->set(PagebuilderColumn::DRAFT_TREE, $encoded);
        $saved = $this->layouts->save($layout);

        $this->audit('layout.save_draft', [
            'layout_id' => $layoutId,
            'slot' => $saved->slot(),
            'version' => $saved->version(),
        ], $userId, $ip);

        return $saved;
    }

    public function publish(int $layoutId, string $note, int $userId, ?string $ip = null): LayoutVersion
    {
        $layout = $this->requireLayout($layoutId);
        $normalized = $this->validator->validateAndNormalizeJson($layout->draftTree());
        $encodedTree = $this->encodeTree($normalized);
        $cleanNote = mb_substr(trim($note), 0, self::MAX_NOTE_LENGTH);

        $version = $this->layouts->transaction(function () use ($layout, $layoutId, $encodedTree, $cleanNote, $userId): LayoutVersion {
            $versionNo = $this->versions->nextVersionNumber($layoutId);
            $created = $this->versions->save(new LayoutVersion([
                PagebuilderColumn::LAYOUT_ID->value => $layoutId,
                PagebuilderColumn::VERSION_NO->value => $versionNo,
                PagebuilderColumn::TREE->value => $encodedTree,
                PagebuilderColumn::CREATED_BY->value => $userId,
                PagebuilderColumn::NOTE->value => $cleanNote,
            ]));

            $layout->set(PagebuilderColumn::PUBLISHED_VERSION_ID, $created->id());
            $this->layouts->save($layout);

            return $created;
        });

        if (!$version instanceof LayoutVersion) {
            throw new DatabaseException(LangKey::ERROR_DATABASE_QUERY);
        }

        $this->cache->deleteScoped(CacheKey::VIEW, self::SLOT_VERSION_CACHE_PREFIX . $layout->slot());

        $this->audit('layout.publish', [
            'layout_id' => $layoutId,
            'slot' => $layout->slot(),
            'version_id' => $version->id() ?? 0,
            'version_no' => $version->versionNo(),
        ], $userId, $ip);

        return $version;
    }

    public function rollback(int $layoutId, int $versionId, ?int $userId = null, ?string $ip = null): Layout
    {
        $layout = $this->requireLayout($layoutId);
        $version = $this->versions->findForLayout($layoutId, $versionId);
        if ($version === null) {
            throw new NotFoundException(LangKey::ERROR_NOT_FOUND, ['version' => PagebuilderLang::ERROR_VERSION_NOT_FOUND->value]);
        }

        $saved = $this->layouts->transaction(function () use ($layout, $version): Layout {
            $layout->set(PagebuilderColumn::DRAFT_TREE, $version->tree());

            return $this->layouts->save($layout);
        });

        if (!$saved instanceof Layout) {
            throw new DatabaseException(LangKey::ERROR_DATABASE_QUERY);
        }

        $this->audit('layout.rollback', [
            'layout_id' => $layoutId,
            'slot' => $saved->slot(),
            'version_id' => $versionId,
            'version_no' => $version->versionNo(),
        ], $userId, $ip);

        return $saved;
    }

    public function requireLayout(int $layoutId): Layout
    {
        $layout = $this->layouts->findById($layoutId);
        if ($layout === null || $layout->id() === null) {
            throw new NotFoundException(LangKey::ERROR_NOT_FOUND, ['layout' => PagebuilderLang::ERROR_NOT_FOUND->value]);
        }

        return $layout;
    }

    public function decodeDraftTree(Layout $layout): array
    {
        $decoded = json_decode($layout->draftTree(), true, 32);

        return json_last_error() === JSON_ERROR_NONE && is_array($decoded) && array_is_list($decoded) ? $decoded : [];
    }

    private function encodeTree(array $tree): string
    {
        try {
            return json_encode($tree, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (JsonException $exception) {
            throw new ValidationException(['tree' => PagebuilderLang::ERROR_INVALID_NODE->value], LangKey::ERROR_VALIDATION, $exception);
        }
    }

    private function audit(string $action, array $details, ?int $userId, ?string $ip): void
    {
        $this->auditLogger->record(
            SecurityEvent::EXTENSION_ACTION,
            $userId,
            array_merge(['extension' => self::VENDOR_NAMESPACE, 'action' => $action], $details),
            $ip,
        );
    }
}
