@props([
    'label',
    'value',
    'hint' => null,
    'accent' => 'pine',
])

<div {{ $attributes->merge(['class' => 'p-5']) }}>
    <div class="flex items-start justify-between gap-2">
        <p class="text-[12px] font-medium text-[#647166]">{{ $label }}</p>
        @isset($icon)
            <span class="shrink-0 text-[#647166]">
                {{ $icon }}
            </span>
        @endisset
    </div>
    <p class="mt-2 font-serif text-[32px] font-normal leading-[1.15] tracking-tight tabular-nums text-[#243C32]">{{ $value }}</p>
    @if ($hint)
        <p class="mt-1.5 text-[11px] text-[#647166]">{{ $hint }}</p>
    @endif
</div>
