@props([
    'title',
    'description',
    'actionLabel' => null,
    'actionHref' => null,
])

<div {{ $attributes->merge(['class' => 'card-surface flex flex-col items-start px-6 py-8 text-left']) }}>
    <h3 class="font-serif text-[24px] font-normal text-[#243C32]">{{ $title }}</h3>
    <p class="mt-1.5 max-w-lg text-[14px] leading-[1.5] text-[#647166]">{{ $description }}</p>
    @if ($actionLabel && $actionHref)
        <a href="{{ $actionHref }}" class="btn-gradient mt-5">
            {{ $actionLabel }}
        </a>
    @endif
</div>
