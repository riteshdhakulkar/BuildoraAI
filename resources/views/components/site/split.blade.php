@props(['website', 'section', 'theme', 'bgClass' => '', 'customBgStyle' => '', 'alignClass' => 'text-left', 'reverse' => false])

@php
    $c = $section->content ?? [];
    $s = is_array($section->settings) ? $section->settings : [];
    $layout = $s['layout'] ?? 'asymmetric';
    $hasImage = ! empty($c['image_url']);
    $ctaUrl = $c['cta_url'] ?? ($s['cta_url'] ?? '#contact-section');
@endphp

<section
    id="section-{{ $section->section_type }}-{{ $section->id }}"
    class="border-t border-current/10 py-11 sm:py-16 lg:py-20 {{ $bgClass }}"
    style="{{ $customBgStyle }}"
>
    <div class="mx-auto max-w-6xl px-4 sm:px-6">
        @if ($hasImage && $layout !== 'centered')
            <div class="grid items-center gap-8 sm:gap-10 lg:grid-cols-12">
                <div class="min-w-0 {{ $reverse ? 'lg:order-2' : '' }} lg:col-span-5">
                    <div class="overflow-hidden shadow-lg {{ $theme['button_style'] === 'square' ? 'rounded-none' : 'rounded-2xl' }}">
                        <img
                            src="{{ $c['image_url'] }}"
                            alt="{{ $c['heading'] ?? $section->title }}"
                            onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                            class="aspect-[4/3] w-full object-cover transition duration-500 hover:scale-[1.02]"
                        >
                        <div style="display:none;" class="aspect-[4/3] w-full flex-col items-center justify-center border border-current/15 bg-current/5 p-6 text-center">
                            <p class="text-xs font-semibold opacity-70">{{ $website->business_name }}</p>
                        </div>
                    </div>
                    @if (! empty($c['image_is_stock']))
                        <p class="mt-2 text-[10px] opacity-60">Illustrative stock image &mdash; not an actual business photo</p>
                    @endif
                </div>

                <div class="min-w-0 {{ $reverse ? 'lg:order-1' : '' }} lg:col-span-7 {{ $alignClass }}">
                    <p class="site-primary-text text-xs font-bold uppercase tracking-widest">{{ $section->title }}</p>
                    @if (! empty($c['heading']))
                        <h2 class="site-heading-font mt-2.5 text-2xl font-bold tracking-tight sm:text-4xl">{{ $c['heading'] }}</h2>
                    @endif
                    @if (! empty($c['subheading']))
                        <p class="mt-3 text-sm leading-relaxed opacity-85 sm:text-lg">{{ $c['subheading'] }}</p>
                    @endif
                    @if (! empty($c['body']))
                        <div class="mt-4 whitespace-pre-line text-sm leading-relaxed opacity-80">{{ $c['body'] }}</div>
                    @endif
                    @if (! empty($c['cta_label']))
                        <a href="{{ $ctaUrl }}" class="site-primary-bg mt-6 inline-flex w-full justify-center px-5 py-3 text-xs font-semibold transition hover:opacity-90 sm:w-auto {{ $theme['button_radius_class'] }}">
                            {{ $c['cta_label'] }}
                        </a>
                    @endif
                </div>
            </div>
        @else
            <div class="grid items-start gap-8 lg:grid-cols-12 {{ $alignClass }}">
                <div class="min-w-0 {{ $layout === 'centered' ? 'lg:col-span-10 lg:mx-auto lg:text-center' : 'lg:col-span-5' }}">
                    <p class="site-primary-text text-xs font-bold uppercase tracking-widest">{{ $section->title }}</p>
                    @if (! empty($c['heading']))
                        <h2 class="site-heading-font mt-2.5 text-2xl font-bold tracking-tight sm:text-4xl">{{ $c['heading'] }}</h2>
                    @endif
                    @if (! empty($c['subheading']))
                        <p class="mt-3 text-sm leading-relaxed opacity-85 sm:text-base">{{ $c['subheading'] }}</p>
                    @endif
                </div>
                <div class="min-w-0 {{ $layout === 'centered' ? 'lg:col-span-8 lg:mx-auto lg:text-center' : 'lg:col-span-7' }}">
                    <div class="{{ $layout === 'centered' ? '' : 'border-l-2 pl-5 sm:pl-6' }}" style="{{ $layout === 'centered' ? '' : 'border-color: var(--brand-primary);' }}">
                        @if (! empty($c['body']))
                            <div class="whitespace-pre-line text-sm leading-relaxed opacity-85 sm:text-base">{{ $c['body'] }}</div>
                        @endif
                        @if (! empty($c['cta_label']))
                            <a href="{{ $ctaUrl }}" class="site-primary-bg mt-6 inline-flex w-full justify-center px-5 py-3 text-xs font-semibold transition hover:opacity-90 sm:w-auto {{ $theme['button_radius_class'] }}">
                                {{ $c['cta_label'] }}
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        @endif
    </div>
</section>
