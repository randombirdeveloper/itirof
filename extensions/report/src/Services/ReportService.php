<?php

declare(strict_types=1);

namespace Extensions\Report\Services;

use App\Contracts\HookDispatcherInterface;
use App\Enums\LangKey;
use App\Enums\Locale;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Hooks\HookDispatcher;
use App\Support\Slugger;
use Extensions\Report\DTO\Request\DeleteReportCaseRequest;
use Extensions\Report\DTO\Request\DeleteReportCategoryRequest;
use Extensions\Report\DTO\Request\ResolveReportCaseRequest;
use Extensions\Report\DTO\Request\StoreReportCategoryRequest;
use Extensions\Report\DTO\Request\SubmitReportRequest;
use Extensions\Report\DTO\Request\ToggleReportCategoryRequest;
use Extensions\Report\DTO\Request\UpdateReportCategoryRequest;
use Extensions\Report\DTO\Request\UpdateReportSettingsRequest;
use Extensions\Report\Entities\ReportCase;
use Extensions\Report\Entities\ReportCategory;
use Extensions\Report\Entities\ReportCategoryTranslation;
use Extensions\Report\Entities\ReportEntry;
use Extensions\Report\Enums\ReportCaseStatus;
use Extensions\Report\Enums\ReportColumn;
use Extensions\Report\Enums\ReportRelation;
use Extensions\Report\Repositories\ReportCaseRepository;
use Extensions\Report\Repositories\ReportCategoryRepository;
use Extensions\Report\Repositories\ReportCategoryTranslationRepository;
use Extensions\Report\Repositories\ReportEntryRepository;
use Extensions\Report\Repositories\ReportSettingRepository;

final readonly class ReportService
{
    public function __construct(
        private ReportCategoryRepository $categories = new ReportCategoryRepository(),
        private ReportCategoryTranslationRepository $translations = new ReportCategoryTranslationRepository(),
        private ReportCaseRepository $cases = new ReportCaseRepository(),
        private ReportEntryRepository $entries = new ReportEntryRepository(),
        private ReportSettingRepository $settings = new ReportSettingRepository(),
        private HookDispatcherInterface $hooks = new HookDispatcher(),
        private Slugger $slugger = new Slugger(),
    ) {}

    public function submitReport(SubmitReportRequest $request, Locale $locale, string $reporterHash, ?string $ip = null): array
    {
        $config = $this->getSettings();
        if (!$config['enabled']) {
            throw new ValidationException(['target_id' => ['Report system disabled']], LangKey::ERROR_VALIDATION);
        }
        $category = $this->categories->findById($request->category_id);
        if (!$category instanceof ReportCategory || !$category->isActive()) {
            throw new NotFoundException(LangKey::ERROR_NOT_FOUND);
        }
        $resolved = $this->hooks->filter('report.target.resolve', null, ['target_type' => $request->target_type, 'target_id' => $request->target_id, 'locale' => $locale->value]);
        if (!is_array($resolved) || ($resolved['exists'] ?? false) !== true) {
            throw new NotFoundException(LangKey::ERROR_NOT_FOUND);
        }
        $title = is_string($resolved['title'] ?? null) ? mb_substr($resolved['title'], 0, 220, 'UTF-8') : ($request->target_type . ' #' . $request->target_id);
        $excerpt = is_string($resolved['excerpt'] ?? null) ? $resolved['excerpt'] : '';
        $url = is_string($resolved['url'] ?? null) ? substr($resolved['url'], 0, 255) : '';

        $case = $this->cases->findByTarget($request->target_type, $request->target_id);
        if (!$case instanceof ReportCase) {
            $case = $this->cases->save(new ReportCase([
                ReportColumn::TARGET_TYPE->value => substr($request->target_type, 0, 32), ReportColumn::TARGET_ID->value => $request->target_id,
                ReportColumn::TOP_CATEGORY_ID->value => $request->category_id, ReportColumn::REPORT_COUNT->value => 0,
                ReportColumn::MAX_SEVERITY->value => $category->severity(), ReportColumn::STATUS->value => ReportCaseStatus::OPEN->value,
                ReportColumn::TARGET_TITLE->value => $title, ReportColumn::TARGET_EXCERPT->value => $excerpt,
                ReportColumn::TARGET_URL->value => $url, ReportColumn::VERSION->value => 1,
            ]));
        }

        $caseId = (int) ($case->id() ?? 0);
        if ($this->entries->findByCaseAndReporter($caseId, $reporterHash) instanceof ReportEntry) {
            return ['case_id' => $caseId, 'duplicate' => true, 'report_count' => $case->reportCount()];
        }

        $this->entries->save(new ReportEntry([
            ReportColumn::CASE_ID->value => $caseId, ReportColumn::CATEGORY_ID->value => $request->category_id,
            ReportColumn::REPORTER_HASH->value => substr($reporterHash, 0, 64), ReportColumn::DETAILS->value => mb_substr(trim($request->details), 0, 600, 'UTF-8'),
            ReportColumn::VERSION->value => 1,
        ]));

        $newCount = $case->reportCount() + 1;
        $newSeverity = max($case->maxSeverity(), $category->severity());
        $topCatId = $category->severity() >= $case->maxSeverity() ? $request->category_id : $case->topCategoryId();

        $case->fill([
            ReportColumn::REPORT_COUNT->value => $newCount, ReportColumn::MAX_SEVERITY->value => $newSeverity,
            ReportColumn::TOP_CATEGORY_ID->value => $topCatId, ReportColumn::STATUS->value => ReportCaseStatus::OPEN->value,
            ReportColumn::TARGET_TITLE->value => $title, ReportColumn::TARGET_EXCERPT->value => $excerpt, ReportColumn::TARGET_URL->value => $url,
        ]);
        $this->cases->save($case);

        $autoHidden = false;
        if ($newCount >= $config['auto_hide_threshold']) {
            $res = $this->hooks->filter('report.target.moderate', false, ['target_type' => $request->target_type, 'target_id' => $request->target_id, 'action' => 'pending', 'actor_id' => null, 'ip' => $ip]);
            $autoHidden = $res === true;
        }

        return ['case_id' => $caseId, 'duplicate' => false, 'report_count' => $newCount, 'auto_hidden' => $autoHidden];
    }

    public function resolveCase(ResolveReportCaseRequest $request, ?int $actorId = null, ?string $ip = null): array
    {
        $case = $this->cases->findById($request->case_id) ?? throw new NotFoundException(LangKey::ERROR_NOT_FOUND);
        $action = $request->resolution_action;
        if ($action === 'remove_target' || $action === 'hold_target') {
            $this->hooks->filter('report.target.moderate', false, [
                'target_type' => $case->targetType(), 'target_id' => $case->targetId(),
                'action' => $action === 'remove_target' ? 'remove' : 'pending', 'actor_id' => $actorId, 'ip' => $ip,
            ]);
        }
        $newStatus = $action === 'dismiss' ? ReportCaseStatus::DISMISSED->value : ReportCaseStatus::RESOLVED->value;
        $case->fill([
            ReportColumn::STATUS->value => $newStatus,
            ReportColumn::RESOLUTION_NOTE->value => mb_substr(trim($request->resolution_note), 0, 255, 'UTF-8'),
            ReportColumn::RESOLVED_BY->value => $actorId,
        ]);
        $saved = $this->cases->save($case);

        return ['case_id' => (int) ($saved->id() ?? 0), 'status' => $saved->status()];
    }

    public function deleteCase(DeleteReportCaseRequest $request): bool
    {
        $case = $this->cases->findById($request->case_id) ?? throw new NotFoundException(LangKey::ERROR_NOT_FOUND);
        $caseId = (int) ($case->id() ?? $request->case_id);
        $this->entries->deleteByCaseId($caseId);

        return $this->cases->deleteById($caseId);
    }

    public function storeCategory(StoreReportCategoryRequest $request, Locale $locale): array
    {
        $nameTr = trim($request->name_tr) !== '' ? trim($request->name_tr) : trim($request->name_en);
        $nameEn = trim($request->name_en) !== '' ? trim($request->name_en) : $nameTr;
        if (mb_strlen($nameTr) < 2) {
            throw new ValidationException(['name_tr' => [LangKey::VALIDATION_REQUIRED->value]], LangKey::ERROR_VALIDATION);
        }
        $descTr = trim($request->description_tr) !== '' ? trim($request->description_tr) : trim($request->description_en);
        $descEn = trim($request->description_en) !== '' ? trim($request->description_en) : $descTr;
        $baseSlug = $this->slugger->slugify($nameEn !== '' ? $nameEn : $nameTr);
        $slug = substr($baseSlug !== '' ? $baseSlug : 'report-category', 0, 56);
        $existing = $this->categories->findBySlug($slug) ?? new ReportCategory([ReportColumn::SLUG->value => $slug, ReportColumn::VERSION->value => 1]);
        $existing->fill([ReportColumn::SEVERITY->value => max(1, min(5, $request->severity)), ReportColumn::IS_ACTIVE->value => 1, ReportColumn::SORT_ORDER->value => $request->sort_order]);
        $existing = $this->categories->save($existing);

        $catId = (int) ($existing->id() ?? 0);
        $this->translations->upsert($catId, Locale::TR->value, $nameTr, $descTr);
        $this->translations->upsert($catId, Locale::EN->value, $nameEn, $descEn);

        return $this->formatCategory($this->categories->findById($catId) ?? $existing, $locale);
    }

    public function updateCategory(UpdateReportCategoryRequest $request, Locale $locale): array
    {
        $existing = $this->categories->findById($request->category_id) ?? throw new NotFoundException(LangKey::ERROR_NOT_FOUND);
        $nameTr = trim($request->name_tr) !== '' ? trim($request->name_tr) : trim($request->name_en);
        $nameEn = trim($request->name_en) !== '' ? trim($request->name_en) : $nameTr;
        if (mb_strlen($nameTr) < 2) {
            throw new ValidationException(['name_tr' => [LangKey::VALIDATION_REQUIRED->value]], LangKey::ERROR_VALIDATION);
        }
        $descTr = trim($request->description_tr) !== '' ? trim($request->description_tr) : trim($request->description_en);
        $descEn = trim($request->description_en) !== '' ? trim($request->description_en) : $descTr;
        $sortOrder = $request->sort_order ?? $existing->sortOrder();
        $existing->fill([ReportColumn::SEVERITY->value => max(1, min(5, $request->severity)), ReportColumn::SORT_ORDER->value => $sortOrder]);
        $existing = $this->categories->save($existing);

        $catId = (int) ($existing->id() ?? $request->category_id);
        $this->translations->upsert($catId, Locale::TR->value, $nameTr, $descTr);
        $this->translations->upsert($catId, Locale::EN->value, $nameEn, $descEn);

        return $this->formatCategory($this->categories->findById($catId) ?? $existing, $locale);
    }

    public function toggleCategory(ToggleReportCategoryRequest $request, Locale $locale): array
    {
        $cat = $this->categories->findById($request->category_id) ?? throw new NotFoundException(LangKey::ERROR_NOT_FOUND);
        $cat->fill([ReportColumn::IS_ACTIVE->value => $cat->isActive() ? 0 : 1]);

        return $this->formatCategory($this->categories->save($cat), $locale);
    }

    public function deleteCategory(DeleteReportCategoryRequest $request): void
    {
        $this->translations->deleteByCategoryId($request->category_id);
        $this->categories->deleteById($request->category_id);
    }

    public function getSettings(): array
    {
        $map = $this->settings->getMap();

        return [
            'enabled' => $this->settings->str($map, 'enabled', '1') === '1',
            'auto_hide_threshold' => max(1, min(50, $this->settings->num($map, 'auto_hide_threshold', 3))),
        ];
    }

    public function updateSettings(UpdateReportSettingsRequest $request): array
    {
        $this->settings->upsert('enabled', $request->enabled === 1 ? '1' : '0');
        $this->settings->upsert('auto_hide_threshold', (string) max(1, min(50, $request->auto_hide_threshold)));

        return $this->getSettings();
    }

    public function getActiveCategories(Locale $locale): array
    {
        $items = [];
        foreach ($this->categories->findActiveWithTranslations() as $cat) {
            if ($cat instanceof ReportCategory) {
                $items[] = $this->formatCategory($cat, $locale);
            }
        }

        return $items;
    }

    public function listForAdmin(Locale $locale): array
    {
        $catMap = [];
        $categories = [];
        foreach ($this->categories->findAllWithTranslations() as $cat) {
            if ($cat instanceof ReportCategory) {
                $formatted = $this->formatCategory($cat, $locale);
                $categories[] = $formatted;
                $catMap[(int) ($cat->id() ?? 0)] = $formatted['name'];
            }
        }

        $cases = [];
        foreach ($this->cases->findAllOrdered() as $case) {
            if ($case instanceof ReportCase) {
                $entries = [];
                $relEntries = $case->relation(ReportRelation::ENTRIES);
                foreach (is_iterable($relEntries) ? $relEntries : [] as $entry) {
                    if ($entry instanceof ReportEntry && $entry->details() !== '') {
                        $entries[] = $entry->details();
                    }
                }
                $cases[] = [
                    'id' => (int) ($case->id() ?? 0), 'target_type' => $case->targetType(), 'target_id' => $case->targetId(),
                    'top_category' => $catMap[$case->topCategoryId()] ?? ('#' . $case->topCategoryId()),
                    'report_count' => $case->reportCount(), 'max_severity' => $case->maxSeverity(), 'status' => $case->status(),
                    'target_title' => $case->targetTitle(), 'target_excerpt' => $case->targetExcerpt(), 'target_url' => $case->targetUrl(),
                    'resolution_note' => $case->resolutionNote(), 'notes' => array_slice($entries, 0, 5),
                ];
            }
        }

        return ['cases' => $cases, 'categories' => $categories, 'settings' => $this->getSettings()];
    }

    private function formatCategory(ReportCategory $cat, Locale $locale): array
    {
        $name = $cat->slug();
        $description = $nameTr = $nameEn = $descTr = $descEn = '';
        $relTr = $cat->relation(ReportRelation::TRANSLATIONS);
        foreach (is_iterable($relTr) ? $relTr : [] as $tr) {
            if (!$tr instanceof ReportCategoryTranslation) {
                continue;
            }
            if ($tr->locale() === Locale::TR->value) {
                $nameTr = $tr->name();
                $descTr = $tr->description();
            } elseif ($tr->locale() === Locale::EN->value) {
                $nameEn = $tr->name();
                $descEn = $tr->description();
            }
            if ($tr->locale() === $locale->value || $name === $cat->slug()) {
                $name = $tr->name();
                $description = $tr->description();
            }
        }

        return [
            'id' => (int) ($cat->id() ?? 0), 'slug' => $cat->slug(), 'name' => $name, 'description' => $description,
            'name_tr' => $nameTr !== '' ? $nameTr : $name, 'name_en' => $nameEn !== '' ? $nameEn : $name,
            'description_tr' => $descTr !== '' ? $descTr : $description, 'description_en' => $descEn !== '' ? $descEn : $description,
            'severity' => $cat->severity(), 'is_active' => $cat->isActive(), 'sort_order' => $cat->sortOrder(),
        ];
    }
}
