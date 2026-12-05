<?php

namespace App\Services\Extraction;

use App\Models\WebsiteSource;
use App\Services\Security\UrlSafetyService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class SocialAndLinkCollectorService
{
    public const SOCIAL_PLATFORMS = [
        'instagram.com',
        'facebook.com',
        'fb.com',
        'linkedin.com',
        'maps.google.com',
        'g.page',
    ];

    public function __construct(protected UrlSafetyService $urlSafety) {}

    public function collect(WebsiteSource $source): WebsiteSource
    {
        $url = trim((string) $source->url);
        $safety = $this->urlSafety->validate($url);

        if (! $safety['safe']) {
            $source->update([
                'extraction_status' => WebsiteSource::STATUS_FAILED,
                'extraction_notes' => 'Blocked unsafe URL: '.$safety['reason'],
                'error_message' => $safety['reason'],
                'extracted_at' => now(),
            ]);

            return $source->fresh();
        }

        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? 'https');
        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '/';
        $isSocialOrMap = $this->isRestrictedPlatformHost($host, $path);

        // Respect robots.txt before fetching content.
        if (! $this->allowedByRobotsTxt($scheme, $host, $path)) {
            $source->update([
                'extraction_status' => WebsiteSource::STATUS_INACCESSIBLE,
                'extraction_notes' => "Access disallowed by {$host}'s robots.txt policy. Buildora AI respects site rules—please upload screenshots, PDFs, or enter details manually.",
                'error_message' => 'Blocked by robots.txt',
                'metadata' => ['host' => $host, 'robots_blocked' => true],
                'extracted_at' => now(),
            ]);

            return $source->fresh();
        }

        try {
            $response = Http::timeout(8)
                ->withOptions(['allow_redirects' => ['max' => 3, 'track_redirects' => true]])
                ->withUserAgent('BuildoraAI-FactVerifier/1.0 (+https://buildora.ai)')
                ->get($url);

            $status = $response->status();
            $body = $response->body();

            if (in_array($status, [401, 403, 429, 999], true)) {
                return $this->markInaccessible(
                    $source,
                    $host,
                    $status,
                    "Platform returned HTTP {$status} (automated access restricted)."
                );
            }

            if ($response->failed()) {
                $source->update([
                    'extraction_status' => WebsiteSource::STATUS_FAILED,
                    'extraction_notes' => "Could not retrieve URL (HTTP {$status}). Please verify the link or enter information manually.",
                    'error_message' => "HTTP {$status}",
                    'metadata' => ['host' => $host, 'http_status' => $status],
                    'extracted_at' => now(),
                ]);

                return $source->fresh();
            }

            if ($this->looksLikeLoginOrBotWall($body, $isSocialOrMap)) {
                return $this->markInaccessible(
                    $source,
                    $host,
                    $status,
                    'The page requires login, JavaScript rendering, or anti-bot verification. Buildora AI never bypasses platform restrictions.'
                );
            }

            $extracted = $this->extractPublicHtmlContent($body);

            if ($extracted === '') {
                if ($isSocialOrMap) {
                    return $this->markInaccessible(
                        $source,
                        $host,
                        $status,
                        'No public business text could be read from this platform without logging in.'
                    );
                }

                $source->update([
                    'extraction_status' => WebsiteSource::STATUS_INACCESSIBLE,
                    'extraction_notes' => 'Page returned no readable static business text (it may require JavaScript rendering). Upload a PDF/TXT or confirm details manually.',
                    'error_message' => 'No readable public text found.',
                    'metadata' => ['host' => $host, 'http_status' => $status],
                    'extracted_at' => now(),
                ]);

                return $source->fresh();
            }

            $source->update([
                'content_hash' => hash('sha256', $extracted),
                'extracted_text' => $extracted,
                'extraction_status' => WebsiteSource::STATUS_EXTRACTED,
                'extraction_notes' => 'Publicly accessible business information retrieved from URL.',
                'error_message' => null,
                'metadata' => ['host' => $host, 'http_status' => $status],
                'extracted_at' => now(),
            ]);
        } catch (Throwable $e) {
            Log::info('URL source collection failed', [
                'source_id' => $source->id,
                'host' => $host,
                'message' => $e->getMessage(),
            ]);

            $source->update([
                'extraction_status' => WebsiteSource::STATUS_INACCESSIBLE,
                'extraction_notes' => 'Could not reach URL automatically ('.$e->getMessage().'). Please upload screenshots/PDFs or enter details manually.',
                'error_message' => $e->getMessage(),
                'metadata' => ['host' => $host],
                'extracted_at' => now(),
            ]);
        }

        return $source->fresh();
    }

    protected function markInaccessible(WebsiteSource $source, string $host, int $status, string $reason): WebsiteSource
    {
        $source->update([
            'extracted_text' => null,
            'extraction_status' => WebsiteSource::STATUS_INACCESSIBLE,
            'extraction_notes' => "{$reason} Please upload screenshots, export a PDF/TXT, or enter the business details manually below.",
            'error_message' => $reason,
            'metadata' => ['host' => $host, 'http_status' => $status, 'requires_manual_or_screenshot' => true],
            'extracted_at' => now(),
        ]);

        return $source->fresh();
    }

    protected function isRestrictedPlatformHost(string $host, string $path): bool
    {
        foreach (self::SOCIAL_PLATFORMS as $platform) {
            if ($host === $platform || str_ends_with($host, '.'.$platform)) {
                return true;
            }
        }

        return str_contains($host, 'google.') && str_starts_with($path, '/maps');
    }

    protected function allowedByRobotsTxt(string $scheme, string $host, string $targetPath): bool
    {
        try {
            $robotsUrl = "{$scheme}://{$host}/robots.txt";
            $res = Http::timeout(4)->withUserAgent('BuildoraAI-FactVerifier/1.0')->get($robotsUrl);

            if ($res->failed()) {
                return true;
            }

            $lines = preg_split('/\r\n|\r|\n/', $res->body()) ?: [];
            $applies = false;

            foreach ($lines as $rawLine) {
                $line = trim(preg_replace('/#.*$/', '', $rawLine) ?? '');
                if ($line === '') {
                    continue;
                }

                if (stripos($line, 'User-agent:') === 0) {
                    $agent = trim(substr($line, 11));
                    $applies = ($agent === '*' || stripos($agent, 'BuildoraAI') !== false);
                    continue;
                }

                if ($applies && stripos($line, 'Disallow:') === 0) {
                    $rule = trim(substr($line, 9));
                    if ($rule === '/' || ($rule !== '' && str_starts_with($targetPath ?: '/', $rule))) {
                        return false;
                    }
                }
            }
        } catch (Throwable) {
            return true;
        }

        return true;
    }

    protected function looksLikeLoginOrBotWall(string $html, bool $isSocialOrMap): bool
    {
        $lower = strtolower($html);

        $wallSignals = [
            'accounts/login',
            'authwall',
            'checkpoint',
            'verify you are human',
            'cf-turnstile',
            'g-recaptcha',
            'hcaptcha',
            'enable javascript to view',
            'log in to facebook',
            'login • instagram',
            'sign in to linkedin',
        ];

        foreach ($wallSignals as $signal) {
            if (str_contains($lower, $signal)) {
                return true;
            }
        }

        if ($isSocialOrMap && mb_strlen(trim(strip_tags($html))) < 120) {
            return true;
        }

        return false;
    }

    protected function extractPublicHtmlContent(string $html): string
    {
        $chunks = [];

        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $m)) {
            $title = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5));
            if ($title !== '') {
                $chunks[] = 'Title: '.$title;
            }
        }

        if (preg_match('/<meta[^>]+name=["\']description["\'][^>]+content=["\']([^"\']*)["\']/is', $html, $m)
            || preg_match('/<meta[^>]+property=["\']og:description["\'][^>]+content=["\']([^"\']*)["\']/is', $html, $m)) {
            $desc = trim(html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5));
            if ($desc !== '') {
                $chunks[] = 'Description: '.$desc;
            }
        }

        if (preg_match_all('/<script[^>]+type=["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/is', $html, $ldMatches)) {
            foreach ($ldMatches[1] as $jsonRaw) {
                $decoded = json_decode(trim($jsonRaw), true);
                if (is_array($decoded)) {
                    $chunks[] = 'Structured Schema: '.json_encode($decoded, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                }
            }
        }

        $stripped = preg_replace('/<(script|style|noscript|svg)[^>]*>.*?<\/\1>/is', ' ', $html) ?? $html;
        $bodyText = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($stripped), ENT_QUOTES | ENT_HTML5)) ?? '');

        if ($bodyText !== '') {
            $chunks[] = 'Page Text: '.mb_substr($bodyText, 0, 4000);
        }

        return trim(implode("\n", $chunks));
    }
}

