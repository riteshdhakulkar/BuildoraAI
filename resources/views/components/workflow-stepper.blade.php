@props(['website', 'current'])

@php
    $steps = [
        ['key' => 'create', 'label' => '1. Business & Sources', 'href' => route('websites.create'), 'disabled' => true],
        ['key' => 'verify', 'label' => '2. Source Verification', 'href' => route('websites.verification', $website), 'disabled' => false],
        ['key' => 'generate', 'label' => '3. AI Generation', 'href' => route('websites.generate', $website), 'disabled' => false],
        ['key' => 'editor', 'label' => '4. Website Editor', 'href' => route('websites.editor', $website), 'disabled' => false],
    ];
@endphp

<nav aria-label="Website Creation Steps" class="mb-6 overflow-x-auto">
    <ol class="flex min-w-max items-center gap-1.5 rounded-[8px] border border-[#D8DDD1] bg-[#FFFCF5] p-1.5">
        @foreach ($steps as $step)
            @php
                $isActive = $step['key'] === $current;
            @endphp
            <li class="flex-1">
                @if ($step['disabled'])
                    <span class="flex items-center justify-center rounded-[6px] px-4 py-2 text-xs font-medium text-[#647166]/60">
                        {{ $step['label'] }}
                    </span>
                @else
                    <a
                        href="{{ $step['href'] }}"
                        class="flex items-center justify-center rounded-[6px] px-4 py-2 text-xs font-semibold transition-colors {{ $isActive ? 'bg-[#285447] text-[#FFFCF5]' : 'text-[#647166] hover:bg-[#F6F2E8] hover:text-[#243C32]' }}"
                    >
                        {{ $step['label'] }}
                    </a>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
