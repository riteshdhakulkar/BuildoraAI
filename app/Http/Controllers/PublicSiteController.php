<?php

namespace App\Http\Controllers;

use App\Models\Website;
use App\Models\WebsiteSource;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PublicSiteController extends Controller
{
    public function show(string $slug): View
    {
        $website = Website::query()
            ->where('slug', $slug)
            ->with(['sections' => fn ($q) => $q->where('is_visible', true)->orderBy('sort_order'), 'sources'])
            ->firstOrFail();

        $isOwnerPreview = Auth::check() && Auth::id() === $website->user_id;

        if (! $website->isPublished() && ! $isOwnerPreview) {
            abort(404);
        }

        return view('public.site', [
            'website' => $website,
            'isOwnerPreview' => $isOwnerPreview && ! $website->isPublished(),
        ]);
    }

    public function media(string $slug, WebsiteSource $source): BinaryFileResponse
    {
        $website = Website::query()->where('slug', $slug)->firstOrFail();

        abort_if($source->website_id !== $website->id || ! $source->isImage() || ! $source->file_path, 404);

        $isOwner = Auth::check() && Auth::id() === $website->user_id;
        abort_unless($website->isPublished() || $isOwner, 403);

        $disk = Storage::disk($source->storage_disk ?? 'public');
        abort_unless($disk->exists($source->file_path), 404);

        return response()->file($disk->path($source->file_path));
    }
}
