<?php

namespace Tests\Feature;

use App\Models\BusinessFact;
use App\Models\GenerationRun;
use App\Models\User;
use App\Models\WebSearchResult;
use App\Models\Website;
use App\Models\WebsiteSection;
use App\Models\WebsiteSource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WebsiteGenerationEngineTest extends TestCase
{
    use RefreshDatabase;

    public function test_successful_generation_using_confirmed_facts_and_template_persistence(): void
    {
        Storage::fake('local');
        config(['services.gemini.api_key' => 'mock-gemini-key']);

        $owner = User::factory()->create();
        $website = Website::create([
            'user_id' => $owner->id,
            'business_name' => 'Harbor Dental Studio',
            'city' => 'Austin',
            'category' => 'Dental & Medical Clinic',
            'status' => Website::STATUS_VERIFYING,
        ]);

        Storage::disk('local')->put("websites/{$website->id}/photos/clinic.jpg", 'imgdata');
        $photo = WebsiteSource::create([
            'website_id' => $website->id,
            'uploaded_by' => $owner->id,
            'type' => WebsiteSource::TYPE_PHOTO,
            'label' => 'clinic.jpg',
            'original_filename' => 'clinic.jpg',
            'file_path' => "websites/{$website->id}/photos/clinic.jpg",
            'storage_disk' => 'local',
            'mime_type' => 'image/jpeg',
            'extraction_status' => WebsiteSource::STATUS_EXTRACTED,
        ]);

        BusinessFact::create([
            'website_id' => $website->id,
            'fact_key' => 'business_name',
            'label' => 'Business Name',
            'value' => 'Harbor Dental Studio',
            'verification_status' => BusinessFact::STATUS_VERIFIED,
            'confirmed_at' => now(),
        ]);
        BusinessFact::create([
            'website_id' => $website->id,
            'fact_key' => 'address',
            'label' => 'Address',
            'value' => '420 Congress Ave, Austin, TX',
            'verification_status' => BusinessFact::STATUS_VERIFIED,
            'confirmed_at' => now(),
        ]);
        BusinessFact::create([
            'website_id' => $website->id,
            'fact_key' => 'opening_hours',
            'label' => 'Opening Hours',
            'value' => 'Mon-Fri 8:00 AM - 5:00 PM',
            'verification_status' => BusinessFact::STATUS_VERIFIED,
            'confirmed_at' => now(),
        ]);
        BusinessFact::create([
            'website_id' => $website->id,
            'fact_key' => 'phone',
            'label' => 'Phone',
            'value' => '512-555-0148',
            'verification_status' => BusinessFact::STATUS_VERIFIED,
            'confirmed_at' => now(),
        ]);
        BusinessFact::create([
            'website_id' => $website->id,
            'fact_key' => 'pricing',
            'label' => 'Prices',
            'value' => 'Dental Cleaning $95',
            'verification_status' => BusinessFact::STATUS_VERIFIED,
            'confirmed_at' => now(),
        ]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'tagline' => 'Trusted dental care in Austin',
                                'sections' => [
                                    [
                                        'section_type' => 'hero',
                                        'title' => 'Hero',
                                        'source_fact_keys' => ['business_name'],
                                        'content' => [
                                            'heading' => 'Harbor Dental Studio<script>alert(1)</script>',
                                            'subheading' => 'Care in Austin',
                                            'cta_label' => 'Contact Us',
                                        ],
                                    ],
                                    [
                                        'section_type' => 'products_pricing',
                                        'title' => 'Treatments & Pricing',
                                        'source_fact_keys' => ['pricing'],
                                        'content' => [
                                            'heading' => 'Verified Pricing',
                                            'items' => [
                                                ['title' => 'Dental Cleaning', 'description' => 'Routine hygiene', 'price' => '$95'],
                                            ],
                                        ],
                                    ],
                                    [
                                        'section_type' => 'location',
                                        'title' => 'Visit Our Clinic',
                                        'source_fact_keys' => ['address'],
                                        'content' => ['heading' => 'Our Austin Location'],
                                    ],
                                    [
                                        'section_type' => 'opening_hours',
                                        'title' => 'Hours',
                                        'source_fact_keys' => ['opening_hours'],
                                        'content' => ['heading' => 'Clinic Hours'],
                                    ],
                                    [
                                        'section_type' => 'contact',
                                        'title' => 'Contact',
                                        'source_fact_keys' => ['phone', 'address'],
                                        'content' => ['heading' => 'Get in Touch'],
                                    ],
                                    [
                                        'section_type' => 'gallery',
                                        'title' => 'Gallery',
                                        'source_fact_keys' => [],
                                        'content' => [
                                            'heading' => 'Clinic Photos',
                                            'images' => [$photo->publicFileUrl(), 'https://evil.example/stolen.jpg'],
                                        ],
                                    ],
                                ],
                            ]),
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        $response = $this->actingAs($owner)
            ->post(route('websites.generate.run', $website), [
                'template' => 'professional_corporate',
            ]);

        $response->assertRedirect(route('websites.generate', $website));

        $website->refresh();
        $this->assertSame('professional_corporate', $website->template);
        $this->assertSame(1, $website->generation_version);
        $this->assertNotNull($website->last_generated_at);
        $this->assertSame(Website::STATUS_READY, $website->status);

        $run = GenerationRun::where('website_id', $website->id)->firstOrFail();
        $this->assertSame('completed', $run->status);
        $this->assertSame('professional_corporate', $run->template);

        $this->assertDatabaseCount('website_sections', 6);
        $hero = WebsiteSection::where('website_id', $website->id)->where('section_type', 'hero')->firstOrFail();
        // Script tag stripped cleanly
        $this->assertSame('Harbor Dental Studio', $hero->content['heading']);

        $gallery = WebsiteSection::where('website_id', $website->id)->where('section_type', 'gallery')->firstOrFail();
        // Unauthorized external URL rejected, only owner's uploaded photo kept
        $this->assertSame([$photo->publicFileUrl()], $gallery->content['images']);

        // Preview page and public owner draft preview render confirmed data safely
        $this->actingAs($owner)
            ->get(route('websites.generate', $website))
            ->assertOk()
            ->assertSee('Harbor Dental Studio')
            ->assertSee('420 Congress Ave, Austin, TX')
            ->assertSee('Mon-Fri 8:00 AM - 5:00 PM')
            ->assertSee('512-555-0148')
            ->assertSee('$95')
            ->assertDontSee('<script>', false);

        $this->actingAs($owner)
            ->get($website->publicUrl())
            ->assertOk()
            ->assertSee('Harbor Dental Studio')
            ->assertSee('Dental Cleaning');
    }

    public function test_unconfirmed_conflicting_and_missing_facts_are_excluded_and_unsupported_sections_filtered(): void
    {
        config(['services.gemini.api_key' => 'mock-gemini-key']);

        $owner = User::factory()->create();
        $website = Website::create([
            'user_id' => $owner->id,
            'business_name' => 'Apex Coaching',
            'city' => 'Chicago',
            'category' => 'Education & Coaching',
            'status' => Website::STATUS_VERIFYING,
        ]);

        BusinessFact::create([
            'website_id' => $website->id,
            'fact_key' => 'business_name',
            'label' => 'Business Name',
            'value' => 'Apex Coaching',
            'verification_status' => BusinessFact::STATUS_VERIFIED,
            'confirmed_at' => now(),
        ]);

        // Unverified, conflicting, missing facts + unconfirmed search result must NEVER leak into generation
        BusinessFact::create([
            'website_id' => $website->id,
            'fact_key' => 'phone',
            'label' => 'Phone',
            'value' => '999-888-7777-UNVERIFIED',
            'verification_status' => BusinessFact::STATUS_UNVERIFIED,
        ]);
        BusinessFact::create([
            'website_id' => $website->id,
            'fact_key' => 'email',
            'label' => 'Email',
            'value' => 'conflict@apex.example',
            'verification_status' => BusinessFact::STATUS_CONFLICTING,
        ]);
        BusinessFact::create([
            'website_id' => $website->id,
            'fact_key' => 'address',
            'label' => 'Address',
            'value' => null,
            'verification_status' => BusinessFact::STATUS_MISSING,
        ]);
        WebSearchResult::create([
            'website_id' => $website->id,
            'query' => 'Apex Coaching Chicago',
            'title' => 'Unconfirmed Match',
            'url' => 'https://unconfirmed-apex.example',
            'snippet' => 'SECRET_UNCONFIRMED_SNIPPET',
            'confirmation_status' => WebSearchResult::STATUS_PENDING,
        ]);

        $capturedPayload = null;

        Http::fake([
            'generativelanguage.googleapis.com/*' => function ($request) use (&$capturedPayload) {
                $capturedPayload = json_encode($request->data());

                return Http::response([
                    'candidates' => [[
                        'content' => [
                            'parts' => [[
                                'text' => json_encode([
                                    'sections' => [
                                        [
                                            'section_type' => 'hero',
                                            'title' => 'Hero',
                                            'content' => ['heading' => 'Apex Coaching'],
                                        ],
                                        // Unsupported section type should be stripped
                                        [
                                            'section_type' => 'fake_testimonials',
                                            'title' => 'Fake Reviews',
                                            'content' => ['heading' => '5 Stars from 10,000 students'],
                                        ],
                                        // Conditional sections missing verified address/hours/pricing must be stripped
                                        [
                                            'section_type' => 'location',
                                            'title' => 'Location',
                                            'content' => ['heading' => '123 Fake Street'],
                                        ],
                                        [
                                            'section_type' => 'opening_hours',
                                            'title' => 'Hours',
                                            'content' => ['heading' => '9-5 Fake Hours'],
                                        ],
                                        [
                                            'section_type' => 'products_pricing',
                                            'title' => 'Pricing',
                                            'content' => [
                                                'heading' => 'Courses',
                                                'items' => [
                                                    ['title' => 'Prep Course', 'description' => 'Coaching', 'price' => '$499'],
                                                ],
                                            ],
                                        ],
                                        [
                                            'section_type' => 'contact',
                                            'title' => 'Contact',
                                            'content' => ['heading' => 'Contact Us'],
                                        ],
                                    ],
                                ]),
                            ]],
                        ],
                    ]],
                ], 200);
            },
        ]);

        $this->actingAs($owner)
            ->post(route('websites.generate.run', $website), ['template' => 'modern_minimal'])
            ->assertRedirect(route('websites.generate', $website));

        $this->assertNotNull($capturedPayload);
        $this->assertStringNotContainsString('999-888-7777-UNVERIFIED', $capturedPayload);
        $this->assertStringNotContainsString('conflict@apex.example', $capturedPayload);
        $this->assertStringNotContainsString('SECRET_UNCONFIRMED_SNIPPET', $capturedPayload);

        // Unsupported fake_testimonials, unconfirmed location, unconfirmed opening_hours were all filtered out
        $types = $website->sections()->pluck('section_type')->all();
        $this->assertNotContains('fake_testimonials', $types);
        $this->assertNotContains('location', $types);
        $this->assertNotContains('opening_hours', $types);

        // Fabricated $499 price was stripped because no verified pricing/products fact exists
        $pricing = $website->sections()->where('section_type', 'products_pricing')->firstOrFail();
        $this->assertNull($pricing->content['items'][0]['price']);

        // Contact has NO fabricated phone or email
        $contact = $website->sections()->where('section_type', 'contact')->firstOrFail();
        $this->assertArrayNotHasKey('phone', $contact->content['facts'] ?? []);
        $this->assertArrayNotHasKey('email', $contact->content['facts'] ?? []);
    }

    public function test_gemini_api_failure_timeout_and_malformed_json_are_handled_gracefully(): void
    {
        config(['services.gemini.api_key' => 'mock-gemini-key']);

        $owner = User::factory()->create();
        $website = Website::create([
            'user_id' => $owner->id,
            'business_name' => 'Resilient Biz',
            'city' => 'Austin',
            'category' => 'Retail & Boutique',
            'status' => Website::STATUS_VERIFYING,
        ]);
        BusinessFact::create([
            'website_id' => $website->id,
            'fact_key' => 'business_name',
            'label' => 'Business Name',
            'value' => 'Resilient Biz',
            'verification_status' => BusinessFact::STATUS_VERIFIED,
            'confirmed_at' => now(),
        ]);

        // 1. API failure (503)
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'Service overloaded']], 503),
        ]);

        $this->actingAs($owner)
            ->post(route('websites.generate.run', $website))
            ->assertRedirect(route('websites.generate', $website))
            ->assertSessionHas('error');

        $website->refresh();
        $this->assertSame(Website::STATUS_VERIFYING, $website->status);
        $this->assertSame('failed', $website->latestGenerationRun->status);
        $this->assertStringContainsString('Service overloaded', (string) $website->latestGenerationRun->error_message);

        // 2. Timeout (ConnectionException)
        Http::fake([
            'generativelanguage.googleapis.com/*' => fn () => throw new ConnectionException('cURL error 28: Operation timed out'),
        ]);

        $this->actingAs($owner)
            ->post(route('websites.generate.run', $website))
            ->assertRedirect(route('websites.generate', $website))
            ->assertSessionHas('error');

        $website->refresh();
        $this->assertSame('failed', $website->latestGenerationRun->status);
        $this->assertStringContainsString('timed out', (string) $website->latestGenerationRun->error_message);

        // 3. Malformed JSON (missing sections)
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => '{"tagline": "No sections key"}']]],
                ]],
            ], 200),
        ]);

        $this->actingAs($owner)
            ->post(route('websites.generate.run', $website))
            ->assertRedirect(route('websites.generate', $website))
            ->assertSessionHas('error');

        $website->refresh();
        $this->assertSame('failed', $website->latestGenerationRun->status);
        $this->assertSame(0, $website->sections()->count());
    }

    public function test_generation_routes_enforce_website_ownership(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();

        $website = Website::create([
            'user_id' => $owner->id,
            'business_name' => 'Owner Only Studio',
            'city' => 'Denver',
            'category' => 'Salon & Spa',
        ]);

        $this->actingAs($intruder)->get(route('websites.generate', $website))->assertForbidden();
        $this->actingAs($intruder)->post(route('websites.generate.run', $website))->assertForbidden();
    }
}

