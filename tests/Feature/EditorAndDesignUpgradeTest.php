<?php

namespace Tests\Feature;

use App\Models\BusinessFact;
use App\Models\User;
use App\Models\Website;
use App\Models\WebsiteSection;
use App\Models\WebsiteSource;
use App\Services\Design\SectionLibrary;
use App\Services\Design\ThemeRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EditorAndDesignUpgradeTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_newly_supported_section_types_and_six_themes_render_cleanly(): void
    {
        $owner = User::factory()->create();
        $website = Website::create([
            'user_id' => $owner->id,
            'business_name' => 'Grand Bistro',
            'city' => 'Chicago',
            'category' => 'Restaurant & Cafe',
            'address' => '100 Michigan Ave',
            'phone' => '312-555-0100',
            'email' => 'hello@grandbistro.example',
            'status' => Website::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        $order = 1;
        foreach (SectionLibrary::allowedTypes() as $type) {
            WebsiteSection::create([
                'website_id' => $website->id,
                'section_type' => $type,
                'title' => SectionLibrary::definitions()[$type]['label'],
                'content' => [
                    'heading' => "Sample {$type} heading",
                    'subheading' => 'Verified subheading',
                    'body' => 'Verified prose.',
                    'cta_label' => 'Action',
                    'items' => [
                        ['title' => 'Item One', 'description' => 'Desc', 'price' => '$12'],
                    ],
                    'facts' => [
                        'address' => '100 Michigan Ave',
                        'opening_hours' => 'Daily 8am-10pm',
                        'phone' => '312-555-0100',
                        'email' => 'hello@grandbistro.example',
                    ],
                ],
                'settings' => [
                    'layout' => SectionLibrary::defaultLayout($type),
                    'background' => 'default',
                    'text_align' => 'left',
                ],
                'sort_order' => $order++,
                'is_visible' => true,
            ]);
        }

        foreach (array_keys(ThemeRegistry::all()) as $themeKey) {
            $website->update(['template' => $themeKey]);

            $response = $this->get($website->publicUrl());
            $response->assertOk()
                ->assertSee('Grand Bistro')
                ->assertSee('Sample featured_menu heading')
                ->assertSee('Sample courses heading')
                ->assertSee('Sample medical_services heading')
                ->assertSee('Sample faq heading');
        }
    }

    public function test_add_duplicate_toggle_visibility_autosave_and_published_site_sync(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $website = Website::create([
            'user_id' => $owner->id,
            'business_name' => 'Apex Academy',
            'city' => 'Austin',
            'category' => 'Education & Coaching',
            'template' => 'elegant_editorial',
            'status' => Website::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        // Add manual section (courses)
        $this->actingAs($owner)
            ->post(route('websites.sections.store', $website), [
                'section_type' => 'courses',
                'title' => 'Core Courses',
                'creation_mode' => 'manual',
            ])
            ->assertRedirect();

        $courses = WebsiteSection::where('website_id', $website->id)->firstOrFail();

        // Duplicate section
        $this->actingAs($owner)
            ->post(route('websites.sections.duplicate', [$website, $courses]))
            ->assertRedirect();

        $this->assertDatabaseCount('website_sections', 2);
        $copy = WebsiteSection::where('website_id', $website->id)->where('id', '!=', $courses->id)->firstOrFail();
        $this->assertSame('Core Courses (Copy)', $copy->title);
        $this->assertSame(2, $copy->sort_order);

        // Toggle visibility off on copy
        $this->actingAs($owner)
            ->post(route('websites.sections.visibility', [$website, $copy]))
            ->assertRedirect();
        $this->assertFalse($copy->fresh()->is_visible);

        // Explicit / JSON autosave updates content, layout, background, CTA, and returns preview_html
        $jsonResp = $this->actingAs($owner)
            ->patchJson(route('websites.sections.update', [$website, $courses]), [
                'title' => 'Flagship Programs',
                'heading' => 'Master Mathematics & Science',
                'subheading' => 'Structured mentorship in Austin.',
                'body' => 'Verified curriculum details.',
                'cta_label' => 'Apply Now',
                'cta_url' => '#contact-section',
                'layout' => 'list',
                'background' => 'accent_tint',
                'text_align' => 'center',
                'is_visible' => '1',
                'items' => [
                    ['title' => 'Algebra Track', 'description' => 'Weekly sessions', 'price' => ''],
                ],
            ]);

        $jsonResp->assertOk()
            ->assertJsonStructure(['message', 'section', 'preview_html']);
        $this->assertStringContainsString('Master Mathematics &amp; Science', $jsonResp->json('preview_html'));

        // Published public URL (logged out) immediately reflects all saved changes and hides hidden copy
        Auth::logout();
        $this->get($website->publicUrl())
            ->assertOk()
            ->assertSee('Master Mathematics & Science')
            ->assertSee('Apply Now')
            ->assertSee('Algebra Track')
            ->assertDontSee('Core Courses (Copy)');
    }

    public function test_ai_add_section_generates_reviewable_proposal_and_accept_updates_site(): void
    {
        config(['services.gemini.api_key' => 'mock-key']);

        $owner = User::factory()->create();
        $website = Website::create([
            'user_id' => $owner->id,
            'business_name' => 'Luxe Spa',
            'city' => 'Miami',
            'category' => 'Salon & Spa',
            'status' => Website::STATUS_READY,
        ]);

        BusinessFact::create([
            'website_id' => $website->id,
            'fact_key' => 'business_name',
            'label' => 'Business Name',
            'value' => 'Luxe Spa',
            'verification_status' => BusinessFact::STATUS_VERIFIED,
            'confirmed_at' => now(),
        ]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [[
                        'text' => json_encode([
                            'title' => 'Why Choose Luxe Spa',
                            'settings' => [
                                'layout' => 'grid',
                                'background' => 'muted',
                                'text_align' => 'center',
                            ],
                            'content' => [
                                'heading' => 'Designed for Calm Restoration',
                                'subheading' => 'Thoughtful hospitality in Miami.',
                                'body' => 'Every treatment at Luxe Spa focuses on tranquil care.',
                                'items' => [
                                    ['title' => 'Calm Atmosphere', 'description' => 'Relaxing environment', 'price' => null],
                                ],
                            ],
                        ]),
                    ]]],
                ]],
            ], 200),
        ]);

        $this->actingAs($owner)
            ->post(route('websites.sections.store', $website), [
                'section_type' => 'why_choose_us',
                'creation_mode' => 'ai',
                'ai_instruction' => 'Serene tone',
            ])
            ->assertRedirect();

        $section = WebsiteSection::where('website_id', $website->id)->firstOrFail();
        $this->assertNotNull($section->pending_ai_content);
        $this->assertSame('Designed for Calm Restoration', $section->pending_ai_content['content']['heading']);

        $this->actingAs($owner)
            ->post(route('websites.sections.proposal.accept', [$website, $section]))
            ->assertRedirect();

        $section->refresh();
        $this->assertNull($section->pending_ai_content);
        $this->assertSame('Designed for Calm Restoration', $section->content['heading']);
        $this->assertSame('muted', $section->settings['background']);
    }

    public function test_website_settings_and_image_validation_including_broken_and_unsafe_urls(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $intruder = User::factory()->create();

        $website = Website::create([
            'user_id' => $owner->id,
            'business_name' => 'Verve Retail',
            'city' => 'Seattle',
            'category' => 'Retail & Boutique',
            'status' => Website::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        $hero = WebsiteSection::create([
            'website_id' => $website->id,
            'section_type' => 'hero',
            'title' => 'Hero',
            'content' => ['heading' => 'Verve Retail'],
            'sort_order' => 1,
            'is_visible' => true,
        ]);

        $logo = UploadedFile::fake()->image('logo.png', 200, 200);

        // Save website-level settings
        $this->actingAs($owner)
            ->patch(route('websites.settings.update', $website), [
                'template' => 'vibrant_commerce',
                'website_title' => 'Verve Seattle Store',
                'seo_meta_title' => 'Verve Seattle — Curated Goods',
                'seo_description' => 'Curated retail boutique in Seattle.',
                'primary_color' => '#EA580C',
                'secondary_color' => '#18181B',
                'heading_font' => 'Outfit',
                'body_font' => 'Plus Jakarta Sans',
                'button_style' => 'pill',
                'logo_file' => $logo,
            ])
            ->assertRedirect();

        $website->refresh();
        $this->assertSame('vibrant_commerce', $website->template);
        $this->assertSame('Verve Seattle Store', $website->site_settings['website_title']);
        $this->assertNotNull($website->site_settings['logo_source_id']);

        // Published site renders SEO title, description, and logo
        $this->get($website->publicUrl())
            ->assertOk()
            ->assertSee('Verve Seattle — Curated Goods')
            ->assertSee('Curated retail boutique in Seattle.')
            ->assertSee('Verve Seattle Store');

        // Reject unsafe SSRF external image URL & invalid section config
        $this->actingAs($owner)
            ->patch(route('websites.sections.update', [$website, $hero]), [
                'title' => 'Hero',
                'image_url_external' => 'http://127.0.0.1:8080/internal.jpg',
                'layout' => 'invalid_layout',
                'background_color' => 'not-hex',
                'cta_url' => 'http://169.254.169.254/latest',
            ])
            ->assertSessionHasErrors(['image_url_external', 'layout', 'background_color', 'cta_url']);

        // Valid external image URL renders with graceful onerror fallback
        $this->actingAs($owner)
            ->patch(route('websites.sections.update', [$website, $hero]), [
                'title' => 'Hero',
                'heading' => 'Verve Retail',
                'image_url_external' => 'https://cdn.example.com/missing-photo.jpg',
                'is_visible' => '1',
            ])
            ->assertRedirect();

        $this->get($website->publicUrl())
            ->assertOk()
            ->assertSee('https://cdn.example.com/missing-photo.jpg')
            ->assertSee('onerror=', false);

        // Owner preview-frame route renders cleanly without draft banner; intruder is forbidden
        $this->actingAs($owner)
            ->get(route('websites.preview-frame', $website))
            ->assertOk()
            ->assertSee('buildora-site-root')
            ->assertSee('Verve Seattle Store');

        // Unauthorized user blocked from settings, duplicate, visibility, and preview-frame
        $this->actingAs($intruder)->get(route('websites.preview-frame', $website))->assertForbidden();
        $this->actingAs($intruder)->patch(route('websites.settings.update', $website), ['template' => 'modern_minimal'])->assertForbidden();
        $this->actingAs($intruder)->post(route('websites.sections.duplicate', [$website, $hero]))->assertForbidden();
        $this->actingAs($intruder)->post(route('websites.sections.visibility', [$website, $hero]))->assertForbidden();
    }
}
