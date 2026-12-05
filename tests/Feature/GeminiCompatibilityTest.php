<?php

namespace Tests\Feature;

use App\Models\BusinessFact;
use App\Models\User;
use App\Models\Website;
use App\Models\WebsiteSource;
use App\Services\AI\GeminiService;
use App\Services\Extraction\DocumentParserService;
use App\Services\Extraction\FactVerificationService;
use App\Services\Extraction\WebSearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class GeminiCompatibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_uses_gemini_3_5_flash_lite_by_default_and_supports_text_and_json_generation(): void
    {
        config([
            'services.gemini.api_key' => 'mock-secret-key',
            'services.gemini.model' => null,
            'services.gemini.base_url' => 'https://generativelanguage.googleapis.com/v1beta',
        ]);

        $capturedUrls = [];
        $capturedHeaders = [];

        Http::fake([
            'generativelanguage.googleapis.com/*' => function ($request) use (&$capturedUrls, &$capturedHeaders) {
                $capturedUrls[] = $request->url();
                $capturedHeaders[] = $request->header('x-goog-api-key');

                $body = json_encode($request->data());
                if (str_contains((string) $body, 'application\/json')) {
                    return Http::response([
                        'candidates' => [[
                            'content' => ['parts' => [['text' => '{"ok":true,"title":"Buildora Cafe"}']]],
                        ]],
                    ], 200);
                }

                return Http::response([
                    'candidates' => [[
                        'content' => ['parts' => [['text' => 'Clean plain text summary.']]],
                    ]],
                ], 200);
            },
        ]);

        $gemini = app(GeminiService::class);
        $this->assertSame('gemini-3.5-flash-lite', $gemini->modelName());

        $text = $gemini->generateText('Summarize cleanly.', 'Northside Cafe in Austin.');
        $this->assertSame('Clean plain text summary.', $text);

        $json = $gemini->generateJson('Return JSON.', 'Northside Cafe in Austin.');
        $this->assertSame(['ok' => true, 'title' => 'Buildora Cafe'], $json);

        foreach ($capturedUrls as $url) {
            $this->assertSame(
                'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent',
                $url
            );
            $this->assertStringNotContainsString('mock-secret-key', $url);
        }

        foreach ($capturedHeaders as $hdr) {
            $this->assertSame(['mock-secret-key'], $hdr);
        }
    }

    public function test_vision_extraction_and_grounded_search_use_configured_model(): void
    {
        Storage::fake('local');
        config([
            'services.gemini.api_key' => 'mock-secret-key',
            'services.gemini.model' => 'gemini-3.5-flash-lite',
        ]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => function ($request) {
                $this->assertStringContainsString('models/gemini-3.5-flash-lite:generateContent', $request->url());
                $data = $request->data();

                if (isset($data['tools'])) {
                    return Http::response([
                        'candidates' => [[
                            'content' => ['parts' => [[
                                'text' => json_encode([
                                    'summary' => 'Matched Austin business.',
                                    'candidates' => [[
                                        'title' => 'Northside Cafe',
                                        'url' => 'https://northside.example',
                                        'city_mentioned' => 'Austin',
                                        'description' => 'Coffee & pastries in Austin.',
                                        'extracted_facts' => ['phone' => '512-555-0101'],
                                    ]],
                                ]),
                            ]]],
                            'groundingMetadata' => [
                                'groundingChunks' => [[
                                    'web' => ['uri' => 'https://northside.example', 'title' => 'Northside Cafe'],
                                ]],
                            ],
                        ]],
                    ], 200);
                }

                return Http::response([
                    'candidates' => [[
                        'content' => ['parts' => [[
                            'text' => json_encode([
                                'scene_description' => 'Coffee counter interior.',
                                'legible_text' => 'NORTHSIDE',
                            ]),
                        ]]],
                    ]],
                ], 200);
            },
        ]);

        $user = User::factory()->create();
        $website = Website::create([
            'user_id' => $user->id,
            'business_name' => 'Northside Cafe',
            'city' => 'Austin',
            'category' => 'Restaurant & Cafe',
        ]);

        $photo = UploadedFile::fake()->image('counter.png', 200, 200);
        $path = $photo->store("websites/{$website->id}/photos", 'local');

        $source = WebsiteSource::create([
            'website_id' => $website->id,
            'uploaded_by' => $user->id,
            'type' => WebsiteSource::TYPE_PHOTO,
            'label' => 'counter.png',
            'original_filename' => 'counter.png',
            'file_path' => $path,
            'storage_disk' => 'local',
            'mime_type' => 'image/png',
            'file_size' => $photo->getSize(),
            'extraction_status' => WebsiteSource::STATUS_PENDING,
        ]);

        $parsed = app(DocumentParserService::class)->extract($source);
        $this->assertSame(WebsiteSource::STATUS_EXTRACTED, $parsed->extraction_status);
        $this->assertStringContainsString('Coffee counter interior.', (string) $parsed->extracted_text);

        $search = app(WebSearchService::class)->searchForWebsite($website);
        $this->assertSame(1, $search['count']);
        $this->assertDatabaseHas('web_search_results', [
            'website_id' => $website->id,
            'url' => 'https://northside.example',
        ]);
    }

    public function test_api_quota_failure_preserves_deterministic_extraction_and_redacts_api_key(): void
    {
        Storage::fake('local');
        config([
            'services.gemini.api_key' => 'secret-should-never-leak',
            'services.gemini.model' => 'gemini-3.5-flash-lite',
        ]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'error' => [
                    'status' => 'RESOURCE_EXHAUSTED',
                    'message' => 'Quota exceeded for key secret-should-never-leak',
                ],
            ], 429),
        ]);

        $gemini = app(GeminiService::class);

        try {
            $gemini->generateJson('Return JSON', 'Test');
            $this->fail('Expected RuntimeException on HTTP 429.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('rate limit or quota exceeded', $e->getMessage());
            $this->assertStringNotContainsString('secret-should-never-leak', $e->getMessage());
            $this->assertStringContainsString('[REDACTED]', $e->getMessage());
        }

        // FactVerificationService preserves deterministic facts and reports warning (mode != gemini)
        $user = User::factory()->create();
        $website = Website::create([
            'user_id' => $user->id,
            'business_name' => 'Fallback Biz',
            'city' => 'Austin',
            'category' => 'Home Services & Trades',
        ]);

        Storage::disk('local')->put("websites/{$website->id}/info.txt", 'Phone: 512-555-0199 Email: help@fallback.example');
        WebsiteSource::create([
            'website_id' => $website->id,
            'type' => WebsiteSource::TYPE_TXT,
            'label' => 'info.txt',
            'original_filename' => 'info.txt',
            'file_path' => "websites/{$website->id}/info.txt",
            'storage_disk' => 'local',
            'extraction_status' => WebsiteSource::STATUS_PENDING,
        ]);

        $analysis = app(FactVerificationService::class)->analyzeWebsiteSources($website);

        $this->assertSame('deterministic', $analysis['mode']);
        $this->assertNotNull($analysis['warning']);
        $this->assertStringNotContainsString('secret-should-never-leak', $analysis['warning']);

        $this->assertDatabaseHas('business_facts', [
            'website_id' => $website->id,
            'fact_key' => 'phone',
            'value' => '512-555-0199',
            'verification_status' => BusinessFact::STATUS_UNVERIFIED,
        ]);
    }
}
