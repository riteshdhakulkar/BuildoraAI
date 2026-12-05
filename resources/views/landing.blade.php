<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Buildora AI — Your Business. Your Website. Built by AI.</title>
        <link rel="icon" type="image/png" href="{{ asset('images/buildora-logo.png') }}">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700|newsreader:400,400i,500&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-[#F6F2E8] font-sans text-[#243C32] antialiased">
        <!-- Navigation (Figma 23:84 / Mobile 23:385) -->
        <header x-data="{ mobileOpen: false }" class="sticky top-0 z-30 border-b border-[#D8DDD1]/80 bg-[#F6F2E8]/95 backdrop-blur-md">
            <div class="mx-auto flex h-20 max-w-[1440px] items-center justify-between gap-4 px-5 sm:px-8 lg:px-24">
                <a href="{{ route('home') }}" class="inline-flex shrink-0 items-center gap-2.5">
                    <img src="{{ asset('images/buildora-logo.png') }}" alt="Buildora logo" class="h-9 w-9 shrink-0 object-contain">
                    <span class="text-[20px] font-semibold tracking-tight text-[#243C32]">Buildora</span>
                </a>

                <nav class="hidden flex-1 items-center justify-center gap-8 text-[13px] font-medium text-[#647166] md:flex">
                    <a href="#how-it-works" class="transition hover:text-[#243C32]">How it works</a>
                    <a href="#features" class="transition hover:text-[#243C32]">Features</a>
                    <a href="#golden-rule" class="transition hover:text-[#243C32]">Fact verification</a>
                </nav>

                <div class="hidden items-center gap-4 md:flex">
                    @auth
                        <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 rounded-[6px] bg-[#285447] px-4 py-2.5 text-[14px] font-medium text-[#FFFCF5] transition hover:bg-[#1E4237]">
                            Open dashboard &rarr;
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="inline-flex items-center gap-2 rounded-[6px] bg-[#285447] px-4 py-2.5 text-[14px] font-medium text-[#FFFCF5] transition hover:bg-[#1E4237]">
                            Sign In &rarr;
                        </a>
                    @endauth
                </div>

                <!-- Mobile Quick Action + Hamburger (Figma 23:398) -->
                <div class="flex items-center gap-3 md:hidden">
                    @auth
                        <a href="{{ route('dashboard') }}" class="rounded-[6px] bg-[#285447] px-3.5 py-2 text-[13px] font-medium text-[#FFFCF5]">
                            Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="rounded-[6px] bg-[#285447] px-3.5 py-2 text-[13px] font-medium text-[#FFFCF5]">
                            Sign In
                        </a>
                    @endauth

                    <button @click="mobileOpen = !mobileOpen" type="button" class="p-1.5 text-[#243C32]" aria-label="Toggle menu">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                        </svg>
                    </button>
                </div>
            </div>

            <div x-show="mobileOpen" x-cloak class="border-t border-[#D8DDD1] bg-[#FFFCF5] px-5 py-4 md:hidden">
                <div class="flex flex-col space-y-3 text-sm font-medium text-[#243C32]">
                    <a href="#how-it-works" @click="mobileOpen = false" class="py-1">How it works</a>
                    <a href="#features" @click="mobileOpen = false" class="py-1">Features</a>
                    <a href="#golden-rule" @click="mobileOpen = false" class="py-1">Fact verification</a>
                    <div class="flex gap-2 pt-2">
                        @auth
                            <a href="{{ route('dashboard') }}" class="flex-1 rounded-[6px] bg-[#285447] px-4 py-2.5 text-center font-medium text-[#FFFCF5]">Open dashboard</a>
                        @else
                            <a href="{{ route('login') }}" class="flex-1 rounded-[6px] bg-[#285447] px-4 py-2.5 text-center font-medium text-[#FFFCF5]">Sign In</a>
                        @endauth
                    </div>
                </div>
            </div>
        </header>

        <!-- Hero (Figma 23:98 / Mobile 23:401) -->
        <section class="bg-gradient-to-b from-[#F6F2E8] to-[#E0E8D6] pb-10 pt-8 sm:pb-16 sm:pt-12 lg:bg-gradient-to-r">
            <div class="mx-auto max-w-[1440px] px-6 sm:px-8 lg:px-24">
                <div class="grid items-center gap-8 lg:grid-cols-12 lg:gap-16">
                    <div class="text-center lg:col-span-6 lg:text-left">
                        <p class="text-[13px] font-medium text-[#285447]">
                            Your Business. Your Website. Built by AI.
                        </p>

                        <h1 class="mt-5 font-serif text-[44px] font-normal leading-[1.04] tracking-[-0.02em] text-[#243C32] sm:text-5xl lg:text-[62px]">
                            Turn verified<br class="hidden sm:inline"> business info into a
                            <span class="italic text-[#A9533A]">ready-to-publish website.</span>
                        </h1>

                        <p class="mx-auto mt-6 max-w-xl text-[15px] leading-[1.55] text-[#647166] sm:text-[16px] lg:mx-0">
                            Bring your documents, photos and business links. Buildora turns your confirmed facts into a website you can edit, make yours and publish.
                        </p>

                        <div class="mt-6 flex flex-col gap-2.5 sm:flex-row sm:justify-center lg:justify-start">
                            <a href="{{ Auth::check() ? route('websites.create') : route('register') }}" class="inline-flex w-full items-center justify-center gap-2 rounded-[6px] bg-[#285447] px-5 py-3.5 text-[14px] font-medium text-[#FFFCF5] transition hover:bg-[#1E4237] sm:w-auto">
                                Create your website &rarr;
                            </a>
                            <a href="#how-it-works" class="inline-flex w-full items-center justify-center rounded-[6px] border border-[#D8DDD1] bg-[#FFFCF5] px-4 py-3.5 text-[14px] font-medium text-[#243C32] transition hover:bg-[#F6F2E8] sm:w-auto">
                                See how it works
                            </a>
                        </div>

                        <div class="mt-6 flex flex-wrap items-center justify-center gap-5 text-[11px] font-medium text-[#647166] lg:justify-start">
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="h-3.5 w-3.5 text-[#285447]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.25"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                No invented facts
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="h-3.5 w-3.5 text-[#285447]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.25"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                You stay in control
                            </span>
                        </div>
                    </div>

                    <!-- Editorial Business Portrait (Figma 23:704) -->
                    <div class="lg:col-span-6">
                        <div class="overflow-hidden rounded-b-[12px] rounded-tl-[64px] rounded-tr-[12px] lg:rounded-tl-[104px]">
                            <img
                                src="{{ asset('images/figma/bakery-owner-portrait.png') }}"
                                alt="Independent bakery owner preparing fresh loaves"
                                class="h-[380px] w-full object-cover sm:h-[480px] lg:h-[584px]"
                            >
                        </div>
                        <p class="mt-3 text-center text-[11px] font-medium text-[#647166] lg:text-right">
                            For the people behind the business.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Business Types Strip (Figma 23:139) -->
        <section class="border-y border-[#D8DDD1] bg-[#FFFCF5] py-6 sm:py-7">
            <div class="mx-auto flex max-w-[1440px] flex-col gap-4 px-6 sm:px-8 lg:flex-row lg:items-center lg:justify-between lg:px-24">
                <p class="text-[14px] font-medium text-[#243C32]">Big ideas. Local businesses.</p>
                <div class="grid grid-cols-2 gap-x-4 gap-y-3 text-[12px] font-medium text-[#647166] sm:flex sm:flex-wrap sm:items-center sm:gap-8 lg:gap-10 lg:text-[13px]">
                    <span>Bakeries &amp; cafés</span>
                    <span>Salons &amp; wellness</span>
                    <span>Professional services</span>
                    <span>Retail &amp; boutiques</span>
                </div>
            </div>
        </section>

        <!-- Wide Website Product Showcase (Figma 23:703) -->
        <section class="bg-[#F6F2E8] pb-12 pt-10 sm:pb-20 sm:pt-16">
            <div class="mx-auto max-w-[1440px] px-6 sm:px-8 lg:px-24">
                <div class="rounded-[12px] bg-[#E0E8D6] p-4 sm:p-6">
                    <div class="mb-4 flex items-center justify-between text-[10px] text-[#285447]">
                        <span class="font-semibold uppercase tracking-[0.08em]">From your business. For your business.</span>
                        <span class="font-medium">Sample</span>
                    </div>

                    <div class="grid gap-6 lg:grid-cols-12">
                        <!-- Miniature Website Preview -->
                        <div class="overflow-hidden rounded-[4px] border border-[#D8DDD1] bg-[#FBF7EF] text-[#743F2E] lg:col-span-9">
                            <div class="flex items-center justify-between px-4 py-4 sm:px-5">
                                <span class="text-xl font-bold tracking-tight sm:text-2xl">saffron</span>
                                <span class="text-[9px] font-medium tracking-wide">Our story &nbsp;&nbsp; Menu &nbsp;&nbsp; Visit us</span>
                            </div>

                            <div class="grid items-stretch bg-[#F4EBDD] sm:grid-cols-12">
                                <div class="flex flex-col justify-center gap-3 p-5 sm:col-span-6 sm:p-6">
                                    <span class="text-[8px] font-semibold uppercase tracking-wider">Your neighbourhood bakery</span>
                                    <p class="text-3xl font-semibold leading-[1.1] sm:text-[42px]">
                                        Good mornings,<br>baked daily.
                                    </p>
                                    <p class="text-[12px] leading-[1.5] opacity-90 sm:text-[13px]">
                                        Slow-fermented breads, buttery pastries and a little everyday joy. Made fresh in Nagpur.
                                    </p>
                                    <div>
                                        <span class="inline-block rounded-[3px] bg-[#743F2E] px-3 py-2 text-[9px] font-medium text-[#FBF7EF]">
                                            Explore our menu
                                        </span>
                                    </div>
                                </div>
                                <div class="min-h-[220px] sm:col-span-6 sm:min-h-[320px]">
                                    <img src="{{ asset('images/figma/saffron-bakery.png') }}" alt="Saffron Bakery morning bake showcase" class="h-full w-full object-cover">
                                </div>
                            </div>
                        </div>

                        <!-- Deep Forest Verified Fact Proof Card (Figma 23:132) -->
                        <div class="flex flex-col justify-center gap-5 rounded-[3px] bg-[#285447] p-6 text-[#FFFCF5] lg:col-span-3">
                            <svg class="h-7 w-7 text-[#E0E8D6]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <div>
                                <p class="text-[20px] font-semibold leading-[1.35] sm:text-[22px]">Business name &middot; Confirmed</p>
                                <p class="mt-1 text-[13px] text-[#E0E8D6]">PriceList_2026.pdf &middot; Page 1</p>
                            </div>
                            <div>
                                <span class="inline-flex rounded-[6px] bg-[#EAF5EE] px-2.5 py-1 text-[12px] font-medium text-[#267152]">
                                    Verified
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- How It Works (Figma 23:145) -->
        <section id="how-it-works" class="bg-[#F6F2E8] py-14 sm:py-20">
            <div class="mx-auto max-w-[1440px] px-6 sm:px-8 lg:px-24">
                <div class="grid gap-10 lg:grid-cols-12 lg:gap-20">
                    <div class="space-y-5 lg:col-span-4">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-[#285447]">How it works</p>
                        <h2 class="font-serif text-3xl font-normal leading-[1.1] tracking-tight text-[#243C32] sm:text-[42px]">
                            From what you have<br>to a website that&rsquo;s yours.
                        </h2>
                        <p class="text-[15px] leading-[1.5] text-[#647166]">
                            Four transparent steps.<br>
                            No blank canvas. No guessing your business details.
                        </p>
                    </div>

                    @php
                        $steps = [
                            ['num' => '01', 'title' => 'Bring your business', 'desc' => 'Add your name, city, social links, PDFs, price lists and photos.'],
                            ['num' => '02', 'title' => 'Confirm the facts', 'desc' => 'Review source citations. Resolve missing or conflicting details.'],
                            ['num' => '03', 'title' => 'Let AI build', 'desc' => 'Generate website sections grounded in the facts you confirmed.'],
                            ['num' => '04', 'title' => 'Make it yours. Go live.', 'desc' => 'Edit text and images, regenerate sections and publish your public URL.'],
                        ];
                    @endphp

                    <div class="grid gap-8 sm:grid-cols-2 lg:col-span-8">
                        @foreach ($steps as $step)
                            <div class="border-t border-[#D8DDD1] pt-5">
                                <p class="text-[24px] font-medium text-[#A9533A]">{{ $step['num'] }}</p>
                                <h3 class="mt-3 text-[17px] font-semibold text-[#243C32]">{{ $step['title'] }}</h3>
                                <p class="mt-2 text-[14px] leading-[1.5] text-[#647166]">{{ $step['desc'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        <!-- Fact-First Foundation (Figma 23:168) -->
        <section id="golden-rule" class="bg-gradient-to-b from-[#F6F2E8] to-[#E0E8D6] py-16 sm:py-20">
            <div class="mx-auto max-w-[1440px] px-6 sm:px-8 lg:px-24">
                <div class="grid items-center gap-12 lg:grid-cols-12 lg:gap-20">
                    <!-- Left Copy -->
                    <div class="space-y-5 lg:col-span-6">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-[#285447]">Fact-first, by design</p>
                        <h2 class="font-serif text-3xl font-normal leading-[1.12] tracking-tight text-[#243C32] sm:text-[42px]">
                            A beautiful website.<br>
                            <span class="italic">An honest foundation.</span>
                        </h2>
                        <p class="text-[15px] leading-[1.55] text-[#647166]">
                            No fake addresses, made-up hours or guessed pricing. Every extracted detail stays connected to its source, and you decide what belongs on your website.
                        </p>

                        <div class="space-y-4 pt-1">
                            @foreach ([
                                ['title' => 'See where every fact came from', 'desc' => 'Clear citations back to your documents and links.'],
                                ['title' => 'Resolve conflicts before generation', 'desc' => 'Accept, reject, omit or request clarification.'],
                                ['title' => 'Keep the final say', 'desc' => 'Unconfirmed information is never presented as verified.'],
                            ] as $point)
                                <div class="flex items-start gap-3">
                                    <svg class="mt-0.5 h-[18px] w-[18px] shrink-0 text-[#285447]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <div>
                                        <p class="text-[14px] font-semibold text-[#243C32]">{{ $point['title'] }}</p>
                                        <p class="mt-0.5 text-[13px] text-[#647166]">{{ $point['desc'] }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="pt-1">
                            <a href="{{ Auth::check() ? route('dashboard') : route('register') }}" class="text-[13px] font-semibold text-[#285447] hover:underline">
                                Explore fact verification &rarr;
                            </a>
                        </div>
                    </div>

                    <!-- Right Source Verification Preview Card (Figma 23:169) -->
                    <div class="lg:col-span-6">
                        <div class="space-y-5 rounded-[10px] border border-[#D8DDD1] bg-[#FFFCF5] p-6 shadow-[0px_12px_32px_0px_rgba(33,56,43,0.06)] sm:p-8">
                            <div class="flex items-center gap-3">
                                <svg class="h-6 w-6 shrink-0 text-[#285447]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 014.5 9.75h15A2.25 2.25 0 0121.75 12v.75m-8.69-6.44l-2.12-2.12a1.5 1.5 0 00-1.061-.44H4.5A2.25 2.25 0 002.25 6v12a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9a2.25 2.25 0 00-2.25-2.25h-5.379a1.5 1.5 0 01-1.06-.44z" />
                                </svg>
                                <div class="min-w-0">
                                    <p class="text-[16px] font-semibold text-[#243C32]">Your business, backed by sources</p>
                                    <p class="text-[11px] text-[#647166]">PriceList_2026.pdf &middot; Business profile &middot; Social links</p>
                                </div>
                            </div>

                            <div class="rounded-[6px] bg-[#EAF5EE] p-4">
                                <div class="flex items-center justify-between gap-3">
                                    <p class="text-[13px] font-semibold text-[#243C32]">Business name</p>
                                    <span class="rounded-[6px] bg-[#EAF5EE] px-2.5 py-0.5 text-[12px] font-medium text-[#267152]">Verified</span>
                                </div>
                                <p class="mt-1.5 text-[12px] text-[#647166]">Saffron Bakery &middot; PriceList_2026.pdf, page 1</p>
                            </div>

                            <div class="rounded-[6px] bg-[#FFF5DF] p-4">
                                <div class="flex items-center justify-between gap-3">
                                    <p class="text-[13px] font-semibold text-[#243C32]">Phone number</p>
                                    <span class="rounded-[6px] bg-[#FFF5DF] px-2.5 py-0.5 text-[12px] font-medium text-[#94620D]">Conflicting</span>
                                </div>
                                <p class="mt-1.5 text-[12px] text-[#647166]">2 different numbers found across your sources</p>
                                <p class="mt-1.5 text-[11px] font-semibold text-[#94620D]">Confirm a value &nbsp;&middot;&nbsp; Omit &nbsp;&middot;&nbsp; Ask the owner</p>
                            </div>

                            <div class="rounded-[6px] bg-[#FCEEEE] p-4">
                                <div class="flex items-center justify-between gap-3">
                                    <p class="text-[13px] font-semibold text-[#243C32]">Google Business Profile</p>
                                    <span class="rounded-[6px] bg-[#FCEEEE] px-2.5 py-0.5 text-[12px] font-medium text-[#B34444]">Inaccessible</span>
                                </div>
                                <p class="mt-1.5 text-[12px] text-[#647166]">Source could not be opened &middot; Review the link</p>
                            </div>

                            <p class="text-[12px] font-medium text-[#647166]">
                                Missing street address? We ask. We never guess.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Visual Editor Showcase (Figma 23:216) -->
        <section id="features" class="bg-[#FFFCF5] py-16 sm:py-20">
            <div class="mx-auto max-w-[1440px] px-6 sm:px-8 lg:px-24">
                <div class="grid items-center gap-12 lg:grid-cols-12 lg:gap-16">
                    <div class="space-y-5 lg:col-span-5">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-[#285447]">Your website. Your way.</p>
                        <h2 class="font-serif text-3xl font-normal leading-[1.12] tracking-tight text-[#243C32] sm:text-[42px]">
                            Make it yours.<br>
                            <span class="italic">Not a project.</span>
                        </h2>
                        <p class="text-[15px] leading-[1.55] text-[#647166]">
                            A live editor that feels like editing your business, not managing software. Change a headline, swap a photo or regenerate one section without starting over.
                        </p>

                        <div class="space-y-3 pt-1 text-[13px] font-medium text-[#243C32]">
                            @foreach ([
                                'Edit individual sections',
                                'Preview desktop, tablet and mobile',
                                'Publish or unpublish your public URL',
                            ] as $item)
                                <div class="flex items-center gap-2.5">
                                    <svg class="h-4 w-4 shrink-0 text-[#285447]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                    </svg>
                                    <span>{{ $item }}</span>
                                </div>
                            @endforeach
                        </div>

                        <div class="pt-2">
                            <a href="{{ Auth::check() ? route('websites.create') : route('register') }}" class="inline-flex items-center gap-2 rounded-[6px] bg-[#285447] px-4 py-2.5 text-[14px] font-medium text-[#FFFCF5] transition hover:bg-[#1E4237]">
                                Create your website &rarr;
                            </a>
                        </div>
                    </div>

                    <!-- Right Live Editor Preview Frame (Figma 23:234) -->
                    <div class="lg:col-span-7">
                        <div class="rounded-[6px] bg-[#E0E8D6] p-4 sm:p-6">
                            <div class="mb-4 flex items-center justify-between gap-3">
                                <span class="text-[13px] font-semibold text-[#243C32]">Saffron Bakery</span>
                                <div class="flex items-center gap-3">
                                    <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-[#647166]">
                                        <svg class="h-3.5 w-3.5 text-[#285447]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.25"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                        Saved
                                    </span>
                                    <span class="rounded-[6px] bg-[#285447] px-4 py-2 text-[13px] font-medium text-[#FFFCF5]">
                                        Publish
                                    </span>
                                </div>
                            </div>

                            <div class="grid gap-3 md:grid-cols-12">
                                <div class="overflow-hidden rounded-[4px] border-2 border-[#285447] bg-[#F4EBDD] p-4 text-[#743F2E] md:col-span-7">
                                    <span class="text-[9px] font-semibold uppercase tracking-wider text-[#285447]">Hero section</span>
                                    <p class="mt-2 text-2xl font-semibold leading-[1.1] sm:text-[28px]">
                                        Good mornings,<br>baked daily.
                                    </p>
                                    <p class="mt-2 text-[11px] leading-[1.5]">
                                        Slow-fermented breads, buttery pastries and a little everyday joy.
                                    </p>
                                    <img src="{{ asset('images/figma/saffron-bakery.png') }}" alt="Editable bakery hero preview" class="mt-3 h-44 w-full rounded-[3px] object-cover">
                                </div>

                                <div class="flex flex-col justify-between gap-3 rounded-[4px] bg-[#FFFCF5] p-4 md:col-span-5">
                                    <p class="text-[14px] font-semibold text-[#243C32]">Hero section</p>

                                    <div class="space-y-3">
                                        <div>
                                            <p class="text-[11px] font-medium text-[#647166]">Heading</p>
                                            <div class="mt-1 rounded-[4px] border border-[#D8DDD1] bg-[#FFFCF5] p-2.5 text-[12px] text-[#243C32]">
                                                Good mornings,<br>baked daily.
                                            </div>
                                        </div>
                                        <div>
                                            <p class="text-[11px] font-medium text-[#647166]">Button text</p>
                                            <div class="mt-1 rounded-[4px] border border-[#D8DDD1] bg-[#FFFCF5] p-2.5 text-[12px] text-[#243C32]">
                                                Explore our menu
                                            </div>
                                        </div>
                                        <div>
                                            <p class="text-[11px] font-medium text-[#647166]">Background</p>
                                            <div class="mt-1 rounded-[4px] border border-[#D8DDD1] bg-[#FFFCF5] p-2.5 text-[12px] text-[#243C32]">
                                                #F4EBDD
                                            </div>
                                        </div>
                                    </div>

                                    <div>
                                        <span class="inline-flex w-full justify-center rounded-[6px] border border-[#D8DDD1] bg-[#FFFCF5] py-2 text-[13px] font-medium text-[#243C32]">Regenerate section</span>
                                        <p class="mt-1.5 text-[10px] text-[#647166]">Uses your confirmed facts.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Website Examples Gallery (Figma 23:263 — Asymmetric Featured Row + Two Columns) -->
        <section class="bg-[#F6F2E8] py-16 sm:py-20">
            <div class="mx-auto max-w-[1440px] px-6 sm:px-8 lg:px-24">
                <div class="grid gap-6 lg:grid-cols-12 lg:items-end lg:gap-16">
                    <div class="lg:col-span-7">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-[#285447]">Different businesses. Distinctive websites.</p>
                        <h2 class="mt-2 font-serif text-3xl font-normal leading-[1.1] tracking-tight text-[#243C32] sm:text-[42px]">
                            Built around your business.<br>Never a one-size-fits-all page.
                        </h2>
                    </div>
                    <div class="lg:col-span-5">
                        <p class="text-[14px] leading-[1.5] text-[#647166]">
                            A few examples of what your information can become. Your details. Your character.
                        </p>
                    </div>
                </div>

                <!-- Featured Saffron Bakery Row (Figma 23:270) -->
                <div class="mt-10 grid items-center gap-6 lg:grid-cols-12 lg:gap-12">
                    <div class="lg:col-span-3">
                        <p class="text-[10px] font-semibold uppercase tracking-[0.08em] text-[#647166]">Bakery &amp; café</p>
                        <div class="mt-1 flex items-center justify-between gap-2">
                            <h3 class="font-serif text-[28px] font-normal leading-[1.15] text-[#243C32] sm:text-[32px]">Saffron Bakery</h3>
                            <span class="text-[18px] font-medium text-[#285447]">&nearr;</span>
                        </div>
                        <p class="mt-1 text-[11px] text-[#647166]">Illustrative website design</p>
                    </div>

                    <div class="lg:col-span-9">
                        <div class="flex h-[300px] flex-col overflow-hidden rounded-[10px] bg-[#F4EBDD] text-[#743F2E] sm:h-[340px]">
                            <div class="flex items-center justify-between px-4 py-3.5">
                                <span class="text-[11px] font-semibold">Saffron Bakery</span>
                                <span class="text-[9px] font-medium">Menu</span>
                            </div>
                            <div class="grid flex-1 grid-cols-12 items-stretch">
                                <div class="col-span-6 flex flex-col justify-center gap-4 px-5 py-3 sm:px-7">
                                    <p class="text-2xl font-semibold leading-[1.1] sm:text-[42px]">Good mornings,<br>baked daily.</p>
                                    <div>
                                        <span class="inline-block rounded-[2px] bg-[#743F2E] px-2.5 py-1.5 text-[7px] font-medium text-[#F4EBDD]">
                                            Explore our menu
                                        </span>
                                    </div>
                                </div>
                                <div class="col-span-6 h-full">
                                    <img src="{{ asset('images/figma/saffron-bakery.png') }}" alt="Saffron Bakery illustrative website design" class="h-full w-full object-cover">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Two Supporting Business Examples (Figma 23:702) -->
                @php
                    $supporting = [
                        [
                            'brand' => 'The Sunday Studio',
                            'category' => 'SALON & WELLNESS',
                            'headline' => "A little time.\nAll for you.",
                            'cta' => 'Our services',
                            'bg' => '#EFE6E9',
                            'fg' => '#55424E',
                            'btnBg' => '#55424E',
                            'btnFg' => '#EFE6E9',
                            'img' => asset('images/figma/sunday-studio.png'),
                        ],
                        [
                            'brand' => 'Northline Advisory',
                            'category' => 'PROFESSIONAL SERVICES',
                            'headline' => "Clarity for your\nnext chapter.",
                            'cta' => "Let's talk",
                            'bg' => '#E7EDE8',
                            'fg' => '#244A3D',
                            'btnBg' => '#244A3D',
                            'btnFg' => '#E7EDE8',
                            'img' => asset('images/figma/northline-advisory.png'),
                        ],
                    ];
                @endphp

                <div class="mt-8 grid gap-8 md:grid-cols-2">
                    @foreach ($supporting as $ex)
                        <div class="flex flex-col gap-4">
                            <div>
                                <p class="text-[10px] font-semibold uppercase tracking-[0.08em] text-[#647166]">{{ $ex['category'] }}</p>
                                <div class="mt-0.5 flex items-center justify-between gap-2">
                                    <h3 class="text-[17px] font-semibold text-[#243C32]">{{ $ex['brand'] }}</h3>
                                    <span class="text-[18px] font-medium text-[#285447]">&nearr;</span>
                                </div>
                                <p class="text-[11px] text-[#647166]">Illustrative website design</p>
                            </div>

                            <div class="flex h-[280px] flex-col overflow-hidden rounded-[10px] sm:h-[300px]" style="background-color: {{ $ex['bg'] }}; color: {{ $ex['fg'] }};">
                                <div class="flex items-center justify-between px-4 py-3.5">
                                    <span class="text-[11px] font-semibold">{{ $ex['brand'] }}</span>
                                    <span class="text-[9px] font-medium">Menu</span>
                                </div>
                                <div class="grid flex-1 grid-cols-12 items-stretch">
                                    <div class="col-span-6 flex flex-col justify-center gap-4 px-5 py-3">
                                        <p class="whitespace-pre-line text-2xl font-semibold leading-[1.15] sm:text-[30px]">{{ $ex['headline'] }}</p>
                                        <div>
                                            <span class="inline-block rounded-[2px] px-2.5 py-1.5 text-[7px] font-medium" style="background-color: {{ $ex['btnBg'] }}; color: {{ $ex['btnFg'] }};">
                                                {{ $ex['cta'] }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="col-span-6 h-full">
                                        <img src="{{ $ex['img'] }}" alt="{{ $ex['brand'] }} illustrative website design" class="h-full w-full object-cover">
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <!-- Frequently Asked Questions (Figma 23:321) -->
        <section class="bg-[#FFFCF5] py-16 sm:py-20">
            <div class="mx-auto max-w-[1440px] px-6 sm:px-8 lg:px-24">
                <div class="grid gap-10 lg:grid-cols-12 lg:gap-24">
                    <div class="lg:col-span-4">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-[#285447]">A little clarity</p>
                        <h2 class="mt-2 font-serif text-3xl font-normal leading-[1.1] tracking-tight text-[#243C32] sm:text-[42px]">
                            Good questions.<br>Straight answers.
                        </h2>
                        <p class="mt-4 text-[14px] leading-[1.5] text-[#647166]">
                            Everything you need to know<br>before your first website.
                        </p>
                    </div>

                    @php
                        $faqs = [
                            ['q' => 'What can I use to build my website?', 'a' => 'Upload documents, PDFs, price lists and photos, or add your social links and Google Business Profile. Buildora extracts the business details for you to review.'],
                            ['q' => 'What if my sources disagree?', 'a' => 'Conflicting facts are highlighted side by side with clear source citations so you can confirm the accurate value, enter a correction, or omit it before AI builds your website.'],
                            ['q' => 'Can I edit my website after generation?', 'a' => 'Yes. Open the live three-pane editor to update headings, copy, images, section order, theme, and website SEO settings, or regenerate individual sections on demand.'],
                            ['q' => 'Can I publish and unpublish my website?', 'a' => 'Yes. Preview your draft privately, publish to a live public URL when ready, and unpublish anytime in a single click.'],
                            ['q' => 'Do I need technical experience?', 'a' => 'No. Bring your existing documents or links, confirm the facts that belong on your site, and Buildora handles layout, responsiveness, and publishing.'],
                        ];
                    @endphp

                    <div x-data="{ openIdx: 0 }" class="lg:col-span-8">
                        @foreach ($faqs as $idx => $faq)
                            <div class="border-b border-[#D8DDD1] py-6">
                                <button
                                    type="button"
                                    @click="openIdx = openIdx === {{ $idx }} ? -1 : {{ $idx }}"
                                    class="flex w-full items-center justify-between gap-5 text-left"
                                >
                                    <span class="text-[15px] font-medium text-[#243C32]">{{ $faq['q'] }}</span>
                                    <span class="text-[20px] font-normal text-[#285447]" x-text="openIdx === {{ $idx }} ? '−' : '+'"></span>
                                </button>
                                <div x-show="openIdx === {{ $idx }}" x-cloak class="mt-3 text-[14px] leading-[1.55] text-[#647166]">
                                    {{ $faq['a'] }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        <!-- Closing Invitation (Figma 23:711 / 23:348) -->
        <section class="bg-[#F6F2E8] pb-14 pt-10 sm:pb-16 sm:pt-12">
            <div class="mx-auto max-w-[1440px] px-6 sm:px-8 lg:px-24">
                <div class="flex flex-col items-start justify-between gap-8 rounded-[16px] bg-[#A9533A] p-8 text-[#FFFCF5] sm:p-12 lg:flex-row lg:items-center">
                    <div class="max-w-2xl">
                        <h2 class="font-serif text-3xl font-normal leading-[1.1] tracking-tight sm:text-[42px]">
                            Ready to launch an accurate,<br>trustworthy business website?
                        </h2>
                        <p class="mt-4 text-[15px] leading-[1.5] text-[#FFFCF5]/90">
                            Create your Buildora AI workspace and turn your existing business documents into a live website today.
                        </p>
                    </div>

                    <div class="flex w-full shrink-0 flex-col items-center gap-3 sm:w-auto sm:items-start">
                        <a href="{{ Auth::check() ? route('websites.create') : route('register') }}" class="inline-flex w-full items-center justify-center rounded-[6px] border border-[#D8DDD1] bg-[#FFFCF5] px-5 py-3.5 text-[14px] font-medium text-[#243C32] transition hover:bg-[#F6F2E8] sm:w-auto">
                            {{ Auth::check() ? 'Open dashboard →' : 'Create your website →' }}
                        </a>
                        <span class="text-[11px] font-medium text-[#FFFCF5]/90">Your business. Your final say.</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- Footer (Figma 23:355) -->
        <footer class="bg-[#F6F2E8] pb-10 pt-6">
            <div class="mx-auto max-w-[1440px] space-y-8 px-6 sm:px-8 lg:px-24">
                <div class="flex flex-col justify-between gap-6 sm:flex-row sm:items-center">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5">
                        <img src="{{ asset('images/buildora-logo.png') }}" alt="Buildora logo" class="h-9 w-9 shrink-0 object-contain">
                        <span class="text-[20px] font-semibold tracking-tight text-[#243C32]">Buildora</span>
                    </a>

                    <div class="flex flex-wrap items-center gap-6 text-[12px] font-medium text-[#647166] sm:gap-8">
                        <a href="#how-it-works" class="hover:text-[#243C32]">How it works</a>
                        <a href="#features" class="hover:text-[#243C32]">Features</a>
                        <a href="#golden-rule" class="hover:text-[#243C32]">Fact verification</a>
                        @auth
                            <a href="{{ route('dashboard') }}" class="hover:text-[#243C32]">Dashboard</a>
                        @else
                            <a href="{{ route('login') }}" class="hover:text-[#243C32]">Sign In</a>
                        @endauth
                    </div>
                </div>

                <div class="flex flex-col justify-between gap-3 border-t border-[#D8DDD1] pt-6 text-[11px] text-[#647166] sm:flex-row sm:items-center">
                    <span>&copy; {{ date('Y') }} Buildora AI</span>
                    <span>Your Business. Your Website. Built by AI.</span>
                </div>
            </div>
        </footer>
    </body>
</html>
