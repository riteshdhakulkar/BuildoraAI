<?php

namespace App\Http\Controllers;

use App\Models\Website;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $totalWebsites = $user->websites()->count();
        $publishedWebsites = $user->websites()->where('status', Website::STATUS_PUBLISHED)->count();
        $generatingWebsites = $user->websites()
            ->where(function ($query) {
                $query->where('status', Website::STATUS_GENERATING)
                    ->orWhereHas('generationRuns', fn ($q) => $q->whereIn('status', ['queued', 'running']));
            })
            ->count();
        $draftWebsites = $user->websites()
            ->whereIn('status', [
                Website::STATUS_DRAFT,
                Website::STATUS_VERIFYING,
                Website::STATUS_READY,
            ])
            ->count();

        $recentWebsites = $user->websites()
            ->with([
                'sources' => fn ($q) => $q->latest(),
                'sections' => fn ($q) => $q->orderBy('sort_order')->limit(1),
                'latestGenerationRun',
            ])
            ->withCount([
                'facts as verified_facts_count' => fn ($q) => $q->where('verification_status', 'verified'),
                'facts as attention_facts_count' => fn ($q) => $q->whereIn('verification_status', ['unverified', 'conflicting', 'missing']),
                'sources',
                'sections',
            ])
            ->latest()
            ->take(6)
            ->get();

        return view('dashboard', [
            'totalWebsites' => $totalWebsites,
            'publishedWebsites' => $publishedWebsites,
            'draftWebsites' => $draftWebsites,
            'generatingWebsites' => $generatingWebsites,
            'recentWebsites' => $recentWebsites,
        ]);
    }
}
