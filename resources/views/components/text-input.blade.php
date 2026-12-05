@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'rounded-[6px] border-[#D8DDD1] bg-white text-sm text-[#243C32] placeholder:text-[#647166]/60 focus:border-[#285447] focus:ring-[#285447]']) }}>
