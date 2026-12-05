@props([
    'title' => null,
    'subtitle' => null,
    'padding' => 'p-6',
])

<div {{ $attributes->merge(['class' => 'card-surface']) }}>
    @if ($title || isset($actions))
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[#D8DDD1] px-6 py-4">
            <div>
                @if ($title)
                    <h3 class="font-serif text-[20px] font-normal text-[#243C32]">{{ $title }}</h3>
                @endif
                @if ($subtitle)
                    <p class="mt-0.5 text-[13px] text-[#647166]">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex items-center gap-2">
                    {{ $actions }}
                </div>
            @endisset
        </div>
    @endif

    <div class="{{ $padding }}">
        {{ $slot }}
    </div>
</div>
