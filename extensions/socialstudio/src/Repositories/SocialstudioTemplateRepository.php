<?php

declare(strict_types=1);

namespace Extensions\Socialstudio\Repositories;

use App\Entities\EntityCollection;
use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\Socialstudio\Entities\SocialstudioTemplate;
use Extensions\Socialstudio\Enums\SocialstudioColumn;

final class SocialstudioTemplateRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return SocialstudioTemplate::class;
    }

    public function findById(int $id): ?SocialstudioTemplate
    {
        $found = $this->query()->find($id);

        return $found instanceof SocialstudioTemplate ? $found : null;
    }

    public function findAllOrdered(): EntityCollection
    {
        return $this->query()
            ->orderBy(SocialstudioColumn::ID, SortDirection::DESC)
            ->findAll();
    }

    public function save(SocialstudioTemplate $template): SocialstudioTemplate
    {
        return $template->save();
    }

    public function deleteTemplate(SocialstudioTemplate $template): void
    {
        $template->forceDelete();
    }
}
