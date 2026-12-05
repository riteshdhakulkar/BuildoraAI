@props([
    'website',
    'section',
    'theme',
    'alternate' => false,
])

@php
    $c = $section->content ?? [];
    $type = $section->section_type;
    $anchorId = $type === 'contact' ? 'contact-section' : "section-{$type}-{$section->id}";
@endphp

@if ($type === 'hero')
    <section id="{{ $anchorId }}" class="py-16 sm:py-24 {{ $theme['hero_bg'] }}">
        <div class="mx-auto grid max-w-6xl items-center gap-10 px-4 sm:px-6 lg:grid-cols-12">
            <div class="{{ ! empty($c['image_url']) ? 'lg:col-span-7' : 'lg:col-span-10' }}">
                <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $theme['hero_badge'] }}">
                    {{ $website->category }} &bull; {{ $website->city }}
                </span>

                <h1 class="mt-4 text-3xl font-extrabold tracking-tight sm:text-5xl">
                    {{ $c['heading'] ?? $website->business_name }}
                </h1>

                @if (! empty($c['subheading']))
                    <p class="mt-4 max-w-2xl text-base leading-relaxed opacity-90 sm:text-lg">{{ $c['subheading'] }}</p>
                @endif

                @if (! empty($c['body']))
                    <p class="mt-4 max-w-2xl whitespace-pre-line text-sm leading-relaxed opacity-80">{{ $c['body'] }}</p>
                @endif

                @if (! empty($c['cta_label']))
                    <a href="#contact-section" class="mt-7 inline-flex items-center gap-2 rounded-xl px-6 py-3 text-sm font-semibold transition {{ $theme['btn'] }}">
                        {{ $c['cta_label'] }}
                    </a>
                @endif
            </div>

            @if (! empty($c['image_url']))
                <div class="lg:col-span-5">
                    <img src="{{ $c['image_url'] }}" alt="{{ $website->business_name }}" class="h-72 w-full rounded-3xl object-cover shadow-2xl sm:h-80">
                </div>
            @endif
        </div>
    </section>
@elseif ($type === 'cta')
    <section id="{{ $anchorId }}" class="py-14">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="rounded-3xl p-8 text-center shadow-xl sm:p-12 {{ $theme['cta_bg'] }}">
                <h2 class="text-2xl font-bold tracking-tight sm:text-3xl">{{ $c['heading'] ?? $section->title }}</h2>
                @if (! empty($c['subheading']))
                    <p class="mx-auto mt-3 max-w-2xl text-sm opacity-90 sm:text-base">{{ $c['subheading'] }}</p>
                @endif
                @if (! empty($c['body']))
                    <p class="mx-auto mt-2 max-w-xl text-sm opacity-80">{{ $c['body'] }}</p>
                @endif
                @if (! empty($c['cta_label']))
                    <a href="#contact-section" class="mt-6 inline-flex rounded-xl bg-white px-6 py-3 text-sm font-bold text-slate-900 shadow transition hover:bg-slate-100">
                        {{ $c['cta_label'] }}
                    </a>
                @endif
            </div>
        </div>
    </section>
@elseif ($type === 'gallery')
    @php $images = is_array($c['images'] ?? null) ? $c['images'] : []; @endphp
    @if (! empty($images))
        <section id="{{ $anchorId }}" class="border-t border-slate-200/70 py-14 {{ $alternate ? $theme['alt_section'] : '' }}">
            <div class="mx-auto max-w-6xl px-4 sm:px-6">
                <p class="text-xs font-bold uppercase tracking-wider {{ $theme['accent_text'] }}">{{ $section->title }}</p>
                @if (! empty($c['heading']))
                    <h2 class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">{{ $c['heading'] }}</h2>
                @endif
                <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($images as $imgUrl)
                        <div class="overflow-hidden {{ $theme['card'] }}">
                            <img src="{{ $imgUrl }}" alt="{{ $website->business_name }}" class="h-56 w-full object-cover">
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@elseif ($type === 'contact')
    @php $facts = is_array($c['facts'] ?? null) ? $c['facts'] : []; @endphp
    <section id="contact-section" class="border-t border-slate-200/70 py-14 {{ $alternate ? $theme['alt_section'] : '' }}">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <p class="text-xs font-bold uppercase tracking-wider {{ $theme['accent_text'] }}">{{ $section->title }}</p>
            <h2 class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">{{ $c['heading'] ?? 'Contact '.$website->business_name }}</h2>
            @if (! empty($c['subheading']))
                <p class="mt-2 max-w-2xl text-sm opacity-80 sm:text-base">{{ $c['subheading'] }}</p>
            @endif

            <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <div class="p-5 {{ $theme['card'] }}">
                    <p class="text-[11px] font-bold uppercase tracking-wider opacity-60">Location</p>
                    <p class="mt-1.5 text-sm font-semibold">{{ $facts['address'] ?? $website->city }}</p>
                </div>

                @if (! empty($facts['phone']))
                    <div class="p-5 {{ $theme['card'] }}">
                        <p class="text-[11px] font-bold uppercase tracking-wider opacity-60">Phone</p>
                        <p class="mt-1.5 text-sm font-semibold">{{ $facts['phone'] }}</p>
                    </div>
                @endif

                @if (! empty($facts['email']))
                    <div class="p-5 {{ $theme['card'] }}">
                        <p class="text-[11px] font-bold uppercase tracking-wider opacity-60">Email</p>
                        <p class="mt-1.5 text-sm font-semibold">{{ $facts['email'] }}</p>
                    </div>
                @endif

                @if (! empty($facts['official_website_url']))
                    <div class="p-5 {{ $theme['card'] }}">
                        <p class="text-[11px] font-bold uppercase tracking-wider opacity-60">Website</p>
                        <p class="mt-1.5 truncate text-sm font-semibold">{{ $facts['official_website_url'] }}</p>
                    </div>
                @endif

                @if (! empty($facts['social_links']))
                    <div class="p-5 sm:col-span-2 {{ $theme['card'] }}">
                        <p class="text-[11px] font-bold uppercase tracking-wider opacity-60">Verified Profiles</p>
                        <p class="mt-1.5 text-xs leading-relaxed opacity-85">{{ $facts['social_links'] }}</p>
                    </div>
                @endif
            </div>
        </div>
    </section>
@elseif ($type === 'location')
    @php $facts = is_array($c['facts'] ?? null) ? $c['facts'] : []; @endphp
    @if (! empty($facts['address']))
        <section id="{{ $anchorId }}" class="border-t border-slate-200/70 py-14 {{ $alternate ? $theme['alt_section'] : '' }}">
            <div class="mx-auto max-w-6xl px-4 sm:px-6">
                <div class="grid items-center gap-6 p-6 sm:p-8 lg:grid-cols-12 {{ $theme['card'] }}">
                    <div class="lg:col-span-8">
                        <p class="text-xs font-bold uppercase tracking-wider {{ $theme['accent_text'] }}">{{ $section->title }}</p>
                        <h2 class="mt-2 text-2xl font-bold">{{ $c['heading'] ?? 'Visit Us in '.$website->city }}</h2>
                        <p class="mt-2 text-sm font-semibold">{{ $facts['address'] }}</p>
                        @if (! empty($c['body']))
                            <p class="mt-2 text-sm opacity-75">{{ $c['body'] }}</p>
                        @endif
                    </div>
                    <div class="lg:col-span-4 lg:text-right">
                        <span class="inline-flex items-center rounded-xl px-4 py-2 text-xs font-semibold {{ $theme['accent_badge'] }}">
                            Confirmed Address &bull; {{ $website->city }}
                        </span>
                    </div>
                </div>
            </div>
        </section>
    @endif
@elseif ($type === 'opening_hours')
    @php $facts = is_array($c['facts'] ?? null) ? $c['facts'] : []; @endphp
    @if (! empty($facts['opening_hours']) || ! empty($c['body']))
        <section id="{{ $anchorId }}" class="border-t border-slate-200/70 py-14 {{ $alternate ? $theme['alt_section'] : '' }}">
            <div class="mx-auto max-w-6xl px-4 sm:px-6">
                <div class="p-6 sm:p-8 {{ $theme['card'] }}">
                    <p class="text-xs font-bold uppercase tracking-wider {{ $theme['accent_text'] }}">{{ $section->title }}</p>
                    <h2 class="mt-2 text-2xl font-bold">{{ $c['heading'] ?? 'Opening Hours' }}</h2>
                    <p class="mt-3 whitespace-pre-line text-sm font-medium leading-relaxed">
                        {{ $facts['opening_hours'] ?? $c['body'] }}
                    </p>
                </div>
            </div>
        </section>
    @endif
@else
    <section id="{{ $anchorId }}" class="border-t border-slate-200/70 py-14 {{ $alternate ? $theme['alt_section'] : '' }}">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <p class="text-xs font-bold uppercase tracking-wider {{ $theme['accent_text'] }}">{{ $section->title }}</p>
            @if (! empty($c['heading']))
                <h2 class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">{{ $c['heading'] }}</h2>
            @endif
            @if (! empty($c['subheading']))
                <p class="mt-2 max-w-2xl text-base opacity-80">{{ $c['subheading'] }}</p>
            @endif
            @if (! empty($c['body']))
                <div class="mt-4 max-w-3xl whitespace-pre-line text-sm leading-relaxed opacity-85">{{ $c['body'] }}</div>
            @endif

            @if (! empty($c['items']) && is_array($c['items']))
                <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($c['items'] as $item)
                        <div class="p-5 {{ $theme['card'] }}">
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="text-sm font-bold">{{ $item['title'] ?? '' }}</h3>
                                @if (! empty($item['price']))
                                    <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-bold {{ $theme['accent_badge'] }}">
                                        {{ $item['price'] }}
                                    </span>
                                @endif
                            </div>
                            @if (! empty($item['description']))
                                <p class="mt-2 text-xs leading-relaxed opacity-80">{{ $item['description'] }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endif

