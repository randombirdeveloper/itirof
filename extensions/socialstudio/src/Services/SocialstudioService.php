<?php

declare(strict_types=1);

namespace Extensions\Socialstudio\Services;

use App\Contracts\SanitizerInterface;
use App\Contracts\SluggerInterface;
use App\Enums\LangKey;
use App\Exceptions\NotFoundException;
use App\Support\Sanitizer;
use App\Support\Slugger;
use Extensions\Socialstudio\DTO\Request\DeleteSocialstudioTemplateRequest;
use Extensions\Socialstudio\DTO\Request\StoreSocialstudioTemplateRequest;
use Extensions\Socialstudio\DTO\Request\UpdateSocialstudioTemplateRequest;
use Extensions\Socialstudio\Entities\SocialstudioExport;
use Extensions\Socialstudio\Entities\SocialstudioTemplate;
use Extensions\Socialstudio\Enums\SocialstudioColumn;
use Extensions\Socialstudio\Repositories\SocialstudioExportRepository;
use Extensions\Socialstudio\Repositories\SocialstudioTemplateRepository;

final readonly class SocialstudioService
{
    public function __construct(
        private SocialstudioTemplateRepository $templates = new SocialstudioTemplateRepository(),
        private SocialstudioExportRepository $exports = new SocialstudioExportRepository(),
        private SanitizerInterface $sanitizer = new Sanitizer(),
        private SluggerInterface $slugger = new Slugger(),
    ) {}

    public function renderSvgCard(int $targetId, string $ratio = '9:16', string $quote = ''): string
    {
        $cleanRatio = $ratio === '1:1' ? '1:1' : '9:16';
        $height = $cleanRatio === '1:1' ? 1080 : 1920;
        $cleanQuote = $quote !== '' ? $this->sanitizer->cleanText($quote) : 'itirof #' . max(1, $targetId);
        $truncatedQuote = mb_substr($cleanQuote !== '' ? $cleanQuote : 'itirof #' . max(1, $targetId), 0, 240);

        $this->exports->save(new SocialstudioExport([
            SocialstudioColumn::TARGET_ID->value => max(1, $targetId),
            SocialstudioColumn::ASPECT_RATIO->value => $cleanRatio,
            SocialstudioColumn::QUOTE_TEXT->value => $truncatedQuote,
            SocialstudioColumn::EXPORT_COUNT->value => 1,
        ]));

        $safeQuote = htmlspecialchars($truncatedQuote, ENT_QUOTES | ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8');

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1080 ' . $height . '" width="1080" height="' . $height . '">'
            . '<defs><linearGradient id="bg" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#111827"/><stop offset="100%" stop-color="#e11d48"/></linearGradient></defs>'
            . '<rect width="1080" height="' . $height . '" fill="url(#bg)"/>'
            . '<rect x="80" y="160" width="920" height="' . ($height - 320) . '" rx="36" fill="#1f2937" fill-opacity="0.82"/>'
            . '<text x="140" y="280" fill="#fb7185" font-family="Outfit, sans-serif" font-size="42" font-weight="700">itirof #' . max(1, $targetId) . '</text>'
            . '<text x="140" y="420" fill="#f9fafb" font-family="Outfit, sans-serif" font-size="38">' . $safeQuote . '</text>'
            . '</svg>';
    }

    public function storeTemplate(StoreSocialstudioTemplateRequest $request): array
    {
        $title = $this->sanitizer->cleanText($request->title);
        $ratio = $request->aspect_ratio === '1:1' ? '1:1' : '9:16';
        $slug = 'tpl-' . time() . '-' . $this->slugger->slugify(mb_substr($title, 0, 40));
        $saved = $this->templates->save(new SocialstudioTemplate([
            SocialstudioColumn::SLUG->value => $slug,
            SocialstudioColumn::TITLE->value => $title,
            SocialstudioColumn::ASPECT_RATIO->value => $ratio,
            SocialstudioColumn::GRADIENT_PRESET->value => $this->sanitizer->cleanText($request->gradient_preset),
        ]));

        return [
            'id' => (int) ($saved->id() ?? 0),
            'slug' => $saved->slug(),
            'title' => $saved->title(),
            'aspect_ratio' => $saved->aspectRatio(),
            'gradient_preset' => $saved->gradientPreset(),
        ];
    }

    public function updateTemplate(UpdateSocialstudioTemplateRequest $request): array
    {
        $tpl = $this->templates->findById($request->template_id);
        if (!$tpl instanceof SocialstudioTemplate || $tpl->id() === null) {
            throw new NotFoundException(LangKey::ERROR_NOT_FOUND);
        }
        $tpl->set(SocialstudioColumn::TITLE, $this->sanitizer->cleanText($request->title));
        $tpl->set(SocialstudioColumn::ASPECT_RATIO, $request->aspect_ratio === '1:1' ? '1:1' : '9:16');
        $tpl->set(SocialstudioColumn::GRADIENT_PRESET, $this->sanitizer->cleanText($request->gradient_preset));
        $saved = $this->templates->save($tpl);

        return [
            'id' => (int) ($saved->id() ?? 0),
            'slug' => $saved->slug(),
            'title' => $saved->title(),
            'aspect_ratio' => $saved->aspectRatio(),
            'gradient_preset' => $saved->gradientPreset(),
        ];
    }

    public function deleteTemplate(DeleteSocialstudioTemplateRequest $request): void
    {
        $tpl = $this->templates->findById($request->template_id);
        if (!$tpl instanceof SocialstudioTemplate || $tpl->id() === null) {
            throw new NotFoundException(LangKey::ERROR_NOT_FOUND);
        }
        $this->templates->deleteTemplate($tpl);
    }

    public function listForAdmin(): array
    {
        $tpls = [];
        foreach ($this->templates->findAllOrdered() as $t) {
            if ($t instanceof SocialstudioTemplate) {
                $tpls[] = [
                    'id' => (int) ($t->id() ?? 0),
                    'slug' => $t->slug(),
                    'title' => $t->title(),
                    'aspect_ratio' => $t->aspectRatio(),
                    'gradient_preset' => $t->gradientPreset(),
                ];
            }
        }

        $recentExports = [];
        foreach ($this->exports->findRecent(10) as $exp) {
            if ($exp instanceof SocialstudioExport) {
                $recentExports[] = [
                    'id' => (int) ($exp->id() ?? 0),
                    'target_id' => $exp->targetId(),
                    'aspect_ratio' => $exp->aspectRatio(),
                    'quote_text' => $exp->quoteText(),
                ];
            }
        }

        return ['templates' => $tpls, 'exports' => $recentExports];
    }
}
