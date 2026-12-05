<?php

namespace App\Services\Extraction;

use App\Models\BusinessFact;
use App\Models\Website;
use App\Models\WebsiteSource;
use App\Services\AI\GeminiService;
use Throwable;

class FactVerificationService
{
    public const REQUIRED_FACT_KEYS = [
        'business_name' => 'Business Name',
        'about' => 'Business Description',
        'category' => 'Category',
        'address' => 'Address',
        'city' => 'City',
        'phone' => 'Phone',
        'email' => 'Email',
        'opening_hours' => 'Opening Hours',
        'services' => 'Services',
        'products' => 'Products',
        'pricing' => 'Prices',
        'social_links' => 'Social Links',
        'official_website_url' => 'Website URL',
    ];

    public function __construct(
        protected GeminiService $gemini,
        protected DocumentParserService $parser,
        protected SocialAndLinkCollectorService $linkCollector,
    ) {}

    /**
     * Run extraction across all sources, detect cross-source conflicts,
     * and flag missing facts without ever inventing data.
     *
     * @return array{mode: string, warning: ?string}
     */
    public function analyzeWebsiteSources(Website $website): array
    {
        $website->load('sources');

        foreach ($website->sources as $source) {
            if ($source->extraction_status === WebsiteSource::STATUS_PENDING) {
                if ($source->file_path) {
                    $this->parser->extract($source);
                } elseif ($source->url) {
                    $this->linkCollector->collect($source);
                }
            }
        }

        $website->refresh();
        $website->load('sources');

        $warning = null;
        $mode = 'deterministic';

        // Collect candidate observations per fact_key across every source: [fact_key => array<candidate>]
        $observations = [];

        $addObservation = function (
            string $key,
            string $value,
            ?int $sourceId,
            string $sourceRef,
            int $confidence
        ) use (&$observations): void {
            $clean = trim($value);
            if ($clean === '') {
                return;
            }

            $observations[$key][] = [
                'value' => $clean,
                'source_id' => $sourceId,
                'source_reference' => $sourceRef,
                'confidence' => $confidence,
            ];
        };

        // 1. Owner onboarding profile inputs
        $addObservation('business_name', $website->business_name, null, 'Owner Input (Business Onboarding Form)', 100);
        $addObservation('city', $website->city, null, 'Owner Input (Business Onboarding Form)', 100);
        $addObservation('category', $website->category, null, 'Owner Input (Business Onboarding Form)', 100);

        if (filled($website->description)) {
            $addObservation('about', $website->description, null, 'Owner Input (Business Onboarding Form)', 100);
        }
        if (filled($website->address)) {
            $addObservation('address', $website->address, null, 'Owner Input (Business Onboarding Form)', 100);
        }
        if (filled($website->phone)) {
            $addObservation('phone', $website->phone, null, 'Owner Input (Business Onboarding Form)', 100);
        }
        if (filled($website->email)) {
            $addObservation('email', $website->email, null, 'Owner Input (Business Onboarding Form)', 100);
        }
        if (filled($website->official_website_url)) {
            $addObservation('official_website_url', $website->official_website_url, null, 'Owner Input (Business Onboarding Form)', 100);
        }

        $socialLinks = array_filter([
            $website->instagram_url ? 'Instagram: '.$website->instagram_url : null,
            $website->facebook_url ? 'Facebook: '.$website->facebook_url : null,
            $website->linkedin_url ? 'LinkedIn: '.$website->linkedin_url : null,
            $website->google_business_url ? 'Google Business: '.$website->google_business_url : null,
        ]);
        if (! empty($socialLinks)) {
            $addObservation('social_links', implode(' | ', $socialLinks), null, 'Owner Input (Online Presence Links)', 100);
        }

        // 2. Extracted sources (documents, accessible websites, confirmed web search results)
        $extractedSources = $website->sources->filter(
            fn (WebsiteSource $s) => $s->extraction_status === WebsiteSource::STATUS_EXTRACTED && filled($s->extracted_text)
        );

        // Always run deterministic per-source extraction so cross-source conflicts (e.g. phone/email across 2 files) are reliably caught.
        $this->collectDeterministicObservations($extractedSources, $addObservation);

        if ($extractedSources->isNotEmpty() && $this->gemini->isConfigured()) {
            try {
                $this->collectGeminiObservations($website, $extractedSources, $addObservation);
                $mode = 'gemini';
            } catch (Throwable $e) {
                $warning = $e->getMessage().' Deterministic extraction results are preserved.';
            }
        } elseif ($extractedSources->isNotEmpty()) {
            $warning = 'GEMINI_API_KEY is not configured in .env. Ran deterministic extraction; configure GEMINI_API_KEY for full AI extraction.';
        }

        // 3. Reconcile observations -> detect conflicts or single-source facts
        $this->reconcileObservations($website, $observations);

        // 4. Flag missing core fields explicitly
        foreach (self::REQUIRED_FACT_KEYS as $key => $label) {
            if (! $website->facts()->where('fact_key', $key)->exists()) {
                BusinessFact::create([
                    'website_id' => $website->id,
                    'fact_key' => $key,
                    'label' => $label,
                    'value' => null,
                    'source_reference' => 'No verified source found',
                    'verification_status' => BusinessFact::STATUS_MISSING,
                    'confidence' => 0,
                    'owner_note' => 'Missing from provided sources. Please enter and confirm before generating.',
                    'extracted_at' => now(),
                ]);
            }
        }

        $website->update(['status' => Website::STATUS_VERIFYING]);

        return [
            'mode' => $mode,
            'warning' => $warning,
        ];
    }

    protected function collectDeterministicObservations($sources, callable $addObservation): void
    {
        foreach ($sources as $source) {
            $text = (string) $source->extracted_text;
            $ref = $this->sourceDisplayName($source);

            if (preg_match_all('/(?:\+?\d[\d\s\-\(\)]{7,16}\d)/', $text, $phoneMatches)) {
                foreach (array_unique($phoneMatches[0]) as $phone) {
                    $digits = preg_replace('/\D+/', '', $phone) ?? '';
                    if (strlen($digits) >= 7 && strlen($digits) <= 15) {
                        $addObservation('phone', trim($phone), $source->id, $ref, 75);
                    }
                }
            }

            if (preg_match_all('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $text, $emailMatches)) {
                foreach (array_unique($emailMatches[0]) as $email) {
                    $addObservation('email', strtolower(trim($email)), $source->id, $ref, 85);
                }
            }

            if (preg_match('/(?:hours|open|opening hours|mon[\s\-]+(?:fri|sat|sun))[:\s]+([^\n]{5,120})/i', $text, $hoursMatch)) {
                $addObservation('opening_hours', trim($hoursMatch[0]), $source->id, $ref, 70);
            }

            if (preg_match('/(?:address|location)[:\s]+([^\n]{8,160})/i', $text, $addrMatch)) {
                $addObservation('address', trim($addrMatch[1]), $source->id, $ref, 70);
            }

            if (in_array($source->type, [WebsiteSource::TYPE_PRICE_LIST], true)
                || str_ends_with(strtolower((string) $source->original_filename), '.csv')
                || preg_match('/(\$|€|£|₹|USD|INR)\s*\d+/i', $text)) {
                $excerpt = mb_substr(preg_replace('/\s+/', ' ', $text) ?? $text, 0, 600);
                $addObservation('pricing', $excerpt, $source->id, $ref, 75);
            }
        }
    }

    protected function collectGeminiObservations(Website $website, $sources, callable $addObservation): void
    {
        $sourceText = $sources->map(function (WebsiteSource $s) {
            return "[SOURCE_ID:{$s->id}] ({$this->sourceDisplayName($s)}):\n".mb_substr((string) $s->extracted_text, 0, 5500);
        })->implode("\n\n---\n\n");

        $system = <<<'PROMPT'
You are Buildora AI's strict fact extractor.
GOLDEN RULE: NEVER INVENT, GUESS, OR EXTRAPOLATE BUSINESS FACTS.
Extract facts ONLY when explicitly stated in the provided sources.
For every extracted fact, return the exact source_id from [SOURCE_ID:X] and a confidence integer (1-95).
Allowed fact_key values: about, address, phone, email, opening_hours, services, products, pricing, official_website_url.
Return JSON: {"facts": [{"source_id": int, "fact_key": string, "value": string, "confidence": int}]}
PROMPT;

        $prompt = "Business: {$website->business_name} ({$website->city}, {$website->category})\n\nSources:\n{$sourceText}";
        $result = $this->gemini->generateJson($system, $prompt);

        $sourceMap = $sources->keyBy('id');
        foreach ($result['facts'] ?? [] as $fact) {
            $key = (string) ($fact['fact_key'] ?? '');
            $val = trim((string) ($fact['value'] ?? ''));
            $sid = isset($fact['source_id']) ? (int) $fact['source_id'] : null;

            if ($key === '' || $val === '' || ! array_key_exists($key, self::REQUIRED_FACT_KEYS)) {
                continue;
            }

            $src = $sid ? $sourceMap->get($sid) : null;
            $ref = $src ? $this->sourceDisplayName($src) : 'AI Extracted from Sources';
            $confidence = max(10, min(95, (int) ($fact['confidence'] ?? 70)));

            $addObservation($key, $val, $src?->id, $ref, $confidence);
        }
    }

    /**
     * @param  array<string, array<int, array<string, mixed>>>  $observations
     */
    protected function reconcileObservations(Website $website, array $observations): void
    {
        foreach ($observations as $key => $candidates) {
            $label = self::REQUIRED_FACT_KEYS[$key] ?? ucfirst(str_replace('_', ' ', $key));

            // Deduplicate equivalent values per key while keeping distinct source attributions.
            $distinct = [];
            foreach ($candidates as $cand) {
                $norm = $this->normalizeForComparison($key, (string) $cand['value']);
                if ($norm === '') {
                    continue;
                }
                if (! isset($distinct[$norm])) {
                    $distinct[$norm] = $cand;
                } elseif ((int) $cand['confidence'] > (int) $distinct[$norm]['confidence']) {
                    $distinct[$norm] = $cand;
                }
            }

            $uniqueList = array_values($distinct);
            if (empty($uniqueList)) {
                continue;
            }

            $existing = $website->facts()->where('fact_key', $key)->first();

            // Preserve explicit owner confirmations unless new conflicting values appear that were not previously resolved.
            if ($existing && $existing->verification_status === BusinessFact::STATUS_VERIFIED && $existing->confirmed_at !== null) {
                if (count($uniqueList) <= 1) {
                    continue;
                }
                $confirmedNorm = $this->normalizeForComparison($key, (string) $existing->value);
                $hasOnlyConfirmed = count($uniqueList) === 1 && isset($distinct[$confirmedNorm]);
                if ($hasOnlyConfirmed || $existing->owner_note === 'Resolved conflict by owner') {
                    continue;
                }
            }

            if (count($uniqueList) > 1) {
                $summaryParts = array_map(
                    fn ($c) => "{$c['source_reference']}: \"{$c['value']}\"",
                    $uniqueList
                );

                BusinessFact::updateOrCreate(
                    ['website_id' => $website->id, 'fact_key' => $key],
                    [
                        'website_source_id' => $uniqueList[0]['source_id'],
                        'label' => $label,
                        'value' => $uniqueList[0]['value'],
                        'source_reference' => count($uniqueList).' conflicting sources',
                        'verification_status' => BusinessFact::STATUS_CONFLICTING,
                        'confidence' => 30,
                        'conflict_details' => 'Conflicting values detected across sources — please choose or enter the accurate value: '.implode(' vs ', $summaryParts),
                        'conflicting_options' => $uniqueList,
                        'confirmed_at' => null,
                        'extracted_at' => now(),
                    ]
                );
            } else {
                $only = $uniqueList[0];
                $isOwnerDirect = $only['source_id'] === null && (int) $only['confidence'] === 100;

                BusinessFact::updateOrCreate(
                    ['website_id' => $website->id, 'fact_key' => $key],
                    [
                        'website_source_id' => $only['source_id'],
                        'label' => $label,
                        'value' => $only['value'],
                        'source_reference' => $only['source_reference'],
                        'verification_status' => $isOwnerDirect ? BusinessFact::STATUS_VERIFIED : BusinessFact::STATUS_UNVERIFIED,
                        'confidence' => (int) $only['confidence'],
                        'conflict_details' => null,
                        'conflicting_options' => null,
                        'confirmed_at' => $isOwnerDirect ? now() : null,
                        'extracted_at' => now(),
                    ]
                );
            }
        }
    }

    protected function normalizeForComparison(string $key, string $value): string
    {
        $trimmed = trim($value);

        return match ($key) {
            'phone' => preg_replace('/\D+/', '', $trimmed) ?? $trimmed,
            'email' => strtolower($trimmed),
            'official_website_url' => rtrim(strtolower($trimmed), '/'),
            default => strtolower(preg_replace('/\s+/', ' ', $trimmed) ?? $trimmed),
        };
    }

    protected function sourceDisplayName(WebsiteSource $source): string
    {
        if ($source->original_filename) {
            return $source->original_filename;
        }

        if ($source->url) {
            return "{$source->label} ({$source->url})";
        }

        return $source->label;
    }
}
