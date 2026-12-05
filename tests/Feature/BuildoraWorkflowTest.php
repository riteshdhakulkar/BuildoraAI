<?php

namespace Tests\Feature;

use App\Models\BusinessFact;
use App\Models\User;
use App\Models\Website;
use App\Models\WebsiteSection;
use App\Models\WebsiteSource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class BuildoraWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_and_auth_screens_render(): void
    {
        $this->get('/')->assertOk()->assertSee('Buildora')->assertSee('Your Business. Your Website. Built by AI.');
        $this->get('/login')->assertOk()->assertSee('Sign in to Buildora AI');
        $this->get('/register')->assertOk()->assertSee('Create your Buildora AI account');
        $this->get('/forgot-password')->assertOk()->assertSee('Reset your password');
    }

    public function test_dashboard_statistics_and_preview_cards_reflect_authenticated_users_records(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        Website::create([
            'user_id' => $user->id,
            'business_name' => 'Published Studio',
            'city' => 'Austin',
            'category' => 'Salon & Spa',
            'status' => Website::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        Website::create([
            'user_id' => $user->id,
            'business_name' => 'Draft Bakery',
            'city' => 'Austin',
            'category' => 'Restaurant & Cafe',
            'status' => Website::STATUS_DRAFT,
        ]);

        Website::create([
            'user_id' => $user->id,
            'business_name' => 'Generating Clinic',
            'city' => 'Austin',
            'category' => 'Dental & Medical Clinic',
            'status' => Website::STATUS_GENERATING,
        ]);

        Website::create([
            'user_id' => $otherUser->id,
            'business_name' => 'Hidden Other User Site',
            'city' => 'Miami',
            'category' => 'Retail & Boutique',
            'status' => Website::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk()
            ->assertSee('Published Studio')
            ->assertSee('Draft Bakery')
            ->assertSee('Generating Clinic')
            ->assertDontSee('Hidden Other User Site')
            ->assertViewHas('totalWebsites', 3)
            ->assertViewHas('publishedWebsites', 1)
            ->assertViewHas('draftWebsites', 1)
            ->assertViewHas('generatingWebsites', 1);
    }

    public function test_business_onboarding_supports_all_fields_urls_and_multiple_file_uploads_including_docx(): void
    {
        Storage::fake('local');
        config(['services.gemini.api_key' => null]);
        Http::fake(['*' => Http::response('', 403)]);
        $user = User::factory()->create();

        $txtDoc = UploadedFile::fake()->createWithContent(
            'overview.txt',
            "Harbor Dental Checkup: \$95\nCall us at +1 512 555 0199\nEmail: hello@harbordental.example"
        );
        $docxDoc = $this->makeFakeDocx('services.docx', 'Teeth Whitening Package from Harbor Dental');
        $photo1 = UploadedFile::fake()->image('clinic-front.jpg', 800, 600);
        $photo2 = UploadedFile::fake()->image('clinic-room.webp', 800, 600);

        $response = $this->actingAs($user)->post('/websites', [
            'business_name' => 'Harbor Dental',
            'city' => 'Austin',
            'category' => 'Dental & Medical Clinic',
            'description' => 'Family dental clinic in downtown Austin.',
            'address' => '420 Congress Ave, Austin, TX',
            'phone' => '+1 512 555 0148',
            'email' => 'care@harbordental.example',
            'instagram_url' => 'https://instagram.com/harbordental',
            'facebook_url' => 'https://facebook.com/harbordental',
            'linkedin_url' => 'https://linkedin.com/company/harbordental',
            'official_website_url' => 'https://harbordental.example',
            'google_business_url' => 'https://maps.google.com/?cid=12345',
            'documents' => [$txtDoc, $docxDoc],
            'photos' => [$photo1, $photo2],
        ]);

        $website = Website::firstOrFail();
        $response->assertRedirect(route('websites.verification', $website));

        $this->assertSame('Family dental clinic in downtown Austin.', $website->description);
        $this->assertSame('https://linkedin.com/company/harbordental', $website->linkedin_url);
        $this->assertSame('https://harbordental.example', $website->official_website_url);

        $this->assertDatabaseHas('website_sources', [
            'website_id' => $website->id,
            'uploaded_by' => $user->id,
            'original_filename' => 'services.docx',
            'type' => WebsiteSource::TYPE_DOCX,
            'storage_disk' => 'local',
        ]);

        $docxSource = WebsiteSource::where('website_id', $website->id)
            ->where('original_filename', 'services.docx')
            ->firstOrFail();

        Storage::disk('local')->assertExists($docxSource->file_path);
        $this->assertStringContainsString('Teeth Whitening Package', (string) $docxSource->extracted_text);

        $this->assertDatabaseHas('website_sources', [
            'website_id' => $website->id,
            'original_filename' => 'clinic-front.jpg',
            'type' => WebsiteSource::TYPE_PHOTO,
        ]);

        $this->assertDatabaseHas('business_facts', [
            'website_id' => $website->id,
            'fact_key' => 'address',
            'value' => '420 Congress Ave, Austin, TX',
            'verification_status' => BusinessFact::STATUS_VERIFIED,
        ]);

        $this->assertDatabaseHas('business_facts', [
            'website_id' => $website->id,
            'fact_key' => 'opening_hours',
            'verification_status' => BusinessFact::STATUS_MISSING,
        ]);
    }

    public function test_invalid_files_urls_and_missing_required_fields_are_rejected(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $badDoc = UploadedFile::fake()->create('malware.exe', 100, 'application/octet-stream');
        $badPhoto = UploadedFile::fake()->create('not-an-image.pdf', 100, 'application/pdf');

        $response = $this->actingAs($user)
            ->from('/websites/create')
            ->post('/websites', [
                'business_name' => '',
                'city' => '',
                'category' => 'Salon & Spa',
                'linkedin_url' => 'not-a-valid-url',
                'official_website_url' => 'ftp://invalid-scheme.test',
                'documents' => [$badDoc],
                'photos' => [$badPhoto],
            ]);

        $response->assertRedirect('/websites/create');
        $response->assertSessionHasErrors([
            'business_name',
            'city',
            'linkedin_url',
            'official_website_url',
            'documents.0',
            'photos.0',
        ]);
    }

    public function test_owner_restrictions_protect_uploaded_files_and_business_routes(): void
    {
        Storage::fake('local');
        config(['services.gemini.api_key' => null]);
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $photo = UploadedFile::fake()->image('hero.png', 600, 400);
        $doc = UploadedFile::fake()->createWithContent('rates.txt', 'Haircut: $40');

        $this->actingAs($owner)->post('/websites', [
            'business_name' => 'Verified Salon',
            'city' => 'Denver',
            'category' => 'Salon & Spa',
            'documents' => [$doc],
            'photos' => [$photo],
        ]);

        $website = Website::firstOrFail();
        $docSource = $website->sources()->where('original_filename', 'rates.txt')->firstOrFail();
        $photoSource = $website->sources()->where('original_filename', 'hero.png')->firstOrFail();
        $fact = $website->facts()->where('fact_key', 'opening_hours')->firstOrFail();

        WebsiteSection::create([
            'website_id' => $website->id,
            'section_type' => 'hero',
            'title' => 'Hero',
            'content' => ['heading' => 'Verified Salon', 'subheading' => 'Denver, CO'],
            'sort_order' => 1,
            'is_visible' => true,
        ]);

        // Another user cannot view verification, download private files, delete sources, or view draft photos
        $this->actingAs($otherUser)->get(route('websites.verification', $website))->assertForbidden();
        $this->actingAs($otherUser)->get(route('websites.sources.download', [$website, $docSource]))->assertForbidden();
        $this->actingAs($otherUser)->delete(route('websites.sources.destroy', [$website, $docSource]))->assertForbidden();
        $this->actingAs($otherUser)->get(route('public.site.media', [$website->slug, $photoSource]))->assertForbidden();
        $this->actingAs($otherUser)->get($website->publicUrl())->assertNotFound();

        // Owner can download private document and preview draft site + photo
        $this->actingAs($owner)->get(route('websites.sources.download', [$website, $docSource]))->assertOk();
        $this->actingAs($owner)->get(route('public.site.media', [$website->slug, $photoSource]))->assertOk();
        $this->actingAs($owner)->get($website->publicUrl())->assertOk()->assertSee('Owner Draft Preview');

        // Confirm fact and publish
        $this->actingAs($owner)
            ->patch(route('websites.facts.update', [$website, $fact]), [
                'action' => 'confirm',
                'value' => 'Tue-Sat 9:00 AM - 6:00 PM',
            ])
            ->assertRedirect();

        $this->actingAs($owner)
            ->post(route('websites.toggle-publish', $website))
            ->assertRedirect();

        // Published site and its photos are visible publicly, while private docs remain forbidden to others
        $this->actingAs($otherUser)->get($website->publicUrl())->assertOk()->assertSee('Verified Salon');
        $this->actingAs($otherUser)->get(route('public.site.media', [$website->slug, $photoSource]))->assertOk();
        $this->actingAs($otherUser)->get(route('websites.sources.download', [$website, $docSource]))->assertForbidden();
    }

    public function test_create_page_exposes_effective_php_upload_limits(): void
    {
        $user = User::factory()->create();

        $this->assertSame(2097152, \App\Http\Requests\StoreWebsiteRequest::parseIniBytes('2M'));
        $this->assertSame(8388608, \App\Http\Requests\StoreWebsiteRequest::parseIniBytes('8M'));
        $this->assertSame(512000, \App\Http\Requests\StoreWebsiteRequest::parseIniBytes('500K'));
        $this->assertSame(1073741824, \App\Http\Requests\StoreWebsiteRequest::parseIniBytes('1G'));

        $response = $this->actingAs($user)->get(route('websites.create'));
        $response->assertOk();
        $response->assertViewHasAll(['docMaxMb', 'photoMaxMb', 'serverUploadBytes', 'serverPostBytes', 'tempDirWritable']);

        $this->assertContains('TEMP', \Illuminate\Foundation\Console\ServeCommand::$passthroughVariables);
        $this->assertContains('TMP', \Illuminate\Foundation\Console\ServeCommand::$passthroughVariables);
    }

    protected function makeFakeDocx(string $filename, string $text): UploadedFile
    {
        $tmpPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.uniqid('test_docx_', true).'.docx';

        $zip = new ZipArchive();
        $zip->open($tmpPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>');
        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>'.htmlspecialchars($text, ENT_XML1).'</w:t></w:r></w:p></w:body></w:document>');
        $zip->close();

        return new UploadedFile(
            $tmpPath,
            $filename,
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            null,
            true
        );
    }
}
