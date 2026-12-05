<?php

namespace App\Services\Extraction;

use App\Models\WebSearchResult;
use App\Models\Website;
use App\Models\WebsiteSource;
use App\Services\AI\GeminiService;
use RuntimeException;

class WebSearchService
{
    public function __construct(protected GeminiService $gemini) {}

    /**
     * Search the web using Gemini Google Search grounding and save candidates
     * for owner confirmation without auto-selecting ambiguous matches.
     *
     * @return array{count: int, ambiguous: bool, summary: string}
     */
    public function searchForWebsite(Website $website): array
    {
        if (! $this->gemini->isConfigured()) {
            throw new RuntimeException('GEMINI_API_KEY is not configured in .env. Web search requires Google Gemini Search grounding.');
        }

        $queryParts = array_filter([
            $website->business_name,
            $website->city,
            $website->category,
            $website->official_website_url,
        ]);
        $query = implode(' ', $queryParts);

        $context = "Target Business Name: {$website->business_name}\nTarget City: {$website->city}\nCategory: {$website->category}"
            .($website->official_website_url ? "\nOfficial Website: {$website->official_website_url}" : '');

        $response = $this->gemini->searchWebWithGrounding($query, $context);
        $results = $response['results'] ?? [];

        // Replace previous unconfirmed search results for a fresh search run while preserving confirmed ones.
        $website->webSearchResults()
            ->where('confirmation_status', WebSearchResult::STATUS_PENDING)
            ->delete();

        $distinctCities = [];
        foreach ($results as $item) {
            $cityMentioned = strtolower(trim((string) data_get($item, 'extracted_info.city_mentioned', '')));
            if ($cityMentioned !== '') {
                $distinctCities[$cityMentioned] = true;
            }
        }

        $isAmbiguous = count($results) > 1 || count($distinctCities) > 1;

        foreach ($results as $item) {
            $url = (string) ($item['url'] ?? '');
            if ($url === '') {
                continue;
            }

            $cityMentioned = trim((string) data_get($item, 'extracted_info.city_mentioned', ''));
            $cityMismatch = $cityMentioned !== ''
                && stripos($cityMentioned, $website->city) === false
                && stripos($website->city, $cityMentioned) === false;

            WebSearchResult::create([
                'website_id' => $website->id,
                'query' => $query,
                'title' => (string) ($item['title'] ?? $url),
                'url' => mb_substr($url, 0, 500),
                'snippet' => $item['snippet'] ?? null,
                'extracted_info' => $item['extracted_info'] ?? [],
                'confirmation_status' => WebSearchResult::STATUS_PENDING,
                'is_ambiguous' => $isAmbiguous || $cityMismatch,
            ]);
        }

        return [
            'count' => count($results),
            'ambiguous' => $isAmbiguous,
            'summary' => (string) ($response['summary'] ?? ''),
        ];
    }

    public function confirmResult(WebSearchResult $result): WebsiteSource
    {
        $result->update([
            'confirmation_status' => WebSearchResult::STATUS_CONFIRMED,
            'confirmed_at' => now(),
        ]);

        $lines = array_filter([
            'Title: '.$result->title,
            'URL: '.$result->url,
            $result->snippet ? 'Summary: '.$result->snippet : null,
        ]);

        $facts = data_get($result->extracted_info, 'extracted_facts', []);
        if (is_array($facts)) {
            foreach ($facts as $k => $v) {
                if (is_string($v) && trim($v) !== '') {
                    $lines[] = ucfirst((string) $k).': '.trim($v);
                }
            }
        }

        $text = implode("\n", $lines);

        return WebsiteSource::updateOrCreate(
            [
                'website_id' => $result->website_id,
                'type' => WebsiteSource::TYPE_WEB_SEARCH,
                'url' => $result->url,
            ],
            [
                'label' => 'Confirmed Web Result: '.$result->title,
                'content_hash' => hash('sha256', $text),
                'extracted_text' => $text,
                'extraction_status' => WebsiteSource::STATUS_EXTRACTED,
                'extraction_notes' => 'Owner confirmed this web search match belongs to their business.',
                'extracted_at' => now(),
            ]
        );
    }

    public function rejectResult(WebSearchResult $result): void
    {
        $result->update([
            'confirmation_status' => WebSearchResult::STATUS_REJECTED,
        ]);
    }
}

