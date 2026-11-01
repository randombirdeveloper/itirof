<?php

declare(strict_types=1);

namespace Extensions\Media\Services;

use App\Config\FileConfig;
use App\Contracts\QueueInterface;
use App\Contracts\UploaderInterface;
use App\Enums\LangKey;
use App\Enums\Locale;
use App\Enums\QueueName;
use App\Exceptions\NotFoundException;
use App\Support\Uploader;
use Extensions\Media\DTO\Request\DeleteMediaItemRequest;
use Extensions\Media\DTO\Request\UpdateMediaMetadataRequest;
use Extensions\Media\DTO\Request\UpdateMediaSettingsRequest;
use Extensions\Media\Entities\MediaItem;
use Extensions\Media\Entities\MediaItemTranslation;
use Extensions\Media\Entities\MediaVariant;
use Extensions\Media\Enums\MediaColumn;
use Extensions\Media\Jobs\GenerateMediaVariantsJob;
use Extensions\Media\Repositories\MediaItemRepository;
use Extensions\Media\Repositories\MediaItemTranslationRepository;
use Extensions\Media\Repositories\MediaSettingRepository;
use Extensions\Media\Repositories\MediaVariantRepository;
use Psr\Http\Message\UploadedFileInterface;

final readonly class MediaService
{
    public function __construct(
        private MediaItemRepository $items = new MediaItemRepository(),
        private MediaItemTranslationRepository $translations = new MediaItemTranslationRepository(),
        private MediaVariantRepository $variants = new MediaVariantRepository(),
        private MediaSettingRepository $settings = new MediaSettingRepository(),
        private UploaderInterface $uploader = new Uploader(),
        private MediaImageProcessor $processor = new MediaImageProcessor(),
        private FileConfig $fileConfig = new FileConfig(),
        private ?QueueInterface $queue = null,
    ) {}

    public function upload(UploadedFileInterface $file, ?int $userId = null, array $meta = []): array
    {
        $map = $this->settings->getMap();
        $maxKb = max(128, min(10240, $this->settings->num($map, 'max_size_kb', 5120)));
        $stripExif = $this->settings->str($map, 'strip_exif', '1') === '1';
        $genVariants = $this->settings->str($map, 'generate_variants', '1') === '1';

        $stored = $this->uploader->store($file, $maxKb * 1024);
        $filename = is_string($stored['filename'] ?? null) ? $stored['filename'] : '';
        $mime = is_string($stored['mime'] ?? null) ? $stored['mime'] : 'application/octet-stream';
        $storedSize = is_int($stored['size'] ?? null) ? $stored['size'] : 0;

        $inspected = $this->processor->inspectAndSanitize($filename, $mime, $stripExif);
        $originalName = substr(trim((string) ($file->getClientFilename() ?? $filename)), 0, 255);

        $item = $this->items->save(new MediaItem([
            MediaColumn::UUID->value => $this->uuidV4(),
            MediaColumn::FILENAME->value => $filename,
            MediaColumn::ORIGINAL_NAME->value => $originalName,
            MediaColumn::MIME_TYPE->value => $mime,
            MediaColumn::SIZE_BYTES->value => is_int($inspected['size'] ?? null) ? $inspected['size'] : $storedSize,
            MediaColumn::WIDTH->value => $inspected['width'] ?? null,
            MediaColumn::HEIGHT->value => $inspected['height'] ?? null,
            MediaColumn::SHA256_HASH->value => is_string($inspected['sha256'] ?? null) ? $inspected['sha256'] : '',
            MediaColumn::UPLOADED_BY->value => $userId,
        ]));

        $itemId = (int) ($item->id() ?? 0);
        if ($itemId > 0) {
            $altEn = is_string($meta['alt_text_en'] ?? null) ? trim($meta['alt_text_en']) : '';
            $altTr = is_string($meta['alt_text_tr'] ?? null) ? trim($meta['alt_text_tr']) : '';
            $capEn = is_string($meta['caption_en'] ?? null) ? trim($meta['caption_en']) : '';
            $capTr = is_string($meta['caption_tr'] ?? null) ? trim($meta['caption_tr']) : '';
            $this->translations->upsert($itemId, Locale::EN->value, $altEn !== '' ? $altEn : $altTr, $capEn !== '' ? $capEn : $capTr);
            $this->translations->upsert($itemId, Locale::TR->value, $altTr !== '' ? $altTr : $altEn, $capTr !== '' ? $capTr : $capEn);

            if ($genVariants && str_starts_with($mime, 'image/')) {
                if ($this->queue !== null) {
                    $this->queue->push(GenerateMediaVariantsJob::JOB_KEY, ['media_item_id' => $itemId], QueueName::MEDIA);
                } else {
                    $this->generateVariantsForItem($itemId);
                }
            }
        }

        return $this->formatItem($item);
    }

    public function generateVariantsForItem(int $itemId): void
    {
        $item = $this->items->findById($itemId);
        if (!$item instanceof MediaItem) {
            return;
        }

        $variants = $this->processor->generateResponsiveVariants($item->filename(), $item->mimeType());
        if ($variants === []) {
            $w = $item->width() ?? 320;
            $h = $item->height() ?? 240;
            $this->variants->upsertVariant($itemId, 'thumb', $item->filename(), $item->mimeType(), min(320, max(1, $w)), min(240, max(1, $h)), $item->sizeBytes());

            return;
        }

        foreach ($variants as $v) {
            if (!is_array($v)) {
                continue;
            }
            $this->variants->upsertVariant(
                $itemId,
                is_string($v['key'] ?? null) ? $v['key'] : '',
                is_string($v['filename'] ?? null) ? $v['filename'] : '',
                is_string($v['mime'] ?? null) ? $v['mime'] : 'image/webp',
                is_int($v['width'] ?? null) ? $v['width'] : 320,
                is_int($v['height'] ?? null) ? $v['height'] : 240,
                is_int($v['size'] ?? null) ? $v['size'] : 0,
            );
        }
    }

    public function updateMetadata(UpdateMediaMetadataRequest $request): array
    {
        $item = $this->items->findById($request->id);
        if (!$item instanceof MediaItem || $item->id() === null) {
            throw new NotFoundException(LangKey::ERROR_NOT_FOUND);
        }
        $itemId = (int) $item->id();
        $altEn = trim($request->alt_text_en);
        $altTr = trim($request->alt_text_tr);
        $capEn = trim($request->caption_en);
        $capTr = trim($request->caption_tr);
        $this->translations->upsert($itemId, Locale::EN->value, $altEn !== '' ? $altEn : $altTr, $capEn !== '' ? $capEn : $capTr);
        $this->translations->upsert($itemId, Locale::TR->value, $altTr !== '' ? $altTr : $altEn, $capTr !== '' ? $capTr : $capEn);

        return $this->formatItem($item);
    }

    public function delete(DeleteMediaItemRequest $request): void
    {
        $item = $this->items->findById($request->id);
        if (!$item instanceof MediaItem || $item->id() === null) {
            throw new NotFoundException(LangKey::ERROR_NOT_FOUND);
        }
        $itemId = (int) $item->id();
        foreach ($this->variants->findByItem($itemId) as $variant) {
            if ($variant instanceof MediaVariant && $variant->filename() !== '') {
                $variantPath = $this->fileConfig->path(FileConfig::UPLOAD_DIR, $variant->filename());
                if (is_file($variantPath)) {
                    unlink($variantPath);
                }
            }
        }
        $fullPath = $this->fileConfig->path(FileConfig::UPLOAD_DIR, $item->filename());
        if (is_file($fullPath)) {
            unlink($fullPath);
        }
        $this->variants->deleteByItemId($itemId);
        $this->translations->deleteByItemId($itemId);
        $this->items->deleteById($itemId);
    }

    public function getSettings(): array
    {
        $map = $this->settings->getMap();

        return [
            'max_size_kb' => max(128, min(10240, $this->settings->num($map, 'max_size_kb', 5120))),
            'strip_exif' => $this->settings->str($map, 'strip_exif', '1') === '1',
            'generate_variants' => $this->settings->str($map, 'generate_variants', '1') === '1',
        ];
    }

    public function updateSettings(UpdateMediaSettingsRequest $request): array
    {
        $this->settings->upsert('max_size_kb', (string) max(128, min(10240, $request->max_size_kb)));
        $this->settings->upsert('strip_exif', $request->strip_exif === 1 ? '1' : '0');
        $this->settings->upsert('generate_variants', $request->generate_variants === 1 ? '1' : '0');

        return $this->getSettings();
    }

    public function listForAdmin(): array
    {
        $collection = $this->items->findAllOrdered(60);
        $itemIds = [];
        foreach ($collection as $item) {
            if ($item instanceof MediaItem && $item->id() !== null) {
                $itemIds[] = (int) $item->id();
            }
        }

        $translationsByItem = [];
        foreach ($this->translations->findByItemIds($itemIds) as $tr) {
            if ($tr instanceof MediaItemTranslation) {
                $translationsByItem[$tr->mediaItemId()][$tr->locale()] = [
                    'alt' => $tr->altText(),
                    'caption' => $tr->caption(),
                ];
            }
        }

        $variantsByItem = [];
        foreach ($this->variants->findByItemIds($itemIds) as $v) {
            if ($v instanceof MediaVariant) {
                $variantsByItem[$v->mediaItemId()][] = $v->variantKey();
            }
        }

        $rows = [];
        foreach ($collection as $item) {
            if ($item instanceof MediaItem) {
                $id = (int) ($item->id() ?? 0);
                $rows[] = $this->formatItem(
                    $item,
                    $translationsByItem[$id] ?? null,
                    $variantsByItem[$id] ?? null,
                );
            }
        }

        return [
            'items' => $rows,
            'settings' => $this->getSettings(),
        ];
    }

    private function formatItem(MediaItem $item, ?array $preloadedTranslations = null, ?array $preloadedVariants = null): array
    {
        $id = (int) ($item->id() ?? 0);
        $transMap = ['en' => ['alt' => '', 'caption' => ''], 'tr' => ['alt' => '', 'caption' => '']];
        if ($preloadedTranslations !== null) {
            foreach ($preloadedTranslations as $loc => $vals) {
                if (is_string($loc) && is_array($vals)) {
                    $transMap[$loc] = [
                        'alt' => is_string($vals['alt'] ?? null) ? $vals['alt'] : '',
                        'caption' => is_string($vals['caption'] ?? null) ? $vals['caption'] : '',
                    ];
                }
            }
        } elseif ($id > 0) {
            foreach ($this->translations->findByItem($id) as $tr) {
                if ($tr instanceof MediaItemTranslation) {
                    $transMap[$tr->locale()] = ['alt' => $tr->altText(), 'caption' => $tr->caption()];
                }
            }
        }
        $variantKeys = [];
        if ($preloadedVariants !== null) {
            $variantKeys = $preloadedVariants;
        } elseif ($id > 0) {
            foreach ($this->variants->findByItem($id) as $v) {
                if ($v instanceof MediaVariant) {
                    $variantKeys[] = $v->variantKey();
                }
            }
        }

        return [
            'id' => $id,
            'uuid' => $item->uuid(),
            'filename' => $item->filename(),
            'original_name' => $item->originalName(),
            'mime_type' => $item->mimeType(),
            'size_bytes' => $item->sizeBytes(),
            'width' => $item->width(),
            'height' => $item->height(),
            'sha256_hash' => $item->sha256Hash(),
            'alt_text_en' => $transMap['en']['alt'] ?? '',
            'caption_en' => $transMap['en']['caption'] ?? '',
            'alt_text_tr' => $transMap['tr']['alt'] ?? '',
            'caption_tr' => $transMap['tr']['caption'] ?? '',
            'variants' => $variantKeys,
        ];
    }

    private function uuidV4(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}
