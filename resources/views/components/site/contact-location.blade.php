@props(['website', 'section', 'theme', 'kind' => 'contact', 'bgClass' => '', 'customBgStyle' => '', 'alignClass' => 'text-left'])

@php
    $c = $section->content ?? [];
    $s = is_array($section->settings) ? $section->settings : [];
    $facts = is_array($c['facts'] ?? null) ? $c['facts'] : [];
@endphp

@if ($kind === 'location')
    @if (! empty($facts['address']) || $website->address)
        @php $addr = $facts['address'] ?? $website->address; @endphp
        <section id="section-location-{{ $section->id }}" class="border-t border-current/10 py-16 {{ $bgClass }}" style="{{ $customBgStyle }}">
            <div class="mx-auto max-w-6xl px-4 sm:px-6">
                <div class="grid items-center gap-8 p-8 lg:grid-cols-12 {{ $theme['card_class'] }}">
                    <div class="lg:col-span-8 {{ $alignClass }}">
                        <p class="site-primary-text text-xs font-bold uppercase tracking-widest">{{ $section->title }}</p>
                        <h2 class="site-heading-font mt-2 text-2xl font-bold sm:text-3xl">{{ $c['heading'] ?? 'Visit Us in '.$website->city }}</h2>
                        <p class="mt-3 text-base font-semibold">{{ $addr }}</p>
                        @if (! empty($c['body']))
                            <p class="mt-2 text-sm opacity-75">{{ $c['body'] }}</p>
                        @endif
                    </div>
                    <div class="lg:col-span-4 lg:text-right">
                        <span class="site-primary-bg inline-flex items-center px-4 py-2 text-xs font-semibold {{ $theme['button_radius_class'] }}">
                            Confirmed Address &bull; {{ $website->city }}
                        </span>
                    </div>
                </div>
            </div>
        </section>
    @endif
@elseif ($kind === 'opening_hours')
    @if (! empty($facts['opening_hours']) || ! empty($c['body']))
        <section id="section-hours-{{ $section->id }}" class="border-t border-current/10 py-16 {{ $bgClass }}" style="{{ $customBgStyle }}">
            <div class="mx-auto max-w-4xl px-4 sm:px-6">
                <div class="p-8 {{ $theme['card_class'] }} {{ $alignClass }}">
                    <p class="site-primary-text text-xs font-bold uppercase tracking-widest">{{ $section->title }}</p>
                    <h2 class="site-heading-font mt-2 text-2xl font-bold sm:text-3xl">{{ $c['heading'] ?? 'Opening Hours' }}</h2>
                    <p class="mt-4 whitespace-pre-line text-sm font-medium leading-relaxed sm:text-base">
                        {{ $facts['opening_hours'] ?? $c['body'] }}
                    </p>
                </div>
            </div>
        </section>
    @endif
@elseif ($kind === 'video')
    @php
        $videoUrl = (string) ($s['video_url'] ?? ($c['video_url'] ?? ''));
        $embedUrl = null;
        if (preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([A-Za-z0-9_-]{6,})/', $videoUrl, $m)) {
            $embedUrl = 'https://www.youtube-nocookie.com/embed/'.$m[1];
        } elseif (preg_match('/vimeo\.com\/(\d+)/', $videoUrl, $m)) {
            $embedUrl = 'https://player.vimeo.com/video/'.$m[1];
        }
    @endphp
    <section id="section-video-{{ $section->id }}" class="border-t border-current/10 py-16 {{ $bgClass }}" style="{{ $customBgStyle }}">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 {{ $alignClass }}">
            <p class="site-primary-text text-xs font-bold uppercase tracking-widest">{{ $section->title }}</p>
            @if (! empty($c['heading']))
                <h2 class="site-heading-font mt-2 text-3xl font-bold">{{ $c['heading'] }}</h2>
            @endif
            @if ($embedUrl)
                <div class="mt-6 aspect-video overflow-hidden shadow-lg {{ $theme['button_style'] === 'square' ? 'rounded-none' : 'rounded-2xl' }}">
                    <iframe src="{{ $embedUrl }}" title="{{ $c['heading'] ?? $section->title }}" class="h-full w-full border-0" allowfullscreen loading="lazy"></iframe>
                </div>
            @else
                <div class="mt-6 border border-dashed border-current/25 p-10 text-center text-xs opacity-70 {{ $theme['button_style'] === 'square' ? 'rounded-none' : 'rounded-2xl' }}">
                    Add a valid YouTube or Vimeo link in Section Settings to embed your business video.
                </div>
            @endif
        </div>
    </section>
@elseif ($kind === 'newsletter')
    <section id="section-newsletter-{{ $section->id }}" class="border-t border-current/10 py-16 {{ $bgClass }}" style="{{ $customBgStyle }}">
        <div class="mx-auto max-w-3xl px-4 text-center sm:px-6">
            <p class="site-primary-text text-xs font-bold uppercase tracking-widest">{{ $section->title }}</p>
            <h2 class="site-heading-font mt-2 text-3xl font-bold">{{ $c['heading'] ?? 'Stay Connected' }}</h2>
            @if (! empty($c['subheading']))
                <p class="mt-2 text-sm opacity-80">{{ $c['subheading'] }}</p>
            @endif
            <form x-data="{ subscribed: false }" @submit.prevent="subscribed = true" class="mx-auto mt-6 flex max-w-md flex-col gap-2 sm:flex-row">
                <input type="email" required placeholder="Enter your email address" class="flex-1 border border-current/20 bg-white px-4 py-2.5 text-sm text-slate-900 {{ $theme['button_radius_class'] }}">
                <button type="submit" class="site-primary-bg px-5 py-2.5 text-xs font-semibold transition hover:opacity-90 {{ $theme['button_radius_class'] }}">
                    {{ $c['cta_label'] ?? 'Subscribe' }}
                </button>
                <p x-show="subscribed" x-cloak class="mt-2 text-xs font-semibold text-emerald-600 sm:hidden">Thank you for subscribing!</p>
            </form>
        </div>
    </section>
@elseif ($kind === 'social_links')
    <section id="section-social-{{ $section->id }}" class="border-t border-current/10 py-14 {{ $bgClass }}" style="{{ $customBgStyle }}">
        <div class="mx-auto max-w-4xl px-4 text-center sm:px-6">
            <p class="site-primary-text text-xs font-bold uppercase tracking-widest">{{ $section->title }}</p>
            <h2 class="site-heading-font mt-2 text-2xl font-bold">{{ $c['heading'] ?? 'Follow '.$website->business_name }}</h2>
            <div class="mt-6 flex flex-wrap justify-center gap-3">
                @foreach ([
                    'Instagram' => $website->instagram_url,
                    'Facebook' => $website->facebook_url,
                    'LinkedIn' => $website->linkedin_url,
                    'Official Website' => $website->official_website_url,
                    'Google Business' => $website->google_business_url,
                ] as $label => $url)
                    @if (filled($url))
                        <a href="{{ $url }}" target="_blank" rel="noopener" class="border border-current/20 px-4 py-2 text-xs font-semibold transition hover:bg-current/5 {{ $theme['button_radius_class'] }}">
                            {{ $label }} &nearr;
                        </a>
                    @endif
                @endforeach
            </div>
        </div>
    </section>
@else
    @php
        $phone = $facts['phone'] ?? $website->phone;
        $email = $facts['email'] ?? $website->email;
        $address = $facts['address'] ?? $website->address;
    @endphp
    <section id="contact-section" class="border-t border-current/10 py-11 sm:py-16 lg:py-20 {{ $bgClass }}" style="{{ $customBgStyle }}">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="grid gap-8 sm:gap-10 lg:grid-cols-12">
                <div class="min-w-0 {{ $kind === 'contact_form' ? 'lg:col-span-6' : 'lg:col-span-12' }} {{ $alignClass }}">
                    <p class="site-primary-text text-xs font-bold uppercase tracking-widest">{{ $section->title }}</p>
                    <h2 class="site-heading-font mt-2 text-2xl font-bold tracking-tight sm:text-4xl">{{ $c['heading'] ?? 'Contact '.$website->business_name }}</h2>
                    @if (! empty($c['subheading']))
                        <p class="mt-3 text-sm leading-relaxed opacity-80 sm:text-base">{{ $c['subheading'] }}</p>
                    @endif

                    <div class="mt-6 grid gap-4 sm:mt-8 sm:grid-cols-2 {{ $kind === 'contact_form' ? '' : 'lg:grid-cols-3' }}">
                        <div class="min-w-0 p-5 {{ $theme['card_class'] }}">
                            <p class="text-[11px] font-bold uppercase tracking-wider opacity-60">Location</p>
                            <p class="mt-1.5 break-words text-sm font-semibold">{{ $address ?: $website->city }}</p>
                        </div>

                        @if (filled($phone))
                            <div class="min-w-0 p-5 {{ $theme['card_class'] }}">
                                <p class="text-[11px] font-bold uppercase tracking-wider opacity-60">Phone</p>
                                <p class="mt-1.5 break-words text-sm font-semibold">{{ $phone }}</p>
                            </div>
                        @endif

                        @if (filled($email))
                            <div class="min-w-0 p-5 {{ $theme['card_class'] }}">
                                <p class="text-[11px] font-bold uppercase tracking-wider opacity-60">Email</p>
                                <p class="mt-1.5 break-all text-sm font-semibold">{{ $email }}</p>
                            </div>
                        @endif
                    </div>
                </div>

                @if ($kind === 'contact_form')
                    <div class="lg:col-span-6">
                        <form x-data="{ sent: false }" @submit.prevent="sent = true" class="space-y-4 p-6 sm:p-8 {{ $theme['card_class'] }}">
                            <p class="site-heading-font text-lg font-bold">Send an Inquiry</p>
                            <div>
                                <label class="block text-xs font-semibold opacity-75">Your Name</label>
                                <input type="text" required class="mt-1 w-full rounded-xl border-slate-300 text-sm text-slate-900">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold opacity-75">Email or Phone</label>
                                <input type="text" required class="mt-1 w-full rounded-xl border-slate-300 text-sm text-slate-900">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold opacity-75">Message</label>
                                <textarea rows="3" required class="mt-1 w-full rounded-xl border-slate-300 text-sm text-slate-900"></textarea>
                            </div>
                            <button type="submit" class="site-primary-bg w-full py-3 text-xs font-semibold transition hover:opacity-90 {{ $theme['button_radius_class'] }}">
                                {{ $c['cta_label'] ?? 'Send Message' }}
                            </button>
                            <p x-show="sent" x-cloak class="text-xs font-semibold text-emerald-700">
                                Inquiry preview submitted! Contact details above are verified for direct reach-out.
                            </p>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </section>
@endif
