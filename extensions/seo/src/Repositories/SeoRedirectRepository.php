<?php

declare(strict_types=1);

namespace Extensions\Seo\Repositories;

use App\Repositories\BaseRepository;
use Extensions\Seo\Entities\SeoRedirect;
use Extensions\Seo\Enums\SeoColumn;

final class SeoRedirectRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return SeoRedirect::class;
    }

    public function findActiveRedirect(string $sourcePath): ?SeoRedirect
    {
        $clean = '/' . ltrim($sourcePath, '/');
        $row = $this->query()
            ->where(SeoColumn::SOURCE_PATH, $clean)
            ->where(SeoColumn::IS_ACTIVE, true)
            ->first();

        return $row instanceof SeoRedirect ? $row : null;
    }

    public function incrementHitCount(int $id): void
    {
        $this->query()->where(SeoColumn::ID, $id)->increment(SeoColumn::HIT_COUNT);
    }

    public function findById(int $id): ?SeoRedirect
    {
        $redirect = $this->find($id);

        return $redirect instanceof SeoRedirect ? $redirect : null;
    }

    public function save(SeoRedirect $redirect): SeoRedirect
    {
        $redirect->save();

        return $redirect;
    }

    public function deleteById(int $id): bool
    {
        $redirect = $this->find($id);
        if (!$redirect instanceof SeoRedirect) {
            return false;
        }
        $redirect->delete();

        return true;
    }
}
