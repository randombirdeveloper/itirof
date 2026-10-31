<?php

declare(strict_types=1);

use App\Contracts\MigrationInterface;
use App\Database\SchemaBuilder;
use App\Database\TableBlueprint;
use Extensions\Askbox\Enums\AskboxColumn;
use Extensions\Askbox\Enums\AskboxTable;

return new class implements MigrationInterface {
    public function up(SchemaBuilder $schema): void
    {
        if (!$schema->hasTable(AskboxTable::QUESTIONS)) {
            $schema->create(AskboxTable::QUESTIONS, static function (TableBlueprint $table): void {
                $table->id();
                $table->string(AskboxColumn::SLUG, 120);
                $table->string(AskboxColumn::QUESTION_TEXT, 500);
                $table->int(AskboxColumn::ANSWER_COUNT, 0);
                $table->boolean(AskboxColumn::IS_ACTIVE, true);
                $table->timestamps();
                $table->unique(AskboxColumn::SLUG);
            });
        }

        if (!$schema->hasTable(AskboxTable::ANSWERS)) {
            $schema->create(AskboxTable::ANSWERS, static function (TableBlueprint $table): void {
                $table->id();
                $table->foreignId(AskboxColumn::QUESTION_ID);
                $table->string(AskboxColumn::AUTHOR_ALIAS, 80);
                $table->string(AskboxColumn::ANSWER_TEXT, 1000);
                $table->int(AskboxColumn::UPVOTE_COUNT, 1);
                $table->timestamps();
                $table->index(AskboxColumn::QUESTION_ID);
            });
        }
    }

    public function down(SchemaBuilder $schema): void
    {
        $schema->dropIfExists(AskboxTable::ANSWERS);
        $schema->dropIfExists(AskboxTable::QUESTIONS);
    }
};
