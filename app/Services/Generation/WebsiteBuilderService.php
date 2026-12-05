<?php

namespace App\Services\Generation;

use App\Models\BusinessFact;
use App\Models\GenerationRun;
use App\Models\Website;
use App\Models\WebsiteSection;
use App\Models\WebsiteSource;
use App\Services\AI\GeminiService;
use App\Services\Design\SectionLibrary;
use App\Services\Design\ThemeRegistry;
use App\Services\Media\ImageProviderService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class WebsiteBuilderService
{
    public const TEMPLATES = []; // Kept for backward reference; prefer ThemeRegistry::all().

    public function __construct(
        protected GeminiService $gemini,
        protected ?ImageProviderService $imageProvider = null,
    ) {}

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function templates(): array
    {
        return ThemeRegistry::all();
    }

    /**
     * @return array<int, string>
     */
    public static function allowedSectionTypes(): array
    {
        return SectionLibrary::allowedTypes();
    }

    public function generateFromVerifiedFacts(Website $website, ?string $template = null): GenerationRun
    {
        if (! $this->gemini->isConfigured()) {
            throw new RuntimeException('GEMINI_API_KEY is missing in .env. Add your Google Gemini API key before running AI Website Generation.');
        }

        $themes = ThemeRegistry::all();
        $recommendedTheme = ThemeRegistry::recommendForCategory($website->category);

        if ($template === 'auto') {
            $selectedTemplate = $recommendedTheme;
        } elseif (array_key_exists((string) $template, $themes)) {
            $selectedTemplate = (string) $template;
        } elseif (array_key_exists((string) $website->template, $themes)) {
            $selectedTemplate = (string) $website->template;
        } else {
            $selectedTemplate = $recommendedTheme;
        }

        $verifiedFacts = $website->facts()
            ->where('verification_status', BusinessFact::STATUS_VERIFIED)
            ->whereNotNull('value')
            ->get();

        if ($verifiedFacts->isEmpty()) {
            throw new RuntimeException('No verified business facts found. Please confirm at least your business basics in Source Verification first.');
        }

        $previousStatus = $website->sections()->exists()
            ? ($website->isPublished() ? Website::STATUS_PUBLISHED : Website::STATUS_READY)
            : Website::STATUS_VERIFYING;

        $nextVersion = ((int) $website->generation_version) + 1;

        $website->update([
            'status' => Website::STATUS_GENERATING,
            'template' => $selectedTemplate,
        ]);

        $run = GenerationRun::create([
            'website_id' => $website->id,
            'status' => 'running',
            'template' => $selectedTemplate,
            'version' => $nextVersion,
            'progress_percentage' => 0,
            'current_step' => 'Crafting tailored content & layout via Google Gemini',
            'steps_log' => [
                ['label' => 'Verified '.$verifiedFacts->count().' confirmed business facts', 'status' => 'done'],
                ['label' => 'Designing '.$themes[$selectedTemplate]['label'].' layout for '.$website->category, 'status' => 'running'],
            ],
            'started_at' => now(),
        ]);

        try {
            $factsByKey = $verifiedFacts->keyBy('fact_key');
            $factsPayload = $verifiedFacts->map(fn (BusinessFact $f) => [
                'key' => $f->fact_key,
                'label' => $f->label,
                'value' => $f->value,
                'source' => $f->source_reference,
            ])->values()->all();

            $media = ($this->imageProvider ?? app(ImageProviderService::class))->resolveForWebsite($website);
            $ownerPhotoUrls = array_column($media['owner_photos'], 'url');
            $stockPhotoUrls = array_column($media['stock_photos'], 'url');
            $allowedPhotoUrls = array_values(array_unique(array_merge($ownerPhotoUrls, $stockPhotoUrls)));

            $categoryGuidance = $this->categoryGuidance($website->category);
            $sectionTypesCsv = implode('", "', SectionLibrary::allowedTypes());

            $system = <<<PROMPT
You are a senior SaaS UI/UX designer and conversion copywriter for Buildora AI.
Your goal is to design a distinct, editorial-quality business website tailored specifically to the business's category and verified facts.

CRITICAL FACTUAL RULE:
- Write compelling, persuasive marketing copy, strong headlines, clear descriptions, and meaningful CTAs grounded STRICTLY in "verified_facts".
- NEVER invent business awards, years of experience, customer counts, testimonials, reviews, ratings, certifications, product prices, phone numbers, emails, physical addresses, opening hours, or unconfirmed services.
- Never include "testimonials", "statistics", "special_offers", "founder_leadership", or "partners_brands" unless verified facts explicitly support them.
- Only include "location" if a verified "address" fact exists.
- Only include "opening_hours" if a verified "opening_hours" fact exists.
- Only include "gallery" if "owner_photo_urls" or "stock_photo_urls" is non-empty.
- Never output raw HTML or <script> tags.

DESIGN QUALITY & CONTENT RICHNESS RULES:
- Select 7 to 9 high-impact, non-repetitive sections suited to the category (vary layouts across sections: "asymmetric", "split", "centered", "grid", "list", "editorial"; vary backgrounds: "default", "muted", "surface", "dark", "accent_tint").
- Choose from these supported section_type values ONLY: "{$sectionTypesCsv}".
- Include a "header", a compelling "hero", category-tailored body/offering sections (with 3 to 6 structured "items" cards extracted cleanly from the confirmed description/facts), "about" or "why_choose_us", "how_it_works" or "faq" (with 3 helpful verified-only Q&As), "social_links" (when social URLs exist in verified facts), "contact_form" (or "contact"), "cta", and "footer".
- NEVER paste the exact same sentence verbatim across header, hero, and about; craft distinct editorial headings, subheadings, and scannable paragraphs for each section while staying 100% faithful to verified facts.

Return valid JSON:
{
  "tagline": string|null,
  "seo_description": string|null,
  "recommended_theme": "modern_minimal"|"premium_luxury"|"professional_corporate"|"creative_bold"|"elegant_editorial"|"vibrant_commerce"|null,
  "sections": [
    {
      "section_type": string,
      "title": string,
      "source_fact_keys": [string],
      "settings": {
        "layout": "asymmetric"|"split"|"centered"|"grid"|"list"|"editorial",
        "background": "default"|"muted"|"surface"|"dark"|"accent_tint",
        "text_align": "left"|"center"|"right"
      },
      "content": {
        "heading": string,
        "subheading": string|null,
        "body": string|null,
        "cta_label": string|null,
        "image_url": string|null,
        "images": [string],
        "items": [{"title": string, "description": string|null, "price": string|null}]
      }
    }
  ]
}
PROMPT;

            $userPrompt = json_encode([
                'business_name' => $website->business_name,
                'city' => $website->city,
                'category' => $website->category,
                'selected_theme' => $selectedTemplate,
                'theme_aesthetic' => $themes[$selectedTemplate]['description'],
                'category_guidance' => $categoryGuidance,
                'verified_facts' => $factsPayload,
                'owner_photo_urls' => $ownerPhotoUrls,
                'stock_photo_urls' => $stockPhotoUrls,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

            $result = $this->gemini->generateJson($system, $userPrompt);

            if ($template === 'auto' && ! empty($result['recommended_theme']) && array_key_exists($result['recommended_theme'], $themes)) {
                $selectedTemplate = (string) $result['recommended_theme'];
            }

            $validatedSections = $this->validateAndSanitizeSections(
                $result['sections'] ?? null,
                $website,
                $factsByKey,
                $allowedPhotoUrls,
                $stockPhotoUrls
            );

            if (empty($validatedSections)) {
                throw new RuntimeException('Gemini response contained no valid supported website sections.');
            }

            DB::transaction(function () use ($website, $result, $validatedSections, $selectedTemplate, $nextVersion, $previousStatus) {
                $website->sections()->delete();

                foreach ($validatedSections as $index => $sec) {
                    WebsiteSection::create([
                        'website_id' => $website->id,
                        'section_type' => $sec['section_type'],
                        'title' => $sec['title'],
                        'content' => $sec['content'],
                        'settings' => $sec['settings'],
                        'source_fact_keys' => $sec['source_fact_keys'],
                        'sort_order' => $index + 1,
                        'is_visible' => $sec['is_visible'],
                        'version' => $nextVersion,
                        'last_generated_at' => now(),
                    ]);
                }

                $cleanTagline = $this->sanitizeText($result['tagline'] ?? null, 200);
                $cleanSeoDesc = $this->sanitizeText($result['seo_description'] ?? null, 160);
                $siteSettings = is_array($website->site_settings) ? $website->site_settings : [];
                if ($cleanSeoDesc !== '' && empty($siteSettings['seo_description'])) {
                    $siteSettings['seo_description'] = $cleanSeoDesc;
                }

                $website->update([
                    'tagline' => $cleanTagline !== '' ? $cleanTagline : $website->tagline,
                    'template' => $selectedTemplate,
                    'site_settings' => $siteSettings,
                    'generation_version' => $nextVersion,
                    'last_generated_at' => now(),
                    'status' => $previousStatus === Website::STATUS_PUBLISHED
                        ? Website::STATUS_PUBLISHED
                        : Website::STATUS_READY,
                ]);
            });

            $run->update([
                'status' => 'completed',
                'template' => $selectedTemplate,
                'progress_percentage' => 100,
                'current_step' => 'Generated '.count($validatedSections).' editorial sections (v'.$nextVersion.')',
                'steps_log' => [
                    ['label' => 'Verified '.$verifiedFacts->count().' confirmed business facts', 'status' => 'done'],
                    ['label' => 'Validated '.count($validatedSections).' sections for '.$themes[$selectedTemplate]['label'], 'status' => 'done'],
                    ['label' => 'Saved to MySQL (Version '.$nextVersion.')', 'status' => 'done'],
                ],
                'completed_at' => now(),
            ]);

            return $run->fresh();
        } catch (Throwable $e) {
            $website->update(['status' => $previousStatus]);

            $run->update([
                'status' => 'failed',
                'progress_percentage' => 0,
                'current_step' => 'Generation failed',
                'error_message' => $e->getMessage(),
                'completed_at' => now(),
            ]);

            throw $e;
        }
    }

    /**
     * Generate an AI proposal for a newly added section without overwriting manual placeholder content.
     */
    public function proposeNewSectionWithAi(Website $website, string $sectionType, ?string $instruction = null): WebsiteSection
    {
        $normalized = SectionLibrary::normalizeType($sectionType);
        if (! $normalized) {
            throw new RuntimeException("Unsupported section type: {$sectionType}");
        }

        $verifiedFacts = $website->facts()
            ->where('verification_status', BusinessFact::STATUS_VERIFIED)
            ->whereNotNull('value')
            ->get();

        $factsByKey = $verifiedFacts->keyBy('fact_key');
        $ownerPhotoUrls = $website->sources()
            ->where('website_id', $website->id)
            ->where('type', WebsiteSource::TYPE_PHOTO)
            ->get()
            ->map(fn (WebsiteSource $s) => $s->publicFileUrl())
            ->filter()
            ->values()
            ->all();

        $nextOrder = ((int) $website->sections()->max('sort_order')) + 1;
        $defaultContent = SectionLibrary::defaultContentFor($normalized, $website, $factsByKey, $ownerPhotoUrls);
        $meta = SectionLibrary::definitions()[$normalized];

        $section = $website->sections()->create([
            'section_type' => $normalized,
            'title' => $meta['label'],
            'content' => $defaultContent,
            'settings' => [
                'layout' => SectionLibrary::defaultLayout($normalized),
                'background' => 'default',
                'text_align' => 'left',
            ],
            'sort_order' => $nextOrder,
            'is_visible' => true,
            'version' => 1,
        ]);

        return $this->proposeSectionRegeneration(
            $section,
            $instruction ?: "Create engaging {$meta['label']} content tailored to {$website->category} using verified business facts only."
        );
    }

    public function proposeSectionRegeneration(WebsiteSection $section, ?string $instruction = null): WebsiteSection
    {
        if (! $this->gemini->isConfigured()) {
            throw new RuntimeException('GEMINI_API_KEY is not configured in .env.');
        }

        $website = $section->website;
        $verifiedFacts = $website->facts()
            ->where('verification_status', BusinessFact::STATUS_VERIFIED)
            ->whereNotNull('value')
            ->get();

        $factsByKey = $verifiedFacts->keyBy('fact_key');
        $media = ($this->imageProvider ?? app(ImageProviderService::class))->resolveForWebsite($website);
        $ownerPhotoUrls = array_column($media['owner_photos'], 'url');
        $stockPhotoUrls = array_column($media['stock_photos'], 'url');
        $allowedPhotoUrls = array_values(array_unique(array_merge($ownerPhotoUrls, $stockPhotoUrls)));

        $system = <<<'PROMPT'
You generate or regenerate a single website section for Buildora AI.
CRITICAL GOLDEN RULE: NEVER INVENT BUSINESS FACTS.
Only use the verified facts provided. Never invent phone numbers, emails, addresses, prices, hours, awards, years in business, customer counts, testimonials, ratings, or HTML/scripts.
Write engaging, polished, category-appropriate marketing copy based on the verified facts.
Return valid JSON:
{
  "title": string,
  "settings": {
    "layout": "asymmetric"|"split"|"centered"|"grid"|"list"|"editorial",
    "background": "default"|"muted"|"surface"|"dark"|"accent_tint",
    "text_align": "left"|"center"|"right"
  },
  "content": {
    "heading": string,
    "subheading": string|null,
    "body": string|null,
    "cta_label": string|null,
    "items": [{"title": string, "description": string|null, "price": string|null}]
  }
}
PROMPT;

        $prompt = json_encode([
            'business_name' => $website->business_name,
            'city' => $website->city,
            'category' => $website->category,
            'section_type' => $section->section_type,
            'current_title' => $section->title,
            'current_content' => $section->content,
            'current_settings' => $section->settings,
            'owner_instruction' => $instruction ?: 'Write compelling, clear, category-tailored copy while staying strictly faithful to verified facts.',
            'verified_facts' => $verifiedFacts->map(fn ($f) => ['key' => $f->fact_key, 'label' => $f->label, 'value' => $f->value])->values()->all(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

        $result = $this->gemini->generateJson($system, $prompt);

        if (! is_array($result['content'] ?? null)) {
            throw new RuntimeException('Gemini returned an invalid section structure (missing "content"). Original section preserved.');
        }

        $rawContent = $result['content'];

        $textParts = [
            (string) ($rawContent['heading'] ?? ''),
            (string) ($rawContent['subheading'] ?? ''),
            (string) ($rawContent['body'] ?? ''),
        ];
        if (is_array($rawContent['items'] ?? null)) {
            foreach ($rawContent['items'] as $it) {
                if (is_array($it)) {
                    $textParts[] = (string) ($it['title'] ?? '');
                    $textParts[] = (string) ($it['description'] ?? '');
                    $textParts[] = (string) ($it['price'] ?? '');
                }
            }
        }
        $combinedText = implode(' ', array_filter($textParts));

        if (! $factsByKey->has('phone') && preg_match('/\+?\d[\d\s\-\(\)]{7,14}\d/', $combinedText)) {
            throw new RuntimeException('AI proposal included an unverified phone number and was rejected. Original section preserved.');
        }
        if (! $factsByKey->has('email') && preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $combinedText)) {
            throw new RuntimeException('AI proposal included an unverified email address and was rejected. Original section preserved.');
        }
        if (! ($factsByKey->has('pricing') || $factsByKey->has('products')) && preg_match('/(\$|€|£|₹)\s*\d+/', $combinedText)) {
            throw new RuntimeException('AI proposal included unverified pricing and was rejected. Original section preserved.');
        }

        $mergedContent = array_merge($section->content ?? [], $rawContent);
        $mergedSettings = array_merge(
            is_array($section->settings) ? $section->settings : [],
            is_array($result['settings'] ?? null) ? $result['settings'] : []
        );

        $validated = $this->validateAndSanitizeSections([[
            'section_type' => $section->section_type,
            'title' => (string) ($result['title'] ?? $section->title),
            'source_fact_keys' => $section->source_fact_keys ?? [],
            'settings' => $mergedSettings,
            'content' => $mergedContent,
        ]], $website, $factsByKey, $allowedPhotoUrls, $stockPhotoUrls, true);

        if (empty($validated)) {
            throw new RuntimeException('AI proposal did not pass factual validation for this section type. Original section preserved.');
        }

        $section->update([
            'pending_ai_content' => [
                'title' => $validated[0]['title'],
                'content' => $validated[0]['content'],
                'settings' => $validated[0]['settings'],
                'instruction' => $instruction,
                'generated_at' => now()->toIso8601String(),
            ],
        ]);

        return $section->fresh();
    }

    public function acceptSectionProposal(WebsiteSection $section): WebsiteSection
    {
        if (! $section->hasPendingProposal()) {
            throw new RuntimeException('No pending AI proposal found for this section.');
        }

        $proposal = $section->pending_ai_content;
        $existingContent = $section->content ?? [];
        $proposedContent = is_array($proposal['content'] ?? null) ? $proposal['content'] : [];

        if (! empty($existingContent['image_url']) && empty($proposedContent['image_url'])) {
            $proposedContent['image_url'] = $existingContent['image_url'];
        }
        if (! empty($existingContent['images']) && empty($proposedContent['images'])) {
            $proposedContent['images'] = $existingContent['images'];
        }

        $updateData = [
            'previous_content' => [
                'title' => $section->title,
                'content' => $section->content,
                'settings' => $section->settings,
                'version' => $section->version,
            ],
            'title' => (string) ($proposal['title'] ?? $section->title),
            'content' => $proposedContent,
            'pending_ai_content' => null,
            'version' => ((int) $section->version) + 1,
            'last_generated_at' => now(),
        ];

        if (is_array($proposal['settings'] ?? null)) {
            $updateData['settings'] = array_merge(
                is_array($section->settings) ? $section->settings : [],
                $proposal['settings']
            );
        }

        $section->update($updateData);

        return $section->fresh();
    }

    public function rejectSectionProposal(WebsiteSection $section): WebsiteSection
    {
        $section->update([
            'pending_ai_content' => null,
        ]);

        return $section->fresh();
    }

    public function regenerateSection(WebsiteSection $section, ?string $instruction = null): WebsiteSection
    {
        return $this->proposeSectionRegeneration($section, $instruction);
    }

    /**
     * Validate, normalize, and sanitize AI-returned sections against confirmed facts.
     *
     * @param  mixed  $rawSections
     * @param  Collection<string, BusinessFact>  $factsByKey
     * @param  array<int, string>  $allowedPhotoUrls
     * @param  array<int, string>  $stockPhotoUrls
     * @return array<int, array<string, mixed>>
     */
    protected function validateAndSanitizeSections(
        mixed $rawSections,
        Website $website,
        Collection $factsByKey,
        array $allowedPhotoUrls,
        array $stockPhotoUrls = [],
        bool $isSingleRegeneration = false
    ): array {
        if (! is_array($rawSections) || empty($rawSections)) {
            throw new RuntimeException('Gemini returned a malformed or empty "sections" payload.');
        }

        $hasAddress = $factsByKey->has('address');
        $hasHours = $factsByKey->has('opening_hours');
        $hasPricingOrProducts = $factsByKey->has('pricing') || $factsByKey->has('products');

        $cleanSections = [];

        foreach ($rawSections as $index => $raw) {
            if (! is_array($raw)) {
                continue;
            }

            $type = SectionLibrary::normalizeType((string) ($raw['section_type'] ?? ''));
            if ($type === null) {
                continue;
            }

            if (! $isSingleRegeneration) {
                if ($type === 'location' && ! $hasAddress) {
                    continue;
                }
                if ($type === 'opening_hours' && ! $hasHours) {
                    continue;
                }
                if ($type === 'gallery' && empty($allowedPhotoUrls)) {
                    continue;
                }
                if (in_array($type, ['testimonials', 'statistics', 'special_offers', 'founder_leadership', 'partners_brands'], true) && ! $factsByKey->has($type)) {
                    continue;
                }
            }

            $rawContent = is_array($raw['content'] ?? null) ? $raw['content'] : [];
            $title = $this->sanitizeText($raw['title'] ?? (SectionLibrary::definitions()[$type]['label'] ?? ucfirst($type)), 120);
            $heading = $this->sanitizeText($rawContent['heading'] ?? '', 200);
            $subheading = $this->sanitizeText($rawContent['subheading'] ?? '', 350);
            $body = $this->sanitizeText($rawContent['body'] ?? '', 4000);
            $ctaLabel = $this->sanitizeText($rawContent['cta_label'] ?? '', 80);

            $items = [];
            if (is_array($rawContent['items'] ?? null)) {
                foreach ($rawContent['items'] as $item) {
                    if (! is_array($item)) {
                        continue;
                    }
                    $itemTitle = $this->sanitizeText($item['title'] ?? '', 150);
                    $itemDesc = $this->sanitizeText($item['description'] ?? '', 500);
                    $itemPrice = $hasPricingOrProducts ? $this->sanitizeText($item['price'] ?? '', 60) : '';

                    if ($itemTitle !== '') {
                        $items[] = [
                            'title' => $itemTitle,
                            'description' => $itemDesc !== '' ? $itemDesc : null,
                            'price' => $itemPrice !== '' ? $itemPrice : null,
                        ];
                    }
                }
            }

            if ($type === 'products_pricing' && ! $isSingleRegeneration && ! $hasPricingOrProducts && empty($items)) {
                continue;
            }

            // Image resolution strictly limited to verified owner/stock URLs.
            $imageUrl = null;
            $imageIsStock = false;
            if (! empty($rawContent['image_url']) && in_array($rawContent['image_url'], $allowedPhotoUrls, true)) {
                $imageUrl = $rawContent['image_url'];
                $imageIsStock = in_array($imageUrl, $stockPhotoUrls, true);
            } elseif (in_array($type, ['hero', 'image_text_split', 'about', 'dining_experience', 'product_highlights'], true) && ! empty($allowedPhotoUrls[0])) {
                $imageUrl = $allowedPhotoUrls[0];
                $imageIsStock = in_array($imageUrl, $stockPhotoUrls, true);
            }

            $images = [];
            if ($type === 'gallery') {
                $candidateImages = is_array($rawContent['images'] ?? null) ? $rawContent['images'] : $allowedPhotoUrls;
                foreach ($candidateImages as $img) {
                    if (is_string($img) && in_array($img, $allowedPhotoUrls, true)) {
                        $images[] = $img;
                    }
                }
                if (empty($images)) {
                    $images = $allowedPhotoUrls;
                }
            }

            // Verified facts snapshot for contact / location / opening_hours / social_links
            $verifiedSnapshot = [];
            if (in_array($type, ['contact', 'contact_form'], true)) {
                foreach (['phone', 'email', 'address', 'official_website_url', 'social_links'] as $k) {
                    if ($factsByKey->has($k)) {
                        $verifiedSnapshot[$k] = $this->sanitizeText($factsByKey->get($k)->value, 500);
                    }
                }
            } elseif ($type === 'location') {
                if ($factsByKey->has('address')) {
                    $verifiedSnapshot['address'] = $this->sanitizeText($factsByKey->get('address')->value, 500);
                }
                $verifiedSnapshot['city'] = $website->city;
            } elseif ($type === 'opening_hours' && $factsByKey->has('opening_hours')) {
                $verifiedSnapshot['opening_hours'] = $this->sanitizeText($factsByKey->get('opening_hours')->value, 500);
            } elseif ($type === 'social_links') {
                foreach (['social_links', 'official_website_url'] as $k) {
                    if ($factsByKey->has($k)) {
                        $verifiedSnapshot[$k] = $this->sanitizeText($factsByKey->get($k)->value, 500);
                    }
                }
            }

            $rawSettings = is_array($raw['settings'] ?? null) ? $raw['settings'] : [];
            $layout = array_key_exists((string) ($rawSettings['layout'] ?? ''), SectionLibrary::LAYOUT_OPTIONS)
                ? (string) $rawSettings['layout']
                : SectionLibrary::defaultLayout($type);
            $background = array_key_exists((string) ($rawSettings['background'] ?? ''), SectionLibrary::BACKGROUND_OPTIONS)
                ? (string) $rawSettings['background']
                : 'default';
            $textAlign = in_array($rawSettings['text_align'] ?? '', ['left', 'center', 'right'], true)
                ? (string) $rawSettings['text_align']
                : 'left';

            $factKeys = array_values(array_filter(
                is_array($raw['source_fact_keys'] ?? null) ? $raw['source_fact_keys'] : [],
                fn ($k) => is_string($k) && $factsByKey->has($k)
            ));

            $cleanSections[] = [
                'section_type' => $type,
                'title' => $title !== '' ? $title : 'Section '.($index + 1),
                'source_fact_keys' => $factKeys,
                'is_visible' => true,
                'settings' => [
                    'layout' => $layout,
                    'background' => $background,
                    'text_align' => $textAlign,
                ],
                'content' => array_filter([
                    'heading' => $heading !== '' ? $heading : null,
                    'subheading' => $subheading !== '' ? $subheading : null,
                    'body' => $body !== '' ? $body : null,
                    'cta_label' => $ctaLabel !== '' ? $ctaLabel : null,
                    'image_url' => $imageUrl,
                    'image_is_stock' => $imageIsStock ?: null,
                    'images' => ! empty($images) ? array_values(array_unique($images)) : null,
                    'items' => ! empty($items) ? $items : null,
                    'facts' => ! empty($verifiedSnapshot) ? $verifiedSnapshot : null,
                ], fn ($v) => $v !== null),
            ];
        }

        return $cleanSections;
    }

    protected function sanitizeText(mixed $value, int $maxLength): string
    {
        if (! is_string($value)) {
            return '';
        }

        $noScripts = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $value) ?? $value;
        $plain = trim(strip_tags($noScripts));

        return mb_substr($plain, 0, $maxLength);
    }

    protected function categoryGuidance(string $category): string
    {
        return match ($category) {
            'Restaurant & Cafe' => 'Food-focused editorial presentation: prefer sections like hero, dining_experience, featured_menu, signature_dishes, opening_hours (if verified), location (if verified), and reservation_cta.',
            'Dental & Medical Clinic' => 'Reassuring healthcare presentation: prefer hero, about, medical_services, departments, healthcare_facilities, faq, opening_hours (if verified), contact, and appointment_cta.',
            'Education & Coaching' => 'Credible academic presentation: prefer hero, welcome, courses, learning_programs, facilities, faq, contact_form, and admission_cta.',
            'Retail & Boutique' => 'Fashion/product-led commerce presentation: prefer announcement_bar, hero, collections, featured_products, product_highlights, gallery, location (if verified), and shopping_cta.',
            'Home Services & Trades' => 'Dependable local service presentation: prefer hero, why_choose_us, services, process_steps, faq, contact_form, and cta.',
            'Legal & Accounting', 'Real Estate & Architecture' => 'Authoritative advisory presentation: prefer hero, expertise, about, consultation_process, industries_served, contact_form, and consultation_cta.',
            default => 'Craft a cohesive narrative with varied layouts: hero, welcome/about, services or features, how_it_works, faq, contact_form, and cta.',
        };
    }
}
