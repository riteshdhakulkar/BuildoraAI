@props(['website', 'section', 'theme', 'bgClass' => '', 'customBgStyle' => '', 'alignClass' => 'text-left'])

@php
    $c = $section->content ?? [];
    $items = is_array($c['items'] ?? null) ? $c['items'] : [];
    $ctaUrl = $c['cta_url'] ?? ($section->settings['cta_url'] ?? '#contact-section');
@endphp

<section
    id="section-{{ $section->section_type }}-{{ $section->id }}"
    class="border-t border-current/10 py-16 sm:py-20 {{ $bgClass }}"
    style="{{ $customBgStyle }}"
>
    <div class="mx-auto max-w-6xl px-4 sm:px-6">
        <div class="flex flex-col justify-between gap-4 border-b border-current/15 pb-6 md:flex-row md:items-end {{ $alignClass }}">
            <div>
                <p class="site-primary-text text-xs font-bold uppercase tracking-widest">{{ $section->title }}</p>
                @if (! empty($c['heading']))
                    <h2 class="site-heading-font mt-2 text-3xl font-bold tracking-tight sm:text-4xl">{{ $c['heading'] }}</h2>
                @endif
                @if (! empty($c['subheading']))
                    <p class="mt-2 max-w-2xl text-sm opacity-80 sm:text-base">{{ $c['subheading'] }}</p>
                @endif
            </div>
            @if (! empty($c['cta_label']))
                <a href="{{ $ctaUrl }}" class="site-primary-bg shrink-0 px-5 py-2.5 text-xs font-semibold transition hover:opacity-90 {{ $theme['button_radius_class'] }}">
                    {{ $c['cta_label'] }}
                </a>
            @endif
        </div>

        @if (! empty($c['body']))
            <p class="mt-5 max-w-3xl whitespace-pre-line text-sm leading-relaxed opacity-85">{{ $c['body'] }}</p>
        @endif

        @if (! empty($items))
            <div class="mt-8 grid gap-x-10 gap-y-5 md:grid-cols-2">
                @foreach ($items as $item)
                    <div class="flex items-start justify-between gap-4 border-b border-dashed border-current/15 pb-4">
                        <div class="min-w-0">
                            <h3 class="site-heading-font text-base font-bold">{{ $item['title'] ?? '' }}</h3>
                            @if (! empty($item['description']))
                                <p class="mt-1 text-xs leading-relaxed opacity-75">{{ $item['description'] }}</p>
                            @endif
                        </div>
                        @if (! empty($item['price']))
                            <span class="site-primary-text shrink-0 text-sm font-extrabold">{{ $item['price'] }}</span>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
