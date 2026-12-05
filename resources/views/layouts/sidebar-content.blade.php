@php
    $user = Auth::user();
    $initials = collect(preg_split('/\s+/', trim((string) ($user?->name ?? 'BA'))))
        ->filter()
        ->take(2)
        ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
    $initials = $initials !== '' ? $initials : 'BA';
@endphp

<div class="flex h-full flex-col justify-between border-r border-[#D8DDD1] bg-[#FFFCF5] text-[#243C32]">
    <div class="flex flex-col gap-6 p-4">
        <!-- Brand Mark matching Landing Page -->
        <div class="flex items-center justify-between px-1 pt-1">
            <a href="{{ route('dashboard') }}" class="focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#285447] rounded-[6px]">
                <x-brand-logo />
            </a>

            <button
                type="button"
                @click="sidebarOpen = false"
                aria-label="Close navigation"
                class="inline-flex h-7 w-7 items-center justify-center rounded-[6px] text-[#647166] hover:bg-[#F6F2E8] hover:text-[#243C32] lg:hidden"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- Primary CTA -->
        <div>
            <a href="{{ route('websites.create') }}" class="inline-flex w-full items-center justify-center gap-2 rounded-[6px] bg-[#285447] px-4 py-2.5 text-[13px] font-medium text-[#FFFCF5] transition hover:bg-[#1E4237]">
                <span aria-hidden="true">+</span>
                <span>Create website</span>
            </a>
        </div>

        <!-- Primary Navigation -->
        <nav aria-label="Workspace navigation" class="flex flex-col gap-5">
            <div class="flex flex-col gap-1">
                <span class="px-2.5 pb-1 text-[10px] font-semibold uppercase tracking-[0.08em] text-[#647166]">Workspace</span>

                <x-sidebar-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                    <x-slot:icon>
                        <svg class="h-[17px] w-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
                        </svg>
                    </x-slot:icon>
                    Dashboard
                </x-sidebar-link>

                <x-sidebar-link :href="route('websites.create')" :active="request()->routeIs('websites.create', 'websites.verification', 'websites.generate', 'websites.editor')">
                    <x-slot:icon>
                        <svg class="h-[17px] w-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                    </x-slot:icon>
                    Create Website
                </x-sidebar-link>

                <x-sidebar-link :href="route('websites.published')" :active="request()->routeIs('websites.published')">
                    <x-slot:icon>
                        <svg class="h-[17px] w-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 008.716-6.747M12 21a9.004 9.004 0 01-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 017.843 4.582M12 3a8.997 8.997 0 00-7.843 4.582m15.686 0A11.953 11.953 0 0112 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0121 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0112 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 013 12c0-1.605.42-3.113 1.157-4.418" />
                        </svg>
                    </x-slot:icon>
                    Published Websites
                </x-sidebar-link>
            </div>

            <div class="flex flex-col gap-1">
                <span class="px-2.5 pb-1 text-[10px] font-semibold uppercase tracking-[0.08em] text-[#647166]">Account</span>

                <x-sidebar-link :href="route('profile.edit')" :active="request()->routeIs('profile.edit')">
                    <x-slot:icon>
                        <svg class="h-[17px] w-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                        </svg>
                    </x-slot:icon>
                    Profile Settings
                </x-sidebar-link>
            </div>
        </nav>
    </div>

    <!-- Bottom Guarantee Note & User Row -->
    <div class="flex flex-col gap-4 border-t border-[#D8DDD1] p-4">
        <div class="rounded-[6px] bg-[#E0E8D6]/70 px-3 py-2.5">
            <div class="flex items-center gap-1.5 text-[11px] font-semibold text-[#285447]">
                <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                </svg>
                <span>Fact-first, by design</span>
            </div>
            <p class="mt-1 text-[11px] leading-[1.45] text-[#647166]">
                Never invents business details. Missing info asks you first.
            </p>
        </div>

        <div class="flex items-center justify-between gap-2 px-1">
            <div class="flex min-w-0 items-center gap-2.5">
                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#285447] text-[11px] font-semibold text-[#FFFCF5]">
                    {{ $initials }}
                </span>
                <div class="flex min-w-0 flex-col">
                    <span class="truncate text-[13px] font-medium text-[#243C32]">{{ $user?->name }}</span>
                    <span class="truncate text-[11px] text-[#647166]">{{ $user?->email }}</span>
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                @csrf
                <button
                    type="submit"
                    title="Sign out"
                    aria-label="Sign out"
                    class="inline-flex h-7 w-7 items-center justify-center rounded-[6px] text-[#647166] transition-colors hover:bg-[#F6F2E8] hover:text-[#243C32]"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                    </svg>
                </button>
            </form>
        </div>
    </div>
</div>
