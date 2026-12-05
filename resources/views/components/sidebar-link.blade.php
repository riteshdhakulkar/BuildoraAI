@props(['active' => false, 'href' => '#'])

<a
    href="{{ $href }}"
    @if ($active) aria-current="page" @endif
    {{ $attributes->merge([
        'class' => $active
            ? 'group flex items-center gap-2.5 rounded-[6px] border border-[#D8DDD1] bg-[#E0E8D6] px-2.5 py-2 text-[13px] font-semibold text-[#243C32] transition-colors duration-150'
            : 'group flex items-center gap-2.5 rounded-[6px] border border-transparent px-2.5 py-2 text-[13px] font-medium text-[#647166] transition-colors duration-150 hover:bg-[#F6F2E8] hover:text-[#243C32]',
    ]) }}
>
    @isset($icon)
        <span class="{{ $active ? 'text-[#285447]' : 'text-[#647166] group-hover:text-[#243C32]' }} shrink-0 transition-colors">
            {{ $icon }}
        </span>
    @endisset
    <span class="truncate">{{ $slot }}</span>
</a>
