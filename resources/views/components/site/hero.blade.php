@props(['website', 'section', 'theme'])

@php
    $c = $section->content ?? [];
    $s = is_array($section->settings) ? $section->settings : [];
    $layout = $s['layout'] ?? 'asymmetric';
    $ctaUrl = $c['cta_url'] ?? ($s['cta_url'] ?? '#contact-section');
    $heroImage = $c['image_url'] ?? ($website->sources->where('type', \App\Models\WebsiteSource::TYPE_PHOTO)->first()?->publicFileUrl());
    $hasImage = ! empty($heroImage);
    $variant = $theme['hero_variant'] ?? 'split_light';
@endphp

<section id="section-hero-{{ $section->id }}" class="relative overflow-hidden py-10 sm:py-20 lg:py-24 {{ $theme['hero_bg'] }}" style="{{ $theme['hero_style'] ?? '' }}">
    <div class="pointer-events-none absolute -right-24 -top-24 h-80 w-80 rounded-full opacity-15 blur-3xl" style="background-color: var(--brand-primary);"></div>
    <div class="relative mx-auto max-w-6xl px-4 sm:px-6">
        <div class="grid items-center gap-8 sm:gap-10 {{ $layout === 'centered' ? 'text-center' : 'lg:grid-cols-12' }}">
            <div class="min-w-0 {{ $layout === 'centered' ? 'mx-auto max-w-3xl' : 'lg:col-span-7' }}">
                <span class="inline-flex items-center gap-2 rounded-full border border-current/20 px-3 py-1 text-[11px] font-semibold tracking-wide opacity-90 sm:px-3.5 sm:text-xs">
                    <span class="h-2 w-2 rounded-full" style="background-color: var(--brand-primary);"></span>
                    {{ $website->category }} &bull; {{ $website->city }}
                </span>

                <h1 class="site-heading-font mt-4 text-[1.875rem] font-extrabold leading-[1.15] tracking-tight sm:mt-5 sm:text-5xl lg:text-[3.25rem] lg:leading-[1.1]">
                    {{ $c['heading'] ?? $website->business_name }}
                </h1>

                @if (! empty($c['subheading']))
                    <p class="mt-4 max-w-2xl text-sm leading-relaxed opacity-85 sm:mt-5 sm:text-lg {{ $layout === 'centered' ? 'mx-auto' : '' }}">
                        {{ $c['subheading'] }}
                    </p>
                @endif

                @if (! empty($c['body']))
                    <p class="mt-3 max-w-2xl whitespace-pre-line text-sm leading-relaxed opacity-75 sm:mt-4 {{ $layout === 'centered' ? 'mx-auto' : '' }}">
                        {{ $c['body'] }}
                    </p>
                @endif

                <div class="mt-6 flex flex-col gap-3 sm:mt-8 sm:flex-row sm:flex-wrap sm:items-center sm:gap-3.5 {{ $layout === 'centered' ? 'sm:justify-center' : '' }}">
                    @if (! empty($c['cta_label']))
                        <a href="{{ $ctaUrl }}" class="site-primary-bg inline-flex w-full items-center justify-center gap-2 px-6 py-3.5 text-sm font-semibold shadow-sm transition hover:opacity-90 sm:w-auto {{ $theme['button_radius_class'] }}">
                            {{ $c['cta_label'] }}
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                            </svg>
                        </a>
                    @endif
                    <a href="#contact-section" class="inline-flex w-full items-center justify-center border border-current/25 px-5 py-3.5 text-sm font-semibold transition hover:bg-current/10 sm:w-auto {{ $theme['button_radius_class'] }}">
                        Contact {{ $website->business_name }}
                    </a>
                </div>
            </div>

            @if ($layout === 'centered' && $hasImage)
                <div class="mx-auto mt-4 w-full max-w-4xl">
                    <div class="relative overflow-hidden border border-current/10 shadow-2xl {{ $variant === 'editorial_dark' || $theme['button_style'] === 'square' ? 'rounded-none' : 'rounded-2xl sm:rounded-3xl' }}">
                        <img
                            src="{{ $heroImage }}"
                            alt="{{ $website->business_name }}"
                            onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                            class="aspect-[16/9] w-full object-cover transition duration-500 hover:scale-[1.02]"
                        >
                        <div style="display:none;" class="aspect-[16/9] w-full flex-col items-center justify-center border border-current/15 bg-current/5 p-6 text-center">
                            <p class="site-heading-font text-lg font-bold">{{ $website->business_name }}</p>
                            <p class="mt-1 text-xs opacity-70">{{ $website->city }}</p>
                        </div>
                    </div>
                    @if (! empty($c['image_is_stock']))
                        <p class="mt-2 text-right text-[10px] opacity-60">Illustrative stock image &mdash; not an actual business photo</p>
                    @endif
                </div>
            @elseif ($layout !== 'centered')
                <div class="min-w-0 lg:col-span-5">
                    @if ($hasImage)
                        <div class="relative overflow-hidden border border-current/10 shadow-2xl {{ $variant === 'editorial_dark' || $theme['button_style'] === 'square' ? 'rounded-none' : 'rounded-2xl sm:rounded-3xl' }}">
                            <img
                                src="{{ $heroImage }}"
                                alt="{{ $website->business_name }}"
                                onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                                class="aspect-[16/10] w-full object-cover transition duration-500 hover:scale-[1.02] sm:aspect-[4/3]"
                            >
                            <div style="display:none;" class="aspect-[16/10] w-full flex-col items-center justify-center border border-current/15 bg-current/5 p-6 text-center sm:aspect-[4/3]">
                                <p class="site-heading-font text-lg font-bold">{{ $website->business_name }}</p>
                                <p class="mt-1 text-xs opacity-70">{{ $website->city }}</p>
                            </div>
                        </div>
                        @if (! empty($c['image_is_stock']))
                            <p class="mt-2 text-right text-[10px] opacity-60">Illustrative stock image &mdash; not an actual business photo</p>
                        @endif
                    @else
                        <!-- Architectural Visual Composition when no photo uploaded -->
                        <div class="border border-current/15 bg-current/[0.04] p-6 backdrop-blur-sm sm:p-7 {{ $theme['button_style'] === 'square' ? 'rounded-none' : 'rounded-2xl sm:rounded-3xl' }}">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-[11px] font-bold uppercase tracking-widest opacity-65">Verified Profile</p>
                                <span class="h-2.5 w-2.5 rounded-full" style="background-color: var(--brand-primary);"></span>
                            </div>
                            <p class="site-heading-font mt-3 text-xl font-bold sm:text-2xl">{{ $website->business_name }}</p>
                            <p class="mt-1 text-sm opacity-75">{{ $website->category }}</p>
                            <div class="mt-5 space-y-2.5 break-words border-t border-current/15 pt-4 text-xs opacity-85 sm:mt-6 sm:pt-5">
                                <p><strong class="opacity-100">Location:</strong> {{ $website->address ?: $website->city }}</p>
                                @if ($website->phone)
                                    <p><strong class="opacity-100">Phone:</strong> {{ $website->phone }}</p>
                                @endif
                                @if ($website->email)
                                    <p class="break-all"><strong class="opacity-100">Email:</strong> {{ $website->email }}</p>
                                @endif
                                @if ($website->official_website_url)
                                    <p class="break-all"><strong class="opacity-100">Website:</strong> {{ $website->official_website_url }}</p>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>
</section>
