<?php

namespace Tests\Feature;

use App\Models\BusinessFact;
use App\Models\User;
use App\Models\Website;
use App\Models\WebsiteSection;
use App\Models\WebsiteSource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WebsiteEditorTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_edit_save_toggle_visibility_reorder_add_delete_and_restore_sections(): void
    {
        $owner = User::factory()->create();
        $website = Website::create([
            'user_id' => $owner->id,
            'business_name' => 'Harbor Studio',
            'city' => 'Austin',
            'category' => 'Salon & Spa',
            'template' => 'modern_minimal',
            'status' => Website::STATUS_READY,
        ]);

        $hero = WebsiteSection::create([
            'website_id' => $website->id,
            'section_type' => 'hero',
            'title' => 'Hero Banner',
            'content' => ['heading' => 'Old Heading', 'subheading' => 'Old Sub', 'body' => 'Old Body'],
            'sort_order' => 1,
            'is_visible' => true,
            'version' => 1,
        ]);

        $about = WebsiteSection::create([
            'website_id' => $website->id,
            'section_type' => 'about',
            'title' => 'About Us',
            'content' => ['heading' => 'Our Story', 'body' => 'Original story'],
            'sort_order' => 2,
            'is_visible' => true,
            'version' => 1,
        ]);

        // 1. Edit & save section + toggle visibility off
        $this->actingAs($owner)
            ->patch(route('websites.sections.update', [$website, $about]), [
                'title' => 'Updated About',
                'heading' => 'Updated Story Heading',
                'subheading' => 'Austin Local Salon',
                'body' => 'Edited verified body.',
                'cta_label' => 'Book Visit',
                'is_visible' => '0',
                'items' => [
                    ['title' => 'Cut & Style', 'description' => 'Precision cut', 'price' => ''],
                ],
            ])
            ->assertRedirect();

        $about->refresh();
        $this->assertSame('Updated About', $about->title);
        $this->assertSame('Updated Story Heading', $about->content['heading']);
        $this->assertFalse($about->is_visible);
        $this->assertSame(2, $about->version);
        $this->assertSame('About Us', $about->previous_content['title']);

        // Hidden section is omitted from preview
        $this->actingAs($owner)
            ->get($website->publicUrl())
            ->assertOk()
            ->assertSee('Old Heading')
            ->assertDontSee('Updated Story Heading');

        // 2. Move section up (about moves from 2 -> 1)
        $this->actingAs($owner)
            ->post(route('websites.sections.move', [$website, $about]), ['direction' => 'up'])
            ->assertRedirect();

        $this->assertSame(1, $about->fresh()->sort_order);
        $this->assertSame(2, $hero->fresh()->sort_order);

        // Drag-and-drop reorder endpoint swaps them back
        $this->actingAs($owner)
            ->postJson(route('websites.sections.reorder', $website), [
                'section_ids' => [$hero->id, $about->id],
            ])
            ->assertOk();

        $this->assertSame(1, $hero->fresh()->sort_order);
        $this->assertSame(2, $about->fresh()->sort_order);

        // 3. Add supported section & reject unsupported type
        $this->actingAs($owner)
            ->post(route('websites.sections.store', $website), ['section_type' => 'services'])
            ->assertRedirect();
        $this->assertDatabaseHas('website_sections', ['website_id' => $website->id, 'section_type' => 'services']);

        $this->actingAs($owner)
            ->post(route('websites.sections.store', $website), ['section_type' => 'unsupported_widget'])
            ->assertSessionHasErrors(['section_type']);

        // 4. Soft-delete and restore section
        $this->actingAs($owner)
            ->delete(route('websites.sections.destroy', [$website, $about]))
            ->assertRedirect();
        $this->assertSoftDeleted('website_sections', ['id' => $about->id]);

        $this->actingAs($owner)
            ->post(route('websites.sections.restore', [$website, $about->id]))
            ->assertRedirect();
        $this->assertNotSoftDeleted('website_sections', ['id' => $about->id]);
    }

    public function test_switching_templates_preserves_all_section_content(): void
    {
        $owner = User::factory()->create();
        $website = Website::create([
            'user_id' => $owner->id,
            'business_name' => 'Template Safe Biz',
            'city' => 'Austin',
            'category' => 'Retail & Boutique',
            'template' => 'modern_minimal',
        ]);

        $section = WebsiteSection::create([
            'website_id' => $website->id,
            'section_type' => 'hero',
            'title' => 'Hero',
            'content' => ['heading' => 'Keep My Content Intact'],
            'sort_order' => 1,
            'is_visible' => true,
        ]);

        $this->actingAs($owner)
            ->patch(route('websites.template.update', $website), [
                'template' => 'creative_bold',
                'section_id' => $section->id,
            ])
            ->assertRedirect();

        $this->assertSame('creative_bold', $website->fresh()->template);
        $this->assertSame('Keep My Content Intact', $section->fresh()->content['heading']);
    }

    public function test_ai_regeneration_creates_reviewable_proposal_and_supports_accept_and_reject(): void
    {
        config(['services.gemini.api_key' => 'mock-key']);

        $owner = User::factory()->create();
        $website = Website::create([
            'user_id' => $owner->id,
            'business_name' => 'Apex Clinic',
            'city' => 'Austin',
            'category' => 'Dental & Medical Clinic',
        ]);

        BusinessFact::create([
            'website_id' => $website->id,
            'fact_key' => 'business_name',
            'label' => 'Business Name',
            'value' => 'Apex Clinic',
            'verification_status' => BusinessFact::STATUS_VERIFIED,
            'confirmed_at' => now(),
        ]);

        $section = WebsiteSection::create([
            'website_id' => $website->id,
            'section_type' => 'about',
            'title' => 'About',
            'content' => ['heading' => 'Original Heading', 'body' => 'Original Body'],
            'sort_order' => 1,
            'is_visible' => true,
            'version' => 1,
        ]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'title' => 'About Apex Clinic',
                                'content' => [
                                    'heading' => 'Polished Heading',
                                    'subheading' => 'Care in Austin',
                                    'body' => 'Polished Body grounded in verified facts.',
                                ],
                            ]),
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        // 1. Regenerate saves proposal ONLY, preserving original content
        $this->actingAs($owner)
            ->post(route('websites.sections.regenerate', [$website, $section]), ['instruction' => 'More concise'])
            ->assertRedirect();

        $section->refresh();
        $this->assertSame('Original Heading', $section->content['heading']);
        $this->assertSame('Polished Heading', $section->pending_ai_content['content']['heading']);

        // 2. Reject proposal clears pending_ai_content and leaves original intact
        $this->actingAs($owner)
            ->post(route('websites.sections.proposal.reject', [$website, $section]))
            ->assertRedirect();

        $section->refresh();
        $this->assertNull($section->pending_ai_content);
        $this->assertSame('Original Heading', $section->content['heading']);

        // 3. Regenerate again and accept proposal
        $this->actingAs($owner)
            ->post(route('websites.sections.regenerate', [$website, $section]))
            ->assertRedirect();

        $this->actingAs($owner)
            ->post(route('websites.sections.proposal.accept', [$website, $section]))
            ->assertRedirect();

        $section->refresh();
        $this->assertNull($section->pending_ai_content);
        $this->assertSame('Polished Heading', $section->content['heading']);
        $this->assertSame(2, $section->version);
        $this->assertSame('Original Heading', $section->previous_content['content']['heading']);
    }

    public function test_invalid_ai_output_fabricated_details_and_api_failure_preserve_original_section(): void
    {
        config(['services.gemini.api_key' => 'mock-key']);

        $owner = User::factory()->create();
        $website = Website::create([
            'user_id' => $owner->id,
            'business_name' => 'Safe Studio',
            'city' => 'Austin',
            'category' => 'Salon & Spa',
        ]);

        BusinessFact::create([
            'website_id' => $website->id,
            'fact_key' => 'business_name',
            'label' => 'Business Name',
            'value' => 'Safe Studio',
            'verification_status' => BusinessFact::STATUS_VERIFIED,
            'confirmed_at' => now(),
        ]);

        $section = WebsiteSection::create([
            'website_id' => $website->id,
            'section_type' => 'about',
            'title' => 'About',
            'content' => ['heading' => 'Keep Original', 'body' => 'Original text'],
            'sort_order' => 1,
            'is_visible' => true,
        ]);

        // 1. Fabricated phone number rejected
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => json_encode([
                        'title' => 'About',
                        'content' => ['heading' => 'Call us 512-555-9999', 'body' => 'Fake phone'],
                    ])]]],
                ]],
            ], 200),
        ]);

        $this->actingAs($owner)
            ->post(route('websites.sections.regenerate', [$website, $section]))
            ->assertSessionHas('error');
        $this->assertNull($section->fresh()->pending_ai_content);
        $this->assertSame('Keep Original', $section->fresh()->content['heading']);

        // 2. Fabricated price rejected
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => json_encode([
                        'title' => 'About',
                        'content' => ['heading' => 'Specials', 'body' => 'Haircuts starting at $99'],
                    ])]]],
                ]],
            ], 200),
        ]);

        $this->actingAs($owner)
            ->post(route('websites.sections.regenerate', [$website, $section]))
            ->assertSessionHas('error');
        $this->assertNull($section->fresh()->pending_ai_content);

        // 3. Invalid AI output (missing content object) rejected
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => '{"title": "Broken"}']]],
                ]],
            ], 200),
        ]);

        $this->actingAs($owner)
            ->post(route('websites.sections.regenerate', [$website, $section]))
            ->assertSessionHas('error');
        $this->assertSame('Keep Original', $section->fresh()->content['heading']);

        // 4. Gemini API failure preserves original
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'API error']], 500),
        ]);

        $this->actingAs($owner)
            ->post(route('websites.sections.regenerate', [$website, $section]))
            ->assertSessionHas('error');
        $this->assertSame('Keep Original', $section->fresh()->content['heading']);
    }

    public function test_image_ownership_validation_and_non_destructive_image_removal(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $otherOwner = User::factory()->create();

        $website = Website::create([
            'user_id' => $owner->id,
            'business_name' => 'Owner Site',
            'city' => 'Austin',
            'category' => 'Retail & Boutique',
        ]);
        $otherWebsite = Website::create([
            'user_id' => $otherOwner->id,
            'business_name' => 'Other Site',
            'city' => 'Dallas',
            'category' => 'Retail & Boutique',
        ]);

        Storage::disk('local')->put("websites/{$website->id}/photos/own.jpg", 'own');
        Storage::disk('local')->put("websites/{$otherWebsite->id}/photos/foreign.jpg", 'foreign');

        $ownPhoto = WebsiteSource::create([
            'website_id' => $website->id,
            'uploaded_by' => $owner->id,
            'type' => WebsiteSource::TYPE_PHOTO,
            'label' => 'own.jpg',
            'original_filename' => 'own.jpg',
            'file_path' => "websites/{$website->id}/photos/own.jpg",
            'storage_disk' => 'local',
            'extraction_status' => WebsiteSource::STATUS_EXTRACTED,
        ]);

        $foreignPhoto = WebsiteSource::create([
            'website_id' => $otherWebsite->id,
            'uploaded_by' => $otherOwner->id,
            'type' => WebsiteSource::TYPE_PHOTO,
            'label' => 'foreign.jpg',
            'original_filename' => 'foreign.jpg',
            'file_path' => "websites/{$otherWebsite->id}/photos/foreign.jpg",
            'storage_disk' => 'local',
            'extraction_status' => WebsiteSource::STATUS_EXTRACTED,
        ]);

        $hero = WebsiteSection::create([
            'website_id' => $website->id,
            'section_type' => 'hero',
            'title' => 'Hero',
            'content' => ['heading' => 'Owner Site'],
            'sort_order' => 1,
            'is_visible' => true,
        ]);

        // Cannot attach another website's photo
        $this->actingAs($owner)
            ->patch(route('websites.sections.update', [$website, $hero]), [
                'title' => 'Hero',
                'heading' => 'Owner Site',
                'image_source_id' => $foreignPhoto->id,
            ])
            ->assertSessionHasErrors(['image_source_id']);

        // Can attach own photo
        $this->actingAs($owner)
            ->patch(route('websites.sections.update', [$website, $hero]), [
                'title' => 'Hero',
                'heading' => 'Owner Site',
                'image_source_id' => $ownPhoto->id,
                'is_visible' => '1',
            ])
            ->assertRedirect();

        $this->assertSame($ownPhoto->publicFileUrl(), $hero->fresh()->content['image_url']);

        // Removing image from section keeps original WebsiteSource and file intact
        $this->actingAs($owner)
            ->patch(route('websites.sections.update', [$website, $hero]), [
                'title' => 'Hero',
                'heading' => 'Owner Site',
                'remove_image' => '1',
                'is_visible' => '1',
            ])
            ->assertRedirect();

        $this->assertArrayNotHasKey('image_url', $hero->fresh()->content);
        $this->assertDatabaseHas('website_sources', ['id' => $ownPhoto->id]);
        Storage::disk('local')->assertExists($ownPhoto->file_path);
    }

    public function test_unauthorized_users_cannot_edit_delete_reorder_or_regenerate_sections(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();

        $website = Website::create([
            'user_id' => $owner->id,
            'business_name' => 'Private Business',
            'city' => 'Austin',
            'category' => 'Legal & Accounting',
        ]);

        $section = WebsiteSection::create([
            'website_id' => $website->id,
            'section_type' => 'hero',
            'title' => 'Hero',
            'content' => ['heading' => 'Private Business'],
            'sort_order' => 1,
            'is_visible' => true,
        ]);

        $this->actingAs($intruder)->get(route('websites.editor', $website))->assertForbidden();
        $this->actingAs($intruder)->patch(route('websites.template.update', $website), ['template' => 'creative_bold'])->assertForbidden();
        $this->actingAs($intruder)->post(route('websites.sections.store', $website), ['section_type' => 'about'])->assertForbidden();
        $this->actingAs($intruder)->patch(route('websites.sections.update', [$website, $section]), ['title' => 'Hacked'])->assertForbidden();
        $this->actingAs($intruder)->post(route('websites.sections.move', [$website, $section]), ['direction' => 'up'])->assertForbidden();
        $this->actingAs($intruder)->post(route('websites.sections.reorder', $website), ['section_ids' => [$section->id]])->assertForbidden();
        $this->actingAs($intruder)->delete(route('websites.sections.destroy', [$website, $section]))->assertForbidden();
        $this->actingAs($intruder)->post(route('websites.sections.regenerate', [$website, $section]))->assertForbidden();
    }
}

