<?php

namespace Database\Seeders;

use App\Models\BusinessFact;
use App\Models\User;
use App\Models\Website;
use App\Models\WebsiteSection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoWebsiteSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'demo@buildora.ai'],
            [
                'name' => 'Demo Owner',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        $publishedDemo = Website::firstOrCreate(
            ['slug' => 'sample-demo-artisan-roasters'],
            [
                'user_id' => $user->id,
                'business_name' => 'Sample Demo: Artisan Coffee Roasters',
                'city' => 'Austin, TX',
                'category' => 'Restaurant & Cafe',
                'tagline' => 'Sample UI demonstration website built from verified demo facts.',
                'status' => Website::STATUS_PUBLISHED,
                'is_demo' => true,
                'published_at' => now()->subDays(2),
            ]
        );

        if ($publishedDemo->facts()->count() === 0) {
            BusinessFact::insert([
                [
                    'website_id' => $publishedDemo->id,
                    'fact_key' => 'business_name',
                    'label' => 'Business Name',
                    'value' => 'Sample Demo: Artisan Coffee Roasters',
                    'source_reference' => 'Sample Demo Dataset (UI Demonstration Only)',
                    'verification_status' => BusinessFact::STATUS_VERIFIED,
                    'confirmed_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'website_id' => $publishedDemo->id,
                    'fact_key' => 'city',
                    'label' => 'City / Service Area',
                    'value' => 'Austin, TX',
                    'source_reference' => 'Sample Demo Dataset (UI Demonstration Only)',
                    'verification_status' => BusinessFact::STATUS_VERIFIED,
                    'confirmed_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'website_id' => $publishedDemo->id,
                    'fact_key' => 'opening_hours',
                    'label' => 'Opening Hours',
                    'value' => 'Mon–Sat: 7:00 AM – 6:00 PM (Sample Data)',
                    'source_reference' => 'Sample Demo PDF Menu',
                    'verification_status' => BusinessFact::STATUS_VERIFIED,
                    'confirmed_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }

        if ($publishedDemo->sections()->count() === 0) {
            WebsiteSection::create([
                'website_id' => $publishedDemo->id,
                'section_type' => 'hero',
                'title' => 'Hero Banner',
                'sort_order' => 1,
                'is_visible' => true,
                'content' => [
                    'heading' => 'Sample Demo: Artisan Coffee Roasters',
                    'subheading' => 'Sample UI demonstration project showing how verified business facts power a clean, publishable website.',
                    'cta_label' => 'View Sample Menu',
                ],
            ]);

            WebsiteSection::create([
                'website_id' => $publishedDemo->id,
                'section_type' => 'about',
                'title' => 'About Section',
                'sort_order' => 2,
                'is_visible' => true,
                'content' => [
                    'heading' => 'Rooted in Verified Facts',
                    'body' => 'This is clearly labelled sample data for UI demonstration. Every real Buildora AI site only publishes details confirmed from your documents and inputs.',
                ],
            ]);
        }

        Website::firstOrCreate(
            ['slug' => 'sample-demo-dental-care'],
            [
                'user_id' => $user->id,
                'business_name' => 'Sample Demo: BrightSmile Dental Studio',
                'city' => 'Seattle, WA',
                'category' => 'Dental & Medical Clinic',
                'tagline' => 'Sample draft awaiting source verification.',
                'status' => Website::STATUS_VERIFYING,
                'is_demo' => true,
            ]
        );
    }
}

