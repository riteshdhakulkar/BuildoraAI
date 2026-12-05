<x-app-layout>
    <x-slot:title>Dashboard</x-slot:title>
    <x-slot:header>
        <span class="text-[13px] text-[#647166]">Workspace &nbsp;/</span>
        <h1 class="truncate text-[13px] font-semibold text-[#243C32]">Dashboard</h1>
    </x-slot:header>

    @php
        $attentionWebsites = $recentWebsites->filter(fn ($w) => ($w->attention_facts_count ?? 0) > 0);
        $miniPalettes = [
            ['bg' => '#F4EBDD', 'fg' => '#743F2E'],
            ['bg' => '#EFE6E9', 'fg' => '#55424E'],
            ['bg' => '#E0E8D6', 'fg' => '#243C32'],
        ];
    @endphp

    <!-- Hero Welcome Banner matching Public Page -->
    <section class="mb-7 rounded-[12px] border border-[#D8DDD1] bg-gradient-to-r from-[#FFFCF5] via-[#F6F2E8] to-[#E0E8D6] p-6 shadow-[0px_12px_32px_0px_rgba(33,56,43,0.05)] sm:p-8">
        <div class="flex flex-col justify-between gap-5 md:flex-row md:items-end">
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-[#285447]">Your Business. Your Website. Built by AI.</p>
                <h2 class="mt-2 font-serif text-[34px] font-normal leading-[1.08] tracking-[-0.02em] text-[#243C32] sm:text-[40px]">
                    Welcome back, <span class="italic text-[#A9533A]">{{ Auth::user()->name }}</span>
                </h2>
                <p class="mt-2 max-w-2xl text-[14px] leading-[1.55] text-[#647166]">
                    Bring your documents, photos and business links. Manage your verified facts and ready-to-publish websites.
                </p>
            </div>
            <div class="flex shrink-0 flex-wrap items-center gap-2.5">
                <a href="{{ route('websites.published') }}" class="btn-secondary w-full justify-center md:w-auto">
                    Published sites
                </a>
                <a href="{{ route('websites.create') }}" class="btn-gradient w-full justify-center md:w-auto">
                    <span>Create your website &rarr;</span>
                </a>
            </div>
        </div>
    </section>

    <!-- Statistics Strip -->
    <div class="mb-7 grid grid-cols-2 divide-y divide-[#D8DDD1] rounded-[10px] border border-[#D8DDD1] bg-[#FFFCF5] shadow-[0px_8px_24px_0px_rgba(33,56,43,0.04)] lg:grid-cols-4 lg:divide-x lg:divide-y-0">
        <x-stat-card
            label="Total websites"
            :value="$totalWebsites"
            hint="All your business websites"
        >
            <x-slot:icon>
                <svg class="h-4 w-4 text-[#285447]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 014.5 9.75h15A2.25 2.25 0 0121.75 12v.75m-8.69-6.44l-2.12-2.12a1.5 1.5 0 00-1.061-.44H4.5A2.25 2.25 0 002.25 6v12a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9a2.25 2.25 0 00-2.25-2.25h-5.379a1.5 1.5 0 01-1.06-.44z" />
                </svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card
            label="Published"
            :value="$publishedWebsites"
            hint="Live and ready to share"
            class="border-l border-[#D8DDD1] lg:border-l-0"
        >
            <x-slot:icon>
                <svg class="h-4 w-4 text-[#267152]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 008.716-6.747M12 21a9.004 9.004 0 01-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3" />
                </svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card
            label="Drafts"
            :value="$draftWebsites"
            hint="Pick up where you left off"
        >
            <x-slot:icon>
                <svg class="h-4 w-4 text-[#A9533A]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card
            label="Generating"
            :value="$generatingWebsites"
            :hint="$generatingWebsites > 0 ? 'Builds currently running' : 'No builds in progress'"
            class="border-l border-[#D8DDD1] lg:border-l-0"
        >
            <x-slot:icon>
                <svg class="h-4 w-4 text-[#285447]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z" />
                </svg>
            </x-slot:icon>
        </x-stat-card>
    </div>

    @if ($recentWebsites->isEmpty())
        <x-empty-state
            title="Your first website starts here"
            description="Add your business details and sources. Review the facts, then let AI build your site."
            actionLabel="Create your first website"
            :actionHref="route('websites.create')"
        />
    @else
        <!-- Websites Gallery -->
        <div
            x-data="{
                filter: 'all',
                search: '',
                matches(status, text) {
                    const statusOk = this.filter === 'all'
                        || (this.filter === 'published' && status === 'published')
                        || (this.filter === 'drafts' && status !== 'published');
                    const searchOk = this.search.trim() === ''
                        || text.toLowerCase().includes(this.search.trim().toLowerCase());
                    return statusOk && searchOk;
                }
            }"
            class="mb-7 space-y-4"
        >
            <div class="flex items-center justify-between gap-3">
                <h2 class="font-serif text-[26px] font-normal tracking-tight text-[#243C32]">Your websites</h2>
                <span class="text-[12px] font-medium text-[#647166]">{{ $totalWebsites }} {{ Str::plural('website', $totalWebsites) }}</span>
            </div>

            <!-- Filter Pills & Search -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="filter = 'all'"
                        :class="filter === 'all' ? 'border-[#D8DDD1] bg-[#FFFCF5] text-[#243C32] shadow-sm' : 'border-transparent bg-transparent text-[#647166] hover:text-[#243C32]'"
                        class="rounded-[6px] border px-3 py-1.5 text-[12px] font-medium transition"
                    >
                        All websites
                    </button>
                    <button
                        type="button"
                        @click="filter = 'published'"
                        :class="filter === 'published' ? 'border-[#D8DDD1] bg-[#FFFCF5] text-[#243C32] shadow-sm' : 'border-transparent bg-transparent text-[#647166] hover:text-[#243C32]'"
                        class="rounded-[6px] border px-3 py-1.5 text-[12px] font-medium transition"
                    >
                        Published
                    </button>
                    <button
                        type="button"
                        @click="filter = 'drafts'"
                        :class="filter === 'drafts' ? 'border-[#D8DDD1] bg-[#FFFCF5] text-[#243C32] shadow-sm' : 'border-transparent bg-transparent text-[#647166] hover:text-[#243C32]'"
                        class="rounded-[6px] border px-3 py-1.5 text-[12px] font-medium transition"
                    >
                        Drafts
                    </button>
                </div>

                <div class="relative w-full sm:w-60">
                    <svg class="pointer-events-none absolute left-2.5 top-1/2 h-4 w-4 -translate-y-1/2 text-[#647166]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                    <input
                        type="search"
                        x-model="search"
                        placeholder="Search websites"
                        class="w-full rounded-[6px] border border-[#D8DDD1] bg-[#FFFCF5] py-1.5 pl-8 pr-3 text-[12px] text-[#243C32] placeholder:text-[#647166] focus:border-[#285447] focus:ring-1 focus:ring-[#285447]"
                    >
                </div>
            </div>

            <!-- Website Cards Grid matching Landing Gallery -->
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($recentWebsites as $idx => $website)
                    @php
                        $coverPhoto = $website->sources->first(fn ($s) => $s->isImage());
                        $heroSection = $website->sections->first();
                        $previewHeading = $heroSection?->content['heading'] ?? $website->business_name;
                        $ctaText = $heroSection?->content['cta_label'] ?? 'Learn more';
                        $palette = $miniPalettes[$idx % count($miniPalettes)];
                        $searchBlob = $website->business_name.' '.$website->category.' '.$website->city;
                    @endphp
                    <div
                        x-show="matches('{{ $website->status }}', @js($searchBlob))"
                        x-data="{ menuOpen: false }"
                        class="card-surface flex flex-col overflow-hidden transition hover:border-[#285447]/40"
                    >
                        <!-- Miniature Website Preview -->
                        <div class="flex h-[204px] flex-col overflow-hidden border-b border-[#D8DDD1]" style="background-color: {{ $palette['bg'] }}; color: {{ $palette['fg'] }};">
                            <div class="flex items-center justify-between border-b border-black/5 px-3.5 py-2.5 text-[10px]">
                                <span class="truncate font-semibold">{{ $website->business_name }}</span>
                                <span class="shrink-0 opacity-75">Menu</span>
                            </div>

                            <div class="grid flex-1 grid-cols-12 items-stretch">
                                <div class="{{ $coverPhoto && $coverPhoto->publicFileUrl() ? 'col-span-6' : 'col-span-12' }} flex flex-col justify-center gap-2.5 p-4">
                                    <p class="line-clamp-2 text-[20px] font-semibold leading-[1.15]">
                                        {{ $previewHeading }}
                                    </p>
                                    <div>
                                        <span class="inline-block rounded-[3px] px-2.5 py-1 text-[9px] font-medium" style="background-color: {{ $palette['fg'] }}; color: {{ $palette['bg'] }};">
                                            {{ $ctaText }}
                                        </span>
                                    </div>
                                </div>
                                @if ($coverPhoto && $coverPhoto->publicFileUrl())
                                    <div class="col-span-6 h-full">
                                        <img src="{{ $coverPhoto->publicFileUrl() }}" alt="{{ $website->business_name }}" class="h-full w-full object-cover">
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Card Details -->
                        <div class="flex flex-1 flex-col justify-between gap-3 p-5">
                            <div class="space-y-2.5">
                                <div class="relative flex items-start justify-between gap-2">
                                    <h3 class="truncate text-[16px] font-semibold text-[#243C32]">{{ $website->business_name }}</h3>
                                    <button
                                        type="button"
                                        @click="menuOpen = !menuOpen"
                                        @click.outside="menuOpen = false"
                                        class="rounded p-1 text-[#647166] hover:bg-[#F6F2E8] hover:text-[#243C32]"
                                        aria-label="Website actions"
                                    >
                                        <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 12a.75.75 0 11-1.5 0 .75.75 0 011.5 0zM12.75 12a.75.75 0 11-1.5 0 .75.75 0 011.5 0zM18.75 12a.75.75 0 11-1.5 0 .75.75 0 011.5 0z" />
                                        </svg>
                                    </button>

                                    <div x-show="menuOpen" x-cloak class="absolute right-0 top-7 z-10 w-44 rounded-[6px] border border-[#D8DDD1] bg-[#FFFCF5] py-1 shadow-md">
                                        <a href="{{ route('websites.verification', $website) }}" class="block px-3 py-1.5 text-[12px] font-medium text-[#243C32] hover:bg-[#F6F2E8]">Review sources</a>
                                        <a href="{{ route('websites.generate', $website) }}" class="block px-3 py-1.5 text-[12px] font-medium text-[#243C32] hover:bg-[#F6F2E8]">AI generation</a>
                                        <a href="{{ $website->publicUrl() }}" target="_blank" rel="noopener" class="block px-3 py-1.5 text-[12px] font-medium text-[#243C32] hover:bg-[#F6F2E8]">Preview website</a>
                                    </div>
                                </div>

                                <p class="text-[12px] text-[#647166]">
                                    {{ $website->category }} &middot; {{ $website->city }}
                                </p>

                                <div class="flex flex-wrap items-center gap-2">
                                    <x-status-badge :status="$website->status" />
                                    <span class="text-[11px] text-[#647166]">
                                        {{ $website->isPublished() ? 'Published' : 'Edited' }} {{ $website->updated_at->diffForHumans() }}
                                    </span>
                                </div>

                                @if ($website->isPublished())
                                    <a href="{{ $website->publicUrl() }}" target="_blank" rel="noopener" class="block truncate rounded-[6px] border border-[#D8DDD1] bg-[#F6F2E8] px-2.5 py-1 text-[11px] font-medium text-[#285447] hover:underline">
                                        {{ $website->publicUrl() }}
                                    </a>
                                @endif
                            </div>

                            <div class="pt-1">
                                <a href="{{ route('websites.editor', $website) }}" class="btn-secondary w-full justify-center py-2 text-[13px]">
                                    {{ $website->isPublished() ? 'Edit website' : 'Continue editing' }}
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Needs Your Attention -->
        @if ($attentionWebsites->isNotEmpty())
            <div class="mb-7 space-y-3">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="font-serif text-[22px] font-normal text-[#243C32]">Needs your attention</h2>
                    <span class="text-[12px] text-[#647166]">Review before publishing</span>
                </div>

                <div class="card-surface divide-y divide-[#D8DDD1] overflow-hidden">
                    @foreach ($attentionWebsites as $attSite)
                        <a href="{{ route('websites.verification', $attSite) }}" class="flex items-center gap-3 p-4 transition hover:bg-[#F6F2E8]">
                            <svg class="h-[18px] w-[18px] shrink-0 text-[#A9533A]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                            </svg>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-[13px] font-semibold text-[#243C32]">{{ $attSite->business_name }}</p>
                                <p class="truncate text-[12px] text-[#647166]">
                                    {{ $attSite->attention_facts_count }} {{ Str::plural('fact', $attSite->attention_facts_count) }} need confirmation before AI generation
                                </p>
                            </div>
                            <span class="shrink-0 text-[12px] font-semibold text-[#285447]">Review sources &rsaquo;</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[#D8DDD1] pt-4 text-[12px] text-[#647166]">
            <span>Your Business. Your Website. Built by AI.</span>
            <a href="{{ route('websites.published') }}" class="font-semibold text-[#285447] hover:underline">Manage all websites &rarr;</a>
        </div>
    @endif
</x-app-layout>
