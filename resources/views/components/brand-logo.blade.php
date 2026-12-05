@props([
    'dark' => false,
    'showTagline' => false,
])

<div {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <span class="flex h-9 w-9 shrink-0 items-center justify-center {{ $dark ? 'rounded-[7px] bg-[#FFFCF5] p-1' : '' }}">
        <img
            src="{{ asset('images/buildora-logo.png') }}"
            alt="Buildora AI logo"
            class="h-full w-full object-contain"
        >
    </span>
    <div class="leading-tight">
        <div class="flex items-center">
            <span class="text-[20px] font-semibold tracking-tight {{ $dark ? 'text-white' : 'text-[#243C32]' }}">
                Buildora
            </span>
        </div>
        @if ($showTagline)
            <p class="mt-0.5 text-[11px] {{ $dark ? 'text-[#E0E8D6]' : 'text-[#647166]' }}">
                Your Business. Your Website. Built by AI.
            </p>
        @endif
    </div>
</div>
