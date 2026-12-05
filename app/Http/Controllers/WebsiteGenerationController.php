<?php

namespace App\Http\Controllers;

use App\Models\BusinessFact;
use App\Models\Website;
use App\Services\AI\GeminiService;
use App\Services\Design\ThemeRegistry;
use App\Services\Generation\WebsiteBuilderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class WebsiteGenerationController extends Controller
{
    public function show(Website $website, GeminiService $gemini): View
    {
        Gate::authorize('view', $website);

        $website->load(['facts', 'sections', 'sources', 'latestGenerationRun']);

        $verifiedFacts = $website->facts->where('verification_status', BusinessFact::STATUS_VERIFIED);
        $conflictingCount = $website->facts->where('verification_status', BusinessFact::STATUS_CONFLICTING)->count();
        $unverifiedCount = $website->facts->where('verification_status', BusinessFact::STATUS_UNVERIFIED)->count();
        $missingCount = $website->facts->where('verification_status', BusinessFact::STATUS_MISSING)->count();

        return view('websites.generate', [
            'website' => $website,
            'templates' => ThemeRegistry::all(),
            'recommendedTheme' => ThemeRegistry::recommendForCategory($website->category),
            'geminiConfigured' => $gemini->isConfigured(),
            'verifiedFacts' => $verifiedFacts,
            'verifiedCount' => $verifiedFacts->count(),
            'conflictingCount' => $conflictingCount,
            'unverifiedCount' => $unverifiedCount,
            'missingCount' => $missingCount,
        ]);
    }

    public function generate(Request $request, Website $website, WebsiteBuilderService $builder): RedirectResponse
    {
        Gate::authorize('update', $website);

        $allowedTemplates = array_merge(['auto'], array_keys(ThemeRegistry::all()));
        $validated = $request->validate([
            'template' => ['nullable', 'string', Rule::in($allowedTemplates)],
        ]);

        try {
            $run = $builder->generateFromVerifiedFacts(
                $website,
                $validated['template'] ?? $website->template
            );

            return redirect()
                ->route('websites.generate', $website)
                ->with('status', "Website generated (Version {$run->version}). Preview your site below or open the Website Editor to customize it.");
        } catch (Throwable $e) {
            return redirect()
                ->route('websites.generate', $website)
                ->with('error', $e->getMessage());
        }
    }
}
