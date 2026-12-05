<x-app-layout>
    <x-slot:title>Source Verification — {{ $website->business_name }}</x-slot:title>
    <x-slot:header>
        <span class="text-[13px] text-[#647166]">Source Verification &nbsp;/</span>
        <h1 class="truncate text-[13px] font-semibold text-[#243C32]">{{ $website->business_name }}</h1>
    </x-slot:header>

    <x-workflow-stepper :website="$website" current="verify" />

    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <span class="text-[12px] text-[#647166]">{{ $website->business_name }} &middot; {{ $website->city }}</span>
            <h2 class="mt-0.5 font-serif text-[32px] font-normal leading-[1.1] tracking-[-0.02em] text-[#243C32]">
                Review Extracted <span class="italic text-[#A9533A]">Business Facts</span> &amp; Sources
            </h2>
            <p class="mt-1 text-sm text-[#647166]">
                Every fact is tied to a traceable source. Resolve conflicts, confirm matches, or fill missing fields &mdash; Buildora AI never invents data.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <form method="POST" action="{{ route('websites.verification.search', $website) }}">
                @csrf
                <button type="submit" @disabled(! $geminiConfigured) class="rounded-[6px] border border-[#D8DDD1] bg-[#E0E8D6] px-4 py-2 text-xs font-semibold text-[#243C32] transition hover:bg-[#D4DFC7] disabled:cursor-not-allowed disabled:opacity-50">
                    Search Web for Business
                </button>
            </form>
            <form method="POST" action="{{ route('websites.verification.reanalyze', $website) }}">
                @csrf
                <button type="submit" class="rounded-[6px] border border-[#D8DDD1] bg-[#FFFCF5] px-4 py-2 text-xs font-semibold text-[#243C32] transition hover:bg-[#F6F2E8]">
                    Re-scan Sources
                </button>
            </form>
            <a href="{{ route('websites.generate', $website) }}" class="btn-gradient">
                Proceed to AI Generation &rarr;
            </a>
        </div>
    </div>

    <!-- Source Status Summary -->
    @php
        $extractedCount = $website->sources->where('extraction_status', 'extracted')->count();
        $inaccessibleCount = $website->sources->whereIn('extraction_status', ['inaccessible', 'url_pending'])->count();
        $failedCount = $website->sources->where('extraction_status', 'failed')->count();
        $pendingSearchCount = $website->webSearchResults->where('confirmation_status', 'pending')->count();
    @endphp
    <div class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div class="card-surface p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#647166]">Processed Sources</p>
            <p class="mt-1 font-serif text-[26px] font-normal tabular-nums text-[#267152]">{{ $extractedCount }}</p>
        </div>
        <div class="card-surface p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#647166]">Inaccessible Links</p>
            <p class="mt-1 font-serif text-[26px] font-normal tabular-nums text-[#94620D]">{{ $inaccessibleCount }}</p>
        </div>
        <div class="card-surface p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#647166]">Failed Files</p>
            <p class="mt-1 font-serif text-[26px] font-normal tabular-nums text-[#B34444]">{{ $failedCount }}</p>
        </div>
        <div class="card-surface p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#647166]">Search Matches Pending</p>
            <p class="mt-1 font-serif text-[26px] font-normal tabular-nums text-[#A9533A]">{{ $pendingSearchCount }}</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-12">
        <!-- Left Column: Facts & Conflicts -->
        <div class="space-y-6 lg:col-span-7">
            @foreach ([
                'conflicting' => ['title' => 'Conflicting Information (Owner Decision Required)', 'desc' => 'Multiple sources disagree on these facts. Select the accurate source value or enter the right one manually.'],
                'missing' => ['title' => 'Missing Information Requiring Confirmation', 'desc' => 'Not found in any processed source. Enter a verified value or keep omitted so AI never guesses.'],
                'unverified' => ['title' => 'Extracted Facts (Needs Confirmation)', 'desc' => 'Extracted from your documents, accessible links, or confirmed search results. Review and confirm.'],
                'verified' => ['title' => 'Verified Business Facts', 'desc' => 'Confirmed facts eligible for AI website generation.'],
            ] as $statusKey => $meta)
                @php $facts = $groupedFacts[$statusKey]; @endphp
                @if ($facts->isNotEmpty())
                    <x-card :title="$meta['title']" :subtitle="$meta['desc']">
                        <div class="space-y-4">
                            @foreach ($facts as $fact)
                                <form method="POST" action="{{ route('websites.facts.update', [$website, $fact]) }}" class="rounded-[8px] border border-[#D8DDD1] bg-[#F6F2E8]/70 p-4">
                                    @csrf
                                    @method('PATCH')

                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-sm font-semibold text-[#243C32]">{{ $fact->label }}</span>
                                            <x-fact-badge :status="$fact->verification_status" />
                                            <span class="rounded bg-[#E0E8D6] px-2 py-0.5 font-mono text-[11px] font-medium text-[#243C32]">
                                                {{ $fact->confidence ?? 60 }}% confidence
                                            </span>
                                        </div>
                                        <span class="text-[11px] font-medium text-[#647166]">
                                            Source: {{ $fact->source_reference ?: 'Unspecified' }}
                                            @if ($fact->extracted_at)
                                                &bull; {{ $fact->extracted_at->diffForHumans() }}
                                            @endif
                                        </span>
                                    </div>

                                    @if ($fact->conflict_details)
                                        <p class="mt-2 rounded-[6px] border border-[#B34444]/30 bg-[#FCEEEE] px-3 py-2 text-xs text-[#B34444]">
                                            {{ $fact->conflict_details }}
                                        </p>
                                    @endif

                                    <!-- Side-by-side conflicting choices when conflicting_options exist -->
                                    @if ($fact->verification_status === 'conflicting' && ! empty($fact->conflicting_options))
                                        <div class="mt-3 space-y-2">
                                            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#647166]">Select the correct source value:</p>
                                            @foreach ($fact->conflicting_options as $idx => $opt)
                                                <label class="flex cursor-pointer items-start gap-2.5 rounded-[6px] border border-[#D8DDD1] bg-[#FFFCF5] p-3 transition hover:border-[#285447]">
                                                    <input
                                                        type="radio"
                                                        name="selected_option"
                                                        value="{{ $opt['value'] ?? '' }}"
                                                        class="mt-0.5 border-[#D8DDD1] text-[#285447] focus:ring-[#285447]"
                                                    >
                                                    <div class="min-w-0 flex-1">
                                                        <p class="text-xs font-semibold text-[#243C32]">{{ $opt['value'] ?? '' }}</p>
                                                        <p class="mt-0.5 text-[11px] text-[#647166]">
                                                            From: {{ $opt['source_reference'] ?? 'Source' }} ({{ $opt['confidence'] ?? 70 }}% confidence)
                                                        </p>
                                                    </div>
                                                </label>
                                            @endforeach
                                            <p class="text-[11px] text-[#647166]">Or enter a corrected value below (leave radio unselected to use text box):</p>
                                        </div>
                                    @endif

                                    <div class="mt-3">
                                        <textarea
                                            name="value"
                                            rows="2"
                                            placeholder="Enter verified {{ strtolower($fact->label) }}..."
                                            class="w-full rounded-[6px] border-[#D8DDD1] bg-white text-sm text-[#243C32] focus:border-[#285447] focus:ring-[#285447]"
                                        >{{ old('value', $fact->verification_status === 'conflicting' ? '' : $fact->value) }}</textarea>
                                        <x-input-error :messages="$errors->get('fact_'.$fact->id)" class="mt-1" />
                                    </div>

                                    <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                                        <input
                                            type="text"
                                            name="owner_note"
                                            value="{{ $fact->owner_note }}"
                                            placeholder="Optional clarification note..."
                                            class="min-w-[180px] flex-1 rounded-[6px] border-[#D8DDD1] bg-white px-3 py-1.5 text-xs text-[#243C32] focus:border-[#285447] focus:ring-[#285447]"
                                        >
                                        <div class="flex items-center gap-2">
                                            <button type="submit" name="action" value="mark_missing" class="rounded-[6px] border border-[#D8DDD1] bg-[#FFFCF5] px-3 py-1.5 text-xs font-medium text-[#647166] transition hover:bg-[#F6F2E8] hover:text-[#243C32]">
                                                Omit (Do Not Invent)
                                            </button>
                                            <button type="submit" name="action" value="confirm" class="rounded-[6px] bg-[#285447] px-3.5 py-1.5 text-xs font-medium text-[#FFFCF5] transition hover:bg-[#1E4237]">
                                                Confirm Fact
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            @endforeach
                        </div>
                    </x-card>
                @endif
            @endforeach
        </div>

        <!-- Right Column: Uploaded Docs, Social Links & Web Search Results -->
        <div class="space-y-6 lg:col-span-5">
            <!-- Web Search Results -->
            <x-card title="Web Search Results" subtitle="Confirm which search results genuinely belong to your business.">
                @if ($website->webSearchResults->isEmpty())
                    <p class="text-xs leading-relaxed text-[#647166]">
                        No web search results loaded yet. Click <strong>Search Web for Business</strong> above to look up public information via Google Search grounding.
                    </p>
                @else
                    @if ($website->webSearchResults->where('is_ambiguous', true)->where('confirmation_status', 'pending')->isNotEmpty())
                        <div class="mb-3 rounded-[6px] border border-[#94620D]/25 bg-[#FFF5DF] p-3 text-xs text-[#94620D]">
                            Multiple or cross-city matches were found. Buildora AI will not import any facts until you confirm which result belongs to your business.
                        </div>
                    @endif

                    <div class="space-y-3">
                        @foreach ($website->webSearchResults as $result)
                            <div class="rounded-[8px] border border-[#D8DDD1] p-3.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="text-xs font-semibold text-[#243C32]">{{ $result->title }}</p>
                                        <a href="{{ $result->url }}" target="_blank" rel="noopener" class="block truncate font-mono text-[11px] text-[#285447] hover:underline">
                                            {{ $result->url }}
                                        </a>
                                    </div>
                                    <x-fact-badge :status="$result->confirmation_status" />
                                </div>

                                @if ($result->snippet)
                                    <p class="mt-2 text-xs leading-relaxed text-[#647166]">{{ $result->snippet }}</p>
                                @endif

                                @if (! empty($result->extracted_info['city_mentioned']))
                                    <p class="mt-1 text-[11px] font-medium text-[#647166]">
                                        Location mentioned: {{ $result->extracted_info['city_mentioned'] }}
                                    </p>
                                @endif

                                @if ($result->confirmation_status === 'pending')
                                    <div class="mt-3 flex items-center gap-2">
                                        <form method="POST" action="{{ route('websites.search-results.confirm', [$website, $result]) }}">
                                            @csrf
                                            <button type="submit" class="rounded-[6px] bg-[#285447] px-3 py-1 text-[11px] font-semibold text-[#FFFCF5] hover:bg-[#1E4237]">
                                                Confirm My Business
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('websites.search-results.reject', [$website, $result]) }}">
                                            @csrf
                                            <button type="submit" class="rounded-[6px] border border-[#D8DDD1] bg-[#FFFCF5] px-3 py-1 text-[11px] font-semibold text-[#647166] hover:bg-[#F6F2E8]">
                                                Not My Business
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>

            <!-- Social & Website Links -->
            <x-card title="Social Media & Website Links" subtitle="Public-only checks respecting robots.txt and platform rules.">
                @if ($linkSources->isEmpty())
                    <p class="text-xs text-[#647166]">No social media or website URLs were attached.</p>
                @else
                    <ul class="space-y-3">
                        @foreach ($linkSources as $source)
                            <li class="rounded-[8px] border border-[#D8DDD1] p-3.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="truncate text-xs font-semibold text-[#243C32]">{{ $source->label }}</p>
                                        <a href="{{ $source->url }}" target="_blank" rel="noopener" class="mt-0.5 block truncate font-mono text-[11px] text-[#285447] hover:underline">
                                            {{ $source->url }}
                                        </a>
                                    </div>
                                    <x-fact-badge :status="$source->extraction_status" />
                                </div>
                                @if ($source->extraction_notes)
                                    <p class="mt-2 text-xs leading-relaxed {{ $source->extraction_status === 'inaccessible' ? 'text-[#94620D]' : 'text-[#647166]' }}">
                                        {{ $source->extraction_notes }}
                                    </p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>

            <!-- Uploaded Documents & Images -->
            <x-card title="Uploaded Documents & Photos" subtitle="Stored privately for your account only.">
                @if ($uploadedSources->isEmpty())
                    <p class="text-xs text-[#647166]">No files uploaded for this project yet.</p>
                @else
                    <ul class="space-y-3">
                        @foreach ($uploadedSources as $source)
                            <li class="rounded-[8px] border border-[#D8DDD1] p-3.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="truncate text-xs font-semibold text-[#243C32]">{{ $source->original_filename ?? $source->label }}</p>
                                        <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                            <x-fact-badge :status="$source->extraction_status" />
                                            <span class="text-[11px] uppercase tracking-wide text-[#647166]">
                                                {{ str_replace('_', ' ', $source->type) }}
                                                @if ($source->file_size)
                                                    &bull; {{ number_format($source->file_size / 1024, 1) }} KB
                                                @endif
                                            </span>
                                        </div>
                                    </div>
                                    <div class="flex shrink-0 items-center gap-1.5">
                                        <a href="{{ $source->ownerDownloadUrl() }}" class="rounded-[6px] border border-[#D8DDD1] bg-[#FFFCF5] px-2 py-1 text-[11px] font-medium text-[#243C32] hover:bg-[#F6F2E8]">
                                            Download
                                        </a>
                                        <form method="POST" action="{{ route('websites.sources.destroy', [$website, $source]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-[6px] border border-[#B34444]/30 bg-[#FCEEEE] px-2 py-1 text-[11px] font-medium text-[#B34444] hover:bg-[#B34444] hover:text-white">
                                                Remove
                                            </button>
                                        </form>
                                    </div>
                                </div>
                                @if ($source->extraction_notes)
                                    <p class="mt-2 text-xs leading-relaxed text-[#647166]">{{ $source->extraction_notes }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>
        </div>
    </div>
</x-app-layout>
