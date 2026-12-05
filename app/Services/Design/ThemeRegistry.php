<?php

namespace App\Services\Design;

use App\Models\Website;

class ThemeRegistry
{
    public const FONTS = [
        'Plus Jakarta Sans' => 'Plus Jakarta Sans',
        'Inter' => 'Inter',
        'Playfair Display' => 'Playfair Display',
        'Cormorant Garamond' => 'Cormorant Garamond',
        'Space Grotesk' => 'Space Grotesk',
        'DM Sans' => 'DM Sans',
        'Outfit' => 'Outfit',
        'Lora' => 'Lora',
    ];

    public const BUTTON_STYLES = [
        'rounded' => ['label' => 'Soft Rounded', 'class' => 'rounded-xl'],
        'pill' => ['label' => 'Pill', 'class' => 'rounded-full'],
        'square' => ['label' => 'Architectural Sharp', 'class' => 'rounded-none'],
    ];

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        return [
            'modern_minimal' => [
                'label' => 'Modern Minimal',
                'badge' => 'Clean & Architectural',
                'description' => 'Airy spacing, razor-sharp hairlines, modern sans typography, and subtle indigo accents.',
                'heading_font' => 'Plus Jakarta Sans',
                'body_font' => 'Inter',
                'primary_color' => '#4F46E5',
                'secondary_color' => '#0F172A',
                'button_style' => 'rounded',
                'page_bg' => 'bg-white text-slate-900',
                'page_style' => 'background-color: #FFFFFF; color: #0F172A;',
                'nav_class' => 'border-b border-slate-200/80 bg-white/95 text-slate-900',
                'nav_style' => 'background-color: rgba(255, 255, 255, 0.96); color: #0F172A;',
                'hero_variant' => 'split_light',
                'hero_bg' => 'bg-gradient-to-b from-slate-50 to-white text-slate-900',
                'hero_style' => 'background: linear-gradient(180deg, #F8FAFC 0%, #FFFFFF 100%); color: #0F172A;',
                'muted_bg' => 'bg-slate-50 text-slate-900',
                'muted_style' => 'background-color: #F8FAFC; color: #0F172A;',
                'dark_bg' => 'bg-slate-950 text-white',
                'dark_style' => 'background-color: #020617; color: #FFFFFF;',
                'card_class' => 'border border-slate-200 bg-white text-slate-900 rounded-2xl shadow-sm hover:shadow-md transition-all duration-200',
                'footer_class' => 'border-t border-slate-200 bg-slate-50 text-slate-700',
                'footer_style' => 'background-color: #F8FAFC; color: #334155;',
                'swatches' => ['#FFFFFF', '#4F46E5', '#0F172A'],
            ],
            'premium_luxury' => [
                'label' => 'Premium Luxury',
                'badge' => 'Warm Ivory & Gold',
                'description' => 'Refined serif headings, warm ivory surfaces, deep charcoal contrast, and champagne gold accents.',
                'heading_font' => 'Playfair Display',
                'body_font' => 'Plus Jakarta Sans',
                'primary_color' => '#A16207',
                'secondary_color' => '#1C1917',
                'button_style' => 'square',
                'page_bg' => 'bg-[#FAF8F5] text-stone-900',
                'page_style' => 'background-color: #FAF8F5; color: #1C1917;',
                'nav_class' => 'border-b border-stone-200 bg-[#FAF8F5]/95 text-stone-900',
                'nav_style' => 'background-color: rgba(250, 248, 245, 0.96); color: #1C1917;',
                'hero_variant' => 'editorial_dark',
                'hero_bg' => 'bg-stone-950 text-stone-50',
                'hero_style' => 'background: linear-gradient(135deg, #0C0A09 0%, #1C1917 100%); color: #FAFAF9;',
                'muted_bg' => 'bg-[#F2EFE9] text-stone-900',
                'muted_style' => 'background-color: #F2EFE9; color: #1C1917;',
                'dark_bg' => 'bg-stone-950 text-stone-100',
                'dark_style' => 'background-color: #0C0A09; color: #F5F5F4;',
                'card_class' => 'border border-stone-200/90 bg-white text-stone-900 rounded-none shadow-sm hover:border-amber-700/40 transition-all duration-200',
                'footer_class' => 'border-t border-stone-800 bg-stone-950 text-stone-300',
                'footer_style' => 'background-color: #0C0A09; color: #D6D3D1;',
                'swatches' => ['#FAF8F5', '#A16207', '#1C1917'],
            ],
            'professional_corporate' => [
                'label' => 'Professional Corporate',
                'badge' => 'Trust & Authority',
                'description' => 'Structured navy framing, crisp geometric grids, and confident electric blue accents.',
                'heading_font' => 'DM Sans',
                'body_font' => 'Inter',
                'primary_color' => '#2563EB',
                'secondary_color' => '#0B1120',
                'button_style' => 'rounded',
                'page_bg' => 'bg-slate-50 text-slate-900',
                'page_style' => 'background-color: #F8FAFC; color: #0F172A;',
                'nav_class' => 'border-b border-slate-800 bg-[#0B1120] text-white',
                'nav_style' => 'background-color: #0B1120; color: #FFFFFF;',
                'hero_variant' => 'structured_navy',
                'hero_bg' => 'bg-gradient-to-br from-[#0B1120] via-slate-900 to-blue-950 text-white',
                'hero_style' => 'background: linear-gradient(135deg, #0B1120 0%, #0F172A 55%, #172554 100%); color: #FFFFFF;',
                'muted_bg' => 'bg-white text-slate-900',
                'muted_style' => 'background-color: #FFFFFF; color: #0F172A;',
                'dark_bg' => 'bg-[#0B1120] text-white',
                'dark_style' => 'background-color: #0B1120; color: #FFFFFF;',
                'card_class' => 'border border-slate-200 bg-white text-slate-900 rounded-xl shadow-sm hover:border-blue-300 transition-all duration-200',
                'footer_class' => 'border-t border-slate-800 bg-[#0B1120] text-slate-300',
                'footer_style' => 'background-color: #0B1120; color: #CBD5E1;',
                'swatches' => ['#0B1120', '#2563EB', '#F8FAFC'],
            ],
            'creative_bold' => [
                'label' => 'Creative & Bold',
                'badge' => 'Expressive Contrast',
                'description' => 'High-contrast obsidian hero, asymmetric geometric blocks, and energetic violet-indigo accents.',
                'heading_font' => 'Space Grotesk',
                'body_font' => 'Plus Jakarta Sans',
                'primary_color' => '#7C3AED',
                'secondary_color' => '#09090B',
                'button_style' => 'pill',
                'page_bg' => 'bg-white text-zinc-900',
                'page_style' => 'background-color: #FFFFFF; color: #18181B;',
                'nav_class' => 'border-b border-zinc-200 bg-white/95 text-zinc-900',
                'nav_style' => 'background-color: rgba(255, 255, 255, 0.96); color: #18181B;',
                'hero_variant' => 'asymmetric_bold',
                'hero_bg' => 'bg-zinc-950 text-white',
                'hero_style' => 'background: linear-gradient(135deg, #09090B 0%, #18181B 65%, #2E1065 100%); color: #FFFFFF;',
                'muted_bg' => 'bg-zinc-100/70 text-zinc-900',
                'muted_style' => 'background-color: #F4F4F5; color: #18181B;',
                'dark_bg' => 'bg-zinc-950 text-white',
                'dark_style' => 'background-color: #09090B; color: #FFFFFF;',
                'card_class' => 'border border-zinc-200 bg-white text-zinc-900 rounded-3xl shadow-sm hover:-translate-y-0.5 hover:shadow-lg transition-all duration-200',
                'footer_class' => 'border-t border-zinc-800 bg-zinc-950 text-zinc-300',
                'footer_style' => 'background-color: #09090B; color: #D4D4D8;',
                'swatches' => ['#09090B', '#7C3AED', '#FAFAFA'],
            ],
            'elegant_editorial' => [
                'label' => 'Elegant Editorial',
                'badge' => 'Magazine & Heritage',
                'description' => 'Classic editorial serif typography, warm stone surfaces, and calm botanical emerald accents.',
                'heading_font' => 'Cormorant Garamond',
                'body_font' => 'Lora',
                'primary_color' => '#065F46',
                'secondary_color' => '#1E293B',
                'button_style' => 'pill',
                'page_bg' => 'bg-[#F7F5F0] text-slate-900',
                'page_style' => 'background-color: #F7F5F0; color: #0F172A;',
                'nav_class' => 'border-b border-stone-200 bg-[#F7F5F0]/95 text-slate-900',
                'nav_style' => 'background-color: rgba(247, 245, 240, 0.96); color: #0F172A;',
                'hero_variant' => 'editorial_centered',
                'hero_bg' => 'bg-[#EFECE4] text-slate-900',
                'hero_style' => 'background: linear-gradient(180deg, #EFECE4 0%, #F7F5F0 100%); color: #0F172A;',
                'muted_bg' => 'bg-white text-slate-900',
                'muted_style' => 'background-color: #FFFFFF; color: #0F172A;',
                'dark_bg' => 'bg-emerald-950 text-emerald-50',
                'dark_style' => 'background-color: #022C22; color: #ECFDF5;',
                'card_class' => 'border border-stone-300/70 bg-white text-slate-900 rounded-2xl shadow-none hover:border-emerald-700/40 transition-all duration-200',
                'footer_class' => 'border-t border-stone-300 bg-[#EFECE4] text-slate-700',
                'footer_style' => 'background-color: #EFECE4; color: #334155;',
                'swatches' => ['#F7F5F0', '#065F46', '#1E293B'],
            ],
            'vibrant_commerce' => [
                'label' => 'Vibrant Commerce',
                'badge' => 'Retail & Hospitality',
                'description' => 'Conversion-focused product/menu framing, crisp contrast, and warm terracotta-orange accents.',
                'heading_font' => 'Outfit',
                'body_font' => 'Plus Jakarta Sans',
                'primary_color' => '#EA580C',
                'secondary_color' => '#18181B',
                'button_style' => 'pill',
                'page_bg' => 'bg-white text-zinc-900',
                'page_style' => 'background-color: #FFFFFF; color: #18181B;',
                'nav_class' => 'border-b border-orange-100 bg-white/95 text-zinc-900',
                'nav_style' => 'background-color: rgba(255, 255, 255, 0.96); color: #18181B;',
                'hero_variant' => 'commerce_split',
                'hero_bg' => 'bg-gradient-to-br from-orange-50 via-amber-50/40 to-white text-zinc-900',
                'hero_style' => 'background: linear-gradient(135deg, #FFF7ED 0%, #FFFBEB 45%, #FFFFFF 100%); color: #18181B;',
                'muted_bg' => 'bg-orange-50/40 text-zinc-900',
                'muted_style' => 'background-color: #FFF7ED; color: #18181B;',
                'dark_bg' => 'bg-zinc-900 text-white',
                'dark_style' => 'background-color: #18181B; color: #FFFFFF;',
                'card_class' => 'border border-zinc-200/90 bg-white text-zinc-900 rounded-2xl shadow-sm hover:border-orange-300 hover:shadow-md transition-all duration-200',
                'footer_class' => 'border-t border-zinc-800 bg-zinc-900 text-zinc-300',
                'footer_style' => 'background-color: #18181B; color: #D4D4D8;',
                'swatches' => ['#FFF7ED', '#EA580C', '#18181B'],
            ],
        ];
    }

    public static function recommendForCategory(string $category): string
    {
        return match ($category) {
            'Restaurant & Cafe', 'Retail & Boutique' => 'vibrant_commerce',
            'Salon & Spa' => 'premium_luxury',
            'Dental & Medical Clinic', 'Legal & Accounting', 'Home Services & Trades' => 'professional_corporate',
            'Education & Coaching', 'Real Estate & Architecture' => 'elegant_editorial',
            'Fitness & Wellness Studio' => 'creative_bold',
            default => 'modern_minimal',
        };
    }

    /**
     * Merge base theme tokens with owner's website-level customization settings.
     *
     * @return array<string, mixed>
     */
    public static function resolveForWebsite(Website $website): array
    {
        $themes = static::all();
        $key = array_key_exists((string) $website->template, $themes)
            ? (string) $website->template
            : 'modern_minimal';

        $base = $themes[$key];
        $siteSettings = is_array($website->site_settings) ? $website->site_settings : [];

        $primary = static::sanitizeHex($siteSettings['primary_color'] ?? null) ?? $base['primary_color'];
        $secondary = static::sanitizeHex($siteSettings['secondary_color'] ?? null) ?? $base['secondary_color'];

        $headingFont = array_key_exists((string) ($siteSettings['heading_font'] ?? ''), self::FONTS)
            ? (string) $siteSettings['heading_font']
            : $base['heading_font'];
        $bodyFont = array_key_exists((string) ($siteSettings['body_font'] ?? ''), self::FONTS)
            ? (string) $siteSettings['body_font']
            : $base['body_font'];
        $buttonStyleKey = array_key_exists((string) ($siteSettings['button_style'] ?? ''), self::BUTTON_STYLES)
            ? (string) $siteSettings['button_style']
            : $base['button_style'];

        return array_merge($base, [
            'key' => $key,
            'primary_color' => $primary,
            'primary_contrast_color' => static::contrastTextColor($primary),
            'secondary_color' => $secondary,
            'heading_font' => $headingFont,
            'body_font' => $bodyFont,
            'button_style' => $buttonStyleKey,
            'button_radius_class' => self::BUTTON_STYLES[$buttonStyleKey]['class'],
        ]);
    }

    /**
     * Pick dark or white text color to maintain strong button/badge contrast on custom hex colors.
     */
    public static function contrastTextColor(string $hex): string
    {
        $clean = ltrim($hex, '#');
        if (strlen($clean) !== 6 || ! ctype_xdigit($clean)) {
            return '#FFFFFF';
        }

        $r = hexdec(substr($clean, 0, 2));
        $g = hexdec(substr($clean, 2, 2));
        $b = hexdec(substr($clean, 4, 2));
        $luminance = ((0.299 * $r) + (0.587 * $g) + (0.114 * $b)) / 255;

        return $luminance > 0.62 ? '#0F172A' : '#FFFFFF';
    }

    public static function sanitizeHex(?string $hex): ?string
    {
        if (! is_string($hex)) {
            return null;
        }
        $trimmed = trim($hex);

        return preg_match('/^#[0-9A-Fa-f]{6}$/', $trimmed) ? strtoupper($trimmed) : null;
    }
}
