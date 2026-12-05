@props(['value'])

<label {{ $attributes->merge(['class' => 'block font-medium text-sm text-[#243C32]']) }}>
    {{ $value ?? $slot }}
</label>
