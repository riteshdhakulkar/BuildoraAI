@props(['website', 'section', 'theme', 'bgClass' => '', 'customBgStyle' => '', 'alignClass' => 'text-left'])

@php
    $c = $section->content ?? [];
    $images = is_array($c['images'] ?? null) ? $c['images'] : [];
@endphp

@if (! empty($images))
    <section
        id="section-{{ $section->section_type }}-{{ $section->id }}"
        class="border-t border-current/10 py-16 sm:py-20 {{ $bgClass }}"
        style="{{ $customBgStyle }}"
    >
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="{{ $alignClass }}">
                <p class="site-primary-text text-xs font-bold uppercase tracking-widest">{{ $section->title }}</p>
                @if (! empty($c['heading']))
                    <h2 class="site-heading-font mt-2 text-3xl font-bold tracking-tight sm:text-4xl">{{ $c['heading'] }}</h2>
                @endif
                @if (! empty($c['subheading']))
                    <p class="mt-2 max-w-2xl text-sm opacity-80">{{ $c['subheading'] }}</p>
                @endif
            </div>

            <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($images as $idx => $imgUrl)
                    <div class="overflow-hidden {{ $idx === 0 && count($images) >= 3 ? 'sm:col-span-2 lg:col-span-2' : '' }} {{ $theme['card_class'] }}">
                        <img
                            src="{{ $imgUrl }}"
                            alt="{{ $website->business_name }} photo {{ $idx + 1 }}"
                            onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                            class="h-64 w-full object-cover transition duration-500 hover:scale-[1.03]"
                        >
                        <div style="display:none;" class="h-64 w-full flex-col items-center justify-center bg-current/5 p-6 text-center">
                            <p class="text-xs font-semibold opacity-65">Image unavailable</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endif
