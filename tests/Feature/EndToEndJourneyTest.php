<?php

namespace Tests\Feature;

use App\Models\BusinessFact;
use App\Models\User;
use App\Models\Website;
use App\Models\WebsiteSource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EndToEndJourneyTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_18_step_user_journey_from_registration_to_unpublish_and_cleanup(): void
    {
        Storage::fake('local');
        config(['services.gemini.api_key' => 'mock-gemini-key']);

        Http::fake([
            'https://northside-roasters.example/robots.txt' => Http::response('', 404),
            'https://northside-roasters.example' => Http::response(
                '<html><title>Northside Roasters</title><body><p>Call us: 512-555-2222</p></body></html>',
                200
            ),
            'https://instagram.com/*' => Http::response('Login required', 403),
            'https://facebook.com/*' => Http::response('Login required', 403),
            'https://linkedin.com/*' => Http::response('Authwall', 403),
            'https://maps.google.com/*' => Http::response('', 403),
            'generativelanguage.googleapis.com/*' => function ($request) {
                $body = json_encode($request->data());

                // 1. Fact extraction call
                if (str_contains((string) $body, 'strict fact extractor')) {
                    return Http::response([
                        'candidates' => [[
                            'content' => ['parts' => [[
                                'text' => json_encode([
                                    'facts' => [
                                        [
                                            'source_id' => null,
                                            'fact_key' => 'about',
                                            'value' => 'Small-batch specialty coffee roaster in Austin.',
                                            'confidence' => 90,
                                        ],
                                    ],
                                ]),
                            ]]],
                        ]],
                    ], 200);
                }

                // 2. Section regeneration proposal call
                if (str_contains((string) $body, 'regenerate a single website section')) {
                    return Http::response([
                        'candidates' => [[
                            'content' => ['parts' => [[
                                'text' => json_encode([
                                    'title' => 'Our Story',
                                    'content' => [
                                        'heading' => 'Crafted Fresh in Austin',
                                        'subheading' => 'Small-batch espresso & pour-over',
                                        'body' => 'Small-batch specialty coffee roaster in Austin.',
                                    ],
                                ]),
                            ]]],
                        ]],
                    ], 200);
                }

                // 3. Full website generation call
                return Http::response([
                    'candidates' => [[
                        'content' => ['parts' => [[
                            'text' => json_encode([
                                'tagline' => 'Small-batch coffee in Austin',
                                'sections' => [
                                    [
                                        'section_type' => 'hero',
                                        'title' => 'Hero',
                                        'source_fact_keys' => ['business_name'],
                                        'content' => [
                                            'heading' => 'Northside Roasters',
                                            'subheading' => 'Specialty coffee in Austin',
                                            'cta_label' => 'Visit Us',
                                        ],
                                    ],
                                    [
                                        'section_type' => 'about',
                                        'title' => 'About Us',
                                        'source_fact_keys' => ['about'],
                                        'content' => [
                                            'heading' => 'About Northside',
                                            'body' => 'Small-batch specialty coffee roaster in Austin.',
                                        ],
                                    ],
                                    [
                                        'section_type' => 'contact',
                                        'title' => 'Contact',
                                        'source_fact_keys' => ['phone'],
                                        'content' => ['heading' => 'Get in Touch'],
                                    ],
                                ],
                            ]),
                        ]]],
                    ]],
                ], 200);
            },
        ]);

        // 1. Register a new user
        $this->post('/register', [
            'name' => 'Alex Owner',
            'email' => 'alex@northside.example',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
        ])->assertRedirect('/dashboard');

        // 2. Log out and log back in
        $this->post('/logout')->assertRedirect('/');
        $this->post('/login', [
            'email' => 'alex@northside.example',
            'password' => 'SecurePass123!',
        ])->assertRedirect('/dashboard');

        $user = User::where('email', 'alex@northside.example')->firstOrFail();

        // 3–6. Create business website with PDF, images, official website & social links (produces phone conflict: PDF 512-555-1111 vs website 512-555-2222)
        $pdf = $this->makeMinimalPdf('roasters.pdf', 'Northside Roasters Austin Phone 512-555-1111');
        $img1 = UploadedFile::fake()->image('cafe.jpg', 800, 600);
        $img2 = UploadedFile::fake()->image('latte.png', 800, 600);

        $this->post('/websites', [
            'business_name' => 'Northside Roasters',
            'city' => 'Austin, TX',
            'category' => 'Restaurant & Cafe',
            'official_website_url' => 'https://northside-roasters.example',
            'instagram_url' => 'https://instagram.com/northsideroasters',
            'facebook_url' => 'https://facebook.com/northsideroasters',
            'linkedin_url' => 'https://linkedin.com/company/northsideroasters',
            'google_business_url' => 'https://maps.google.com/?cid=999',
            'documents' => [$pdf],
            'photos' => [$img1, $img2],
        ])->assertRedirect();

        $website = Website::where('user_id', $user->id)->firstOrFail();

        // Verify extraction & inaccessible social links
        $this->assertDatabaseHas('website_sources', [
            'website_id' => $website->id,
            'type' => WebsiteSource::TYPE_INSTAGRAM,
            'extraction_status' => WebsiteSource::STATUS_INACCESSIBLE,
        ]);

        // 7. Resolve conflicting phone fact
        $phoneFact = BusinessFact::where('website_id', $website->id)->where('fact_key', 'phone')->firstOrFail();
        $this->assertSame(BusinessFact::STATUS_CONFLICTING, $phoneFact->verification_status);

        $this->patch(route('websites.facts.update', [$website, $phoneFact]), [
            'action' => 'confirm',
            'selected_option' => '512-555-1111',
        ])->assertRedirect();
        $this->assertSame(BusinessFact::STATUS_VERIFIED, $phoneFact->fresh()->verification_status);

        // 8. Confirm extracted about fact
        $aboutFact = BusinessFact::where('website_id', $website->id)->where('fact_key', 'about')->firstOrFail();
        $this->patch(route('websites.facts.update', [$website, $aboutFact]), [
            'action' => 'confirm',
            'value' => 'Small-batch specialty coffee roaster in Austin.',
        ])->assertRedirect();

        // 9. Generate website using Gemini
        $this->post(route('websites.generate.run', $website), ['template' => 'modern_minimal'])
            ->assertRedirect(route('websites.generate', $website));
        $this->assertSame(3, $website->sections()->count());

        // 10. Open editor
        $this->get(route('websites.editor', $website))->assertOk()->assertSee('Northside Roasters');

        // 11 & 14. Edit and reorder sections
        $aboutSection = $website->sections()->where('section_type', 'about')->firstOrFail();
        $this->patch(route('websites.sections.update', [$website, $aboutSection]), [
            'title' => 'Our Story',
            'heading' => 'Welcome to Our Roastery',
            'body' => 'Small-batch specialty coffee roaster in Austin.',
            'is_visible' => '1',
        ])->assertRedirect();

        $this->post(route('websites.sections.move', [$website, $aboutSection]), ['direction' => 'up'])
            ->assertRedirect();
        $this->assertSame(1, $aboutSection->fresh()->sort_order);

        // 12. Regenerate section -> reject -> regenerate -> accept
        $this->post(route('websites.sections.regenerate', [$website, $aboutSection]))->assertRedirect();
        $this->assertNotNull($aboutSection->fresh()->pending_ai_content);

        $this->post(route('websites.sections.proposal.reject', [$website, $aboutSection]))->assertRedirect();
        $this->assertSame('Welcome to Our Roastery', $aboutSection->fresh()->content['heading']);

        $this->post(route('websites.sections.regenerate', [$website, $aboutSection]))->assertRedirect();
        $this->post(route('websites.sections.proposal.accept', [$website, $aboutSection]))->assertRedirect();
        $this->assertSame('Crafted Fresh in Austin', $aboutSection->fresh()->content['heading']);

        // 13. Change template without losing content
        $this->patch(route('websites.template.update', $website), ['template' => 'creative_bold'])->assertRedirect();
        $this->assertSame('creative_bold', $website->fresh()->template);
        $this->assertSame('Crafted Fresh in Austin', $aboutSection->fresh()->content['heading']);

        // 15. Owner draft preview works before publishing
        $this->get($website->publicUrl())->assertOk()->assertSee('Owner Draft Preview')->assertSee('Crafted Fresh in Austin');

        // 16. Publish website
        $this->post(route('websites.toggle-publish', $website))->assertRedirect();
        $this->assertTrue($website->fresh()->isPublished());

        $photo = $website->sources()->where('type', WebsiteSource::TYPE_PHOTO)->firstOrFail();
        $pdfSource = $website->sources()->where('type', WebsiteSource::TYPE_PDF)->firstOrFail();

        // 17. Logged-out visitor can view public site & public media, but still cannot download private PDF
        Auth::logout();
        $this->get($website->publicUrl())->assertOk()->assertSee('Crafted Fresh in Austin')->assertDontSee('Owner Draft Preview');
        $this->get(route('public.site.media', [$website->slug, $photo]))->assertOk();
        $this->get(route('websites.sources.download', [$website, $pdfSource]))->assertRedirect('/login');

        // 18. Log back in as owner, unpublish, and confirm outsiders can no longer access site or media
        $this->actingAs($user)->post(route('websites.toggle-publish', $website))->assertRedirect();
        $this->assertFalse($website->fresh()->isPublished());

        Auth::logout();
        $this->get($website->publicUrl())->assertNotFound();
        $this->get(route('public.site.media', [$website->slug, $photo]))->assertForbidden();

        // Cleanup deletion also removes stored private files
        $this->actingAs($user)->delete(route('websites.destroy', $website))->assertRedirect('/dashboard');
        Storage::disk('local')->assertMissing($pdfSource->file_path);
        Storage::disk('local')->assertMissing($photo->file_path);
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
