<?php

declare(strict_types=1);

use App\Contracts\MigrationInterface;
use App\Database\SchemaBuilder;
use App\Database\TableBlueprint;
use Extensions\Socialstudio\Enums\SocialstudioColumn;
use Extensions\Socialstudio\Enums\SocialstudioTable;

return new class implements MigrationInterface {
    public function up(SchemaBuilder $schema): void
    {
        if (!$schema->hasTable(SocialstudioTable::TEMPLATES)) {
            $schema->create(SocialstudioTable::TEMPLATES, static function (TableBlueprint $table): void {
                $table->id();
                $table->string(SocialstudioColumn::SLUG, 64);
                $table->string(SocialstudioColumn::TITLE, 120);
                $table->string(SocialstudioColumn::ASPECT_RATIO, 16);
                $table->string(SocialstudioColumn::GRADIENT_PRESET, 32);
                $table->timestamps();
                $table->unique(SocialstudioColumn::SLUG);
            });
        }

        if (!$schema->hasTable(SocialstudioTable::EXPORTS)) {
            $schema->create(SocialstudioTable::EXPORTS, static function (TableBlueprint $table): void {
                $table->id();
                $table->int(SocialstudioColumn::TARGET_ID, 0);
                $table->string(SocialstudioColumn::ASPECT_RATIO, 16);
                $table->string(SocialstudioColumn::QUOTE_TEXT, 500);
                $table->int(SocialstudioColumn::EXPORT_COUNT, 1);
                $table->timestamps();
                $table->index(SocialstudioColumn::TARGET_ID);
            });
        }
    }

    public function down(SchemaBuilder $schema): void
    {
        $schema->dropIfExists(SocialstudioTable::EXPORTS);
        $schema->dropIfExists(SocialstudioTable::TEMPLATES);
    }
};
