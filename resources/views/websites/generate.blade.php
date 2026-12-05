<x-app-layout :title="'AI Generation — ' . $website->business_name" containerClass="max-w-6xl">
    <x-slot:header>
        <span class="text-[13px] text-[#647166]">Workspace &nbsp;/</span>
        <span class="text-[13px] font-semibold text-[#243C32]">AI Website Generation</span>
    </x-slot:header>

    <x-slot:headerActions>
        <nav aria-label="Website creation steps" class="hidden items-center gap-2 whitespace-nowrap text-[12px] text-[#647166] md:flex">
            <span>1. Business &amp; Sources</span>
            <span aria-hidden="true">/</span>
            <a href="{{ route('websites.verification', $website) }}" class="transition hover:text-[#243C32]">2. Source Verification</a>
            <span aria-hidden="true">/</span>
            <span aria-current="step" class="font-semibold text-[#285447]">3. AI Generation</span>
            <span aria-hidden="true">/</span>
            <a href="{{ route('websites.editor', $website) }}" class="transition hover:text-[#243C32]">4. Website Editor</a>
        </nav>
    </x-slot:headerActions>

    <x-workflow-stepper :website="$website" current="generate" />

    @php
        $totalFacts = $verifiedCount + $unverifiedCount + $conflictingCount + $missingCount;
        $verifiedPercent = $totalFacts > 0 ? (int) round(($verifiedCount / $totalFacts) * 100) : ($website->sections->isNotEmpty() ? 100 : 0);
        $hasGeneratedSections = $website->sections->isNotEmpty();
    @endphp

    <!-- Context & Heading -->
    <section class="mb-7 rounded-[12px] border border-[#D8DDD1] bg-gradient-to-r from-[#FFFCF5] via-[#F6F2E8] to-[#E0E8D6] p-6 shadow-[0px_12px_32px_0px_rgba(33,56,43,0.04)] sm:p-8">
        <span class="text-[11px] font-semibold uppercase tracking-[0.08em] text-[#285447]">{{ $website->business_name }} &middot; {{ $website->city }}</span>
        <h1 class="mt-1.5 font-serif text-[32px] font-normal leading-[1.1] tracking-[-0.02em] text-[#243C32]">
            Generating your <span class="italic text-[#A9533A]">website</span>
        </h1>
        <p class="mt-1 text-[14px] text-[#647166]">
            Synthesizing structured sections strictly from your {{ $verifiedCount }} verified {{ \Illuminate\Support\Str::plural('fact', $verifiedCount) }}.
        </p>
    </section>

    <div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-12">
        <!-- Left Column: Confirmed Fact Summary + Design Direction Picker -->
        <div class="flex flex-col gap-6 lg:col-span-5">
            <!-- Grounded Readiness & Stats Card -->
            <section class="card-surface flex flex-col gap-5 p-6">
                <div class="flex items-center justify-between gap-4">
                    <div class="flex flex-col gap-0.5">
                        <span class="text-[15px] font-semibold text-[#243C32]">Grounded Website Synthesis</span>
                        <span class="text-[12px] text-[#647166]">
                            {{ $hasGeneratedSections ? $website->sections->count() . ' generated sections' : 'Ready to synthesize from confirmed facts' }}
                        </span>
                    </div>
                    <span class="font-serif text-[26px] font-normal tabular-nums text-[#285447]">{{ $verifiedPercent }}%</span>
                </div>

                <!-- Progress Track -->
                <div class="h-1.5 w-full overflow-hidden rounded-full bg-[#E0E8D6]" role="progressbar" aria-valuenow="{{ $verifiedPercent }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="h-full rounded-full bg-[#285447] transition-all" style="width: {{ max(8, $verifiedPercent) }}%;"></div>
                </div>

                <!-- Fact Verification Counts -->
                <div class="grid grid-cols-2 gap-2.5 text-center sm:grid-cols-4">
                    <div class="rounded-[6px] border border-[#267152]/20 bg-[#EAF5EE] px-2.5 py-2">
                        <p class="font-serif text-[22px] tabular-nums text-[#267152]">{{ $verifiedCount }}</p>
                        <p class="text-[11px] font-medium text-[#267152]">Verified</p>
                    </div>
                    <div class="rounded-[6px] border border-[#D8DDD1] bg-[#F6F2E8] px-2.5 py-2">
                        <p class="font-serif text-[22px] tabular-nums text-[#243C32]">{{ $unverifiedCount }}</p>
                        <p class="text-[11px] font-medium text-[#647166]">Unverified</p>
                    </div>
                    <div class="rounded-[6px] border border-[#94620D]/20 bg-[#FFF5DF] px-2.5 py-2">
                        <p class="font-serif text-[22px] tabular-nums text-[#94620D]">{{ $conflictingCount }}</p>
                        <p class="text-[11px] font-medium text-[#94620D]">Conflicts</p>
                    </div>
                    <div class="rounded-[6px] border border-[#B34444]/20 bg-[#FCEEEE] px-2.5 py-2">
                        <p class="font-serif text-[22px] tabular-nums text-[#B34444]">{{ $missingCount }}</p>
                        <p class="text-[11px] font-medium text-[#B34444]">Missing</p>
                    </div>
                </div>

                <!-- Confirmed Facts List -->
                @if ($verifiedFacts->isNotEmpty())
                    <div class="divide-y divide-[#D8DDD1] border-t border-[#D8DDD1]">
                        @foreach ($verifiedFacts->take(5) as $fact)
                            <div class="flex items-start justify-between gap-3 py-3">
                                <div class="flex min-w-0 items-start gap-2.5">
                                    <svg class="mt-0.5 h-[18px] w-[18px] shrink-0 text-[#285447]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <div class="flex min-w-0 flex-col">
                                        <span class="text-[13px] font-medium text-[#243C32]">{{ $fact->label }}</span>
                                        <span class="truncate font-mono text-[11px] text-[#647166]">{{ \Illuminate\Support\Str::limit($fact->value, 56) }}</span>
                                    </div>
                                </div>
                                <span class="shrink-0 text-[11px] font-semibold text-[#267152]">Verified</span>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="flex items-center justify-between gap-3 rounded-[6px] border border-[#D8DDD1] bg-[#E0E8D6]/60 p-3.5">
                    <p class="text-[12px] leading-[1.45] text-[#243C32]">
                        Zero invented claims &mdash; every headline, price, hour, and address links to confirmed sources.
                    </p>
                    <a href="{{ route('websites.verification', $website) }}" class="shrink-0 text-[12px] font-semibold text-[#285447] underline-offset-4 hover:underline">
                        Verify Facts
                    </a>
                </div>
            </section>

            <!-- Template & Generation Control Form -->
            <section class="card-surface flex flex-col gap-5 p-6">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="font-serif text-[22px] font-normal text-[#243C32]">Choose Design Direction</h2>
                        <p class="text-[12px] text-[#647166]">
                            {{ $geminiConfigured ? 'Gemini AI Copywriting + Grounded Layout' : 'Structured Fact-Grounded Synthesis' }}
                        </p>
                    </div>
                    <span class="rounded-[4px] border border-[#D8DDD1] bg-[#F6F2E8] px-2.5 py-1 text-[11px] font-medium text-[#243C32]">
                        {{ $templates[$recommendedTheme]['label'] ?? 'Recommended' }}
                    </span>
                </div>

                <form
                    method="POST"
                    action="{{ route('websites.generate.run', $website) }}"
                    x-data="{ generating: false, selected: @js($website->template ?? 'auto') }"
                    @submit="generating = true"
                    class="flex flex-col gap-3"
                >
                    @csrf

                    <!-- Auto Theme Option -->
                    <label
                        @click="selected = 'auto'"
                        :class="selected === 'auto' ? 'border-[#285447] bg-[#E0E8D6]/60 ring-1 ring-[#285447]' : 'border-[#D8DDD1] bg-[#FFFCF5] hover:bg-[#F6F2E8]'"
                        class="flex cursor-pointer items-start gap-3 rounded-[8px] border p-3.5 transition-colors"
                    >
                        <input type="radio" name="template" value="auto" x-model="selected" class="mt-1 border-[#D8DDD1] text-[#285447] focus:ring-[#285447]">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[13px] font-semibold text-[#243C32]">Auto (Recommended)</span>
                                <span class="rounded bg-[#EAF5EE] px-2 py-0.5 text-[10px] font-semibold text-[#267152]">Best Match</span>
                            </div>
                            <p class="mt-0.5 text-[12px] text-[#647166]">
                                Automatically selects {{ $templates[$recommendedTheme]['label'] ?? 'the ideal theme' }} for {{ $website->category }}.
                            </p>
                        </div>
                    </label>

                    <!-- Available Templates -->
                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-1">
                        @foreach ($templates as $key => $tpl)
                            <label
                                @click="selected = '{{ $key }}'"
                                :class="selected === '{{ $key }}' ? 'border-[#285447] bg-[#E0E8D6]/60 ring-1 ring-[#285447]' : 'border-[#D8DDD1] bg-[#FFFCF5] hover:bg-[#F6F2E8]'"
                                class="flex cursor-pointer items-start gap-3 rounded-[8px] border p-3.5 transition-colors"
                            >
                                <input type="radio" name="template" value="{{ $key }}" x-model="selected" class="mt-1 border-[#D8DDD1] text-[#285447] focus:ring-[#285447]">
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-[13px] font-semibold text-[#243C32]">{{ $tpl['label'] }}</span>
                                        <div class="flex items-center gap-1">
                                            @foreach ($tpl['swatches'] ?? [] as $hex)
                                                <span class="h-3 w-3 rounded-full border border-black/10" style="background-color: {{ $hex }};"></span>
                                            @endforeach
                                        </div>
                                    </div>
                                    <p class="mt-0.5 line-clamp-2 text-[12px] text-[#647166]">
                                        {{ $tpl['description'] ?? '' }}
                                    </p>
                                </div>
                            </label>
                        @endforeach
                    </div>

                    @if ($website->latestGenerationRun)
                        <div class="rounded-[6px] border border-[#D8DDD1] bg-[#F6F2E8] px-3.5 py-2.5 text-[12px] text-[#647166]">
                            Latest run (v{{ $website->latestGenerationRun->version }}):
                            <span class="font-semibold text-[#243C32]">{{ ucfirst($website->latestGenerationRun->status) }}</span>
                            @if ($website->latestGenerationRun->error_message)
                                <p class="mt-1 text-[#B34444]">{{ $website->latestGenerationRun->error_message }}</p>
                            @endif
                        </div>
                    @endif

                    <button
                        type="submit"
                        :disabled="generating"
                        class="btn-gradient mt-2 w-full justify-center py-3"
                    >
                        <svg x-show="generating" x-cloak class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path>
                        </svg>
                        <span>{{ $hasGeneratedSections ? 'Regenerate Website' : 'Generate My Website' }}</span>
                    </button>
                </form>
            </section>
        </div>

        <!-- Right Column: Live Preview Panel matching Landing Showcase -->
        <aside aria-label="Generated Website Preview" x-data="{ viewport: 'desktop' }" class="flex flex-col gap-4 rounded-[12px] border border-[#D8DDD1] bg-[#E0E8D6] p-5 lg:col-span-7">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <span class="text-[11px] font-semibold uppercase tracking-[0.08em] text-[#285447]">Generated Website Preview</span>
                    <p class="font-mono text-[12px] text-[#243C32]">{{ $website->slug }}.buildora.ai</p>
                </div>

                <div class="flex items-center gap-2">
                    <div class="inline-flex rounded-[6px] border border-[#D8DDD1] bg-[#FFFCF5] p-0.5">
                        <button
                            type="button"
                            @click="viewport = 'desktop'"
                            :class="viewport === 'desktop' ? 'bg-[#285447] text-[#FFFCF5]' : 'text-[#647166] hover:text-[#243C32]'"
                            class="rounded-[4px] px-2.5 py-1 text-[12px] font-medium transition-colors"
                        >
                            Desktop
                        </button>
                        <button
                            type="button"
                            @click="viewport = 'mobile'"
                            :class="viewport === 'mobile' ? 'bg-[#285447] text-[#FFFCF5]' : 'text-[#647166] hover:text-[#243C32]'"
                            class="rounded-[4px] px-2.5 py-1 text-[12px] font-medium transition-colors"
                        >
                            Mobile
                        </button>
                    </div>

                    @if ($hasGeneratedSections)
                        <a href="{{ $website->publicUrl() }}" target="_blank" rel="noopener" class="rounded-[6px] border border-[#D8DDD1] bg-[#FFFCF5] px-3 py-1.5 text-[12px] font-medium text-[#243C32] transition hover:bg-[#F6F2E8]">
                            Full Tab Preview
                        </a>
                    @endif
                </div>
            </div>

            <!-- Live Website Frame -->
            <div class="flex justify-center overflow-hidden rounded-[8px] border border-[#D8DDD1] bg-[#FFFCF5]">
                <div :class="viewport === 'mobile' ? 'my-3 w-full max-w-[390px] overflow-hidden rounded-[8px] border-x border-[#D8DDD1] shadow-sm' : 'w-full'">
                    @if ($hasGeneratedSections)
                        <x-site.renderer :website="$website" :preview="true" />
                    @else
                        <div class="flex flex-col gap-5 p-8 text-center">
                            <img src="{{ asset('images/figma/saffron-bakery.png') }}" alt="Website preview placeholder" class="mx-auto h-44 w-full rounded-[6px] object-cover opacity-90">
                            <div class="space-y-1.5">
                                <span class="text-[11px] font-semibold uppercase tracking-wider text-[#A9533A]">{{ $website->city }} &middot; {{ $website->category }}</span>
                                <h2 class="font-serif text-[26px] font-normal text-[#243C32]">Ready to generate {{ $website->business_name }}</h2>
                                <p class="mx-auto max-w-md text-[14px] text-[#647166]">
                                    Select a design direction on the left and click <strong>Generate My Website</strong> to synthesize your sections cleanly from verified facts.
                                </p>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Deep Forest Status Strip + CTA -->
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-[6px] bg-[#285447] px-4 py-3 text-[#FFFCF5]">
                <span class="text-[13px] font-medium">
                    {{ $hasGeneratedSections ? $website->sections->count() . ' grounded sections ready to edit' : 'Grounding ' . $verifiedCount . ' verified business facts' }}
                </span>
                <a href="{{ route('websites.editor', $website) }}" class="inline-flex items-center gap-1.5 rounded-[6px] bg-[#FFFCF5] px-3.5 py-1.5 text-[13px] font-semibold text-[#243C32] transition hover:bg-[#F6F2E8]">
                    <span>Open Website Editor</span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
            </div>
        </aside>
    </div>

    <!-- Bottom Action Strip -->
    <div class="mt-8 flex flex-col-reverse items-center justify-between gap-3 border-t border-[#D8DDD1] pt-6 sm:flex-row">
        <a href="{{ route('websites.verification', $website) }}" class="text-[13px] font-medium text-[#647166] transition hover:text-[#243C32]">
            &larr; Back to Verification
        </a>
        <a href="{{ route('websites.editor', $website) }}" class="btn-gradient">
            <span>Open Website Editor &rarr;</span>
        </a>
    </div>
</x-app-layout>
