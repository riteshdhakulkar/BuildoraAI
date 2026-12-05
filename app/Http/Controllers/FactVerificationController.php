<?php

namespace App\Http\Controllers;

use App\Models\BusinessFact;
use App\Models\WebSearchResult;
use App\Models\Website;
use App\Services\AI\GeminiService;
use App\Services\Extraction\FactVerificationService;
use App\Services\Extraction\WebSearchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Throwable;

class FactVerificationController extends Controller
{
    public function show(Website $website, GeminiService $gemini): View
    {
        Gate::authorize('view', $website);

        $website->load(['sources', 'facts.source', 'webSearchResults']);

        $groupedFacts = [
            'conflicting' => $website->facts->where('verification_status', BusinessFact::STATUS_CONFLICTING),
            'missing' => $website->facts->where('verification_status', BusinessFact::STATUS_MISSING),
            'unverified' => $website->facts->where('verification_status', BusinessFact::STATUS_UNVERIFIED),
            'verified' => $website->facts->where('verification_status', BusinessFact::STATUS_VERIFIED),
        ];

        $uploadedSources = $website->sources->filter(fn ($s) => filled($s->file_path));
        $linkSources = $website->sources->filter(fn ($s) => filled($s->url) && $s->type !== 'web_search');

        return view('websites.verification', [
            'website' => $website,
            'groupedFacts' => $groupedFacts,
            'uploadedSources' => $uploadedSources,
            'linkSources' => $linkSources,
            'geminiConfigured' => $gemini->isConfigured(),
        ]);
    }

    public function reanalyze(Website $website, FactVerificationService $verificationService): RedirectResponse
    {
        Gate::authorize('update', $website);

        $result = $verificationService->analyzeWebsiteSources($website);

        return redirect()
            ->route('websites.verification', $website)
            ->with('status', 'Re-analyzed uploaded documents and links.')
            ->with('warning', $result['warning']);
    }

    public function searchWeb(Website $website, WebSearchService $searchService): RedirectResponse
    {
        Gate::authorize('update', $website);

        try {
            $result = $searchService->searchForWebsite($website);

            $message = $result['count'] > 0
                ? "Found {$result['count']} web search result(s). Review and confirm which match belongs to {$website->business_name}."
                : 'Web search returned no matching results.';

            return redirect()
                ->route('websites.verification', $website)
                ->with('status', $message);
        } catch (Throwable $e) {
            return redirect()
                ->route('websites.verification', $website)
                ->with('error', $e->getMessage());
        }
    }

    public function confirmSearchResult(
        Website $website,
        WebSearchResult $result,
        WebSearchService $searchService,
        FactVerificationService $verificationService
    ): RedirectResponse {
        Gate::authorize('update', $website);
        abort_if($result->website_id !== $website->id, 404);

        $searchService->confirmResult($result);
        $verificationService->analyzeWebsiteSources($website);

        return redirect()
            ->route('websites.verification', $website)
            ->with('status', "Confirmed \"{$result->title}\" as belonging to your business and extracted available facts.");
    }

    public function rejectSearchResult(
        Website $website,
        WebSearchResult $result,
        WebSearchService $searchService
    ): RedirectResponse {
        Gate::authorize('update', $website);
        abort_if($result->website_id !== $website->id, 404);

        $searchService->rejectResult($result);

        return redirect()
            ->route('websites.verification', $website)
            ->with('status', "Dismissed \"{$result->title}\" (not matched to your business).");
    }

    public function updateFact(Request $request, Website $website, BusinessFact $fact): RedirectResponse
    {
        Gate::authorize('update', $website);
        abort_if($fact->website_id !== $website->id, 404);

        $validated = $request->validate([
            'value' => ['nullable', 'string', 'max:4000'],
            'selected_option' => ['nullable', 'string', 'max:4000'],
            'action' => ['required', 'in:confirm,mark_missing'],
            'owner_note' => ['nullable', 'string', 'max:500'],
        ]);

        if ($validated['action'] === 'mark_missing') {
            $fact->update([
                'value' => null,
                'verification_status' => BusinessFact::STATUS_MISSING,
                'confidence' => 0,
                'source_reference' => 'Omitted by Business Owner',
                'conflicting_options' => null,
                'conflict_details' => null,
                'owner_note' => $validated['owner_note'] ?? 'Excluded — do not display or invent on website.',
                'confirmed_at' => null,
            ]);

            return back()->with('status', "Marked \"{$fact->label}\" as omitted (will not be invented).");
        }

        $chosen = trim((string) ($validated['selected_option'] ?? ''));
        $typed = trim((string) ($validated['value'] ?? ''));
        $finalValue = $chosen !== '' ? $chosen : $typed;

        if ($finalValue === '') {
            return back()->withErrors(['fact_'.$fact->id => "Please select an option or enter a verified value for \"{$fact->label}\"."]);
        }

        $wasConflict = $fact->verification_status === BusinessFact::STATUS_CONFLICTING;
        $matchedSourceRef = $fact->source_reference;

        if ($wasConflict && is_array($fact->conflicting_options)) {
            foreach ($fact->conflicting_options as $option) {
                if (($option['value'] ?? null) === $finalValue) {
                    $matchedSourceRef = ($option['source_reference'] ?? 'Selected Source').' (Owner Confirmed)';
                    break;
                }
            }
        } elseif ($fact->source_reference && ! str_contains($fact->source_reference, 'No verified source')) {
            $matchedSourceRef = str_contains($fact->source_reference, 'Owner Confirmed')
                ? $fact->source_reference
                : $fact->source_reference.' (Owner Confirmed)';
        } else {
            $matchedSourceRef = 'Confirmed directly by Business Owner';
        }

        $fact->update([
            'value' => $finalValue,
            'verification_status' => BusinessFact::STATUS_VERIFIED,
            'confidence' => 100,
            'conflict_details' => null,
            'conflicting_options' => null,
            'source_reference' => $matchedSourceRef,
            'owner_note' => ($validated['owner_note'] ?? null) ?: ($wasConflict ? 'Resolved conflict by owner' : null),
            'confirmed_at' => now(),
        ]);

        return back()->with('status', "Verified \"{$fact->label}\".");
    }
}
