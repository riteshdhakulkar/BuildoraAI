<?php

namespace App\Http\Controllers;

use App\Models\BusinessFact;
use App\Models\Website;
use App\Models\WebsiteSection;
use App\Models\WebsiteSource;
use App\Services\AI\GeminiService;
use App\Services\Design\SectionLibrary;
use App\Services\Design\ThemeRegistry;
use App\Services\Generation\WebsiteBuilderService;
use App\Services\Media\ImageProviderService;
use App\Services\Security\UrlSafetyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class WebsiteEditorController extends Controller
{
    public function show(
        Request $request,
        Website $website,
        GeminiService $gemini,
        ImageProviderService $imageProvider
    ): View {
        Gate::authorize('view', $website);

        $website->load([
            'sections' => fn ($q) => $q->orderBy('sort_order'),
            'sources' => fn ($q) => $q->where('type', WebsiteSource::TYPE_PHOTO)->latest(),
        ]);

        $trashedSections = $website->sections()->onlyTrashed()->get();
        $selectedId = (int) $request->query('section', 0);
        $selectedSection = $website->sections->firstWhere('id', $selectedId) ?? $website->sections->first();

        return view('websites.editor', [
            'website' => $website,
            'selectedSection' => $selectedSection,
            'trashedSections' => $trashedSections,
            'photos' => $website->sources,
            'mediaLibrary' => $imageProvider->resolveForWebsite($website),
            'templates' => ThemeRegistry::all(),
            'recommendedTheme' => ThemeRegistry::recommendForCategory($website->category),
            'sectionLabels' => SectionLibrary::labels(),
            'groupedSections' => SectionLibrary::grouped(),
            'sectionDefinitions' => SectionLibrary::definitions(),
            'layoutOptions' => SectionLibrary::LAYOUT_OPTIONS,
            'backgroundOptions' => SectionLibrary::BACKGROUND_OPTIONS,
            'fonts' => ThemeRegistry::FONTS,
            'buttonStyles' => ThemeRegistry::BUTTON_STYLES,
            'activeTab' => $request->query('tab', 'section') === 'settings' ? 'settings' : 'section',
            'geminiConfigured' => $gemini->isConfigured(),
        ]);
    }

    public function previewFrame(Website $website): View
    {
        Gate::authorize('view', $website);

        $website->load([
            'sections' => fn ($q) => $q->where('is_visible', true)->orderBy('sort_order'),
            'sources' => fn ($q) => $q->where('type', WebsiteSource::TYPE_PHOTO),
        ]);

        return view('public.site', [
            'website' => $website,
            'isOwnerPreview' => false,
        ]);
    }

    public function updateTemplate(Request $request, Website $website): RedirectResponse
    {
        Gate::authorize('update', $website);

        $themes = ThemeRegistry::all();
        $validated = $request->validate([
            'template' => ['required', 'string', Rule::in(array_keys($themes))],
            'section_id' => ['nullable', 'integer'],
        ]);

        $website->update([
            'template' => $validated['template'],
        ]);

        $label = $themes[$validated['template']]['label'];

        return redirect()
            ->route('websites.editor', ['website' => $website, 'section' => $validated['section_id'] ?? null])
            ->with('status', "Switched theme to \"{$label}\" without modifying any section content.");
    }

    public function updateSettings(Request $request, Website $website): RedirectResponse
    {
        Gate::authorize('update', $website);

        $themes = ThemeRegistry::all();
        $validated = $request->validate([
            'template' => ['required', 'string', Rule::in(array_keys($themes))],
            'website_title' => ['nullable', 'string', 'max:150'],
            'seo_meta_title' => ['nullable', 'string', 'max:150'],
            'seo_description' => ['nullable', 'string', 'max:320'],
            'primary_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'secondary_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'heading_font' => ['nullable', 'string', Rule::in(array_keys(ThemeRegistry::FONTS))],
            'body_font' => ['nullable', 'string', Rule::in(array_keys(ThemeRegistry::FONTS))],
            'button_style' => ['nullable', 'string', Rule::in(array_keys(ThemeRegistry::BUTTON_STYLES))],
            'show_category_badge' => ['nullable', 'boolean'],
            'navigation_items' => ['nullable', 'array'],
            'navigation_items.*' => ['nullable', 'string', 'max:60'],
            'logo_source_id' => ['nullable', 'integer'],
            'favicon_source_id' => ['nullable', 'integer'],
            'og_image_source_id' => ['nullable', 'integer'],
            'logo_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'favicon_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,ico', 'max:2048'],
            'og_image_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $settings = is_array($website->site_settings) ? $website->site_settings : [];

        foreach (['website_title', 'seo_meta_title', 'seo_description', 'primary_color', 'secondary_color', 'heading_font', 'body_font', 'button_style'] as $field) {
            if (array_key_exists($field, $validated)) {
                $val = trim(strip_tags((string) ($validated[$field] ?? '')));
                $settings[$field] = $val !== '' ? $val : null;
            }
        }

        $settings['show_category_badge'] = $request->boolean('show_category_badge', true);

        if (array_key_exists('navigation_items', $validated)) {
            $cleanNav = [];
            foreach ($validated['navigation_items'] ?? [] as $secId => $label) {
                $clean = trim(strip_tags((string) $label));
                if ($clean !== '') {
                    $cleanNav[(int) $secId] = $clean;
                }
            }
            $settings['navigation_items'] = $cleanNav;
        }

        foreach ([
            'logo_file' => 'logo_source_id',
            'favicon_file' => 'favicon_source_id',
            'og_image_file' => 'og_image_source_id',
        ] as $fileInput => $idKey) {
            if ($request->hasFile($fileInput)) {
                $photo = $this->storeOwnedPhoto($request, $website, $fileInput, 'Website Settings upload.');
                $settings[$idKey] = $photo->id;
            } elseif (array_key_exists($idKey, $validated)) {
                if (empty($validated[$idKey])) {
                    $settings[$idKey] = null;
                } else {
                    $owned = $this->findOwnedPhotoOrFail($website, (int) $validated[$idKey], $idKey);
                    $settings[$idKey] = $owned->id;
                }
            }
        }

        $website->update([
            'template' => $validated['template'],
            'site_settings' => $settings,
        ]);

        return redirect()
            ->route('websites.editor', ['website' => $website, 'tab' => 'settings'])
            ->with('status', 'Website settings and branding saved.');
    }

    public function storeSection(Request $request, Website $website, WebsiteBuilderService $builder): RedirectResponse
    {
        Gate::authorize('update', $website);

        $validated = $request->validate([
            'section_type' => ['required', 'string', Rule::in(SectionLibrary::allowedTypes())],
            'title' => ['nullable', 'string', 'max:120'],
            'creation_mode' => ['nullable', 'string', Rule::in(['manual', 'ai'])],
            'ai_instruction' => ['nullable', 'string', 'max:500'],
        ]);

        $type = $validated['section_type'];
        $mode = $validated['creation_mode'] ?? 'manual';

        if ($mode === 'ai') {
            try {
                $section = $builder->proposeNewSectionWithAi($website, $type, $validated['ai_instruction'] ?? null);

                return redirect()
                    ->route('websites.editor', ['website' => $website, 'section' => $section->id])
                    ->with('status', "Added \"{$section->title}\" with an AI proposal ready to review and accept.");
            } catch (Throwable $e) {
                return redirect()
                    ->route('websites.editor', $website)
                    ->with('error', $e->getMessage());
            }
        }

        $defaultTitle = SectionLibrary::definitions()[$type]['label'] ?? ucfirst($type);
        $title = trim(strip_tags((string) ($validated['title'] ?? ''))) ?: $defaultTitle;
        $nextOrder = ((int) $website->sections()->max('sort_order')) + 1;

        $verifiedFacts = $website->facts()
            ->where('verification_status', BusinessFact::STATUS_VERIFIED)
            ->whereNotNull('value')
            ->get()
            ->keyBy('fact_key');

        $photoUrls = $website->sources()
            ->where('website_id', $website->id)
            ->where('type', WebsiteSource::TYPE_PHOTO)
            ->get()
            ->map(fn ($s) => $s->publicFileUrl())
            ->filter()
            ->values()
            ->all();

        $content = SectionLibrary::defaultContentFor($type, $website, $verifiedFacts, $photoUrls);

        $section = $website->sections()->create([
            'section_type' => $type,
            'title' => $title,
            'content' => $content,
            'settings' => [
                'layout' => SectionLibrary::defaultLayout($type),
                'background' => 'default',
                'text_align' => 'left',
            ],
            'sort_order' => $nextOrder,
            'is_visible' => true,
            'version' => 1,
        ]);

        return redirect()
            ->route('websites.editor', ['website' => $website, 'section' => $section->id])
            ->with('status', "Added new \"{$section->title}\" section.");
    }

    public function duplicateSection(Website $website, WebsiteSection $section): RedirectResponse
    {
        Gate::authorize('update', $website);
        abort_if($section->website_id !== $website->id, 404);

        $clone = DB::transaction(function () use ($website, $section) {
            $website->sections()
                ->where('sort_order', '>', $section->sort_order)
                ->increment('sort_order');

            return $website->sections()->create([
                'section_type' => $section->section_type,
                'title' => $section->title.' (Copy)',
                'content' => $section->content,
                'settings' => $section->settings,
                'source_fact_keys' => $section->source_fact_keys,
                'sort_order' => $section->sort_order + 1,
                'is_visible' => $section->is_visible,
                'version' => 1,
            ]);
        });

        return redirect()
            ->route('websites.editor', ['website' => $website, 'section' => $clone->id])
            ->with('status', "Duplicated \"{$section->title}\".");
    }

    public function toggleVisibility(Website $website, WebsiteSection $section): RedirectResponse
    {
        Gate::authorize('update', $website);
        abort_if($section->website_id !== $website->id, 404);

        $section->update(['is_visible' => ! $section->is_visible]);

        $state = $section->is_visible ? 'visible' : 'hidden';

        return redirect()
            ->route('websites.editor', ['website' => $website, 'section' => $section->id])
            ->with('status', "\"{$section->title}\" is now {$state}.");
    }

    public function updateSection(
        Request $request,
        Website $website,
        WebsiteSection $section,
        UrlSafetyService $urlSafety
    ): RedirectResponse|JsonResponse {
        Gate::authorize('update', $website);
        abort_if($section->website_id !== $website->id, 404);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'heading' => ['nullable', 'string', 'max:200'],
            'subheading' => ['nullable', 'string', 'max:350'],
            'body' => ['nullable', 'string', 'max:5000'],
            'cta_label' => ['nullable', 'string', 'max:80'],
            'cta_url' => [
                'nullable',
                'string',
                'max:500',
                function (string $attribute, mixed $value, \Closure $fail) use ($urlSafety) {
                    $url = trim((string) $value);
                    if ($url !== '' && ! str_starts_with($url, '#')) {
                        $check = $urlSafety->validate($url);
                        if (! $check['safe']) {
                            $fail('Button link must be a #section anchor or a safe http/https URL.');
                        }
                    }
                },
            ],
            'is_visible' => ['nullable', 'boolean'],
            'layout' => ['nullable', 'string', Rule::in(array_keys(SectionLibrary::LAYOUT_OPTIONS))],
            'background' => ['nullable', 'string', Rule::in(array_keys(SectionLibrary::BACKGROUND_OPTIONS))],
            'background_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'text_align' => ['nullable', 'string', Rule::in(['left', 'center', 'right'])],
            'video_url' => ['nullable', 'url:http,https', 'max:500'],
            'image_source_id' => ['nullable', 'integer'],
            'image_url_external' => [
                'nullable',
                'url:http,https',
                'max:500',
                function (string $attribute, mixed $value, \Closure $fail) use ($urlSafety) {
                    $url = trim((string) $value);
                    if ($url !== '') {
                        $check = $urlSafety->validate($url);
                        if (! $check['safe']) {
                            $fail($check['reason'] ?? 'Unsafe external image URL.');
                        }
                    }
                },
            ],
            'remove_image' => ['nullable', 'boolean'],
            'gallery_source_ids' => ['nullable', 'array'],
            'gallery_source_ids.*' => ['integer'],
            'image_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'items' => ['nullable', 'array', 'max:30'],
            'items.*.title' => ['nullable', 'string', 'max:150'],
            'items.*.description' => ['nullable', 'string', 'max:500'],
            'items.*.price' => ['nullable', 'string', 'max:60'],
        ]);

        $content = $section->content ?? [];
        $content['heading'] = trim(strip_tags((string) ($validated['heading'] ?? '')));
        $content['subheading'] = trim(strip_tags((string) ($validated['subheading'] ?? '')));
        $content['body'] = trim(strip_tags((string) ($validated['body'] ?? '')));
        $content['cta_label'] = trim(strip_tags((string) ($validated['cta_label'] ?? '')));

        $ctaUrl = trim((string) ($validated['cta_url'] ?? ''));
        if ($ctaUrl !== '' && ! str_starts_with($ctaUrl, '#')) {
            $check = $urlSafety->validate($ctaUrl);
            if (! $check['safe']) {
                throw ValidationException::withMessages(['cta_url' => 'Button link must be a #section anchor or a safe http/https URL.']);
            }
        }
        $content['cta_url'] = $ctaUrl !== '' ? $ctaUrl : null;

        if (array_key_exists('items', $validated)) {
            $cleanItems = [];
            foreach ($validated['items'] ?? [] as $item) {
                $itemTitle = trim(strip_tags((string) ($item['title'] ?? '')));
                if ($itemTitle === '') {
                    continue;
                }
                $cleanItems[] = [
                    'title' => $itemTitle,
                    'description' => trim(strip_tags((string) ($item['description'] ?? ''))) ?: null,
                    'price' => trim(strip_tags((string) ($item['price'] ?? ''))) ?: null,
                ];
            }
            $content['items'] = $cleanItems;
        }

        if ($request->boolean('remove_image')) {
            unset($content['image_url'], $content['image_is_stock']);
        }

        if ($request->hasFile('image_file')) {
            $newPhoto = $this->storeOwnedPhoto($request, $website, 'image_file', 'Uploaded from Website Editor.');
            $content['image_url'] = $newPhoto->publicFileUrl();
            unset($content['image_is_stock']);
        } elseif (! empty($validated['image_source_id'])) {
            $selectedPhoto = $this->findOwnedPhotoOrFail($website, (int) $validated['image_source_id'], 'image_source_id');
            $content['image_url'] = $selectedPhoto->publicFileUrl();
            unset($content['image_is_stock']);
        } elseif (! empty($validated['image_url_external'])) {
            $extUrl = trim((string) $validated['image_url_external']);
            $safety = $urlSafety->validate($extUrl);
            if (! $safety['safe']) {
                throw ValidationException::withMessages(['image_url_external' => $safety['reason'] ?? 'Unsafe external image URL.']);
            }
            $content['image_url'] = $extUrl;
            unset($content['image_is_stock']);
        }

        if ($section->section_type === 'gallery' && array_key_exists('gallery_source_ids', $validated)) {
            $galleryIds = array_map('intval', $validated['gallery_source_ids'] ?? []);
            $ownedPhotos = WebsiteSource::query()
                ->whereIn('id', $galleryIds)
                ->where('website_id', $website->id)
                ->where('type', WebsiteSource::TYPE_PHOTO)
                ->get();

            if ($ownedPhotos->count() !== count(array_unique($galleryIds))) {
                throw ValidationException::withMessages([
                    'gallery_source_ids' => 'One or more selected gallery images do not belong to this website.',
                ]);
            }

            $content['images'] = $ownedPhotos->map(fn ($p) => $p->publicFileUrl())->filter()->values()->all();
        }

        $settings = is_array($section->settings) ? $section->settings : [];
        foreach (['layout', 'background', 'background_color', 'text_align', 'video_url'] as $sKey) {
            if (array_key_exists($sKey, $validated)) {
                $settings[$sKey] = $validated[$sKey] ?: ($settings[$sKey] ?? null);
            }
        }

        $section->update([
            'previous_content' => [
                'title' => $section->title,
                'content' => $section->content,
                'settings' => $section->settings,
                'version' => $section->version,
            ],
            'title' => trim(strip_tags($validated['title'])),
            'content' => $content,
            'settings' => $settings,
            'is_visible' => $request->boolean('is_visible', false),
            'version' => ((int) $section->version) + 1,
        ]);

        if ($request->expectsJson()) {
            $freshWebsite = $website->fresh(['sections' => fn ($q) => $q->orderBy('sort_order'), 'sources']);

            return response()->json([
                'message' => "Saved \"{$section->title}\".",
                'section' => $section->fresh(),
                'preview_html' => view('websites.partials.preview-canvas', ['website' => $freshWebsite])->render(),
            ]);
        }

        return redirect()
            ->route('websites.editor', ['website' => $website, 'section' => $section->id])
            ->with('status', "Saved changes to \"{$section->title}\".");
    }

    public function moveSection(Request $request, Website $website, WebsiteSection $section): RedirectResponse
    {
        Gate::authorize('update', $website);
        abort_if($section->website_id !== $website->id, 404);

        $validated = $request->validate([
            'direction' => ['required', Rule::in(['up', 'down'])],
        ]);

        DB::transaction(function () use ($website, $section, $validated) {
            $ordered = $website->sections()->orderBy('sort_order')->orderBy('id')->get()->values();
            $index = $ordered->search(fn ($s) => $s->id === $section->id);

            if ($index === false) {
                return;
            }

            $swapIndex = $validated['direction'] === 'up' ? $index - 1 : $index + 1;
            if ($swapIndex < 0 || $swapIndex >= $ordered->count()) {
                return;
            }

            $items = $ordered->all();
            $temp = $items[$index];
            $items[$index] = $items[$swapIndex];
            $items[$swapIndex] = $temp;

            foreach ($items as $pos => $sec) {
                $sec->update(['sort_order' => $pos + 1]);
            }
        });

        return redirect()
            ->route('websites.editor', ['website' => $website, 'section' => $section->id])
            ->with('status', "Updated section order for \"{$section->title}\".");
    }

    public function reorderSections(Request $request, Website $website): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $website);

        $validated = $request->validate([
            'section_ids' => ['required', 'array', 'min:1'],
            'section_ids.*' => ['integer'],
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['section_ids'])));
        $ownedCount = $website->sections()->whereIn('id', $ids)->count();

        if ($ownedCount !== count($ids)) {
            throw ValidationException::withMessages([
                'section_ids' => 'Invalid section list for this website.',
            ]);
        }

        DB::transaction(function () use ($website, $ids) {
            foreach ($ids as $pos => $id) {
                $website->sections()->where('id', $id)->update(['sort_order' => $pos + 1]);
            }
        });

        if ($request->expectsJson()) {
            $freshWebsite = $website->fresh(['sections' => fn ($q) => $q->orderBy('sort_order'), 'sources']);

            return response()->json([
                'message' => 'Section order saved.',
                'preview_html' => view('websites.partials.preview-canvas', ['website' => $freshWebsite])->render(),
            ]);
        }

        return back()->with('status', 'Section order saved.');
    }

    public function destroySection(Website $website, WebsiteSection $section): RedirectResponse
    {
        Gate::authorize('update', $website);
        abort_if($section->website_id !== $website->id, 404);

        $title = $section->title;
        DB::transaction(function () use ($website, $section) {
            $section->delete();
            $remaining = $website->sections()->orderBy('sort_order')->orderBy('id')->get();
            foreach ($remaining as $pos => $sec) {
                $sec->update(['sort_order' => $pos + 1]);
            }
        });

        return redirect()
            ->route('websites.editor', $website)
            ->with('status', "Removed \"{$title}\". You can restore it from Deleted Sections if needed.");
    }

    public function restoreSection(Website $website, int $sectionId): RedirectResponse
    {
        Gate::authorize('update', $website);

        $section = WebsiteSection::onlyTrashed()
            ->where('website_id', $website->id)
            ->where('id', $sectionId)
            ->firstOrFail();

        $nextOrder = ((int) $website->sections()->max('sort_order')) + 1;
        $section->restore();
        $section->update(['sort_order' => $nextOrder]);

        return redirect()
            ->route('websites.editor', ['website' => $website, 'section' => $section->id])
            ->with('status', "Restored \"{$section->title}\".");
    }

    public function regenerateSection(
        Request $request,
        Website $website,
        WebsiteSection $section,
        WebsiteBuilderService $builder
    ): RedirectResponse {
        Gate::authorize('update', $website);
        abort_if($section->website_id !== $website->id, 404);

        $validated = $request->validate([
            'instruction' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $builder->proposeSectionRegeneration($section, $validated['instruction'] ?? null);

            return redirect()
                ->route('websites.editor', ['website' => $website, 'section' => $section->id])
                ->with('status', "AI proposal ready for \"{$section->title}\". Review and accept or reject it in the right panel.");
        } catch (Throwable $e) {
            return redirect()
                ->route('websites.editor', ['website' => $website, 'section' => $section->id])
                ->with('error', $e->getMessage());
        }
    }

    public function acceptProposal(
        Website $website,
        WebsiteSection $section,
        WebsiteBuilderService $builder
    ): RedirectResponse {
        Gate::authorize('update', $website);
        abort_if($section->website_id !== $website->id, 404);

        try {
            $builder->acceptSectionProposal($section);

            return redirect()
                ->route('websites.editor', ['website' => $website, 'section' => $section->id])
                ->with('status', "Accepted AI proposal for \"{$section->title}\".");
        } catch (Throwable $e) {
            return redirect()
                ->route('websites.editor', ['website' => $website, 'section' => $section->id])
                ->with('error', $e->getMessage());
        }
    }

    public function rejectProposal(
        Website $website,
        WebsiteSection $section,
        WebsiteBuilderService $builder
    ): RedirectResponse {
        Gate::authorize('update', $website);
        abort_if($section->website_id !== $website->id, 404);

        $builder->rejectSectionProposal($section);

        return redirect()
            ->route('websites.editor', ['website' => $website, 'section' => $section->id])
            ->with('status', "Rejected AI proposal; original \"{$section->title}\" content preserved.");
    }

    protected function storeOwnedPhoto(Request $request, Website $website, string $inputName, string $notes): WebsiteSource
    {
        $file = $request->file($inputName);
        $path = $file->store("websites/{$website->id}/photos", 'local');

        return $website->sources()->create([
            'uploaded_by' => $request->user()->id,
            'type' => WebsiteSource::TYPE_PHOTO,
            'label' => $file->getClientOriginalName(),
            'original_filename' => $file->getClientOriginalName(),
            'file_path' => $path,
            'storage_disk' => 'local',
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'extraction_status' => WebsiteSource::STATUS_EXTRACTED,
            'extraction_notes' => $notes,
            'extracted_at' => now(),
        ]);
    }

    protected function findOwnedPhotoOrFail(Website $website, int $sourceId, string $errorField): WebsiteSource
    {
        $photo = WebsiteSource::query()
            ->where('id', $sourceId)
            ->where('website_id', $website->id)
            ->where('type', WebsiteSource::TYPE_PHOTO)
            ->first();

        if (! $photo) {
            throw ValidationException::withMessages([
                $errorField => 'Selected image does not belong to this website.',
            ]);
        }

        return $photo;
    }
}
