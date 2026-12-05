<?php

namespace Tests\Feature;

use App\Models\BusinessFact;
use App\Models\WebSearchResult;
use App\Models\Website;
use App\Models\WebsiteSource;
use App\Services\Extraction\DocumentParserService;
use App\Services\Extraction\FactVerificationService;
use App\Services\Security\UrlSafetyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class ExtractionEngineTest extends TestCase
{
    use RefreshDatabase;

    public function test_pdf_txt_docx_and_csv_extraction(): void
    {
        Storage::fake('local');
        config(['services.gemini.api_key' => null]);

        $user = \App\Models\User::factory()->create();
        $website = Website::create([
            'user_id' => $user->id,
            'business_name' => 'Apex Bakery',
            'city' => 'Chicago',
            'category' => 'Restaurant & Cafe',
        ]);

        $pdfFile = $this->makeMinimalPdf('brochure.pdf', 'Apex Bakery Chicago Phone 312-555-0190');
        $txtFile = UploadedFile::fake()->createWithContent('hours.txt', "Opening Hours: Mon-Sat 8am - 6pm\nEmail: baker@apex.example");
        $docxFile = $this->makeDocx('about.docx', 'Artisan sourdough breads baked fresh daily in Chicago.');
        $csvFile = UploadedFile::fake()->createWithContent('prices.csv', "Item,Price\nSourdough Loaf,\$8\nCroissant,\$4");

        $parser = app(DocumentParserService::class);

        $sources = [
            ['file' => $pdfFile, 'type' => WebsiteSource::TYPE_PDF, 'expected' => 'Apex Bakery Chicago'],
            ['file' => $txtFile, 'type' => WebsiteSource::TYPE_TXT, 'expected' => 'Opening Hours: Mon-Sat 8am - 6pm'],
            ['file' => $docxFile, 'type' => WebsiteSource::TYPE_DOCX, 'expected' => 'Artisan sourdough breads'],
            ['file' => $csvFile, 'type' => WebsiteSource::TYPE_PRICE_LIST, 'expected' => 'Item: Sourdough Loaf | Price: $8'],
        ];

        foreach ($sources as $spec) {
            $path = $spec['file']->store("websites/{$website->id}/documents", 'local');
            $source = WebsiteSource::create([
                'website_id' => $website->id,
                'uploaded_by' => $user->id,
                'type' => $spec['type'],
                'label' => $spec['file']->getClientOriginalName(),
                'original_filename' => $spec['file']->getClientOriginalName(),
                'file_path' => $path,
                'storage_disk' => 'local',
                'mime_type' => $spec['file']->getMimeType(),
                'file_size' => $spec['file']->getSize(),
                'extraction_status' => WebsiteSource::STATUS_PENDING,
            ]);

            $parsed = $parser->extract($source);
            $this->assertSame(WebsiteSource::STATUS_EXTRACTED, $parsed->extraction_status);
            $this->assertStringContainsString($spec['expected'], (string) $parsed->extracted_text);
            $this->assertNotNull($parsed->extracted_at);
            $this->assertNotNull($parsed->content_hash);
        }
    }

    public function test_invalid_empty_and_corrupted_files_fail_safely(): void
    {
        Storage::fake('local');
        $user = \App\Models\User::factory()->create();
        $website = Website::create([
            'user_id' => $user->id,
            'business_name' => 'Test Biz',
            'city' => 'Boston',
            'category' => 'Retail & Boutique',
        ]);

        $parser = app(DocumentParserService::class);

        $badCases = [
            'empty.txt' => '',
            'corrupt.pdf' => 'not-a-valid-pdf-stream',
            'corrupt.docx' => 'corrupted-zip-bytes',
            'corrupt.json' => '{broken json',
            'unsupported.xyz' => 'some data',
        ];

        foreach ($badCases as $name => $content) {
            $path = "websites/{$website->id}/documents/{$name}";
            Storage::disk('local')->put($path, $content);

            $source = WebsiteSource::create([
                'website_id' => $website->id,
                'type' => WebsiteSource::TYPE_PDF,
                'label' => $name,
                'original_filename' => $name,
                'file_path' => $path,
                'storage_disk' => 'local',
                'file_size' => strlen($content),
                'extraction_status' => WebsiteSource::STATUS_PENDING,
            ]);

            $result = $parser->extract($source);
            $this->assertSame(WebsiteSource::STATUS_FAILED, $result->extraction_status, "Expected {$name} to fail safely.");
            $this->assertNotNull($result->error_message);
        }
    }

    public function test_image_processing_uses_gemini_vision_when_configured(): void
    {
        Storage::fake('local');
        config(['services.gemini.api_key' => 'test-mock-key']);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'scene_description' => 'Modern dental clinic reception desk with signage.',
                                'legible_text' => 'Harbor Dental Clinic',
                            ]),
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        $user = \App\Models\User::factory()->create();
        $website = Website::create([
            'user_id' => $user->id,
            'business_name' => 'Harbor Dental',
            'city' => 'Austin',
            'category' => 'Dental & Medical Clinic',
        ]);

        $img = UploadedFile::fake()->image('front.jpg', 640, 480);
        $path = $img->store("websites/{$website->id}/photos", 'local');

        $source = WebsiteSource::create([
            'website_id' => $website->id,
            'type' => WebsiteSource::TYPE_PHOTO,
            'label' => 'front.jpg',
            'original_filename' => 'front.jpg',
            'file_path' => $path,
            'storage_disk' => 'local',
            'mime_type' => 'image/jpeg',
            'file_size' => $img->getSize(),
            'extraction_status' => WebsiteSource::STATUS_PENDING,
        ]);

        $parsed = app(DocumentParserService::class)->extract($source);

        $this->assertSame(WebsiteSource::STATUS_EXTRACTED, $parsed->extraction_status);
        $this->assertStringContainsString('Modern dental clinic reception desk', (string) $parsed->extracted_text);
        $this->assertSame(640, $parsed->metadata['width']);
    }

    public function test_inaccessible_social_links_and_ssrf_urls_are_handled_honestly(): void
    {
        Http::fake([
            'https://instagram.com/robots.txt' => Http::response('', 404),
            'https://instagram.com/mybiz' => Http::response('<html><title>Login • Instagram</title></html>', 403),
            'https://facebook.com/robots.txt' => Http::response("User-agent: *\nDisallow: /", 200),
        ]);

        $user = \App\Models\User::factory()->create();
        $website = Website::create([
            'user_id' => $user->id,
            'business_name' => 'MyBiz',
            'city' => 'Austin',
            'category' => 'Salon & Spa',
        ]);

        $ig = WebsiteSource::create([
            'website_id' => $website->id,
            'type' => WebsiteSource::TYPE_INSTAGRAM,
            'label' => 'Instagram Profile',
            'url' => 'https://instagram.com/mybiz',
            'extraction_status' => WebsiteSource::STATUS_PENDING,
        ]);

        $fb = WebsiteSource::create([
            'website_id' => $website->id,
            'type' => WebsiteSource::TYPE_FACEBOOK,
            'label' => 'Facebook Page',
            'url' => 'https://facebook.com/mybiz',
            'extraction_status' => WebsiteSource::STATUS_PENDING,
        ]);

        $collector = app(\App\Services\Extraction\SocialAndLinkCollectorService::class);
        $igResult = $collector->collect($ig);
        $fbResult = $collector->collect($fb);

        $this->assertSame(WebsiteSource::STATUS_INACCESSIBLE, $igResult->extraction_status);
        $this->assertStringContainsString('screenshots', (string) $igResult->extraction_notes);
        $this->assertSame(WebsiteSource::STATUS_INACCESSIBLE, $fbResult->extraction_status);
        $this->assertStringContainsString('robots.txt', (string) $fbResult->extraction_notes);

        // SSRF check
        $safety = app(UrlSafetyService::class);
        $this->assertFalse($safety->validate('http://127.0.0.1:8000/admin')['safe']);
        $this->assertFalse($safety->validate('http://169.254.169.254/latest/meta-data')['safe']);
        $this->assertFalse($safety->validate('file:///etc/passwd')['safe']);
    }

    public function test_duplicate_business_search_results_require_owner_confirmation(): void
    {
        config(['services.gemini.api_key' => 'test-mock-key']);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'summary' => 'Found multiple businesses named Sunrise Cafe across different cities.',
                                'candidates' => [
                                    [
                                        'title' => 'Sunrise Cafe — Austin',
                                        'url' => 'https://sunrisecafe-austin.example',
                                        'city_mentioned' => 'Austin',
                                        'description' => 'Breakfast & coffee in Austin, TX.',
                                        'extracted_facts' => ['phone' => '512-555-1111'],
                                    ],
                                    [
                                        'title' => 'Sunrise Cafe — Seattle',
                                        'url' => 'https://sunrisecafe-seattle.example',
                                        'city_mentioned' => 'Seattle',
                                        'description' => 'Coffee bar in Seattle, WA.',
                                        'extracted_facts' => ['phone' => '206-555-2222'],
                                    ],
                                ],
                            ]),
                        ]],
                    ],
                    'groundingMetadata' => [
                        'groundingChunks' => [
                            ['web' => ['uri' => 'https://sunrisecafe-austin.example', 'title' => 'Sunrise Cafe — Austin']],
                            ['web' => ['uri' => 'https://sunrisecafe-seattle.example', 'title' => 'Sunrise Cafe — Seattle']],
                        ],
                    ],
                ]],
            ], 200),
        ]);

        $user = \App\Models\User::factory()->create();
        $website = Website::create([
            'user_id' => $user->id,
            'business_name' => 'Sunrise Cafe',
            'city' => 'Austin',
            'category' => 'Restaurant & Cafe',
        ]);

        $this->actingAs($user)
            ->post(route('websites.verification.search', $website))
            ->assertRedirect(route('websites.verification', $website));

        $this->assertDatabaseCount('web_search_results', 2);
        $austinResult = WebSearchResult::where('url', 'https://sunrisecafe-austin.example')->firstOrFail();
        $this->assertTrue($austinResult->is_ambiguous);
        $this->assertSame(WebSearchResult::STATUS_PENDING, $austinResult->confirmation_status);

        // Phone numbers were NOT auto-imported before confirmation
        $this->assertDatabaseMissing('business_facts', [
            'website_id' => $website->id,
            'fact_key' => 'phone',
            'value' => '512-555-1111',
        ]);

        // Owner confirms the Austin match
        $this->actingAs($user)
            ->post(route('websites.search-results.confirm', [$website, $austinResult]))
            ->assertRedirect(route('websites.verification', $website));

        $this->assertDatabaseHas('web_search_results', [
            'id' => $austinResult->id,
            'confirmation_status' => WebSearchResult::STATUS_CONFIRMED,
        ]);

        $this->assertDatabaseHas('business_facts', [
            'website_id' => $website->id,
            'fact_key' => 'phone',
            'value' => '512-555-1111',
            'verification_status' => BusinessFact::STATUS_UNVERIFIED,
        ]);
    }

    public function test_conflicting_phone_numbers_missing_info_and_owner_confirmation(): void
    {
        Storage::fake('local');
        config(['services.gemini.api_key' => null]);

        $user = \App\Models\User::factory()->create();
        $website = Website::create([
            'user_id' => $user->id,
            'business_name' => 'Metro Plumbing',
            'city' => 'Dallas',
            'category' => 'Home Services & Trades',
        ]);

        Storage::disk('local')->put("websites/{$website->id}/doc1.txt", 'Call Metro Plumbing: 9876543210');
        Storage::disk('local')->put("websites/{$website->id}/doc2.txt", 'Customer Desk: 9123456780');

        WebsiteSource::create([
            'website_id' => $website->id,
            'type' => WebsiteSource::TYPE_TXT,
            'label' => 'doc1.txt',
            'original_filename' => 'doc1.txt',
            'file_path' => "websites/{$website->id}/doc1.txt",
            'storage_disk' => 'local',
            'extraction_status' => WebsiteSource::STATUS_PENDING,
        ]);

        WebsiteSource::create([
            'website_id' => $website->id,
            'type' => WebsiteSource::TYPE_TXT,
            'label' => 'doc2.txt',
            'original_filename' => 'doc2.txt',
            'file_path' => "websites/{$website->id}/doc2.txt",
            'storage_disk' => 'local',
            'extraction_status' => WebsiteSource::STATUS_PENDING,
        ]);

        app(FactVerificationService::class)->analyzeWebsiteSources($website);

        $phoneFact = BusinessFact::where('website_id', $website->id)
            ->where('fact_key', 'phone')
            ->firstOrFail();

        $this->assertSame(BusinessFact::STATUS_CONFLICTING, $phoneFact->verification_status);
        $this->assertCount(2, $phoneFact->conflicting_options);

        // Missing fact is flagged
        $this->assertDatabaseHas('business_facts', [
            'website_id' => $website->id,
            'fact_key' => 'opening_hours',
            'verification_status' => BusinessFact::STATUS_MISSING,
        ]);

        // Owner selects one conflicting phone number
        $this->actingAs($user)
            ->patch(route('websites.facts.update', [$website, $phoneFact]), [
                'action' => 'confirm',
                'selected_option' => '9876543210',
            ])
            ->assertRedirect();

        $phoneFact->refresh();
        $this->assertSame(BusinessFact::STATUS_VERIFIED, $phoneFact->verification_status);
        $this->assertSame('9876543210', $phoneFact->value);
        $this->assertSame(100, $phoneFact->confidence);
        $this->assertSame('Resolved conflict by owner', $phoneFact->owner_note);
    }

    public function test_unauthorized_user_cannot_access_sources_or_search_actions(): void
    {
        Storage::fake('local');
        $owner = \App\Models\User::factory()->create();
        $intruder = \App\Models\User::factory()->create();

        $website = Website::create([
            'user_id' => $owner->id,
            'business_name' => 'Private Co',
            'city' => 'Austin',
            'category' => 'Legal & Accounting',
        ]);

        Storage::disk('local')->put("websites/{$website->id}/secret.txt", 'Confidential price sheet');
        $source = WebsiteSource::create([
            'website_id' => $website->id,
            'uploaded_by' => $owner->id,
            'type' => WebsiteSource::TYPE_TXT,
            'label' => 'secret.txt',
            'original_filename' => 'secret.txt',
            'file_path' => "websites/{$website->id}/secret.txt",
            'storage_disk' => 'local',
            'extraction_status' => WebsiteSource::STATUS_EXTRACTED,
        ]);

        $search = WebSearchResult::create([
            'website_id' => $website->id,
            'query' => 'Private Co Austin',
            'title' => 'Private Co',
            'url' => 'https://privateco.example',
        ]);

        $this->actingAs($intruder)->get(route('websites.sources.download', [$website, $source]))->assertForbidden();
        $this->actingAs($intruder)->delete(route('websites.sources.destroy', [$website, $source]))->assertForbidden();
        $this->actingAs($intruder)->post(route('websites.verification.reanalyze', $website))->assertForbidden();
        $this->actingAs($intruder)->post(route('websites.verification.search', $website))->assertForbidden();
        $this->actingAs($intruder)->post(route('websites.search-results.confirm', [$website, $search]))->assertForbidden();
    }

    protected function makeDocx(string $filename, string $text): UploadedFile
    {
        $tmpPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.uniqid('docx_', true).'.docx';
        $zip = new ZipArchive();
        $zip->open($tmpPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>');
        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>'.htmlspecialchars($text, ENT_XML1).'</w:t></w:r></w:p></w:body></w:document>');
        $zip->close();

        return new UploadedFile($tmpPath, $filename, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', null, true);
    }

    protected function makeMinimalPdf(string $filename, string $text): UploadedFile
    {
        $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
        $stream = "BT /F1 12 Tf 72 720 Td ({$escaped}) Tj ET";
        $objects = [
            "1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n",
            "2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj\n",
            "3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >> endobj\n",
            "4 0 obj << /Length ".strlen($stream)." >> stream\n{$stream}\nendstream endobj\n",
            "5 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj\n",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= $obj;
        }
        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer << /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF";

        return UploadedFile::fake()->createWithContent($filename, $pdf);
    }
}

