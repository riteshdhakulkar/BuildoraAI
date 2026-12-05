@props(['website', 'section', 'theme'])

@php
    $c = $section->content ?? [];
    $s = is_array($section->settings) ? $section->settings : [];
    $ctaUrl = $c['cta_url'] ?? ($s['cta_url'] ?? '#contact-section');
@endphp

<section id="section-{{ $section->section_type }}-{{ $section->id }}" class="py-10 sm:py-14">
    <div class="mx-auto max-w-6xl px-4 sm:px-6">
        <div class="p-6 text-center shadow-xl sm:p-14 {{ $theme['dark_bg'] }} {{ $theme['button_style'] === 'square' ? 'rounded-none' : 'rounded-2xl sm:rounded-3xl' }}" style="{{ $theme['dark_style'] ?? '' }}">
            <p class="text-[11px] font-bold uppercase tracking-widest opacity-70">{{ $section->title }}</p>
            <h2 class="site-heading-font mx-auto mt-2.5 max-w-3xl text-2xl font-bold tracking-tight sm:text-4xl">
                {{ $c['heading'] ?? 'Get Started with '.$website->business_name }}
            </h2>
            @if (! empty($c['subheading']))
                <p class="mx-auto mt-3 max-w-2xl text-sm opacity-85 sm:text-base">{{ $c['subheading'] }}</p>
            @endif
            @if (! empty($c['body']))
                <p class="mx-auto mt-2 max-w-xl text-xs opacity-75 sm:text-sm">{{ $c['body'] }}</p>
            @endif
            @if (! empty($c['cta_label']))
                <a href="{{ $ctaUrl }}" class="site-primary-bg mt-6 inline-flex w-full justify-center px-7 py-3.5 text-sm font-semibold shadow-md transition hover:opacity-90 sm:mt-7 sm:w-auto {{ $theme['button_radius_class'] }}">
                    {{ $c['cta_label'] }}
                </a>
            @endif
        </div>
    </div>
</section>
