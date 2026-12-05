<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center rounded-[6px] border border-[#D8DDD1] bg-[#FFFCF5] px-4 py-2 text-sm font-medium text-[#243C32] transition hover:bg-[#F6F2E8] focus:outline-none focus:ring-2 focus:ring-[#285447] focus:ring-offset-2 disabled:opacity-40']) }}>
    {{ $slot }}
</button>
