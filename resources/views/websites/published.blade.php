<x-app-layout title="Published Websites">
    <x-slot:header>
        <span class="text-[13px] text-[#647166]">Workspace &nbsp;/</span>
        <span class="text-[13px] font-semibold text-[#243C32]">Published Websites</span>
    </x-slot:header>

    @php
        $publishedCount = $websites->where('status', 'published')->count();
        $totalFactsCount = $websites->sum('facts_count');
        $miniPalettes = [
            ['bg' => '#F4EBDD', 'fg' => '#743F2E', 'thumb' => asset('images/figma/saffron-bakery.png')],
            ['bg' => '#EFE6E9', 'fg' => '#55424E', 'thumb' => asset('images/figma/sunday-studio.png')],
            ['bg' => '#E0E8D6', 'fg' => '#243C32', 'thumb' => asset('images/figma/northline-advisory.png')],
        ];
    @endphp

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-8">
        <!-- Editorial Summary Banner matching Public Landing -->
        <section class="flex flex-col justify-between gap-6 rounded-[12px] border border-[#D8DDD1] bg-gradient-to-r from-[#FFFCF5] via-[#F6F2E8] to-[#E0E8D6] p-6 shadow-[0px_12px_32px_0px_rgba(33,56,43,0.05)] sm:flex-row sm:items-end sm:p-8">
            <div class="flex flex-col gap-1.5">
                <span class="text-[11px] font-semibold uppercase tracking-[0.08em] text-[#285447]">Live Hosting &amp; Domains</span>
                <h1 class="font-serif text-[32px] font-normal leading-[1.1] tracking-[-0.02em] text-[#243C32] sm:text-[36px]">
                    Published &amp; <span class="italic text-[#A9533A]">Managed Websites</span>
                </h1>
                <p class="text-[14px] text-[#647166]">
                    Manage live public URLs, publish status, and quick editing.
                </p>
            </div>

            <div class="flex shrink-0 items-center gap-6 tabular-nums">
                <div class="flex flex-col">
                    <span class="font-serif text-[28px] font-normal text-[#243C32]">{{ $publishedCount }}</span>
                    <span class="text-[12px] font-medium text-[#647166]">{{ \Illuminate\Support\Str::plural('Live URL', $publishedCount) }}</span>
                </div>
                <span class="h-8 w-px bg-[#D8DDD1]" aria-hidden="true"></span>
                <div class="flex flex-col">
                    <span class="font-serif text-[28px] font-normal text-[#243C32]">{{ $totalFactsCount }}</span>
                    <span class="text-[12px] font-medium text-[#647166]">Verified Facts</span>
                </div>
            </div>
        </section>

        @if ($websites->isEmpty())
            <x-empty-state
                title="No websites created yet"
                description="Create a website from your business sources to preview and publish it here."
                actionLabel="Create Your First Website"
                :actionHref="route('websites.create')"
            />
        @else
            <section aria-label="Managed websites list" class="grid grid-cols-1 items-stretch gap-6 md:grid-cols-2">
                @foreach ($websites as $index => $website)
                    @php
                        $isLive = $website->isPublished();
                        $isReady = $website->sections_count > 0 && ! $isLive;
                        $palette = $miniPalettes[$index % count($miniPalettes)];
                        $publicUrl = $website->publicUrl();
                        $displayHost = ltrim((string) preg_replace('#^https?://#', '', $publicUrl), '/');
                        $headlineSnippet = filled($website->tagline)
                            ? $website->tagline
                            : (filled($website->short_description)
                                ? \Illuminate\Support\Str::limit($website->short_description, 72)
                                : 'Verified business website grounded in source documents.');
                    @endphp

                    <article class="card-surface flex h-full flex-col justify-between overflow-hidden">
                        <!-- Framed Visual Site Preview Header -->
                        <div class="flex flex-col gap-3 border-b border-[#D8DDD1] bg-[#E0E8D6]/50 p-4">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex min-w-0 items-center gap-1.5">
                                    <span class="h-2 w-2 shrink-0 rounded-full bg-[#D8DDD1]" aria-hidden="true"></span>
                                    <span class="h-2 w-2 shrink-0 rounded-full bg-[#D8DDD1]" aria-hidden="true"></span>
                                    <span class="h-2 w-2 shrink-0 rounded-full bg-[#D8DDD1]" aria-hidden="true"></span>
                                    <span class="ml-2 truncate font-mono text-[11px] text-[#647166]">{{ $displayHost }}</span>
                                </div>

                                @if ($isLive)
                                    <span class="inline-flex shrink-0 items-center gap-1.5 rounded-[6px] bg-[#EAF5EE] px-2.5 py-0.5 text-[11px] font-medium text-[#267152]">
                                        <span class="h-1.5 w-1.5 rounded-full bg-[#267152]" aria-hidden="true"></span>
                                        Published Live
                                    </span>
                                @elseif ($isReady)
                                    <span class="inline-flex shrink-0 items-center gap-1.5 rounded-[6px] bg-[#E0E8D6] px-2.5 py-0.5 text-[11px] font-medium text-[#243C32]">
                                        <span class="h-1.5 w-1.5 rounded-full bg-[#285447]" aria-hidden="true"></span>
                                        Ready to Publish
                                    </span>
                                @else
                                    <span class="inline-flex shrink-0 items-center gap-1.5 rounded-[6px] bg-[#FFF5DF] px-2.5 py-0.5 text-[11px] font-medium text-[#94620D]">
                                        <span class="h-1.5 w-1.5 rounded-full bg-[#94620D]" aria-hidden="true"></span>
                                        {{ ucfirst($website->status) }}
                                    </span>
                                @endif
                            </div>

                            <div class="grid grid-cols-12 items-center overflow-hidden rounded-[6px] border border-[#D8DDD1]" style="background-color: {{ $palette['bg'] }}; color: {{ $palette['fg'] }};">
                                <div class="col-span-7 flex flex-col gap-1 p-3.5">
                                    <span class="truncate text-[10px] font-semibold uppercase tracking-wider opacity-80">
                                        {{ $website->city }} &middot; {{ $website->category }}
                                    </span>
                                    <span class="line-clamp-2 text-[15px] font-semibold leading-snug">
                                        {{ $headlineSnippet }}
                                    </span>
                                </div>
                                <div class="col-span-5 h-24">
                                    <img src="{{ $palette['thumb'] }}" alt="{{ $website->business_name }} preview" class="h-full w-full object-cover">
                                </div>
                            </div>
                        </div>

                        <!-- Card Body -->
                        <div class="flex flex-1 flex-col justify-between gap-5 p-6">
                            <div class="flex flex-col gap-4">
                                <div class="flex flex-col gap-0.5">
                                    <h2 class="font-serif text-[22px] font-normal text-[#243C32]">{{ $website->business_name }}</h2>
                                    <span class="text-[13px] text-[#647166]">{{ $website->category }} &middot; {{ $website->city }}</span>
                                </div>

                                <!-- Public URL Box -->
                                <div x-data="{ copied: false }" class="flex items-center justify-between gap-3 rounded-[6px] border border-[#D8DDD1] bg-[#F6F2E8] p-3.5">
                                    <div class="flex min-w-0 flex-col gap-1">
                                        <span class="text-[10px] font-semibold uppercase tracking-wider text-[#647166]">Public URL</span>
                                        <a href="{{ $publicUrl }}" target="_blank" rel="noopener" class="truncate font-mono text-[12px] text-[#285447] hover:underline">
                                            {{ $publicUrl }}
                                        </a>
                                    </div>
                                    <button
                                        type="button"
                                        @click="navigator.clipboard?.writeText('{{ $publicUrl }}').catch(() => {}); copied = true; setTimeout(() => copied = false, 1400)"
                                        class="shrink-0 rounded-[6px] border border-[#D8DDD1] bg-[#FFFCF5] px-3 py-1.5 text-[12px] font-medium text-[#243C32] transition hover:bg-[#E0E8D6]/40"
                                    >
                                        <span x-show="!copied">Copy</span>
                                        <span x-show="copied" x-cloak class="text-[#285447]">Copied</span>
                                    </button>
                                </div>

                                <div class="flex flex-wrap items-center gap-3 text-[12px] tabular-nums text-[#647166]">
                                    <span>{{ $website->sections_count }} {{ \Illuminate\Support\Str::plural('section', $website->sections_count) }}</span>
                                    <span aria-hidden="true">&middot;</span>
                                    <span>{{ $website->facts_count }} {{ \Illuminate\Support\Str::plural('fact', $website->facts_count) }}</span>
                                    @if ($website->updated_at)
                                        <span aria-hidden="true">&middot;</span>
                                        <span>Updated {{ $website->updated_at->diffForHumans() }}</span>
                                    @endif
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[#D8DDD1] pt-4">
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('websites.editor', $website) }}" class="rounded-[6px] border border-[#D8DDD1] bg-[#FFFCF5] px-3 py-1.5 text-[13px] font-medium text-[#243C32] transition hover:bg-[#F6F2E8]">
                                        Edit
                                    </a>
                                    <a href="{{ $publicUrl }}" target="_blank" rel="noopener" class="rounded-[6px] border border-[#D8DDD1] bg-[#FFFCF5] px-3 py-1.5 text-[13px] font-medium text-[#243C32] transition hover:bg-[#F6F2E8]">
                                        Preview
                                    </a>
                                </div>

                                <div class="flex items-center gap-2">
                                    @if ($isLive)
                                        <a href="{{ $publicUrl }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-[6px] bg-[#E0E8D6] px-3 py-1.5 text-[13px] font-medium text-[#243C32] transition hover:bg-[#D4DFC7]">
                                            <span>Visit Live</span>
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                                            </svg>
                                        </a>
                                    @endif

                                    <form method="POST" action="{{ route('websites.toggle-publish', $website) }}">
                                        @csrf
                                        <button
                                            type="submit"
                                            class="{{ $isLive
                                                ? 'rounded-[6px] border border-[#D8DDD1] bg-[#FFFCF5] px-3.5 py-1.5 text-[13px] font-medium text-[#243C32] transition hover:bg-[#F6F2E8]'
                                                : 'rounded-[6px] bg-[#285447] px-4 py-1.5 text-[13px] font-medium text-[#FFFCF5] transition hover:bg-[#1E4237]' }}"
                                        >
                                            {{ $isLive ? 'Unpublish' : 'Publish' }}
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </section>
        @endif
    </div>
</x-app-layout>
