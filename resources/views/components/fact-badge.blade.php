@props(['status'])

@php
    $map = [
        'verified' => ['label' => 'Verified', 'class' => 'bg-[#EAF5EE] text-[#267152] ring-[#267152]/20'],
        'extracted' => ['label' => 'Verified', 'class' => 'bg-[#EAF5EE] text-[#267152] ring-[#267152]/20'],
        'unverified' => ['label' => 'Needs Confirmation', 'class' => 'bg-[#FFF5DF] text-[#94620D] ring-[#94620D]/20'],
        'pending' => ['label' => 'Needs Confirmation', 'class' => 'bg-[#FFF5DF] text-[#94620D] ring-[#94620D]/20'],
        'conflicting' => ['label' => 'Conflicting', 'class' => 'bg-[#FCEEEE] text-[#B34444] ring-[#B34444]/20'],
        'inaccessible' => ['label' => 'Inaccessible', 'class' => 'bg-[#FFF5DF] text-[#94620D] ring-[#94620D]/25'],
        'url_pending' => ['label' => 'Inaccessible', 'class' => 'bg-[#FFF5DF] text-[#94620D] ring-[#94620D]/25'],
        'failed' => ['label' => 'Failed', 'class' => 'bg-[#FCEEEE] text-[#B34444] ring-[#B34444]/25'],
        'missing' => ['label' => 'Missing Info', 'class' => 'bg-[#F6F2E8] text-[#647166] ring-[#D8DDD1]'],
        'confirmed' => ['label' => 'Verified', 'class' => 'bg-[#EAF5EE] text-[#267152] ring-[#267152]/20'],
        'rejected' => ['label' => 'Dismissed', 'class' => 'bg-[#F6F2E8] text-[#647166] ring-[#D8DDD1]'],
    ];

    $meta = $map[$status] ?? ['label' => ucfirst((string) $status), 'class' => 'bg-[#F6F2E8] text-[#647166] ring-[#D8DDD1]'];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-[6px] px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset '.$meta['class']]) }}>
    {{ $meta['label'] }}
</span>
