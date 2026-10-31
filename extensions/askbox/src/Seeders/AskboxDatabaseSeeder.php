<?php

declare(strict_types=1);

namespace Extensions\Askbox\Seeders;

use App\Contracts\SeederInterface;
use Extensions\Askbox\Entities\AskboxAnswer;
use Extensions\Askbox\Entities\AskboxQuestion;
use Extensions\Askbox\Enums\AskboxColumn;
use Extensions\Askbox\Repositories\AskboxAnswerRepository;
use Extensions\Askbox\Repositories\AskboxQuestionRepository;

final readonly class AskboxDatabaseSeeder implements SeederInterface
{
    public function __construct(
        private AskboxQuestionRepository $questions = new AskboxQuestionRepository(),
        private AskboxAnswerRepository $answers = new AskboxAnswerRepository(),
    ) {}

    public function run(): void
    {
        if ($this->questions->findActiveLatest() instanceof AskboxQuestion) {
            return;
        }

        $question = $this->questions->save(new AskboxQuestion([
            AskboxColumn::SLUG->value => 'daily-campus-question-1',
            AskboxColumn::QUESTION_TEXT->value => 'Kampuste unutamadiginiz en guzel ani nedir?',
            AskboxColumn::ANSWER_COUNT->value => 1,
            AskboxColumn::IS_ACTIVE->value => 1,
        ]));

        $qid = (int) ($question->id() ?? 0);
        if ($qid > 0) {
            $this->answers->save(new AskboxAnswer([
                AskboxColumn::QUESTION_ID->value => $qid,
                AskboxColumn::AUTHOR_ALIAS->value => 'GeceKutuphanesi',
                AskboxColumn::ANSWER_TEXT->value => 'Vize haftasi sabahinda kutuphane onunde dagitilan sicak corba ve simit.',
                AskboxColumn::UPVOTE_COUNT->value => 5,
            ]));
        }
    }
}
