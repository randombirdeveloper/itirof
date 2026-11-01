<?php

declare(strict_types=1);

namespace Extensions\Askbox\Services;

use App\Contracts\ContentScreenerInterface;
use App\Contracts\SanitizerInterface;
use App\Contracts\SluggerInterface;
use App\Contracts\TranslatorInterface;
use App\DTO\ContentScreeningSubject;
use App\Enums\LangKey;
use App\Enums\Locale;
use App\Exceptions\NotFoundException;
use App\Support\Sanitizer;
use App\Support\Slugger;
use Extensions\Askbox\DTO\Request\DeleteAskboxQuestionRequest;
use Extensions\Askbox\DTO\Request\StoreAskboxQuestionRequest;
use Extensions\Askbox\DTO\Request\SubmitAskboxAnswerRequest;
use Extensions\Askbox\DTO\Request\ToggleAskboxQuestionRequest;
use Extensions\Askbox\DTO\Request\UpdateAskboxQuestionRequest;
use Extensions\Askbox\Entities\AskboxAnswer;
use Extensions\Askbox\Entities\AskboxQuestion;
use Extensions\Askbox\Enums\AskboxColumn;
use Extensions\Askbox\Repositories\AskboxAnswerRepository;
use Extensions\Askbox\Repositories\AskboxQuestionRepository;

final readonly class AskboxService
{
    public function __construct(
        private AskboxQuestionRepository $questions = new AskboxQuestionRepository(),
        private AskboxAnswerRepository $answers = new AskboxAnswerRepository(),
        private SanitizerInterface $sanitizer = new Sanitizer(),
        private SluggerInterface $slugger = new Slugger(),
        private ?ContentScreenerInterface $screener = null,
        private ?TranslatorInterface $translator = null,
    ) {}

    public function getPublicPageData(): array
    {
        $active = $this->questions->findActiveLatest();
        if (!$active instanceof AskboxQuestion) {
            return ['active_question' => null, 'answers' => []];
        }

        $qid = (int) ($active->id() ?? 0);
        $answerList = [];
        foreach ($this->answers->findForQuestion($qid, 50) as $ans) {
            if ($ans instanceof AskboxAnswer) {
                $answerList[] = [
                    'id' => (int) ($ans->id() ?? 0),
                    'author_alias' => $ans->authorAlias(),
                    'answer_text' => $ans->answerText(),
                    'upvote_count' => $ans->upvoteCount(),
                    'created_at' => $ans->createdAt(),
                ];
            }
        }

        return [
            'active_question' => $this->formatQuestion($active),
            'answers' => $answerList,
        ];
    }

    public function submitAnswer(SubmitAskboxAnswerRequest $request): array
    {
        $question = $this->questions->findById($request->question_id) ?? $this->questions->findActiveLatest();
        if (!$question instanceof AskboxQuestion || !$question->isActive()) {
            throw new NotFoundException(LangKey::ERROR_NOT_FOUND);
        }

        $cleanAlias = $this->sanitizer->cleanText($request->author_alias);
        $cleanAnswer = $this->sanitizer->cleanText($request->answer_text);
        $screening = $this->screener?->screen(new ContentScreeningSubject(
            'askbox.answer',
            ['author_alias' => $cleanAlias, 'answer_text' => $cleanAnswer],
            $this->translator?->locale() ?? Locale::EN,
        ));
        if ($screening !== null) {
            if ($screening->isRejected()) {
                throw new \App\Exceptions\ValidationException(['answer_text' => [LangKey::ERROR_VALIDATION->value]]);
            }
            $cleanAlias = $screening->maskedField('author_alias', $cleanAlias);
            $cleanAnswer = $screening->maskedField('answer_text', $cleanAnswer);
        }

        $qid = (int) ($question->id() ?? 0);
        $saved = $this->answers->save(new AskboxAnswer([
            AskboxColumn::QUESTION_ID->value => $qid,
            AskboxColumn::AUTHOR_ALIAS->value => $cleanAlias,
            AskboxColumn::ANSWER_TEXT->value => $cleanAnswer,
            AskboxColumn::UPVOTE_COUNT->value => 1,
        ]));
        $this->questions->incrementAnswerCount($qid);

        return [
            'id' => (int) ($saved->id() ?? 0),
            'question_id' => $qid,
            'author_alias' => $saved->authorAlias(),
            'answer_text' => $saved->answerText(),
        ];
    }

    public function storeQuestion(StoreAskboxQuestionRequest $request): array
    {
        $clean = $this->sanitizer->cleanText($request->question_text);
        $screening = $this->screener?->screen(new ContentScreeningSubject(
            'askbox.question',
            ['question_text' => $clean],
            $this->translator?->locale() ?? Locale::EN,
        ));
        if ($screening !== null) {
            if ($screening->isRejected()) {
                throw new \App\Exceptions\ValidationException(['question_text' => [LangKey::ERROR_VALIDATION->value]]);
            }
            $clean = $screening->maskedField('question_text', $clean);
        }
        $slug = 'ask-' . time() . '-' . $this->slugger->slugify(mb_substr($clean, 0, 50));
        $saved = $this->questions->save(new AskboxQuestion([
            AskboxColumn::SLUG->value => $slug,
            AskboxColumn::QUESTION_TEXT->value => $clean,
            AskboxColumn::ANSWER_COUNT->value => 0,
            AskboxColumn::IS_ACTIVE->value => 1,
        ]));

        return $this->formatQuestion($saved);
    }

    public function toggleQuestion(ToggleAskboxQuestionRequest $request): array
    {
        $question = $this->questions->findById($request->question_id);
        if (!$question instanceof AskboxQuestion) {
            throw new NotFoundException(LangKey::ERROR_NOT_FOUND);
        }
        $question->fill([AskboxColumn::IS_ACTIVE->value => $question->isActive() ? 0 : 1]);

        return $this->formatQuestion($this->questions->save($question));
    }

    public function updateQuestion(UpdateAskboxQuestionRequest $request): array
    {
        $question = $this->questions->findById($request->question_id);
        if (!$question instanceof AskboxQuestion || $question->id() === null) {
            throw new NotFoundException(LangKey::ERROR_NOT_FOUND);
        }
        $question->set(AskboxColumn::QUESTION_TEXT, $this->sanitizer->cleanText($request->question_text));
        $question->set(AskboxColumn::IS_ACTIVE, $request->is_active === 0 ? 0 : 1);

        return $this->formatQuestion($this->questions->save($question));
    }

    public function deleteQuestion(DeleteAskboxQuestionRequest $request): void
    {
        $question = $this->questions->findById($request->question_id);
        if (!$question instanceof AskboxQuestion || $question->id() === null) {
            throw new NotFoundException(LangKey::ERROR_NOT_FOUND);
        }
        $this->answers->deleteByQuestionId((int) $question->id());
        $this->questions->deleteQuestion($question);
    }

    public function listForAdmin(): array
    {
        $items = [];
        foreach ($this->questions->findAllOrdered(30) as $q) {
            if ($q instanceof AskboxQuestion) {
                $items[] = $this->formatQuestion($q);
            }
        }

        return ['questions' => $items];
    }

    private function formatQuestion(AskboxQuestion $question): array
    {
        return [
            'id' => (int) ($question->id() ?? 0),
            'slug' => $question->slug(),
            'question_text' => $question->questionText(),
            'answer_count' => $question->answerCount(),
            'is_active' => $question->isActive(),
            'created_at' => $question->createdAt(),
        ];
    }
}
