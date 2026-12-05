@props([
    'split' => false,
    'title' => null,
])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($title) ? $title.' — Buildora AI' : config('app.name', 'Buildora AI') }}</title>
        <link rel="icon" type="image/png" href="{{ asset('images/buildora-logo.png') }}">

        <!-- Fonts matching Landing Page -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700|newsreader:400,400i,500&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-[#F6F2E8] font-sans text-[#243C32] antialiased">
        @if ($split)
            {{ $slot }}
        @else
            <div class="relative flex min-h-screen flex-col items-center justify-center bg-gradient-to-b from-[#F6F2E8] to-[#E0E8D6] px-4 py-10">
                <div class="mb-8 text-center">
                    <a href="{{ route('home') }}" class="inline-flex justify-center">
                        <x-brand-logo :showTagline="true" />
                    </a>
                </div>

                <div class="w-full max-w-md rounded-[10px] border border-[#D8DDD1] bg-[#FFFCF5] p-7 shadow-[0px_12px_32px_0px_rgba(33,56,43,0.06)]">
                    {{ $slot }}
                </div>

                <p class="mt-6 text-center text-xs text-[#647166]">
                    Powered by verified business data &mdash; zero invented facts.
                </p>
            </div>
        @endif
    </body>
</html>
