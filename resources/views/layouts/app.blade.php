@props([
    'title' => null,
    'containerClass' => 'max-w-6xl',
    'editorShell' => false,
])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($title) ? $title.' — Buildora AI' : config('app.name', 'Buildora AI') }}</title>
        <link rel="icon" type="image/png" href="{{ asset('images/buildora-logo.png') }}">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700|newsreader:400,400i,500&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-[#F6F2E8] font-sans text-[#243C32] antialiased">
        @if ($editorShell)
            <div class="min-h-screen bg-[#F6F2E8]">
                {{ $slot }}
            </div>
        @else
            <div x-data="{ sidebarOpen: false }" class="min-h-screen bg-[#F6F2E8]">
                <!-- Mobile Sidebar Backdrop & Drawer -->
                <div
                    x-show="sidebarOpen"
                    x-cloak
                    x-transition:enter="transition-opacity ease-linear duration-200"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="transition-opacity ease-linear duration-150"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    @click="sidebarOpen = false"
                    class="fixed inset-0 z-40 bg-[#243C32]/30 backdrop-blur-sm lg:hidden"
                ></div>

                <aside
                    x-show="sidebarOpen"
                    x-cloak
                    x-transition:enter="transition ease-out duration-200 transform"
                    x-transition:enter-start="-translate-x-full"
                    x-transition:enter-end="translate-x-0"
                    x-transition:leave="transition ease-in duration-150 transform"
                    x-transition:leave-start="translate-x-0"
                    x-transition:leave-end="-translate-x-full"
                    class="fixed inset-y-0 left-0 z-50 w-60 lg:hidden"
                >
                    @include('layouts.sidebar-content')
                </aside>

                <!-- Desktop Fixed Sidebar -->
                <aside class="fixed inset-y-0 left-0 z-30 hidden w-60 lg:block">
                    @include('layouts.sidebar-content')
                </aside>

                <!-- Main Workspace Column -->
                <div class="flex min-h-screen flex-col bg-[#F6F2E8] lg:pl-60">
                    <!-- Top Application Bar matching Landing Header -->
                    <header class="sticky top-0 z-20 border-b border-[#D8DDD1]/80 bg-[#F6F2E8]/95 backdrop-blur-md">
                        <div class="flex h-16 items-center justify-between gap-4 px-4 sm:px-8">
                            <div class="flex min-w-0 items-center gap-3">
                                <button
                                    type="button"
                                    @click="sidebarOpen = true"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-[6px] border border-[#D8DDD1] bg-[#FFFCF5] text-[#243C32] hover:bg-[#E0E8D6]/50 lg:hidden"
                                    aria-label="Open navigation"
                                >
                                    <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                                    </svg>
                                </button>

                                <div class="flex min-w-0 items-center gap-2.5">
                                    @isset($header)
                                        {{ $header }}
                                    @else
                                        <span class="text-[13px] font-medium text-[#647166]">Dashboard</span>
                                    @endisset
                                </div>
                            </div>

                            <div class="flex shrink-0 items-center gap-3">
                                @isset($headerActions)
                                    {{ $headerActions }}
                                @else
                                    <a href="{{ route('home') }}" class="hidden rounded-[6px] px-2.5 py-1.5 text-[13px] font-medium text-[#647166] transition hover:text-[#243C32] sm:inline-block">
                                        Public Home
                                    </a>
                                    <a href="{{ route('websites.create') }}" class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-[6px] bg-[#285447] px-3.5 py-2 text-[13px] font-medium text-[#FFFCF5] transition hover:bg-[#1E4237]">
                                        <span>+ New Website</span>
                                    </a>
                                @endisset
                            </div>
                        </div>
                    </header>

                    <!-- Alerts & Page Content -->
                    <main class="flex-1">
                        <div class="mx-auto w-full {{ $containerClass }} px-4 py-8 sm:px-8">
                            @if (session('status'))
                                <div class="mb-6 flex items-start gap-3 rounded-[6px] border border-[#267152]/20 bg-[#EAF5EE] px-4 py-3 text-sm text-[#267152]">
                                    <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <p>{{ session('status') }}</p>
                                </div>
                            @endif

                            @if (session('warning'))
                                <div class="mb-6 flex items-start gap-3 rounded-[6px] border border-[#94620D]/20 bg-[#FFF5DF] px-4 py-3 text-sm text-[#94620D]">
                                    <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                                    </svg>
                                    <p>{{ session('warning') }}</p>
                                </div>
                            @endif

                            @if (session('error'))
                                <div class="mb-6 flex items-start gap-3 rounded-[6px] border border-[#B34444]/20 bg-[#FCEEEE] px-4 py-3 text-sm text-[#B34444]">
                                    <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                                    </svg>
                                    <p>{{ session('error') }}</p>
                                </div>
                            @endif

                            {{ $slot }}
                        </div>
                    </main>
                </div>
            </div>
        @endif
    </body>
</html>
