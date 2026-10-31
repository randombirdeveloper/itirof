<?php

declare(strict_types=1);

namespace Extensions\Socialstudio\Seeders;

use App\Contracts\SeederInterface;
use Extensions\Socialstudio\Entities\SocialstudioTemplate;
use Extensions\Socialstudio\Enums\SocialstudioColumn;
use Extensions\Socialstudio\Repositories\SocialstudioTemplateRepository;

final readonly class SocialstudioDatabaseSeeder implements SeederInterface
{
    public function __construct(
        private SocialstudioTemplateRepository $templates = new SocialstudioTemplateRepository(),
    ) {}

    public function run(): void
    {
        if (count($this->templates->findAllOrdered()) > 0) {
            return;
        }

        $this->templates->save(new SocialstudioTemplate([
            SocialstudioColumn::SLUG->value => 'story-crimson',
            SocialstudioColumn::TITLE->value => 'Instagram Story 9:16 Crimson',
            SocialstudioColumn::ASPECT_RATIO->value => '9:16',
            SocialstudioColumn::GRADIENT_PRESET->value => 'crimson',
        ]));
        $this->templates->save(new SocialstudioTemplate([
            SocialstudioColumn::SLUG->value => 'post-ocean',
            SocialstudioColumn::TITLE->value => 'Square Post 1:1 Ocean',
            SocialstudioColumn::ASPECT_RATIO->value => '1:1',
            SocialstudioColumn::GRADIENT_PRESET->value => 'ocean',
        ]));
    }
}
