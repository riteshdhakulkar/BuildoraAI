<?php

namespace App\Services\Design;

use App\Models\BusinessFact;
use App\Models\Website;
use Illuminate\Support\Collection;

class SectionLibrary
{
    public const LAYOUT_OPTIONS = [
        'asymmetric' => 'Asymmetric Editorial',
        'split' => 'Image & Text Split',
        'centered' => 'Centered Focus',
        'grid' => 'Card Grid',
        'list' => 'Clean List / Rows',
        'editorial' => 'Editorial Prose',
    ];

    public const BACKGROUND_OPTIONS = [
        'default' => 'Theme Canvas',
        'muted' => 'Soft Contrasting Tint',
        'surface' => 'Pure White Surface',
        'dark' => 'Deep High-Contrast',
        'accent_tint' => 'Brand Accent Tint',
        'custom' => 'Custom Hex Color',
    ];

    /**
     * Complete library of supported general and industry-specific section types.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function definitions(): array
    {
        return [
            // Navigation & Framing
            'announcement_bar' => ['label' => 'Announcement Bar', 'group' => 'Navigation & Hero', 'layout' => 'centered', 'renderer' => 'cta_bar', 'desc' => 'Slim top banner for verified notices or hours.'],
            'header' => ['label' => 'Header / Navigation', 'group' => 'Navigation & Hero', 'layout' => 'split', 'renderer' => 'header', 'desc' => 'Top navigation bar with business logo and links.'],
            'hero' => ['label' => 'Hero Section', 'group' => 'Navigation & Hero', 'layout' => 'asymmetric', 'renderer' => 'hero', 'desc' => 'Full-width above-the-fold headline, visual & primary CTA.'],
            'welcome' => ['label' => 'Welcome / Introduction', 'group' => 'Navigation & Hero', 'layout' => 'split', 'renderer' => 'split', 'desc' => 'Warm editorial welcome grounded in verified business facts.'],

            // Story, Mission & Trust
            'about' => ['label' => 'About Us', 'group' => 'Story & Trust', 'layout' => 'asymmetric', 'renderer' => 'split', 'desc' => 'Business background, values, and purpose.'],
            'mission_vision' => ['label' => 'Mission & Vision', 'group' => 'Story & Trust', 'layout' => 'grid', 'renderer' => 'grid', 'desc' => 'Two-column mission and vision statement cards.'],
            'why_choose_us' => ['label' => 'Why Choose Us', 'group' => 'Story & Trust', 'layout' => 'grid', 'renderer' => 'grid', 'desc' => 'Key differentiators grounded in confirmed business facts.'],
            'features' => ['label' => 'Features', 'group' => 'Story & Trust', 'layout' => 'grid', 'renderer' => 'grid', 'desc' => 'Core capabilities or service highlights.'],
            'highlights' => ['label' => 'Highlights', 'group' => 'Story & Trust', 'layout' => 'grid', 'renderer' => 'grid', 'desc' => 'Notable verified business highlights.'],
            'benefits' => ['label' => 'Benefits', 'group' => 'Story & Trust', 'layout' => 'grid', 'renderer' => 'grid', 'desc' => 'Clear customer benefits based on verified offerings.'],
            'statistics' => ['label' => 'Statistics (Verified Only)', 'group' => 'Story & Trust', 'layout' => 'grid', 'renderer' => 'stats', 'desc' => 'Verified metrics only — never invent numbers.'],
            'how_it_works' => ['label' => 'How It Works', 'group' => 'Story & Trust', 'layout' => 'grid', 'renderer' => 'steps', 'desc' => 'Step-by-step customer journey.'],
            'process_steps' => ['label' => 'Process / Steps', 'group' => 'Story & Trust', 'layout' => 'grid', 'renderer' => 'steps', 'desc' => 'Numbered process breakdown.'],
            'team' => ['label' => 'Team', 'group' => 'Story & Trust', 'layout' => 'grid', 'renderer' => 'grid', 'desc' => 'Team members from verified owner input only.'],
            'founder_leadership' => ['label' => 'Founder / Leadership', 'group' => 'Story & Trust', 'layout' => 'split', 'renderer' => 'split', 'desc' => 'Verified leadership profile only.'],
            'testimonials' => ['label' => 'Testimonials (Owner-Provided)', 'group' => 'Story & Trust', 'layout' => 'grid', 'renderer' => 'grid', 'desc' => 'Genuine owner-supplied client quotes only.'],
            'partners_brands' => ['label' => 'Partners / Brands', 'group' => 'Story & Trust', 'layout' => 'grid', 'renderer' => 'grid', 'desc' => 'Verified partner or brand names only.'],
            'faq' => ['label' => 'FAQ', 'group' => 'Story & Trust', 'layout' => 'list', 'renderer' => 'faq', 'desc' => 'Interactive expandable questions & answers.'],
            'blog_updates' => ['label' => 'Updates / News', 'group' => 'Story & Trust', 'layout' => 'grid', 'renderer' => 'grid', 'desc' => 'Latest verified business announcements.'],

            // Offerings, Products & Pricing
            'services' => ['label' => 'Services', 'group' => 'Offerings & Pricing', 'layout' => 'grid', 'renderer' => 'grid', 'desc' => 'Structured grid of confirmed services.'],
            'service_details' => ['label' => 'Service Details', 'group' => 'Offerings & Pricing', 'layout' => 'list', 'renderer' => 'menu_pricing', 'desc' => 'Detailed breakdown of specific services.'],
            'products' => ['label' => 'Products', 'group' => 'Offerings & Pricing', 'layout' => 'grid', 'renderer' => 'grid', 'desc' => 'Product showcase with verified names & descriptions.'],
            'product_categories' => ['label' => 'Product Categories', 'group' => 'Offerings & Pricing', 'layout' => 'grid', 'renderer' => 'grid', 'desc' => 'Organized category directory.'],
            'products_pricing' => ['label' => 'Pricing / Price List', 'group' => 'Offerings & Pricing', 'layout' => 'list', 'renderer' => 'menu_pricing', 'desc' => 'Verified price list or service packages.'],
            'special_offers' => ['label' => 'Special Offers (Verified Only)', 'group' => 'Offerings & Pricing', 'layout' => 'centered', 'renderer' => 'cta_banner', 'desc' => 'Owner-confirmed promotions only.'],

            // Media & Visuals
            'gallery' => ['label' => 'Image Gallery', 'group' => 'Media & Visuals', 'layout' => 'asymmetric', 'renderer' => 'gallery', 'desc' => 'Responsive visual gallery from business photos.'],
            'image_text_split' => ['label' => 'Image & Text Split', 'group' => 'Media & Visuals', 'layout' => 'split', 'renderer' => 'split', 'desc' => 'Asymmetric editorial photo paired with narrative.'],
            'video_embed' => ['label' => 'Video Embed', 'group' => 'Media & Visuals', 'layout' => 'centered', 'renderer' => 'video', 'desc' => 'Responsive YouTube/Vimeo embed section.'],

            // Contact, Location & Conversion
            'contact_form' => ['label' => 'Contact Form', 'group' => 'Contact & Conversion', 'layout' => 'split', 'renderer' => 'contact_form', 'desc' => 'Interactive inquiry form paired with verified contact details.'],
            'contact' => ['label' => 'Contact Information', 'group' => 'Contact & Conversion', 'layout' => 'grid', 'renderer' => 'contact', 'desc' => 'Verified phone, email, address & links.'],
            'location' => ['label' => 'Map / Location', 'group' => 'Contact & Conversion', 'layout' => 'split', 'renderer' => 'location', 'desc' => 'Displayed only when a verified address exists.'],
            'opening_hours' => ['label' => 'Opening Hours', 'group' => 'Contact & Conversion', 'layout' => 'centered', 'renderer' => 'opening_hours', 'desc' => 'Displayed only when verified hours exist.'],
            'newsletter' => ['label' => 'Newsletter Signup', 'group' => 'Contact & Conversion', 'layout' => 'centered', 'renderer' => 'newsletter', 'desc' => 'Email subscription callout.'],
            'cta' => ['label' => 'CTA Banner', 'group' => 'Contact & Conversion', 'layout' => 'centered', 'renderer' => 'cta_banner', 'desc' => 'Full-width call-to-action banner.'],
            'social_links' => ['label' => 'Social Media Links', 'group' => 'Contact & Conversion', 'layout' => 'centered', 'renderer' => 'social_links', 'desc' => 'Verified social profile links.'],
            'footer' => ['label' => 'Footer', 'group' => 'Navigation & Hero', 'layout' => 'grid', 'renderer' => 'footer', 'desc' => 'Multi-column website footer.'],

            // Restaurant Specific
            'featured_menu' => ['label' => 'Featured Menu', 'group' => 'Restaurants', 'layout' => 'list', 'renderer' => 'menu_pricing', 'desc' => 'Editorial menu showcase with verified items & prices.'],
            'food_categories' => ['label' => 'Food Categories', 'group' => 'Restaurants', 'layout' => 'grid', 'renderer' => 'grid', 'desc' => 'Cuisine & menu categories.'],
            'signature_dishes' => ['label' => 'Signature Dishes', 'group' => 'Restaurants', 'layout' => 'grid', 'renderer' => 'grid', 'desc' => 'Highlighted dishes from your menu.'],
            'dining_experience' => ['label' => 'Dining Experience', 'group' => 'Restaurants', 'layout' => 'asymmetric', 'renderer' => 'split', 'desc' => 'Atmosphere, hospitality & kitchen story.'],
            'reservation_cta' => ['label' => 'Reservation CTA', 'group' => 'Restaurants', 'layout' => 'centered', 'renderer' => 'cta_banner', 'desc' => 'Table booking & visit call-to-action.'],

            // Education Specific
            'courses' => ['label' => 'Courses', 'group' => 'Education', 'layout' => 'grid', 'renderer' => 'grid', 'desc' => 'Structured course offerings & verified fees.'],
            'learning_programs' => ['label' => 'Learning Programs', 'group' => 'Education', 'layout' => 'grid', 'renderer' => 'steps', 'desc' => 'Academic tracks & study structure.'],
            'faculty' => ['label' => 'Faculty', 'group' => 'Education', 'layout' => 'grid', 'renderer' => 'grid', 'desc' => 'Verified instructors & mentors.'],
            'facilities' => ['label' => 'Facilities', 'group' => 'Education', 'layout' => 'grid', 'renderer' => 'grid', 'desc' => 'Campus, classroom, or online learning amenities.'],
            'admission_cta' => ['label' => 'Admission CTA', 'group' => 'Education', 'layout' => 'centered', 'renderer' => 'cta_banner', 'desc' => 'Enrollment & counseling call-to-action.'],

            // Retail Specific
            'featured_products' => ['label' => 'Featured Products', 'group' => 'Retail', 'layout' => 'grid', 'renderer' => 'grid', 'desc' => 'Showcase of verified retail items.'],
            'collections' => ['label' => 'Collections', 'group' => 'Retail', 'layout' => 'grid', 'renderer' => 'grid', 'desc' => 'Curated product collections.'],
            'product_highlights' => ['label' => 'Product Highlights', 'group' => 'Retail', 'layout' => 'asymmetric', 'renderer' => 'split', 'desc' => 'Spotlight on flagship product craftsmanship.'],
            'shopping_cta' => ['label' => 'Shopping CTA', 'group' => 'Retail', 'layout' => 'centered', 'renderer' => 'cta_banner', 'desc' => 'Visit store or shop inquiry banner.'],

            // Healthcare Specific
            'medical_services' => ['label' => 'Medical Services', 'group' => 'Healthcare', 'layout' => 'grid', 'renderer' => 'grid', 'desc' => 'Clinical treatments & patient care services.'],
            'departments' => ['label' => 'Departments', 'group' => 'Healthcare', 'layout' => 'grid', 'renderer' => 'grid', 'desc' => 'Specialized medical departments.'],
            'healthcare_facilities' => ['label' => 'Clinic Facilities', 'group' => 'Healthcare', 'layout' => 'split', 'renderer' => 'split', 'desc' => 'Patient environment & verified equipment.'],
            'appointment_cta' => ['label' => 'Appointment CTA', 'group' => 'Healthcare', 'layout' => 'centered', 'renderer' => 'cta_banner', 'desc' => 'Patient booking & consultation call-to-action.'],

            // Professional Services Specific
            'expertise' => ['label' => 'Areas of Expertise', 'group' => 'Professional Services', 'layout' => 'grid', 'renderer' => 'grid', 'desc' => 'Core advisory or technical capabilities.'],
            'consultation_process' => ['label' => 'Consultation Process', 'group' => 'Professional Services', 'layout' => 'grid', 'renderer' => 'steps', 'desc' => 'How engagements progress from discovery to delivery.'],
            'industries_served' => ['label' => 'Industries Served', 'group' => 'Professional Services', 'layout' => 'grid', 'renderer' => 'grid', 'desc' => 'Verified client sectors served.'],
            'consultation_cta' => ['label' => 'Consultation CTA', 'group' => 'Professional Services', 'layout' => 'centered', 'renderer' => 'cta_banner', 'desc' => 'Schedule a consultation call-to-action.'],
        ];
    }

    public static function aliases(): array
    {
        return [
            'pricing' => 'products_pricing',
            'price_list' => 'products_pricing',
            'cta_banner' => 'cta',
            'map' => 'location',
            'map_location' => 'location',
            'hours' => 'opening_hours',
            'contact_info' => 'contact',
            'contact_information' => 'contact',
            'social_media_links' => 'social_links',
            'welcome_introduction' => 'welcome',
            'mission_and_vision' => 'mission_vision',
            'blog' => 'blog_updates',
        ];
    }

    public static function normalizeType(string $rawType): ?string
    {
        $key = strtolower(trim($rawType));
        $key = self::aliases()[$key] ?? $key;

        return array_key_exists($key, self::definitions()) ? $key : null;
    }

    /**
     * @return array<int, string>
     */
    public static function allowedTypes(): array
    {
        return array_keys(self::definitions());
    }

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        $out = [];
        foreach (self::definitions() as $key => $meta) {
            $out[$key] = $meta['label'];
        }

        return $out;
    }

    /**
     * @return array<string, array<string, array<string, mixed>>>
     */
    public static function grouped(): array
    {
        $groups = [];
        foreach (self::definitions() as $key => $meta) {
            $groups[$meta['group']][$key] = $meta;
        }

        return $groups;
    }

    public static function rendererKind(string $type): string
    {
        $normalized = self::normalizeType($type) ?? 'about';

        return self::definitions()[$normalized]['renderer'] ?? 'grid';
    }

    public static function defaultLayout(string $type): string
    {
        $normalized = self::normalizeType($type) ?? 'about';

        return self::definitions()[$normalized]['layout'] ?? 'grid';
    }

    /**
     * Build clean, zero-fabrication default content when adding a section manually.
     *
     * @param  Collection<string, BusinessFact>  $factsByKey
     * @param  array<int, string>  $photoUrls
     * @return array<string, mixed>
     */
    public static function defaultContentFor(string $type, Website $website, Collection $factsByKey, array $photoUrls): array
    {
        $meta = self::definitions()[$type] ?? ['label' => ucfirst($type)];
        $content = [
            'heading' => $meta['label'],
            'subheading' => null,
            'body' => null,
        ];

        if ($type === 'contact' || $type === 'contact_form') {
            $factsSnapshot = [];
            foreach (['phone', 'email', 'address', 'official_website_url', 'social_links'] as $k) {
                if ($factsByKey->has($k)) {
                    $factsSnapshot[$k] = $factsByKey->get($k)->value;
                }
            }
            $content['heading'] = 'Get in Touch with '.$website->business_name;
            $content['subheading'] = "Serving {$website->city}. Reach us using our confirmed business details below.";
            $content['facts'] = $factsSnapshot;
        } elseif ($type === 'location') {
            $content['heading'] = 'Visit Us in '.$website->city;
            $content['facts'] = [
                'address' => $factsByKey->get('address')?->value,
                'city' => $website->city,
            ];
        } elseif ($type === 'opening_hours') {
            $content['heading'] = 'Opening Hours';
            $content['facts'] = [
                'opening_hours' => $factsByKey->get('opening_hours')?->value,
            ];
        } elseif ($type === 'gallery') {
            $content['heading'] = 'Inside '.$website->business_name;
            $content['images'] = $photoUrls;
        } elseif ($type === 'social_links') {
            $content['heading'] = 'Connect With Us';
            $content['facts'] = [
                'social_links' => $factsByKey->get('social_links')?->value,
                'official_website_url' => $factsByKey->get('official_website_url')?->value,
            ];
        } elseif (in_array($type, ['faq'], true)) {
            $content['heading'] = 'Frequently Asked Questions';
            $content['items'] = [
                ['title' => "Where is {$website->business_name} located?", 'description' => $factsByKey->get('address')?->value ?: "Based in {$website->city}."],
            ];
        } elseif (in_array($meta['renderer'] ?? '', ['cta_banner', 'cta_bar', 'newsletter'], true)) {
            $content['heading'] = "Ready to connect with {$website->business_name}?";
            $content['cta_label'] = 'Contact Us';
        } elseif (! empty($photoUrls[0]) && ($meta['renderer'] ?? '') === 'split') {
            $content['image_url'] = $photoUrls[0];
        }

        return array_filter($content, fn ($v) => $v !== null);
    }
}
