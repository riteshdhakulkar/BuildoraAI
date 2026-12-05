@props(['status'])

@php
    $map = [
        'published' => ['label' => 'Published', 'class' => 'bg-[#EAF5EE] text-[#267152]', 'pulse' => false],
        'ready' => ['label' => 'Ready to publish', 'class' => 'bg-[#E0E8D6] text-[#243C32]', 'pulse' => false],
        'generating' => ['label' => 'Generating', 'class' => 'bg-[#E0E8D6] text-[#285447]', 'pulse' => true],
        'verifying' => ['label' => 'Needs verification', 'class' => 'bg-[#FFF5DF] text-[#94620D]', 'pulse' => false],
        'draft' => ['label' => 'Draft', 'class' => 'border border-[#D8DDD1] bg-[#F6F2E8] text-[#647166]', 'pulse' => false],
    ];

    $meta = $map[$status] ?? ['label' => ucfirst((string) $status), 'class' => 'border border-[#D8DDD1] bg-[#F6F2E8] text-[#647166]', 'pulse' => false];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-[6px] px-2.5 py-0.5 text-[11px] font-medium '.$meta['class']]) }}>
    @if ($meta['pulse'])
        <span class="h-1.5 w-1.5 rounded-full bg-current animate-ping"></span>
    @else
        <span class="h-1.5 w-1.5 rounded-full bg-current opacity-75" aria-hidden="true"></span>
    @endif
    {{ $meta['label'] }}
</span>
