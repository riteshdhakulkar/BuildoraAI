<?php

namespace App\Services\Media;

use App\Models\Website;
use App\Models\WebsiteSource;
use App\Services\Security\UrlSafetyService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class ImageProviderService
{
    public function __construct(protected UrlSafetyService $urlSafety) {}

    /**
     * Collect all visual media options available for a website, prioritizing
     * owner-uploaded business photos first, then optional licensed stock photos
     * (never presented as actual business photos).
     *
     * @return array{owner_photos: array<int, array<string, mixed>>, stock_photos: array<int, array<string, mixed>>}
     */
    public function resolveForWebsite(Website $website): array
    {
        $ownerPhotos = $website->sources()
            ->where('website_id', $website->id)
            ->where('type', WebsiteSource::TYPE_PHOTO)
            ->latest()
            ->get()
            ->map(fn (WebsiteSource $s) => [
                'id' => $s->id,
                'url' => $s->publicFileUrl(),
                'label' => $s->original_filename ?? $s->label,
                'is_stock' => false,
                'attribution' => 'Uploaded Business Photo',
            ])
            ->filter(fn ($item) => filled($item['url']))
            ->values()
            ->all();

        $stockPhotos = [];
        if (empty($ownerPhotos)) {
            $stockPhotos = $this->fetchOptionalStockPhotos($website->category);
        }

        return [
            'owner_photos' => $ownerPhotos,
            'stock_photos' => $stockPhotos,
        ];
    }

    public function validateExternalImageUrl(string $url): array
    {
        return $this->urlSafety->validate($url);
    }

    /**
     * Query Pexels or Unsplash ONLY when an API key is explicitly configured in .env.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function fetchOptionalStockPhotos(string $category): array
    {
        $pexelsKey = config('services.pexels.api_key');
        if (filled($pexelsKey)) {
            try {
                $res = Http::timeout(6)
                    ->withHeaders(['Authorization' => $pexelsKey])
                    ->get('https://api.pexels.com/v1/search', [
                        'query' => $category,
                        'per_page' => 4,
                        'orientation' => 'landscape',
                    ]);

                if ($res->successful()) {
                    return collect($res->json('photos', []))->map(fn ($p) => [
                        'id' => null,
                        'url' => data_get($p, 'src.large'),
                        'label' => (string) data_get($p, 'alt', $category.' Stock Visual'),
                        'is_stock' => true,
                        'attribution' => 'Licensed stock image (Pexels) — illustrative only, not an actual business photo',
                    ])->filter(fn ($item) => filled($item['url']))->values()->all();
                }
            } catch (Throwable $e) {
                Log::info('Optional Pexels stock lookup skipped', ['message' => $e->getMessage()]);
            }
        }

        return [];
    }
}
