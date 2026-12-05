<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FactVerificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicSiteController;
use App\Http\Controllers\WebsiteController;
use App\Http\Controllers\WebsiteEditorController;
use App\Http\Controllers\WebsiteGenerationController;
use App\Http\Controllers\WebsiteSourceController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('landing');
})->name('home');

Route::get('/site/{slug}', [PublicSiteController::class, 'show'])->name('public.site');
Route::get('/site/{slug}/media/{source}', [PublicSiteController::class, 'media'])->name('public.site.media');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/websites/create', [WebsiteController::class, 'create'])->name('websites.create');
    Route::post('/websites', [WebsiteController::class, 'store'])->name('websites.store');
    Route::get('/websites/published', [WebsiteController::class, 'published'])->name('websites.published');
    Route::post('/websites/{website}/toggle-publish', [WebsiteController::class, 'togglePublish'])->name('websites.toggle-publish');
    Route::delete('/websites/{website}', [WebsiteController::class, 'destroy'])->name('websites.destroy');

    Route::get('/websites/{website}/sources/{source}/download', [WebsiteSourceController::class, 'download'])->name('websites.sources.download');
    Route::delete('/websites/{website}/sources/{source}', [WebsiteSourceController::class, 'destroy'])->name('websites.sources.destroy');

    Route::get('/websites/{website}/verification', [FactVerificationController::class, 'show'])->name('websites.verification');
    Route::post('/websites/{website}/verification/reanalyze', [FactVerificationController::class, 'reanalyze'])
        ->middleware('throttle:extraction')
        ->name('websites.verification.reanalyze');
    Route::post('/websites/{website}/verification/search', [FactVerificationController::class, 'searchWeb'])
        ->middleware('throttle:extraction')
        ->name('websites.verification.search');
    Route::post('/websites/{website}/search-results/{result}/confirm', [FactVerificationController::class, 'confirmSearchResult'])->name('websites.search-results.confirm');
    Route::post('/websites/{website}/search-results/{result}/reject', [FactVerificationController::class, 'rejectSearchResult'])->name('websites.search-results.reject');
    Route::patch('/websites/{website}/facts/{fact}', [FactVerificationController::class, 'updateFact'])->name('websites.facts.update');

    Route::get('/websites/{website}/generate', [WebsiteGenerationController::class, 'show'])->name('websites.generate');
    Route::post('/websites/{website}/generate', [WebsiteGenerationController::class, 'generate'])
        ->middleware('throttle:extraction')
        ->name('websites.generate.run');

    Route::get('/websites/{website}/editor', [WebsiteEditorController::class, 'show'])->name('websites.editor');
    Route::get('/websites/{website}/preview-frame', [WebsiteEditorController::class, 'previewFrame'])->name('websites.preview-frame');
    Route::patch('/websites/{website}/template', [WebsiteEditorController::class, 'updateTemplate'])->name('websites.template.update');
    Route::patch('/websites/{website}/settings', [WebsiteEditorController::class, 'updateSettings'])->name('websites.settings.update');
    Route::post('/websites/{website}/sections', [WebsiteEditorController::class, 'storeSection'])
        ->middleware('throttle:extraction')
        ->name('websites.sections.store');
    Route::post('/websites/{website}/sections/reorder', [WebsiteEditorController::class, 'reorderSections'])->name('websites.sections.reorder');
    Route::patch('/websites/{website}/sections/{section}', [WebsiteEditorController::class, 'updateSection'])->name('websites.sections.update');
    Route::post('/websites/{website}/sections/{section}/move', [WebsiteEditorController::class, 'moveSection'])->name('websites.sections.move');
    Route::post('/websites/{website}/sections/{section}/duplicate', [WebsiteEditorController::class, 'duplicateSection'])->name('websites.sections.duplicate');
    Route::post('/websites/{website}/sections/{section}/visibility', [WebsiteEditorController::class, 'toggleVisibility'])->name('websites.sections.visibility');
    Route::delete('/websites/{website}/sections/{section}', [WebsiteEditorController::class, 'destroySection'])->name('websites.sections.destroy');
    Route::post('/websites/{website}/sections/{sectionId}/restore', [WebsiteEditorController::class, 'restoreSection'])->name('websites.sections.restore');
    Route::post('/websites/{website}/sections/{section}/regenerate', [WebsiteEditorController::class, 'regenerateSection'])
        ->middleware('throttle:extraction')
        ->name('websites.sections.regenerate');
    Route::post('/websites/{website}/sections/{section}/proposal/accept', [WebsiteEditorController::class, 'acceptProposal'])->name('websites.sections.proposal.accept');
    Route::post('/websites/{website}/sections/{section}/proposal/reject', [WebsiteEditorController::class, 'rejectProposal'])->name('websites.sections.proposal.reject');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
