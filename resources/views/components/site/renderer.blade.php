@props([
    'website',
    'preview' => false,
])

@php
    $theme = \App\Services\Design\ThemeRegistry::resolveForWebsite($website);
    $siteSettings = is_array($website->site_settings) ? $website->site_settings : [];
    $visibleSections = $website->sections->where('is_visible', true)->sortBy('sort_order')->values();

    $announcement = $visibleSections->firstWhere('section_type', 'announcement_bar');
    $headerSection = $visibleSections->firstWhere('section_type', 'header');
    $footerSection = $visibleSections->firstWhere('section_type', 'footer');

    $navSections = $visibleSections
        ->reject(fn ($s) => in_array($s->section_type, ['announcement_bar', 'header', 'hero', 'footer'], true))
        ->take(5);

    $logoUrl = null;
    if (! empty($siteSettings['logo_source_id'])) {
        $logoSource = $website->sources->firstWhere('id', (int) $siteSettings['logo_source_id']);
        $logoUrl = $logoSource?->publicFileUrl();
    }
    if (! $logoUrl && ! empty($headerSection?->content['image_url'])) {
        $logoUrl = $headerSection->content['image_url'];
    }

    $brandTitle = $siteSettings['website_title'] ?? $website->business_name;
    $brandInitial = mb_strtoupper(mb_substr(trim((string) $brandTitle), 0, 1) ?: 'B');
    $showCategoryBadge = $siteSettings['show_category_badge'] ?? true;
    $customNavLabels = is_array($siteSettings['navigation_items'] ?? null) ? $siteSettings['navigation_items'] : [];

    $bodySections = $visibleSections->reject(fn ($s) => in_array($s->section_type, ['announcement_bar', 'header', 'footer'], true))->values();
@endphp

<div
    id="buildora-site-root"
    class="min-h-full overflow-x-hidden {{ $theme['page_bg'] }}"
    style="{{ $theme['page_style'] ?? '' }} --brand-primary: {{ $theme['primary_color'] }}; --brand-primary-text: {{ $theme['primary_contrast_color'] ?? '#FFFFFF' }}; --brand-secondary: {{ $theme['secondary_color'] }}; font-family: '{{ $theme['body_font'] }}', sans-serif;"
>
    <style>
        .site-heading-font { font-family: '{{ $theme['heading_font'] }}', sans-serif; }
        .site-primary-bg { background-color: var(--brand-primary); color: var(--brand-primary-text, #ffffff); }
        .site-primary-text { color: var(--brand-primary); }
        .site-primary-border { border-color: var(--brand-primary); }
    </style>

    <!-- Announcement Bar -->
    @if ($announcement)
        <div class="px-4 py-2 text-center text-[11px] font-semibold sm:text-xs" style="background-color: var(--brand-primary); color: var(--brand-primary-text, #ffffff);">
            {{ $announcement->content['heading'] ?? $announcement->title }}
            @if (! empty($announcement->content['subheading']))
                <span class="ml-1.5 opacity-90">&mdash; {{ $announcement->content['subheading'] }}</span>
            @endif
        </div>
    @endif

    <!-- Header & Navigation -->
    <header x-data="{ navOpen: false }" class="sticky top-0 z-20 backdrop-blur-md {{ $theme['nav_class'] }}" style="{{ $theme['nav_style'] ?? '' }}">
        <div class="mx-auto flex h-14 max-w-6xl items-center justify-between gap-3 px-4 sm:h-16 sm:gap-4 sm:px-6">
            <a href="#top" class="flex min-w-0 items-center gap-2.5 sm:gap-3">
                @if ($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $brandTitle }}" class="h-8 w-8 shrink-0 rounded-lg object-cover ring-1 ring-current/15 sm:h-9 sm:w-9">
                @else
                    <span class="site-primary-bg site-heading-font flex h-8 w-8 shrink-0 items-center justify-center text-xs font-extrabold sm:h-9 sm:w-9 sm:text-sm {{ $theme['button_radius_class'] }}">
                        {{ $brandInitial }}
                    </span>
                @endif
                <div class="min-w-0">
                    <span class="site-heading-font block truncate text-base font-bold tracking-tight sm:text-xl">{{ $brandTitle }}</span>
                    <span class="hidden text-[11px] opacity-65 sm:block">{{ $website->city }}</span>
                </div>
            </a>

            <nav class="hidden items-center gap-6 text-xs font-semibold md:flex">
                @foreach ($navSections as $navSec)
                    @php
                        $navLabel = $customNavLabels[$navSec->id] ?? $navSec->title;
                    @endphp
                    <a href="#section-{{ $navSec->section_type }}-{{ $navSec->id }}" class="whitespace-nowrap opacity-80 transition hover:opacity-100">
                        {{ $navLabel }}
                    </a>
                @endforeach
            </nav>

            <div class="flex shrink-0 items-center gap-2.5">
                @if ($showCategoryBadge)
                    <span class="hidden whitespace-nowrap rounded-full border border-current/15 px-3 py-1 text-[11px] font-semibold opacity-80 sm:inline-flex">
                        {{ $website->category }}
                    </span>
                @endif
                @if (! empty($headerSection?->content['cta_label']))
                    <a href="{{ $headerSection->content['cta_url'] ?? '#contact-section' }}" class="site-primary-bg hidden whitespace-nowrap px-4 py-2 text-xs font-semibold transition hover:opacity-90 sm:inline-flex {{ $theme['button_radius_class'] }}">
                        {{ $headerSection->content['cta_label'] }}
                    </a>
                @endif
                <button type="button" @click="navOpen = !navOpen" class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-current/20 md:hidden" aria-label="Toggle navigation">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
            </div>
        </div>

        <div x-show="navOpen" x-cloak class="border-t border-current/10 px-4 py-4 md:hidden">
            <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider opacity-60">{{ $website->category }} &bull; {{ $website->city }}</p>
            <div class="flex flex-col space-y-1 text-sm font-semibold">
                @foreach ($navSections as $navSec)
                    <a href="#section-{{ $navSec->section_type }}-{{ $navSec->id }}" @click="navOpen = false" class="rounded-lg px-2 py-2.5 opacity-90 hover:bg-current/5">
                        {{ $customNavLabels[$navSec->id] ?? $navSec->title }}
                    </a>
                @endforeach
                @if (! empty($headerSection?->content['cta_label']))
                    <a href="{{ $headerSection->content['cta_url'] ?? '#contact-section' }}" @click="navOpen = false" class="site-primary-bg mt-2 inline-flex w-full items-center justify-center px-4 py-2.5 text-xs font-semibold {{ $theme['button_radius_class'] }}">
                        {{ $headerSection->content['cta_label'] }}
                    </a>
                @endif
            </div>
        </div>
    </header>

    <!-- Sections -->
    <main id="top">
        @forelse ($bodySections as $index => $section)
            @php
                $kind = \App\Services\Design\SectionLibrary::rendererKind($section->section_type);
                $secSettings = is_array($section->settings) ? $section->settings : [];
                $bgKey = $secSettings['background'] ?? ($index % 2 === 1 ? 'muted' : 'default');
                $align = $secSettings['text_align'] ?? 'left';
                $alignClass = match ($align) {
                    'center' => 'text-center',
                    'right' => 'text-right',
                    default => 'text-left',
                };
                $bgClass = match ($bgKey) {
                    'muted' => $theme['muted_bg'],
                    'surface' => 'bg-white text-slate-900',
                    'dark' => $theme['dark_bg'],
                    'accent_tint' => 'bg-slate-100/70',
                    default => '',
                };
                $customBgStyle = match (true) {
                    $bgKey === 'custom' && \App\Services\Design\ThemeRegistry::sanitizeHex($secSettings['background_color'] ?? null) !== null
                        => 'background-color: '.$secSettings['background_color'].';',
                    $bgKey === 'accent_tint'
                        => 'background-color: color-mix(in srgb, '.$theme['primary_color'].' 7%, white); color: #0F172A;',
                    $bgKey === 'muted' => $theme['muted_style'] ?? '',
                    $bgKey === 'dark' => $theme['dark_style'] ?? '',
                    $bgKey === 'surface' => 'background-color: #FFFFFF; color: #0F172A;',
                    default => '',
                };
            @endphp

            @if ($kind === 'hero')
                <x-site.hero :website="$website" :section="$section" :theme="$theme" />
            @elseif ($kind === 'split')
                <x-site.split :website="$website" :section="$section" :theme="$theme" :bgClass="$bgClass" :customBgStyle="$customBgStyle" :alignClass="$alignClass" :reverse="$index % 2 === 1" />
            @elseif ($kind === 'menu_pricing')
                <x-site.menu-pricing :website="$website" :section="$section" :theme="$theme" :bgClass="$bgClass" :customBgStyle="$customBgStyle" :alignClass="$alignClass" />
            @elseif ($kind === 'gallery')
                <x-site.gallery :website="$website" :section="$section" :theme="$theme" :bgClass="$bgClass" :customBgStyle="$customBgStyle" :alignClass="$alignClass" />
            @elseif (in_array($kind, ['contact', 'contact_form', 'location', 'opening_hours', 'newsletter', 'social_links', 'video'], true))
                <x-site.contact-location :website="$website" :section="$section" :theme="$theme" :kind="$kind" :bgClass="$bgClass" :customBgStyle="$customBgStyle" :alignClass="$alignClass" />
            @elseif (in_array($kind, ['cta_banner', 'cta_bar'], true))
                <x-site.cta-banner :website="$website" :section="$section" :theme="$theme" />
            @else
                <x-site.grid :website="$website" :section="$section" :theme="$theme" :kind="$kind" :bgClass="$bgClass" :customBgStyle="$customBgStyle" :alignClass="$alignClass" />
            @endif
        @empty
            <div class="mx-auto max-w-3xl px-4 py-24 text-center">
                <h1 class="site-heading-font text-3xl font-bold">{{ $brandTitle }}</h1>
                <p class="mt-2 text-sm opacity-75">{{ $website->category }} &bull; {{ $website->city }}</p>
                <p class="mt-5 text-sm opacity-65">No visible sections yet. Add or generate sections in the Website Editor.</p>
            </div>
        @endforelse
    </main>

    <!-- Rich Multi-Column Footer -->
    <footer class="py-10 sm:py-12 {{ $theme['footer_class'] }}" style="{{ $theme['footer_style'] ?? '' }}">
        <div class="mx-auto grid max-w-6xl gap-6 px-4 sm:grid-cols-3 sm:gap-8 sm:px-6">
            <div class="min-w-0">
                <p class="site-heading-font text-base font-bold">{{ $brandTitle }}</p>
                <p class="mt-1.5 text-xs opacity-75">{{ $website->category }} &bull; {{ $website->city }}</p>
                @if (! empty($footerSection?->content['subheading']))
                    <p class="mt-2 text-xs leading-relaxed opacity-75">{{ $footerSection->content['subheading'] }}</p>
                @endif
            </div>

            <div class="min-w-0">
                <p class="text-[11px] font-bold uppercase tracking-wider opacity-60">Sections</p>
                <ul class="mt-2.5 space-y-1.5 text-xs">
                    @foreach ($navSections as $navSec)
                        <li>
                            <a href="#section-{{ $navSec->section_type }}-{{ $navSec->id }}" class="opacity-80 transition hover:opacity-100">
                                {{ $customNavLabels[$navSec->id] ?? $navSec->title }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="min-w-0">
                <p class="text-[11px] font-bold uppercase tracking-wider opacity-60">Verified Information</p>
                <p class="mt-2.5 break-words text-xs leading-relaxed opacity-75">
                    @if ($website->address)
                        {{ $website->address }}<br>
                    @endif
                    @if ($website->phone)
                        {{ $website->phone }}<br>
                    @endif
                    @if ($website->email)
                        {{ $website->email }}
                    @endif
                </p>
            </div>
        </div>

        <div class="mx-auto mt-8 flex max-w-6xl flex-col items-center justify-between gap-2 border-t border-current/10 px-4 pt-6 text-[11px] opacity-70 sm:flex-row sm:px-6">
            <span>&copy; {{ date('Y') }} {{ $brandTitle }}. All rights reserved.</span>
            <span>Built with verified business facts on Buildora AI</span>
        </div>
    </footer>
</div>
