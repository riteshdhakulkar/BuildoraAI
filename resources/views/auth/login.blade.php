<x-guest-layout :split="true" title="Sign In">
    <div class="grid min-h-screen grid-cols-1 bg-[#F6F2E8] lg:grid-cols-12">
        <!-- Left Column: Editorial Sign In matching Public Landing -->
        <main class="flex flex-col justify-between px-6 py-8 sm:px-12 sm:py-10 lg:col-span-6 lg:px-16">
            <!-- Top Header matching Public Nav -->
            <header class="flex items-center justify-between gap-4">
                <a href="{{ route('home') }}" class="rounded-[6px] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#285447]">
                    <x-brand-logo />
                </a>
                <a href="{{ route('home') }}" class="text-[13px] font-medium text-[#647166] transition hover:text-[#243C32]">
                    &larr; Back to Home
                </a>
            </header>

            <!-- Centered Form Card -->
            <div class="mx-auto my-10 flex w-full max-w-md flex-col gap-6 rounded-[10px] border border-[#D8DDD1] bg-[#FFFCF5] p-7 shadow-[0px_12px_32px_0px_rgba(33,56,43,0.06)] sm:p-8">
                <!-- Auth Mode Switcher -->
                <div class="grid grid-cols-2 rounded-[6px] border border-[#D8DDD1] bg-[#F6F2E8] p-1">
                    <span class="rounded-[4px] bg-[#285447] py-1.5 text-center text-[13px] font-medium text-[#FFFCF5]">Sign In</span>
                    <a href="{{ route('register') }}" class="rounded-[4px] py-1.5 text-center text-[13px] font-medium text-[#647166] transition hover:text-[#243C32]">Sign Up</a>
                </div>

                <div class="flex flex-col gap-1.5">
                    <span class="text-[11px] font-semibold uppercase tracking-[0.08em] text-[#285447]">Welcome back</span>
                    <h1 class="font-serif text-[34px] font-normal leading-[1.1] tracking-[-0.02em] text-[#243C32]">
                        <span class="sr-only">Sign in to Buildora AI</span>
                        <span aria-hidden="true">Sign in to <span class="italic text-[#A9533A]">Buildora AI</span></span>
                    </h1>
                    <p class="mt-0.5 text-[14px] leading-[1.5] text-[#647166]">
                        Access your verified websites, fact checks, and live editor.
                    </p>
                </div>

                <x-auth-session-status :status="session('status')" />

                <form method="POST" action="{{ route('login') }}" x-data="{ showPassword: false }" class="flex flex-col gap-4">
                    @csrf

                    <!-- Email -->
                    <div class="flex flex-col gap-1.5">
                        <label for="email" class="text-[13px] font-medium text-[#243C32]">Email</label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            required
                            autofocus
                            autocomplete="username"
                            placeholder="you@yourbusiness.com"
                            class="w-full rounded-[6px] border border-[#D8DDD1] bg-white px-3.5 py-2.5 text-[14px] text-[#243C32] placeholder:text-[#647166]/60 focus:border-[#285447] focus:outline-none focus:ring-1 focus:ring-[#285447]"
                        >
                        <x-input-error :messages="$errors->get('email')" class="mt-0.5" />
                    </div>

                    <!-- Password -->
                    <div class="flex flex-col gap-1.5">
                        <label for="password" class="text-[13px] font-medium text-[#243C32]">Password</label>
                        <div class="relative flex items-center">
                            <input
                                id="password"
                                :type="showPassword ? 'text' : 'password'"
                                name="password"
                                required
                                autocomplete="current-password"
                                placeholder="Enter your password"
                                class="w-full rounded-[6px] border border-[#D8DDD1] bg-white py-2.5 pl-3.5 pr-10 text-[14px] text-[#243C32] placeholder:text-[#647166]/60 focus:border-[#285447] focus:outline-none focus:ring-1 focus:ring-[#285447]"
                            >
                            <button
                                type="button"
                                @click="showPassword = !showPassword"
                                :aria-label="showPassword ? 'Hide password' : 'Show password'"
                                class="absolute right-2.5 inline-flex h-7 w-7 items-center justify-center rounded text-[#647166] transition hover:text-[#243C32]"
                            >
                                <svg x-show="!showPassword" class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <svg x-show="showPassword" x-cloak class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                                </svg>
                            </button>
                        </div>
                        <x-input-error :messages="$errors->get('password')" class="mt-0.5" />
                    </div>

                    <!-- Remember & Forgot -->
                    <div class="flex items-center justify-between gap-3 pt-1">
                        <label for="remember_me" class="inline-flex cursor-pointer items-center gap-2">
                            <input
                                id="remember_me"
                                type="checkbox"
                                name="remember"
                                class="h-4 w-4 rounded-sm border-[#D8DDD1] text-[#285447] focus:ring-[#285447]"
                            >
                            <span class="text-[13px] text-[#647166]">Remember me</span>
                        </label>

                        @if (Route::has('password.request'))
                            <a href="{{ route('password.request') }}" class="text-[13px] font-medium text-[#285447] underline underline-offset-4 hover:text-[#1E4237]">
                                Forgot your password?
                            </a>
                        @endif
                    </div>

                    <!-- Submit -->
                    <button
                        type="submit"
                        class="mt-1 inline-flex w-full items-center justify-center gap-2 rounded-[6px] bg-[#285447] px-5 py-3 text-[14px] font-medium text-[#FFFCF5] transition hover:bg-[#1E4237] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#285447] focus-visible:ring-offset-2"
                    >
                        Sign In &rarr;
                    </button>
                </form>

                <div class="border-t border-[#D8DDD1] pt-4 text-center">
                    <p class="text-[13px] text-[#647166]">
                        Don&rsquo;t have an account?
                        <a href="{{ route('register') }}" class="ml-1 font-semibold text-[#285447] underline-offset-4 hover:underline">Sign Up</a>
                    </p>
                </div>
            </div>

            <!-- Footer -->
            <footer class="flex flex-wrap items-center justify-between gap-4 text-[12px] text-[#647166]">
                <span>Your Business. Your Website. Built by AI.</span>
                <span>No invented facts &middot; You stay in control</span>
            </footer>
        </main>

        <!-- Right Column: Exact Public Page Saffron Showcase + Verified Proof -->
        <aside aria-label="Verified website preview" class="hidden flex-col justify-between gap-8 border-l border-[#D8DDD1] bg-gradient-to-b from-[#F6F2E8] to-[#E0E8D6] p-12 lg:col-span-6 lg:flex">
            <div class="flex items-center justify-between text-[11px] text-[#285447]">
                <span class="font-semibold uppercase tracking-[0.08em]">From your business. For your business.</span>
                <span class="rounded-[4px] bg-[#FFFCF5] px-2.5 py-1 font-medium text-[#243C32] border border-[#D8DDD1]">Sample</span>
            </div>

            <!-- Exact Public Page Saffron Card + Green Confirmed Card -->
            <div class="my-auto flex flex-col gap-5">
                <div class="overflow-hidden rounded-[6px] border border-[#D8DDD1] bg-[#FBF7EF] text-[#743F2E] shadow-[0px_12px_32px_0px_rgba(33,56,43,0.06)]">
                    <div class="flex items-center justify-between px-5 py-4">
                        <span class="text-xl font-bold tracking-tight">saffron</span>
                        <span class="text-[10px] font-medium tracking-wide">Our story &nbsp;&nbsp; Menu &nbsp;&nbsp; Visit us</span>
                    </div>

                    <div class="grid items-stretch bg-[#F4EBDD] sm:grid-cols-12">
                        <div class="flex flex-col justify-center gap-3 p-6 sm:col-span-6">
                            <span class="text-[9px] font-semibold uppercase tracking-wider">Your neighbourhood bakery</span>
                            <h2 class="text-[28px] font-semibold leading-[1.1]">
                                Good mornings,<br>baked daily.
                            </h2>
                            <p class="text-[12px] leading-[1.5] opacity-90">
                                Slow-fermented breads, buttery pastries and a little everyday joy. Made fresh in Nagpur.
                            </p>
                            <div class="pt-1">
                                <span class="inline-block rounded-[4px] bg-[#743F2E] px-3 py-2 text-[10px] font-medium text-[#FBF7EF]">
                                    Explore our menu
                                </span>
                            </div>
                        </div>
                        <div class="sm:col-span-6">
                            <img src="{{ asset('images/figma/saffron-bakery.png') }}" alt="Saffron Bakery morning bake showcase" class="h-64 w-full object-cover">
                        </div>
                    </div>
                </div>

                <!-- Deep Forest Verified Fact Proof Card matching Landing Page -->
                <div class="flex items-center justify-between gap-4 rounded-[6px] bg-[#285447] p-6 text-[#FFFCF5]">
                    <div class="flex items-center gap-3.5">
                        <svg class="h-7 w-7 shrink-0 text-[#E0E8D6]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <div>
                            <p class="text-[18px] font-semibold leading-snug">Business name &middot; Confirmed</p>
                            <p class="mt-0.5 text-[12px] text-[#E0E8D6]">PriceList_2026.pdf &middot; Page 1</p>
                        </div>
                    </div>
                    <span class="inline-flex shrink-0 rounded-[6px] bg-[#EAF5EE] px-2.5 py-1 text-[12px] font-medium text-[#267152]">
                        Verified
                    </span>
                </div>
            </div>

            <p class="text-[13px] text-[#243C32]/80">
                Every published site connects every price, hour, and address back to your verified sources.
            </p>
        </aside>
    </div>
</x-guest-layout>
