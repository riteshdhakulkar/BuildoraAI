<?php

namespace App\Http\Controllers;

use App\Models\Website;
use App\Models\WebsiteSource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WebsiteSourceController extends Controller
{
    public function download(Website $website, WebsiteSource $source): StreamedResponse
    {
        Gate::authorize('view', $website);
        abort_if($source->website_id !== $website->id || ! $source->file_path, 404);

        $disk = Storage::disk($source->storage_disk ?? 'public');
        abort_unless($disk->exists($source->file_path), 404);

        return $disk->download(
            $source->file_path,
            $source->original_filename ?? $source->label
        );
    }

    public function destroy(Website $website, WebsiteSource $source): RedirectResponse
    {
        Gate::authorize('update', $website);
        abort_if($source->website_id !== $website->id, 404);

        if ($source->file_path) {
            Storage::disk($source->storage_disk ?? 'public')->delete($source->file_path);
        }

        $label = $source->original_filename ?? $source->label;
        $source->delete();

        return back()->with('status', "Removed source \"{$label}\".");
    }
}

