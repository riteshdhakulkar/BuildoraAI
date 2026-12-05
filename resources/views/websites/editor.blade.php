@php
    $attentionFactsCount = $website->facts()->whereIn('verification_status', ['unverified', 'conflicting', 'missing'])->count();
@endphp

<x-app-layout :editor-shell="true">
    <x-slot:title>Website Editor — {{ $website->business_name }}</x-slot:title>

    <div
        x-data="{
            tab: '{{ $activeTab }}',
            mobilePane: 'canvas',
            inspectorTab: 'content',
            dirty: false,
            saveState: 'idle', // idle | saving | saved | failed
            saveError: '',
            autosave: false,
            autosaveTimer: null,
            regenerating: false,
            confirmDelete: false,
            showLibraryModal: false,
            librarySearch: '',
            selectedLibraryType: 'about',
            selectedLibraryLabel: 'About Us',
            creationMode: 'manual',
            viewport: 'desktop',
            draggedId: null,
            selectedPhotoId: '',
            removeImage: false,
            markDirty() {
                this.dirty = true;
                this.saveState = 'idle';
                if (this.autosave && this.$refs.sectionForm) {
                    clearTimeout(this.autosaveTimer);
                    this.autosaveTimer = setTimeout(() => this.saveSectionAjax(), 1100);
                }
            },
            async saveSectionAjax() {
                if (!this.$refs.sectionForm) return;
                this.saveState = 'saving';
                this.saveError = '';
                const formData = new FormData(this.$refs.sectionForm);
                try {
                    const res = await fetch(this.$refs.sectionForm.action, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: formData
                    });
                    const data = await res.json();
                    if (!res.ok) {
                        this.saveState = 'failed';
                        this.saveError = data.message || 'Validation failed while saving section.';
                        return;
                    }
                    this.dirty = false;
                    this.saveState = 'saved';
                    if (data.preview_html && this.$refs.previewFrame) {
                        const doc = this.$refs.previewFrame.contentDocument;
                        const root = doc ? doc.getElementById('buildora-site-root') : null;
                        if (root) {
                            root.outerHTML = data.preview_html;
                        } else {
                            this.$refs.previewFrame.contentWindow.location.reload();
                        }
                    }
                } catch (e) {
                    this.saveState = 'failed';
                    this.saveError = 'Network error while saving changes.';
                }
            },
            switchSection(url) {
                if (this.dirty && !confirm('You have unsaved changes in this section. Leave without saving?')) {
                    return;
                }
                window.location.assign(url);
            },
            async reorder(orderedIds) {
                try {
                    const res = await fetch('{{ route('websites.sections.reorder', $website) }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                        },
                        body: JSON.stringify({ section_ids: orderedIds })
                    });
                    const data = await res.json();
                    if (res.ok) {
                        if (data.preview_html && this.$refs.previewFrame) {
                            const doc = this.$refs.previewFrame.contentDocument;
                            const root = doc ? doc.getElementById('buildora-site-root') : null;
                            if (root) {
                                root.outerHTML = data.preview_html;
                            } else {
                                this.$refs.previewFrame.contentWindow.location.reload();
                            }
                        } else {
                            window.location.reload();
                        }
                    }
                } catch (e) {}
            },
            handleDrop(targetId) {
                if (!this.draggedId || this.draggedId === targetId) return;
                const list = Array.from(this.$refs.sectionList.querySelectorAll('[data-section-id]')).map(el => Number(el.dataset.sectionId));
                const fromIdx = list.indexOf(Number(this.draggedId));
                const toIdx = list.indexOf(Number(targetId));
                if (fromIdx === -1 || toIdx === -1) return;
                const [moved] = list.splice(fromIdx, 1);
                list.splice(toIdx, 0, moved);
                this.draggedId = null;
                this.reorder(list);
            }
        }"
        @beforeunload.window="if (dirty && saveState !== 'saving') $event.preventDefault()"
        class="flex min-h-screen flex-col bg-[#F6F2E8]"
    >
        <!-- Top Editor Toolbar (Figma 5:41) -->
        <header class="sticky top-0 z-30 border-b border-[#D8DDD1] bg-white">
            <div class="flex h-[72px] items-center justify-between gap-3 px-4 sm:px-6">
                <!-- Left: Back, Brand Mark, Site Name, Status & Save Feedback -->
                <div class="flex min-w-0 items-center gap-3 sm:gap-4">
                    <a href="{{ route('dashboard') }}" title="Back to Dashboard" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-[6px] text-[#647166] transition hover:bg-[#F4EBDD] hover:text-[#243C32]">
                        <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                        </svg>
                    </a>

                    <a href="{{ route('dashboard') }}" class="hidden h-8 w-8 shrink-0 items-center justify-center sm:inline-flex" title="Buildora AI">
                        <img src="{{ asset('images/buildora-logo.png') }}" alt="Buildora AI logo" class="h-8 w-8 object-contain">
                    </a>

                    <div class="min-w-0">
                        <p class="truncate text-[14px] font-semibold text-[#243C32]">{{ $website->business_name }}</p>
                        <p class="hidden text-[11px] text-[#647166] sm:block">Website editor</p>
                    </div>

                    <x-status-badge :status="$website->status" class="hidden sm:inline-flex" />

                    <!-- Live Save Indicator -->
                    <div class="hidden items-center gap-2 lg:flex">
                        <span x-show="saveState === 'saving'" x-cloak class="inline-flex items-center gap-1.5 text-[12px] font-medium text-[#285447]">
                            Saving...
                        </span>
                        <span x-show="saveState === 'failed'" x-cloak class="inline-flex items-center gap-1.5 text-[12px] font-medium text-[#B34444]">
                            Save failed
                        </span>
                        <span x-show="saveState !== 'saving' && saveState !== 'failed' && dirty" x-cloak class="inline-flex items-center gap-1.5 text-[12px] font-medium text-[#94620D]">
                            <span class="h-1.5 w-1.5 rounded-full bg-[#94620D]"></span>
                            Unsaved changes
                        </span>
                        <span x-show="saveState === 'saved' || (saveState === 'idle' && !dirty)" class="inline-flex items-center gap-1.5 text-[12px] text-[#647166]">
                            <svg class="h-4 w-4 text-[#267152]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            All changes saved
                        </span>

                        <label class="ml-2 inline-flex cursor-pointer items-center gap-1.5 text-[12px] text-[#647166]">
                            <input type="checkbox" x-model="autosave" class="rounded border-[#D8DDD1] text-[#285447] focus:ring-[#285447]/30">
                            Autosave
                        </label>
                    </div>
                </div>

                <!-- Right: Theme Switcher, Save, Preview, Publish -->
                <div class="flex shrink-0 items-center gap-2">
                    <form method="POST" action="{{ route('websites.template.update', $website) }}" class="hidden xl:flex items-center gap-1.5">
                        @csrf
                        @method('PATCH')
                        @if ($selectedSection)
                            <input type="hidden" name="section_id" value="{{ $selectedSection->id }}">
                        @endif
                        <select
                            id="template-switcher"
                            name="template"
                            onchange="this.form.submit()"
                            aria-label="Theme"
                            class="rounded-[6px] border-[#D8DDD1] bg-white py-2 pl-3 pr-8 text-[12px] font-medium text-[#243C32] focus:border-[#285447] focus:ring-[#285447]/20"
                        >
                            @foreach ($templates as $tplKey => $tplMeta)
                                <option value="{{ $tplKey }}" @selected($website->template === $tplKey)>
                                    {{ $tplMeta['label'] }}{{ $tplKey === $recommendedTheme ? ' (Recommended)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </form>

                    @if ($selectedSection)
                        <button type="button" @click="saveSectionAjax()" :disabled="saveState === 'saving'" class="btn-secondary hidden py-2 text-[13px] sm:inline-flex">
                            Save
                        </button>
                    @endif

                    <a href="{{ $website->publicUrl() }}" target="_blank" rel="noopener" class="btn-secondary hidden py-2 text-[13px] sm:inline-flex">
                        Preview
                    </a>

                    <form method="POST" action="{{ route('websites.toggle-publish', $website) }}">
                        @csrf
                        <button type="submit" class="{{ $website->isPublished() ? 'btn-secondary py-2 text-[13px]' : 'btn-gradient py-2 text-[13px]' }}">
                            {{ $website->isPublished() ? 'Unpublish' : 'Publish website' }}
                        </button>
                    </form>
                </div>
            </div>

            <!-- Workflow Quick Bar (Desktop) & Mobile Sub-bar -->
            <div class="flex items-center justify-between gap-3 border-t border-[#D8DDD1] bg-[#F4EBDD] px-4 py-2 text-[12px] sm:px-6">
                <div class="flex items-center gap-4 overflow-x-auto text-[#647166]">
                    <a href="{{ route('websites.verification', $website) }}" class="whitespace-nowrap hover:text-[#243C32]">2. Source Verification</a>
                    <span class="text-[#D8DDD1]">/</span>
                    <a href="{{ route('websites.generate', $website) }}" class="whitespace-nowrap hover:text-[#243C32]">3. AI Generation</a>
                    <span class="text-[#D8DDD1]">/</span>
                    <span class="whitespace-nowrap font-semibold text-[#285447]">4. Website Editor</span>
                </div>

                <div class="flex items-center gap-2 lg:hidden">
                    <span x-show="dirty" x-cloak class="text-[11px] font-medium text-[#94620D]">Unsaved</span>
                    <span x-show="!dirty" class="text-[11px] text-[#647166]">Saved</span>
                </div>
            </div>
        </header>

        <!-- Session / Error Alerts -->
        @if (session('status') || $errors->any())
            <div class="border-b border-[#D8DDD1] bg-white px-4 py-3 sm:px-6">
                @if (session('status'))
                    <p class="text-[13px] font-medium text-[#267152]">{{ session('status') }}</p>
                @endif
                @if ($errors->any())
                    <div class="text-[12px] text-[#B34444]">
                        <p class="font-semibold">Could not save changes:</p>
                        <ul class="mt-1 list-disc pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        @endif

        <div x-show="saveError" x-cloak class="border-b border-[#B34444]/20 bg-[#FCEEEE] px-6 py-2.5 text-[12px] font-medium text-[#B34444]" x-text="saveError"></div>

        <!-- 3-Pane Editor Workspace (Figma 5:42) -->
        <div class="flex flex-1 flex-col lg:flex-row lg:overflow-hidden">
            <!-- LEFT PANE: Website Structure (240px Desktop / Switchable Mobile) -->
            <aside
                :class="mobilePane === 'sections' ? 'flex' : 'hidden lg:flex'"
                class="w-full shrink-0 flex-col justify-between border-r border-[#D8DDD1] bg-white p-5 pb-24 lg:w-[252px] lg:pb-5"
            >
                <div class="space-y-5">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-[14px] font-semibold text-[#243C32]">Website structure</h2>
                        <svg class="h-[17px] w-[17px] text-[#647166]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h12A2.25 2.25 0 0120.25 6v12A2.25 2.25 0 0118 20.25H6A2.25 2.25 0 013.75 18V6zm6.75 0v14.25" />
                        </svg>
                    </div>

                    <div class="flex items-center justify-between rounded-[6px] bg-[#F4EBDD] px-3 py-2 text-[13px] font-medium text-[#243C32]">
                        <span>Home</span>
                        <span class="text-[11px] text-[#647166]">{{ $website->sections->count() }}</span>
                    </div>

                    <div class="space-y-1.5">
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-[#647166]">Sections</p>

                        @if ($website->sections->isEmpty())
                            <div class="rounded-[6px] border border-dashed border-[#D8DDD1] p-4 text-center text-[12px] text-[#647166]">
                                No sections yet. Click <strong>+ Add section</strong> below.
                            </div>
                        @else
                            <div x-ref="sectionList" class="max-h-[420px] space-y-1 overflow-y-auto pr-0.5">
                                @foreach ($website->sections as $idx => $sec)
                                    @php $isActive = $selectedSection && $selectedSection->id === $sec->id; @endphp
                                    <div
                                        data-section-id="{{ $sec->id }}"
                                        draggable="true"
                                        @dragstart="draggedId = {{ $sec->id }}"
                                        @dragover.prevent
                                        @drop.prevent="handleDrop({{ $sec->id }})"
                                        class="group flex items-center gap-2 rounded-[5px] px-2.5 py-2 transition {{ $isActive ? 'bg-[#E0E8D6] text-[#285447]' : 'bg-white text-[#243C32] hover:bg-[#F4EBDD]' }}"
                                    >
                                        <span class="cursor-grab text-[12px] text-[#647166]" title="Drag to reorder">&#8942;&#8942;</span>

                                        <button
                                            type="button"
                                            @click="switchSection('{{ route('websites.editor', ['website' => $website, 'section' => $sec->id]) }}')"
                                            class="min-w-0 flex-1 text-left"
                                        >
                                            <span class="block truncate text-[12px] {{ $isActive ? 'font-semibold text-[#285447]' : 'font-medium text-[#243C32]' }}">
                                                {{ $sec->title }}
                                            </span>
                                            @unless ($sec->is_visible)
                                                <span class="text-[10px] font-medium text-[#94620D]">Hidden</span>
                                            @endunless
                                        </button>

                                        @if ($sec->hasPendingProposal())
                                            <span class="h-2 w-2 shrink-0 rounded-full bg-[#285447]" title="Pending AI proposal"></span>
                                        @endif

                                        <!-- Quick Reorder + Visibility Controls -->
                                        <div class="flex shrink-0 items-center gap-0.5">
                                            <form method="POST" action="{{ route('websites.sections.move', [$website, $sec]) }}">
                                                @csrf
                                                <input type="hidden" name="direction" value="up">
                                                <button type="submit" @disabled($idx === 0) title="Move up" class="rounded p-0.5 text-[10px] text-[#647166] hover:bg-white disabled:opacity-25">&uarr;</button>
                                            </form>
                                            <form method="POST" action="{{ route('websites.sections.move', [$website, $sec]) }}">
                                                @csrf
                                                <input type="hidden" name="direction" value="down">
                                                <button type="submit" @disabled($idx === $website->sections->count() - 1) title="Move down" class="rounded p-0.5 text-[10px] text-[#647166] hover:bg-white disabled:opacity-25">&darr;</button>
                                            </form>
                                            <form method="POST" action="{{ route('websites.sections.visibility', [$website, $sec]) }}">
                                                @csrf
                                                <button type="submit" title="{{ $sec->is_visible ? 'Hide section' : 'Show section' }}" class="rounded p-1 text-[#647166] hover:bg-white hover:text-[#243C32]">
                                                    <svg class="h-3.5 w-3.5 {{ $sec->is_visible ? '' : 'opacity-40' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    </svg>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <button type="button" @click="showLibraryModal = true" class="btn-secondary mt-3 w-full justify-center py-2.5 text-[13px]">
                            + Add section
                        </button>
                    </div>
                </div>

                <!-- Selected Section Quick Actions (Figma 5:474) -->
                <div class="mt-6 space-y-2 border-t border-[#D8DDD1] pt-4">
                    @if ($selectedSection)
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-[#647166]">Selected section</p>

                        <form method="POST" action="{{ route('websites.sections.duplicate', [$website, $selectedSection]) }}">
                            @csrf
                            <button type="submit" class="flex w-full items-center gap-2 rounded-[5px] px-2 py-1.5 text-[12px] font-medium text-[#647166] transition hover:bg-[#F4EBDD] hover:text-[#243C32]">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 01-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 011.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 00-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 01-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 00-3.375-3.375h-1.5a1.125 1.125 0 01-1.125-1.125v-1.5a3.375 3.375 0 00-3.375-3.375H9.75" />
                                </svg>
                                Duplicate section
                            </button>
                        </form>

                        <button type="button" x-show="!confirmDelete" @click="confirmDelete = true" class="flex w-full items-center gap-2 rounded-[5px] px-2 py-1.5 text-[12px] font-medium text-[#B34444] transition hover:bg-[#FCEEEE]">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                            </svg>
                            Delete section
                        </button>

                        <div x-show="confirmDelete" x-cloak class="rounded-[6px] border border-[#B34444]/30 bg-[#FCEEEE] p-2.5">
                            <p class="text-[11px] font-semibold text-[#B34444]">Remove "{{ $selectedSection->title }}"?</p>
                            <div class="mt-2 flex items-center gap-2">
                                <form method="POST" action="{{ route('websites.sections.destroy', [$website, $selectedSection]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-[4px] bg-[#B34444] px-2.5 py-1 text-[11px] font-semibold text-white">Delete</button>
                                </form>
                                <button type="button" @click="confirmDelete = false" class="rounded-[4px] border border-[#D8DDD1] bg-white px-2.5 py-1 text-[11px] font-medium text-[#243C32]">Cancel</button>
                            </div>
                        </div>
                    @endif

                    @if ($trashedSections->isNotEmpty())
                        <div class="pt-2">
                            <p class="mb-1 text-[10px] font-semibold uppercase tracking-wider text-[#647166]">Deleted sections</p>
                            <ul class="space-y-1">
                                @foreach ($trashedSections as $deleted)
                                    <li class="flex items-center justify-between gap-2 rounded-[5px] bg-[#F4EBDD] px-2.5 py-1.5 text-[11px]">
                                        <span class="truncate text-[#243C32]">{{ $deleted->title }}</span>
                                        <form method="POST" action="{{ route('websites.sections.restore', [$website, $deleted->id]) }}">
                                            @csrf
                                            <button type="submit" class="font-semibold text-[#285447] hover:underline">Restore</button>
                                        </form>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <p class="pt-1 text-[11px] leading-[1.45] text-[#647166]">
                        Drag the handles to reorder.<br>Use the eye to show or hide.
                    </p>
                </div>
            </aside>

            <!-- CENTER PANE: Live Website Canvas (Figma 5:486) -->
            <main
                :class="mobilePane === 'canvas' ? 'flex' : 'hidden lg:flex'"
                x-data="{
                    frameWidth: 1140,
                    measure() {
                        if (this.$refs.previewHost) {
                            this.frameWidth = this.$refs.previewHost.clientWidth || 600;
                        }
                    },
                    targetWidth() {
                        if (viewport === 'mobile') return 390;
                        if (viewport === 'tablet') return 768;
                        return 1140;
                    },
                    previewScale() {
                        const tw = this.targetWidth();
                        return this.frameWidth < tw ? Math.max(0.30, (this.frameWidth - 16) / tw) : 1;
                    }
                }"
                x-init="measure(); new ResizeObserver(() => measure()).observe($refs.previewHost)"
                class="min-w-0 flex-1 flex-col gap-4 bg-[#E0E8D6] p-4 pb-24 sm:p-6 lg:pb-6"
            >
                <!-- Canvas Controls -->
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="inline-flex rounded-[6px] border border-[#D8DDD1] bg-white p-1">
                            <button
                                type="button"
                                @click="viewport = 'desktop'"
                                :class="viewport === 'desktop' ? 'bg-[#E0E8D6] text-[#285447]' : 'bg-white text-[#647166] hover:text-[#243C32]'"
                                class="rounded-[4px] p-2 transition"
                                title="Desktop preview"
                            >
                                <svg class="h-[17px] w-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 17.25v1.007a3 3 0 01-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0115 18.257V17.25m6-12V15a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 15V5.25m18 0A2.25 2.25 0 0018.75 3H5.25A2.25 2.25 0 003 5.25m18 0V12a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 12V5.25" />
                                </svg>
                            </button>
                            <button
                                type="button"
                                @click="viewport = 'tablet'"
                                :class="viewport === 'tablet' ? 'bg-[#E0E8D6] text-[#285447]' : 'bg-white text-[#647166] hover:text-[#243C32]'"
                                class="rounded-[4px] p-2 transition"
                                title="Tablet preview"
                            >
                                <svg class="h-[17px] w-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5h3m-6.75 2.25h10.5a2.25 2.25 0 002.25-2.25v-15a2.25 2.25 0 00-2.25-2.25H6.75A2.25 2.25 0 004.5 4.5v15a2.25 2.25 0 002.25 2.25z" />
                                </svg>
                            </button>
                            <button
                                type="button"
                                @click="viewport = 'mobile'"
                                :class="viewport === 'mobile' ? 'bg-[#E0E8D6] text-[#285447]' : 'bg-white text-[#647166] hover:text-[#243C32]'"
                                class="rounded-[4px] p-2 transition"
                                title="Mobile preview"
                            >
                                <svg class="h-[17px] w-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 006 3.75v16.5a2.25 2.25 0 002.25 2.25h7.5A2.25 2.25 0 0018 20.25V3.75a2.25 2.25 0 00-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3" />
                                </svg>
                            </button>
                        </div>

                        <span class="text-[11px] font-medium text-[#647166]" x-text="viewport === 'mobile' ? 'Mobile · 390 px' : (viewport === 'tablet' ? 'Tablet · 768 px' : 'Desktop · 1140 px')"></span>
                    </div>

                    <span class="text-[11px] font-medium text-[#647166]" x-text="Math.round(previewScale() * 100) + '%'"></span>
                </div>

                <!-- Unresolved Facts Banner (Figma 5:504) -->
                @if ($attentionFactsCount > 0)
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-[6px] bg-[#FFF5DF] px-3 py-2.5 text-[12px] text-[#94620D]">
                        <div class="flex items-center gap-2">
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                            </svg>
                            <span class="font-medium">{{ $attentionFactsCount }} unconfirmed {{ Str::plural('fact', $attentionFactsCount) }} excluded from this preview.</span>
                        </div>
                        <a href="{{ route('websites.verification', $website) }}" class="text-[11px] font-semibold hover:underline">Review sources</a>
                    </div>
                @endif

                <!-- Simulated Iframe Preview Frame (Figma 5:510) -->
                <div x-ref="previewHost" class="flex flex-1 justify-center overflow-x-hidden">
                    <div
                        :style="`width: ${Math.round(targetWidth() * previewScale())}px;`"
                        :class="viewport === 'mobile' ? 'rounded-[1.75rem] border-[6px] border-[#243C32] bg-white shadow-xl overflow-hidden' : 'rounded-[4px] border border-[#D8DDD1] bg-white shadow-sm overflow-hidden'"
                        class="flex flex-col transition-all duration-200"
                    >
                        <!-- Preview Address Bar -->
                        <div class="flex items-center justify-between gap-2 border-b border-[#D8DDD1] bg-white px-3 py-2 text-[10px] text-[#647166]">
                            <span class="font-medium">{{ $website->isPublished() ? 'Published' : 'Preview only' }}</span>
                            <span class="truncate">{{ $website->slug }} &middot; Home</span>
                            <a href="{{ $website->publicUrl() }}" target="_blank" rel="noopener" title="Open preview in new tab" class="text-[#647166] hover:text-[#243C32]">&nearr;</a>
                        </div>

                        <div :style="`height: ${viewport === 'mobile' ? 620 : 660}px; overflow: hidden;`">
                            <iframe
                                x-ref="previewFrame"
                                src="{{ route('websites.preview-frame', $website) }}"
                                title="Live Website Preview"
                                :style="`width: ${targetWidth()}px; height: ${Math.round((viewport === 'mobile' ? 620 : 660) / previewScale())}px; transform: scale(${previewScale()}); transform-origin: top left;`"
                                class="block border-0 bg-white"
                            ></iframe>
                        </div>
                    </div>
                </div>

                <!-- Canvas Guidance Footer (Figma 5:554) -->
                <div class="flex items-center justify-between gap-3 text-[11px] text-[#647166]">
                    <span class="inline-flex items-center gap-1.5">
                        <svg class="h-3.5 w-3.5 text-[#267152]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                        Only confirmed business details appear on your website.
                    </span>
                    <span class="hidden sm:inline">{{ $templates[$website->template]['label'] ?? 'Theme' }}</span>
                </div>
            </main>

            <!-- RIGHT PANE: Section Editing Controls & Website Settings (Figma 5:559) -->
            <aside
                :class="mobilePane === 'edit' ? 'flex' : 'hidden lg:flex'"
                class="w-full shrink-0 flex-col border-l border-[#D8DDD1] bg-white p-5 pb-24 lg:w-[360px] lg:overflow-y-auto lg:pb-6"
            >
                <!-- Top Mode Switcher: Selected Section vs Website Settings & SEO -->
                <div class="mb-4 grid grid-cols-2 gap-1 rounded-[6px] bg-[#F4EBDD] p-1">
                    <button
                        type="button"
                        @click="tab = 'section'"
                        :class="tab === 'section' ? 'bg-white text-[#243C32] shadow-sm' : 'text-[#647166] hover:text-[#243C32]'"
                        class="rounded-[4px] py-2 text-[12px] font-medium transition"
                    >
                        Section Settings
                    </button>
                    <button
                        type="button"
                        @click="tab = 'settings'"
                        :class="tab === 'settings' ? 'bg-white text-[#243C32] shadow-sm' : 'text-[#647166] hover:text-[#243C32]'"
                        class="rounded-[4px] py-2 text-[12px] font-medium transition"
                    >
                        Website Settings &amp; SEO
                    </button>
                </div>

                <!-- TAB 1: Selected Section Controls -->
                <div x-show="tab === 'section'" class="space-y-4">
                    @if (! $selectedSection)
                        <x-empty-state
                            title="No section selected"
                            description="Select a section from Website structure or click + Add section to start editing."
                        />
                    @else
                        @if ($selectedSection->hasPendingProposal())
                            @php $proposal = $selectedSection->pending_ai_content; @endphp
                            <div class="rounded-[6px] border border-[#285447] bg-[#E0E8D6]/60 p-3.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] font-semibold uppercase tracking-wider text-[#285447]">AI Proposal Ready</span>
                                    <span class="rounded-[4px] bg-white px-2 py-0.5 text-[10px] font-medium text-[#285447]">Original safe</span>
                                </div>
                                <div class="mt-2.5 space-y-1.5 rounded-[4px] border border-[#D8DDD1] bg-white p-2.5 text-[12px]">
                                    <p><strong>Title:</strong> {{ $proposal['title'] ?? '' }}</p>
                                    @if (! empty($proposal['content']['heading']))
                                        <p><strong>Heading:</strong> {{ $proposal['content']['heading'] }}</p>
                                    @endif
                                    @if (! empty($proposal['content']['subheading']))
                                        <p><strong>Subheading:</strong> {{ $proposal['content']['subheading'] }}</p>
                                    @endif
                                    @if (! empty($proposal['content']['body']))
                                        <p class="whitespace-pre-line"><strong>Body:</strong> {{ $proposal['content']['body'] }}</p>
                                    @endif
                                </div>
                                <div class="mt-3 flex flex-wrap gap-2">
                                    <form method="POST" action="{{ route('websites.sections.proposal.accept', [$website, $selectedSection]) }}">
                                        @csrf
                                        <button type="submit" class="btn-gradient px-3 py-1.5 text-[12px]">Accept AI Proposal</button>
                                    </form>
                                    <form method="POST" action="{{ route('websites.sections.proposal.reject', [$website, $selectedSection]) }}">
                                        @csrf
                                        <button type="submit" class="btn-secondary px-3 py-1.5 text-[12px]">Reject</button>
                                    </form>
                                </div>
                            </div>
                        @endif

                        <!-- Inspector Heading + Content/Design Tabs (Figma 5:560) -->
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <h3 class="text-[15px] font-semibold text-[#243C32]">{{ $selectedSection->title }}</h3>
                                <p class="text-[11px] text-[#647166]">{{ ($sectionLabels[$selectedSection->section_type] ?? $selectedSection->section_type).' • v'.$selectedSection->version }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-1 rounded-[6px] bg-[#F4EBDD] p-1">
                            <button type="button" @click="inspectorTab = 'content'" :class="inspectorTab === 'content' ? 'bg-white text-[#243C32] shadow-sm' : 'text-[#647166]'" class="rounded-[4px] py-1.5 text-[13px] font-medium transition">
                                Content
                            </button>
                            <button type="button" @click="inspectorTab = 'design'" :class="inspectorTab === 'design' ? 'bg-white text-[#243C32] shadow-sm' : 'text-[#647166]'" class="rounded-[4px] py-1.5 text-[13px] font-medium transition">
                                Design
                            </button>
                        </div>

                        @php
                            $c = $selectedSection->content ?? [];
                            $s = is_array($selectedSection->settings) ? $selectedSection->settings : [];
                            $initialItems = is_array($c['items'] ?? null) ? $c['items'] : [];
                        @endphp

                        <form
                            x-ref="sectionForm"
                            method="POST"
                            action="{{ route('websites.sections.update', [$website, $selectedSection]) }}"
                            enctype="multipart/form-data"
                            @input="markDirty()"
                            @change="markDirty()"
                            @submit.prevent="saveSectionAjax()"
                            class="space-y-4"
                        >
                            @csrf
                            @method('PATCH')

                            <!-- Content Group -->
                            <div x-show="inspectorTab === 'content'" class="space-y-3.5">
                                <div>
                                    <label class="block text-[12px] font-medium text-[#243C32]">Section Title <span class="text-[#B34444]">*</span></label>
                                    <input type="text" name="title" value="{{ old('title', $selectedSection->title) }}" required class="mt-1.5 w-full rounded-[6px] border-[#D8DDD1] text-[13px] text-[#243C32] focus:border-[#285447] focus:ring-[#285447]/20">
                                </div>

                                <div>
                                    <label class="block text-[12px] font-medium text-[#243C32]">Heading</label>
                                    <input type="text" name="heading" value="{{ old('heading', $c['heading'] ?? '') }}" class="mt-1.5 w-full rounded-[6px] border-[#D8DDD1] text-[13px] text-[#243C32] focus:border-[#285447] focus:ring-[#285447]/20">
                                </div>

                                <div>
                                    <label class="block text-[12px] font-medium text-[#243C32]">Subheading</label>
                                    <input type="text" name="subheading" value="{{ old('subheading', $c['subheading'] ?? '') }}" class="mt-1.5 w-full rounded-[6px] border-[#D8DDD1] text-[13px] text-[#243C32] focus:border-[#285447] focus:ring-[#285447]/20">
                                </div>

                                <div>
                                    <label class="block text-[12px] font-medium text-[#243C32]">Description / Body</label>
                                    <textarea name="body" rows="4" class="mt-1.5 w-full rounded-[6px] border-[#D8DDD1] text-[13px] text-[#243C32] focus:border-[#285447] focus:ring-[#285447]/20">{{ old('body', $c['body'] ?? '') }}</textarea>
                                </div>

                                <div class="space-y-2 border-t border-[#D8DDD1] pt-3">
                                    <p class="text-[10px] font-semibold uppercase tracking-wider text-[#647166]">Button</p>
                                    <div class="grid gap-2.5 sm:grid-cols-2">
                                        <div>
                                            <label class="block text-[12px] font-medium text-[#243C32]">Button text</label>
                                            <input type="text" name="cta_label" value="{{ old('cta_label', $c['cta_label'] ?? '') }}" class="mt-1 w-full rounded-[6px] border-[#D8DDD1] text-[12px] text-[#243C32]">
                                        </div>
                                        <div>
                                            <label class="block text-[12px] font-medium text-[#243C32]">Link to</label>
                                            <input type="text" name="cta_url" value="{{ old('cta_url', $c['cta_url'] ?? '#contact-section') }}" placeholder="#contact-section" class="mt-1 w-full rounded-[6px] border-[#D8DDD1] text-[12px] text-[#243C32]">
                                        </div>
                                    </div>
                                </div>

                                @if ($selectedSection->section_type === 'video_embed')
                                    <div>
                                        <label class="block text-[12px] font-medium text-[#243C32]">Video Embed URL</label>
                                        <input type="url" name="video_url" value="{{ old('video_url', $s['video_url'] ?? '') }}" placeholder="https://www.youtube.com/watch?v=..." class="mt-1 w-full rounded-[6px] border-[#D8DDD1] text-[12px]">
                                    </div>
                                @endif

                                <!-- Structured Items Editor -->
                                <div x-data="{ items: @js($initialItems) }" class="space-y-2 rounded-[6px] border border-[#D8DDD1] bg-[#F4EBDD] p-3">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[12px] font-semibold text-[#243C32]">Section items</span>
                                        <button type="button" @click="items.push({ title: '', description: '', price: '' }); markDirty()" class="rounded-[4px] border border-[#D8DDD1] bg-white px-2 py-1 text-[11px] font-medium text-[#285447] hover:bg-[#E0E8D6]">+ Add item</button>
                                    </div>
                                    <template x-for="(item, idx) in items" :key="idx">
                                        <div class="space-y-1.5 rounded-[5px] border border-[#D8DDD1] bg-white p-2">
                                            <div class="flex items-center gap-1.5">
                                                <input type="text" :name="`items[${idx}][title]`" x-model="item.title" placeholder="Title" class="min-w-0 flex-1 rounded-[4px] border-[#D8DDD1] text-[12px]">
                                                <input type="text" :name="`items[${idx}][price]`" x-model="item.price" placeholder="Price" class="w-20 rounded-[4px] border-[#D8DDD1] text-[12px]">
                                                <button type="button" @click="items.splice(idx, 1); markDirty()" class="px-1.5 text-sm font-bold text-[#B34444]">&times;</button>
                                            </div>
                                            <input type="text" :name="`items[${idx}][description]`" x-model="item.description" placeholder="Verified description" class="w-full rounded-[4px] border-[#D8DDD1] text-[12px]">
                                        </div>
                                    </template>
                                </div>

                                <!-- Image Selector (Figma 5:593) -->
                                <div class="space-y-2.5 rounded-[6px] border border-[#D8DDD1] bg-[#F4EBDD] p-3">
                                    <p class="text-[12px] font-medium text-[#243C32]">Image</p>
                                    @if (! empty($c['image_url']))
                                        <div x-show="!removeImage" class="flex items-center gap-2.5 rounded-[6px] border border-[#D8DDD1] bg-white p-2">
                                            <img src="{{ $c['image_url'] }}" alt="{{ $selectedSection->title }}" class="h-10 w-10 shrink-0 rounded-[4px] object-cover">
                                            <div class="min-w-0 flex-1">
                                                <p class="truncate text-[12px] font-medium text-[#243C32]">Attached photo</p>
                                                <button type="button" @click="removeImage = true; selectedPhotoId = ''; markDirty()" class="text-[11px] font-medium text-[#B34444] hover:underline">
                                                    Remove from section
                                                </button>
                                            </div>
                                        </div>
                                    @endif
                                    <input type="hidden" name="remove_image" :value="removeImage ? 1 : 0">

                                    @if ($photos->isNotEmpty())
                                        @if ($selectedSection->section_type === 'gallery')
                                            @php $currentGallery = is_array($c['images'] ?? null) ? $c['images'] : []; @endphp
                                            <div class="grid grid-cols-3 gap-2">
                                                @foreach ($photos as $photo)
                                                    <label class="cursor-pointer rounded-[4px] border border-[#D8DDD1] bg-white p-1">
                                                        <input type="checkbox" name="gallery_source_ids[]" value="{{ $photo->id }}" @checked(in_array($photo->publicFileUrl(), $currentGallery, true)) class="mb-1 rounded text-[#285447]">
                                                        <img src="{{ $photo->publicFileUrl() }}" alt="{{ $photo->original_filename ?? $photo->label }}" class="h-12 w-full rounded object-cover">
                                                    </label>
                                                @endforeach
                                            </div>
                                        @else
                                            <select name="image_source_id" x-model="selectedPhotoId" @change="if(selectedPhotoId) removeImage = false" class="w-full rounded-[6px] border-[#D8DDD1] bg-white text-[12px]">
                                                <option value="">Select uploaded photo...</option>
                                                @foreach ($photos as $photo)
                                                    <option value="{{ $photo->id }}">{{ $photo->original_filename ?? $photo->label }}</option>
                                                @endforeach
                                            </select>
                                        @endif
                                    @endif

                                    <input type="url" name="image_url_external" placeholder="Or paste image URL (https://...)" class="w-full rounded-[6px] border-[#D8DDD1] bg-white text-[12px]">
                                    <input type="file" name="image_file" accept=".jpg,.jpeg,.png,.webp" class="block w-full text-[11px] text-[#647166]">
                                </div>
                            </div>

                            <!-- Design Group (Figma 5:605) -->
                            <div x-show="inspectorTab === 'design'" x-cloak class="space-y-3.5">
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[12px] font-medium text-[#243C32]">Background</label>
                                        <select name="background" class="mt-1.5 w-full rounded-[6px] border-[#D8DDD1] text-[12px]">
                                            @foreach ($backgroundOptions as $bKey => $bLabel)
                                                <option value="{{ $bKey }}" @selected(($s['background'] ?? 'default') === $bKey)>{{ $bLabel }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[12px] font-medium text-[#243C32]">Custom color</label>
                                        <div class="mt-1.5 flex items-center gap-2 rounded-[6px] border border-[#D8DDD1] bg-white px-2.5 py-1.5">
                                            <input type="color" name="background_color" value="{{ $s['background_color'] ?? '#FFFFFF' }}" class="h-5 w-5 cursor-pointer rounded border-0 p-0">
                                            <span class="text-[11px] text-[#243C32]">{{ $s['background_color'] ?? '#FFFFFF' }}</span>
                                        </div>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-[12px] font-medium text-[#243C32]">Layout</label>
                                    <select name="layout" class="mt-1.5 w-full rounded-[6px] border-[#D8DDD1] text-[13px]">
                                        @foreach ($layoutOptions as $lKey => $lLabel)
                                            <option value="{{ $lKey }}" @selected(($s['layout'] ?? 'grid') === $lKey)>{{ $lLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-[12px] font-medium text-[#243C32]">Text alignment</label>
                                    <select name="text_align" class="mt-1.5 w-full rounded-[6px] border-[#D8DDD1] text-[13px]">
                                        @foreach (['left' => 'Left', 'center' => 'Center', 'right' => 'Right'] as $aKey => $aLabel)
                                            <option value="{{ $aKey }}" @selected(($s['text_align'] ?? 'left') === $aKey)>{{ $aLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="rounded-[6px] border border-[#D8DDD1] bg-[#F4EBDD] p-3">
                                    <p class="text-[11px] font-semibold text-[#243C32]">Theme preset</p>
                                    <p class="mt-0.5 text-[11px] text-[#647166]">Switch your global site theme in <strong>Website Settings &amp; SEO</strong> or the toolbar above without losing any section content.</p>
                                </div>
                            </div>

                            <label class="inline-flex items-center gap-2 text-[12px] font-medium text-[#243C32]">
                                <input type="checkbox" name="is_visible" value="1" @checked($selectedSection->is_visible) class="rounded border-[#D8DDD1] text-[#285447]">
                                Visible on website
                            </label>

                            <button type="submit" :disabled="saveState === 'saving'" class="btn-gradient w-full justify-center py-2.5 text-[13px]">
                                <span x-text="saveState === 'saving' ? 'Saving Changes...' : 'Save Changes'"></span>
                            </button>
                        </form>

                        <!-- Non-Destructive AI Regeneration (Figma 5:623) -->
                        <form method="POST" action="{{ route('websites.sections.regenerate', [$website, $selectedSection]) }}" @submit="regenerating = true" class="space-y-2 border-t border-[#D8DDD1] pt-4">
                            @csrf
                            <input type="text" name="instruction" placeholder="Optional guidance for AI..." class="w-full rounded-[6px] border-[#D8DDD1] text-[12px]">
                            <button type="submit" @disabled(! $geminiConfigured) :disabled="regenerating" class="btn-secondary w-full justify-center py-2.5 text-[13px] disabled:opacity-50">
                                <span x-text="regenerating ? 'Regenerating...' : '✧ Regenerate section'"></span>
                            </button>
                            <p class="text-[11px] leading-[1.45] text-[#647166]">
                                AI uses your confirmed facts.<br>You can review changes before saving.
                            </p>
                        </form>
                    @endif
                </div>

                <!-- TAB 2: Website Settings & SEO -->
                <div x-show="tab === 'settings'" x-cloak>
                    @php
                        $siteSet = is_array($website->site_settings) ? $website->site_settings : [];
                        $activeTheme = \App\Services\Design\ThemeRegistry::resolveForWebsite($website);
                        $navOverrides = is_array($siteSet['navigation_items'] ?? null) ? $siteSet['navigation_items'] : [];
                    @endphp
                    <form method="POST" action="{{ route('websites.settings.update', $website) }}" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        @method('PATCH')

                        <div>
                            <label class="block text-[12px] font-medium text-[#243C32]">Visual Theme</label>
                            <select name="template" class="mt-1 w-full rounded-[6px] border-[#D8DDD1] text-[12px]">
                                @foreach ($templates as $tKey => $tMeta)
                                    <option value="{{ $tKey }}" @selected($website->template === $tKey)>{{ $tMeta['label'] }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid gap-3 grid-cols-2">
                            <div>
                                <label class="block text-[12px] font-medium text-[#243C32]">Primary Color</label>
                                <input type="color" name="primary_color" value="{{ $activeTheme['primary_color'] }}" class="mt-1 h-9 w-full rounded-[6px] border border-[#D8DDD1] p-0.5">
                            </div>
                            <div>
                                <label class="block text-[12px] font-medium text-[#243C32]">Secondary Color</label>
                                <input type="color" name="secondary_color" value="{{ $activeTheme['secondary_color'] }}" class="mt-1 h-9 w-full rounded-[6px] border border-[#D8DDD1] p-0.5">
                            </div>
                        </div>

                        <div class="grid gap-3 grid-cols-2">
                            <div>
                                <label class="block text-[12px] font-medium text-[#243C32]">Heading Font</label>
                                <select name="heading_font" class="mt-1 w-full rounded-[6px] border-[#D8DDD1] text-[12px]">
                                    @foreach ($fonts as $fKey => $fLabel)
                                        <option value="{{ $fKey }}" @selected($activeTheme['heading_font'] === $fKey)>{{ $fLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[12px] font-medium text-[#243C32]">Body Font</label>
                                <select name="body_font" class="mt-1 w-full rounded-[6px] border-[#D8DDD1] text-[12px]">
                                    @foreach ($fonts as $fKey => $fLabel)
                                        <option value="{{ $fKey }}" @selected($activeTheme['body_font'] === $fKey)>{{ $fLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[12px] font-medium text-[#243C32]">Button Style</label>
                            <select name="button_style" class="mt-1 w-full rounded-[6px] border-[#D8DDD1] text-[12px]">
                                @foreach ($buttonStyles as $bsKey => $bsMeta)
                                    <option value="{{ $bsKey }}" @selected($activeTheme['button_style'] === $bsKey)>{{ $bsMeta['label'] }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-[12px] font-medium text-[#243C32]">Website Title</label>
                            <input type="text" name="website_title" value="{{ $siteSet['website_title'] ?? $website->business_name }}" class="mt-1 w-full rounded-[6px] border-[#D8DDD1] text-[12px]">
                        </div>

                        <div>
                            <label class="block text-[12px] font-medium text-[#243C32]">SEO Meta Title</label>
                            <input type="text" name="seo_meta_title" value="{{ $siteSet['seo_meta_title'] ?? '' }}" placeholder="{{ $website->business_name }} — {{ $website->city }}" class="mt-1 w-full rounded-[6px] border-[#D8DDD1] text-[12px]">
                        </div>

                        <div>
                            <label class="block text-[12px] font-medium text-[#243C32]">SEO Description</label>
                            <textarea name="seo_description" rows="2" class="mt-1 w-full rounded-[6px] border-[#D8DDD1] text-[12px]">{{ $siteSet['seo_description'] ?? '' }}</textarea>
                        </div>

                        <div class="space-y-2 rounded-[6px] border border-[#D8DDD1] bg-[#F4EBDD] p-3">
                            <p class="text-[12px] font-semibold text-[#243C32]">Brand Assets</p>
                            <div>
                                <label class="block text-[11px] font-medium text-[#647166]">Business Logo</label>
                                <input type="file" name="logo_file" accept=".jpg,.jpeg,.png,.webp" class="mt-1 block w-full text-[11px]">
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-[#647166]">Favicon</label>
                                <input type="file" name="favicon_file" accept=".jpg,.jpeg,.png,.webp,.ico" class="mt-1 block w-full text-[11px]">
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-[#647166]">Social Sharing Image (OG)</label>
                                <input type="file" name="og_image_file" accept=".jpg,.jpeg,.png,.webp" class="mt-1 block w-full text-[11px]">
                            </div>
                        </div>

                        <div class="space-y-2 rounded-[6px] border border-[#D8DDD1] bg-[#F4EBDD] p-3">
                            <p class="text-[12px] font-semibold text-[#243C32]">Navigation Configuration</p>
                            <label class="inline-flex items-center gap-2 text-[12px] text-[#243C32]">
                                <input type="checkbox" name="show_category_badge" value="1" @checked($siteSet['show_category_badge'] ?? true) class="rounded border-[#D8DDD1] text-[#285447]">
                                Show category badge in header
                            </label>
                            @foreach ($website->sections->where('is_visible', true)->reject(fn ($s) => in_array($s->section_type, ['announcement_bar', 'header', 'hero', 'footer'], true))->take(5) as $navSec)
                                <div class="flex items-center gap-2">
                                    <span class="w-20 truncate text-[11px] text-[#647166]">{{ $navSec->section_type }}</span>
                                    <input type="text" name="navigation_items[{{ $navSec->id }}]" value="{{ $navOverrides[$navSec->id] ?? $navSec->title }}" class="flex-1 rounded-[4px] border-[#D8DDD1] bg-white px-2 py-1 text-[12px]">
                                </div>
                            @endforeach
                        </div>

                        <button type="submit" class="btn-gradient w-full justify-center py-2.5 text-[13px]">Save Website Settings</button>
                    </form>
                </div>
            </aside>
        </div>

        <!-- Mobile Bottom Segmented Navigation Bar (Figma 5:52) -->
        <nav aria-label="Editor views" class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-3 gap-1.5 border-t border-[#D8DDD1] bg-white p-2 lg:hidden">
            <button
                type="button"
                @click="mobilePane = 'sections'"
                :class="mobilePane === 'sections' ? 'bg-[#E0E8D6] text-[#285447]' : 'text-[#647166]'"
                class="flex flex-col items-center justify-center gap-1 rounded-[6px] py-2 text-[11px] font-medium transition"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h12A2.25 2.25 0 0120.25 6v12A2.25 2.25 0 0118 20.25H6A2.25 2.25 0 013.75 18V6zm6.75 0v14.25" />
                </svg>
                Sections
            </button>
            <button
                type="button"
                @click="mobilePane = 'canvas'"
                :class="mobilePane === 'canvas' ? 'bg-[#E0E8D6] text-[#285447]' : 'text-[#647166]'"
                class="flex flex-col items-center justify-center gap-1 rounded-[6px] py-2 text-[11px] font-medium transition"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                Canvas
            </button>
            <button
                type="button"
                @click="mobilePane = 'edit'"
                :class="mobilePane === 'edit' ? 'bg-[#E0E8D6] text-[#285447]' : 'text-[#647166]'"
                class="flex flex-col items-center justify-center gap-1 rounded-[6px] py-2 text-[11px] font-medium transition"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" />
                </svg>
                Edit section
            </button>
        </nav>

        <!-- Searchable Categorized Section Library Modal -->
        <div
            x-show="showLibraryModal"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#243C32]/50 p-4 backdrop-blur-sm"
        >
            <div @click.outside="showLibraryModal = false" class="flex max-h-[85vh] w-full max-w-3xl flex-col overflow-hidden rounded-[8px] border border-[#D8DDD1] bg-white shadow-2xl">
                <div class="flex items-center justify-between border-b border-[#D8DDD1] px-6 py-4">
                    <div>
                        <h3 class="text-[16px] font-semibold text-[#243C32]">Section Library</h3>
                        <p class="text-[12px] text-[#647166]">Choose a section and either build manually or generate with AI from verified facts.</p>
                    </div>
                    <button type="button" @click="showLibraryModal = false" class="rounded-[6px] p-1.5 text-[#647166] hover:bg-[#F4EBDD] hover:text-[#243C32]">&times;</button>
                </div>

                <div class="border-b border-[#D8DDD1] px-6 py-3">
                    <input type="text" x-model="librarySearch" placeholder="Search sections (e.g., menu, FAQ, gallery, courses, reservation)..." class="w-full rounded-[6px] border-[#D8DDD1] text-[13px] focus:border-[#285447] focus:ring-[#285447]/20">
                </div>

                <div class="flex-1 space-y-5 overflow-y-auto p-6">
                    @foreach ($groupedSections as $groupName => $items)
                        <div>
                            <p class="mb-2.5 text-[11px] font-semibold uppercase tracking-wider text-[#285447]">{{ $groupName }}</p>
                            <div class="grid gap-2.5 sm:grid-cols-2">
                                @foreach ($items as $sKey => $sMeta)
                                    <button
                                        type="button"
                                        x-show="librarySearch === '' || '{{ strtolower($sMeta['label'].' '.$sMeta['desc'].' '.$groupName) }}'.includes(librarySearch.toLowerCase())"
                                        @click="selectedLibraryType = '{{ $sKey }}'; selectedLibraryLabel = '{{ addslashes($sMeta['label']) }}'"
                                        :class="selectedLibraryType === '{{ $sKey }}' ? 'border-[#285447] bg-[#E0E8D6] ring-1 ring-[#285447]' : 'border-[#D8DDD1] hover:border-[#285447]/40'"
                                        class="rounded-[6px] border p-3 text-left transition"
                                    >
                                        <p class="text-[13px] font-semibold text-[#243C32]">{{ $sMeta['label'] }}</p>
                                        <p class="mt-0.5 text-[11px] text-[#647166]">{{ $sMeta['desc'] }}</p>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

                <form method="POST" action="{{ route('websites.sections.store', $website) }}" class="border-t border-[#D8DDD1] bg-[#F4EBDD] px-6 py-4">
                    @csrf
                    <input type="hidden" name="section_type" :value="selectedLibraryType">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-4 text-[12px]">
                            <span class="font-semibold text-[#243C32]" x-text="'Selected: ' + selectedLibraryLabel"></span>
                            <label class="inline-flex items-center gap-1.5 font-medium text-[#243C32]">
                                <input type="radio" name="creation_mode" value="manual" x-model="creationMode" class="text-[#285447]">
                                Build Manually
                            </label>
                            <label class="inline-flex items-center gap-1.5 font-medium text-[#285447]">
                                <input type="radio" name="creation_mode" value="ai" x-model="creationMode" class="text-[#285447]" @disabled(! $geminiConfigured)>
                                Generate with AI
                            </label>
                        </div>

                        <div class="flex items-center gap-2">
                            <input type="text" name="ai_instruction" x-show="creationMode === 'ai'" x-cloak placeholder="Optional AI tone/focus..." class="w-48 rounded-[6px] border-[#D8DDD1] text-[12px]">
                            <button type="submit" class="btn-gradient px-4 py-2 text-[12px]">
                                <span x-text="creationMode === 'ai' ? 'Add & Generate AI Proposal' : 'Add Section'"></span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
