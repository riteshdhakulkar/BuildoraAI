<x-guest-layout :split="true" title="Create Account">
    <div class="grid min-h-screen grid-cols-1 bg-[#F6F2E8] lg:grid-cols-12">
        <!-- Left Column: Editorial Sign Up matching Public Landing -->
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
            <div class="mx-auto my-8 flex w-full max-w-md flex-col gap-5 rounded-[10px] border border-[#D8DDD1] bg-[#FFFCF5] p-7 shadow-[0px_12px_32px_0px_rgba(33,56,43,0.06)] sm:p-8">
                <!-- Auth Mode Switcher -->
                <div class="grid grid-cols-2 rounded-[6px] border border-[#D8DDD1] bg-[#F6F2E8] p-1">
                    <a href="{{ route('login') }}" class="rounded-[4px] py-1.5 text-center text-[13px] font-medium text-[#647166] transition hover:text-[#243C32]">Sign In</a>
                    <span class="rounded-[4px] bg-[#285447] py-1.5 text-center text-[13px] font-medium text-[#FFFCF5]">Sign Up</span>
                </div>

                <div class="flex flex-col gap-1.5">
                    <span class="text-[11px] font-semibold uppercase tracking-[0.08em] text-[#285447]">Get started</span>
                    <h1 class="font-serif text-[34px] font-normal leading-[1.1] tracking-[-0.02em] text-[#243C32]">
                        <span class="sr-only">Create your Buildora AI account</span>
                        <span aria-hidden="true">Create your <span class="italic text-[#A9533A]">website workspace</span></span>
                    </h1>
                    <p class="mt-0.5 text-[14px] leading-[1.5] text-[#647166]">
                        Turn your verified business info into a ready-to-publish website.
                    </p>
                </div>

                <form method="POST" action="{{ route('register') }}" x-data="{ submitting: false, showPassword: false }" @submit="submitting = true" class="flex flex-col gap-4">
                    @csrf

                    <!-- Full Name -->
                    <div class="flex flex-col gap-1.5">
                        <label for="name" class="text-[13px] font-medium text-[#243C32]">Full Name</label>
                        <input
                            id="name"
                            type="text"
                            name="name"
                            value="{{ old('name') }}"
                            required
                            autofocus
                            autocomplete="name"
                            placeholder="Maya Sharma"
                            class="w-full rounded-[6px] border border-[#D8DDD1] bg-white px-3.5 py-2.5 text-[14px] text-[#243C32] placeholder:text-[#647166]/60 focus:border-[#285447] focus:outline-none focus:ring-1 focus:ring-[#285447]"
                        >
                        <x-input-error :messages="$errors->get('name')" class="mt-0.5" />
                    </div>

                    <!-- Email Address -->
                    <div class="flex flex-col gap-1.5">
                        <label for="email" class="text-[13px] font-medium text-[#243C32]">Email Address</label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            required
                            autocomplete="username"
                            placeholder="maya@yourbusiness.com"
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
                                autocomplete="new-password"
                                placeholder="Create a strong password"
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

                    <!-- Confirm Password -->
                    <div class="flex flex-col gap-1.5">
                        <label for="password_confirmation" class="text-[13px] font-medium text-[#243C32]">Confirm Password</label>
                        <input
                            id="password_confirmation"
                            type="password"
                            name="password_confirmation"
                            required
                            autocomplete="new-password"
                            placeholder="Confirm your password"
                            class="w-full rounded-[6px] border border-[#D8DDD1] bg-white px-3.5 py-2.5 text-[14px] text-[#243C32] placeholder:text-[#647166]/60 focus:border-[#285447] focus:outline-none focus:ring-1 focus:ring-[#285447]"
                        >
                        <x-input-error :messages="$errors->get('password_confirmation')" class="mt-0.5" />
                    </div>

                    <!-- Submit -->
                    <button
                        type="submit"
                        :disabled="submitting"
                        class="mt-1 inline-flex w-full items-center justify-center gap-2 rounded-[6px] bg-[#285447] px-5 py-3 text-[14px] font-medium text-[#FFFCF5] transition hover:bg-[#1E4237] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#285447] focus-visible:ring-offset-2 disabled:opacity-60"
                    >
                        <span x-show="!submitting">Create Account &rarr;</span>
                        <span x-show="submitting" x-cloak>Creating Account...</span>
                    </button>
                </form>

                <div class="border-t border-[#D8DDD1] pt-4 text-center">
                    <p class="text-[13px] text-[#647166]">
                        Already have an account?
                        <a href="{{ route('login') }}" class="ml-1 font-semibold text-[#285447] underline-offset-4 hover:underline">Sign In</a>
                    </p>
                </div>
            </div>

            <!-- Footer -->
            <footer class="flex flex-wrap items-center justify-between gap-4 text-[12px] text-[#647166]">
                <span>Your Business. Your Website. Built by AI.</span>
                <span>No invented facts &middot; You stay in control</span>
            </footer>
        </main>

        <!-- Right Column: Exact Public Page Editorial Portrait & How It Works -->
        <aside aria-label="How Buildora works" class="hidden flex-col justify-between gap-8 border-l border-[#D8DDD1] bg-gradient-to-b from-[#F6F2E8] to-[#E0E8D6] p-12 lg:col-span-6 lg:flex">
            <div class="flex items-center justify-between text-[11px] text-[#285447]">
                <span class="font-semibold uppercase tracking-[0.08em]">How it works</span>
                <span class="rounded-[4px] border border-[#D8DDD1] bg-[#FFFCF5] px-2.5 py-1 font-medium text-[#243C32]">No invented facts</span>
            </div>

            <!-- Portrait Card + 3-Step Strip matching Public Landing -->
            <div class="my-auto flex flex-col gap-5">
                <div class="overflow-hidden rounded-[10px] border border-[#D8DDD1] bg-[#FFFCF5] shadow-[0px_12px_32px_0px_rgba(33,56,43,0.06)]">
                    <div class="grid grid-cols-12 items-stretch">
                        <div class="col-span-6 flex flex-col justify-between gap-4 p-6">
                            <div class="flex flex-col gap-2">
                                <span class="text-[10px] font-semibold uppercase tracking-wider text-[#285447]">For local businesses</span>
                                <h2 class="font-serif text-[24px] font-normal leading-[1.15] text-[#243C32]">
                                    From what you have to a <span class="italic text-[#A9533A]">website that&rsquo;s yours.</span>
                                </h2>
                                <p class="text-[13px] leading-[1.5] text-[#647166]">
                                    Bring your documents, photos, and business links. You stay in control of every detail.
                                </p>
                            </div>
                            <span class="inline-flex w-fit rounded-[6px] bg-[#285447] px-3 py-1.5 text-[11px] font-medium text-[#FFFCF5]">Fact-first, by design</span>
                        </div>
                        <div class="col-span-6 overflow-hidden">
                            <img src="{{ asset('images/figma/bakery-owner-portrait.png') }}" alt="Independent bakery owner preparing fresh loaves" class="h-64 w-full rounded-tl-[48px] object-cover">
                        </div>
                    </div>
                </div>

                <!-- 3-Item Strip matching Public Page "01, 02, 03" in Terracotta -->
                <div class="grid grid-cols-3 gap-3">
                    <div class="flex flex-col gap-1 rounded-[8px] border border-[#D8DDD1] bg-[#FFFCF5] p-4">
                        <span class="text-[18px] font-medium text-[#A9533A]">01</span>
                        <span class="text-[13px] font-semibold text-[#243C32]">Bring your info</span>
                        <span class="text-[12px] text-[#647166]">PDFs, menus, photos</span>
                    </div>
                    <div class="flex flex-col gap-1 rounded-[8px] border border-[#D8DDD1] bg-[#FFFCF5] p-4">
                        <span class="text-[18px] font-medium text-[#A9533A]">02</span>
                        <span class="text-[13px] font-semibold text-[#243C32]">Confirm facts</span>
                        <span class="text-[12px] text-[#647166]">Traceable citations</span>
                    </div>
                    <div class="flex flex-col gap-1 rounded-[8px] bg-[#285447] p-4 text-[#FFFCF5]">
                        <span class="text-[18px] font-medium text-[#E0E8D6]">03</span>
                        <span class="text-[13px] font-semibold">Go live</span>
                        <span class="text-[12px] text-[#E0E8D6]">Edit &amp; publish fast</span>
                    </div>
                </div>
            </div>

            <p class="text-[13px] text-[#243C32]/80">
                Built for small businesses who want accuracy, calm craft, and full control.
            </p>
        </aside>
    </div>
</x-guest-layout>
