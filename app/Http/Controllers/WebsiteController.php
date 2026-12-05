<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWebsiteRequest;
use App\Models\Website;
use App\Models\WebsiteSource;
use App\Services\Extraction\FactVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class WebsiteController extends Controller
{
    public function create(): View
    {
        $categories = [
            'Restaurant & Cafe',
            'Salon & Spa',
            'Dental & Medical Clinic',
            'Fitness & Wellness Studio',
            'Home Services & Trades',
            'Real Estate & Architecture',
            'Legal & Accounting',
            'Retail & Boutique',
            'Education & Coaching',
            'Other Local Business',
        ];

        $docMaxMb = StoreWebsiteRequest::effectiveMaxMb(10);
        $photoMaxMb = StoreWebsiteRequest::effectiveMaxMb(5);
        $serverUploadBytes = StoreWebsiteRequest::serverFileUploadLimitBytes();
        $serverPostBytes = StoreWebsiteRequest::serverPostLimitBytes();
        $serverUploadIni = (string) (ini_get('upload_max_filesize') ?: '');
        $serverPostIni = (string) (ini_get('post_max_size') ?: '');
        $tempDirPath = sys_get_temp_dir();
        $tempDirWritable = is_dir($tempDirPath) && is_writable($tempDirPath);

        return view('websites.create', compact(
            'categories',
            'docMaxMb',
            'photoMaxMb',
            'serverUploadBytes',
            'serverPostBytes',
            'serverUploadIni',
            'serverPostIni',
            'tempDirPath',
            'tempDirWritable',
        ));
    }

    public function store(StoreWebsiteRequest $request, FactVerificationService $verificationService): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();

        $website = $request->user()->websites()->create([
            'business_name' => $validated['business_name'],
            'city' => $validated['city'],
            'category' => $validated['category'],
            'tagline' => $validated['tagline'] ?? null,
            'description' => $validated['description'] ?? null,
            'address' => $validated['address'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'instagram_url' => $validated['instagram_url'] ?? null,
            'facebook_url' => $validated['facebook_url'] ?? null,
            'linkedin_url' => $validated['linkedin_url'] ?? null,
            'official_website_url' => $validated['official_website_url'] ?? null,
            'google_business_url' => $validated['google_business_url'] ?? null,
            'status' => Website::STATUS_VERIFYING,
            'theme_config' => [
                'accent' => 'indigo',
                'style' => 'modern',
            ],
        ]);

        $urlMap = [
            WebsiteSource::TYPE_INSTAGRAM => ['label' => 'Instagram Profile', 'url' => $website->instagram_url],
            WebsiteSource::TYPE_FACEBOOK => ['label' => 'Facebook Page', 'url' => $website->facebook_url],
            WebsiteSource::TYPE_LINKEDIN => ['label' => 'LinkedIn Profile', 'url' => $website->linkedin_url],
            WebsiteSource::TYPE_OFFICIAL_WEBSITE => ['label' => 'Official Website', 'url' => $website->official_website_url],
            WebsiteSource::TYPE_GOOGLE_BUSINESS => ['label' => 'Google Business Profile', 'url' => $website->google_business_url],
        ];

        foreach ($urlMap as $type => $meta) {
            if (filled($meta['url'])) {
                $website->sources()->create([
                    'uploaded_by' => $request->user()->id,
                    'type' => $type,
                    'label' => $meta['label'],
                    'url' => $meta['url'],
                    'extraction_status' => 'pending',
                ]);
            }
        }

        $fileGroups = [
            'documents' => 'document',
            'price_lists' => 'price_list',
            'photos' => 'photo',
        ];

        foreach ($fileGroups as $input => $groupKind) {
            foreach ($request->file($input, []) as $file) {
                $originalName = $file->getClientOriginalName();
                $extension = strtolower($file->getClientOriginalExtension());
                $path = $file->store("websites/{$website->id}/{$input}", 'local');

                $sourceType = match ($groupKind) {
                    'photo' => WebsiteSource::TYPE_PHOTO,
                    'price_list' => WebsiteSource::TYPE_PRICE_LIST,
                    default => match ($extension) {
                        'docx' => WebsiteSource::TYPE_DOCX,
                        'txt' => WebsiteSource::TYPE_TXT,
                        default => WebsiteSource::TYPE_PDF,
                    },
                };

                $website->sources()->create([
                    'uploaded_by' => $request->user()->id,
                    'type' => $sourceType,
                    'label' => $originalName,
                    'original_filename' => $originalName,
                    'file_path' => $path,
                    'storage_disk' => 'local',
                    'mime_type' => $file->getMimeType(),
                    'file_size' => $file->getSize(),
                    'extraction_status' => 'pending',
                ]);
            }
        }

        $analysis = $verificationService->analyzeWebsiteSources($website);
        $redirectUrl = route('websites.verification', $website);

        $request->session()->flash('status', 'Business onboarded and sources inspected. Please review and verify every fact before generating.');
        if ($analysis['warning']) {
            $request->session()->flash('warning', $analysis['warning']);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Business onboarded successfully.',
                'redirect' => $redirectUrl,
            ], 201);
        }

        return redirect($redirectUrl);
    }

    public function published(Request $request): View
    {
        $websites = $request->user()
            ->websites()
            ->withCount(['sections', 'facts'])
            ->latest()
            ->get();

        return view('websites.published', compact('websites'));
    }

    public function togglePublish(Website $website): RedirectResponse
    {
        Gate::authorize('update', $website);

        if ($website->isPublished()) {
            $website->update([
                'status' => $website->sections()->exists() ? Website::STATUS_READY : Website::STATUS_DRAFT,
                'published_at' => null,
            ]);
            $message = "{$website->business_name} has been unpublished and returned to drafts.";
        } else {
            if (! $website->sections()->exists()) {
                return back()->with('error', 'Generate or add at least one website section before publishing.');
            }

            $website->update([
                'status' => Website::STATUS_PUBLISHED,
                'published_at' => now(),
            ]);
            $message = "{$website->business_name} is now live!";
        }

        return back()->with('status', $message);
    }

    public function destroy(Website $website): RedirectResponse
    {
        Gate::authorize('delete', $website);

        $website->load('sources');
        foreach ($website->sources as $source) {
            if ($source->file_path) {
                Storage::disk($source->storage_disk ?? 'public')->delete($source->file_path);
            }
        }
        Storage::disk('local')->deleteDirectory("websites/{$website->id}");
        Storage::disk('public')->deleteDirectory("websites/{$website->id}");

        $name = $website->business_name;
        $website->delete();

        return redirect()
            ->route('dashboard')
            ->with('status', "Deleted project \"{$name}\".");
    }
}
