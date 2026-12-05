@props(['website', 'section', 'theme', 'kind' => 'grid', 'bgClass' => '', 'customBgStyle' => '', 'alignClass' => 'text-left'])

@php
    $c = $section->content ?? [];
    $s = is_array($section->settings) ? $section->settings : [];
    $layout = $s['layout'] ?? 'grid';
    $items = is_array($c['items'] ?? null) ? $c['items'] : [];
    $ctaUrl = $c['cta_url'] ?? ($s['cta_url'] ?? '#contact-section');
@endphp

<section
    id="section-{{ $section->section_type }}-{{ $section->id }}"
    class="border-t border-current/10 py-11 sm:py-16 lg:py-20 {{ $bgClass }}"
    style="{{ $customBgStyle }}"
>
    <div class="mx-auto max-w-6xl px-4 sm:px-6">
        <div class="max-w-3xl {{ $alignClass === 'text-center' ? 'mx-auto text-center' : $alignClass }}">
            <p class="site-primary-text text-xs font-bold uppercase tracking-widest">{{ $section->title }}</p>
            @if (! empty($c['heading']))
                <h2 class="site-heading-font mt-2.5 text-2xl font-bold tracking-tight sm:text-4xl">{{ $c['heading'] }}</h2>
            @endif
            @if (! empty($c['subheading']))
                <p class="mt-3 text-sm leading-relaxed opacity-80 sm:text-base">{{ $c['subheading'] }}</p>
            @endif
            @if (! empty($c['body']))
                <div class="mt-4 whitespace-pre-line text-sm leading-relaxed opacity-85">{{ $c['body'] }}</div>
            @endif
        </div>

        @if (! empty($items))
            @if ($kind === 'faq')
                <div x-data="{ openIdx: 0 }" class="mx-auto mt-10 max-w-3xl divide-y divide-current/10 border-y border-current/10">
                    @foreach ($items as $idx => $item)
                        <div class="py-4">
                            <button
                                type="button"
                                @click="openIdx = openIdx === {{ $idx }} ? -1 : {{ $idx }}"
                                class="flex w-full items-center justify-between gap-4 text-left text-sm font-bold sm:text-base"
                            >
                                <span>{{ $item['title'] ?? '' }}</span>
                                <span class="site-primary-text text-lg leading-none" x-text="openIdx === {{ $idx }} ? '−' : '+'"></span>
                            </button>
                            @if (! empty($item['description']))
                                <div x-show="openIdx === {{ $idx }}" x-cloak class="mt-2.5 text-sm leading-relaxed opacity-80">
                                    {{ $item['description'] }}
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @elseif ($kind === 'steps')
                <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($items as $idx => $item)
                        <div class="relative p-6 {{ $theme['card_class'] }}">
                            <span class="site-primary-bg inline-flex h-9 w-9 items-center justify-center text-xs font-bold {{ $theme['button_radius_class'] }}">
                                {{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}
                            </span>
                            <h3 class="site-heading-font mt-4 text-base font-bold">{{ $item['title'] ?? '' }}</h3>
                            @if (! empty($item['description']))
                                <p class="mt-2 text-xs leading-relaxed opacity-80">{{ $item['description'] }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @elseif ($kind === 'stats')
                <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($items as $item)
                        <div class="p-6 text-center {{ $theme['card_class'] }}">
                            <p class="site-heading-font site-primary-text text-3xl font-extrabold">{{ $item['price'] ?? $item['title'] ?? '' }}</p>
                            <p class="mt-1.5 text-sm font-semibold">{{ $item['title'] ?? '' }}</p>
                            @if (! empty($item['description']))
                                <p class="mt-1 text-xs opacity-75">{{ $item['description'] }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @elseif ($layout === 'list')
                <div class="mt-10 divide-y divide-current/10 border-y border-current/10">
                    @foreach ($items as $item)
                        <div class="flex flex-col justify-between gap-2 py-5 sm:flex-row sm:items-center">
                            <div>
                                <h3 class="site-heading-font text-base font-bold">{{ $item['title'] ?? '' }}</h3>
                                @if (! empty($item['description']))
                                    <p class="mt-1 max-w-2xl text-sm opacity-80">{{ $item['description'] }}</p>
                                @endif
                            </div>
                            @if (! empty($item['price']))
                                <span class="site-primary-text shrink-0 text-base font-bold">{{ $item['price'] }}</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <div class="mt-8 grid gap-4 sm:mt-10 sm:grid-cols-2 sm:gap-6 lg:grid-cols-3">
                    @foreach ($items as $idx => $item)
                        <div class="flex min-w-0 flex-col justify-between p-5 sm:p-6 {{ $theme['card_class'] }}">
                            <div>
                                <div class="mb-3 flex items-center justify-between gap-2">
                                    <span class="h-1 w-8 rounded-full" style="background-color: var(--brand-primary);"></span>
                                    <span class="text-[10px] font-bold tracking-wider opacity-40">{{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                </div>
                                <div class="flex items-start justify-between gap-3">
                                    <h3 class="site-heading-font text-base font-bold">{{ $item['title'] ?? '' }}</h3>
                                    @if (! empty($item['price']))
                                        <span class="site-primary-text shrink-0 text-sm font-bold">{{ $item['price'] }}</span>
                                    @endif
                                </div>
                                @if (! empty($item['description']))
                                    <p class="mt-2.5 text-sm leading-relaxed opacity-80">{{ $item['description'] }}</p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        @endif

        @if (! empty($c['cta_label']))
            <div class="mt-8 {{ $alignClass }}">
                <a href="{{ $ctaUrl }}" class="site-primary-bg inline-flex px-6 py-3 text-xs font-semibold transition hover:opacity-90 {{ $theme['button_radius_class'] }}">
                    {{ $c['cta_label'] }}
                </a>
            </div>
        @endif
    </div>
</section>
