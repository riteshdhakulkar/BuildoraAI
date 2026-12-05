@props([
    'name',
    'label',
    'hint',
    'accept' => '',
    'allowedExtensions' => [],
    'maxMb' => 10,
])

<div
    x-data="{
        dragging: false,
        files: [],
        localError: '',
        allowed: @js($allowedExtensions),
        maxBytes: {{ (int) round((float) $maxMb * 1024 * 1024) }},
        syncInput() {
            const dt = new DataTransfer();
            this.files.forEach(item => dt.items.add(item.raw));
            this.$refs.input.files = dt.files;
        },
        addFiles(fileList) {
            this.localError = '';
            const errors = [];
            Array.from(fileList).forEach(file => {
                const ext = (file.name.split('.').pop() || '').toLowerCase();
                if (this.allowed.length > 0 && !this.allowed.includes(ext)) {
                    errors.push(file.name + ': unsupported format (.' + ext + ').');
                    return;
                }
                if (file.size > this.maxBytes) {
                    errors.push(file.name + ': exceeds {{ (float) $maxMb }} MB limit.');
                    return;
                }
                const duplicate = this.files.some(f => f.name === file.name && f.sizeBytes === file.size);
                if (!duplicate) {
                    this.files.push({
                        key: file.name + '-' + file.size + '-' + Date.now() + '-' + Math.random(),
                        name: file.name,
                        ext: ext.toUpperCase(),
                        sizeBytes: file.size,
                        sizeLabel: file.size >= 1048576
                            ? (file.size / 1048576).toFixed(2) + ' MB'
                            : Math.max(1, Math.round(file.size / 1024)) + ' KB',
                        raw: file
                    });
                }
            });
            if (errors.length > 0) {
                this.localError = errors.join(' ');
            }
            this.syncInput();
        },
        removeFile(index) {
            this.files.splice(index, 1);
            this.localError = '';
            this.syncInput();
        },
        handleDrop(event) {
            this.dragging = false;
            this.addFiles(event.dataTransfer.files);
        }
    }"
    class="space-y-2.5"
>
    <div class="flex items-center justify-between">
        <label class="block text-sm font-medium text-[#243C32]">{{ $label }}</label>
        <span x-show="files.length > 0" x-cloak class="rounded-[4px] bg-[#E0E8D6] px-2 py-0.5 text-[11px] font-semibold text-[#285447]" x-text="files.length + ' selected'"></span>
    </div>

    <div
        @dragover.prevent="dragging = true"
        @dragleave.prevent="dragging = false"
        @drop.prevent="handleDrop($event)"
        @click="$refs.input.click()"
        :class="dragging ? 'border-[#285447] bg-[#E0E8D6]/50 ring-2 ring-[#285447]/20' : 'border-[#D8DDD1] bg-[#F6F2E8]/70 hover:border-[#285447] hover:bg-[#FFFCF5]'"
        class="cursor-pointer rounded-[8px] border-2 border-dashed p-5 text-center transition-all duration-200"
    >
        <input
            x-ref="input"
            type="file"
            name="{{ $name }}"
            multiple
            accept="{{ $accept }}"
            class="hidden"
            @change="addFiles($event.target.files)"
        >
        <div class="mx-auto flex h-10 w-10 items-center justify-center rounded-[6px] border border-[#D8DDD1] bg-[#FFFCF5] text-[#285447] shadow-sm">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
            </svg>
        </div>
        <p class="mt-2.5 text-sm font-medium text-[#243C32]">
            Drag &amp; drop files here, or <span class="text-[#285447] underline decoration-[#285447]/40 underline-offset-2">browse</span>
        </p>
        <p class="mt-1 text-xs text-[#647166]">{{ $hint }}</p>
    </div>

    <p x-show="localError" x-cloak x-text="localError" class="rounded-[6px] border border-[#B34444]/30 bg-[#FCEEEE] px-3 py-2 text-xs font-medium text-[#B34444]"></p>

    <template x-if="files.length > 0">
        <ul class="divide-y divide-[#D8DDD1] rounded-[6px] border border-[#D8DDD1] bg-[#FFFCF5]">
            <template x-for="(file, index) in files" :key="file.key">
                <li class="flex items-center justify-between gap-2 px-3.5 py-2 text-xs">
                    <div class="flex min-w-0 items-center gap-2">
                        <span class="shrink-0 rounded bg-[#E0E8D6] px-1.5 py-0.5 text-[10px] font-semibold text-[#285447]" x-text="file.ext"></span>
                        <span class="truncate font-medium text-[#243C32]" x-text="file.name"></span>
                    </div>
                    <div class="flex shrink-0 items-center gap-2.5">
                        <span class="text-[#647166]" x-text="file.sizeLabel"></span>
                        <button
                            type="button"
                            @click.stop="removeFile(index)"
                            class="rounded p-1 text-[#647166] transition hover:bg-[#FCEEEE] hover:text-[#B34444]"
                            title="Remove file"
                        >
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </li>
            </template>
        </ul>
    </template>
</div>
