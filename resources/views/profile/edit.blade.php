<x-app-layout title="Profile & Settings" containerClass="max-w-4xl">
    <x-slot:header>
        <span class="text-[13px] text-[#647166]">Account &nbsp;/</span>
        <span class="text-[13px] font-semibold text-[#243C32]">Profile &amp; Settings</span>
    </x-slot:header>

    @php
        $initials = collect(preg_split('/\s+/', trim((string) ($user->name ?? 'BA'))))
            ->filter()
            ->take(2)
            ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
            ->implode('');
        $initials = $initials !== '' ? $initials : 'BA';

        $websiteCount = $user->websites()->count();
        $verifiedFactsCount = \App\Models\BusinessFact::whereHas('website', fn ($q) => $q->where('user_id', $user->id))
            ->where('verification_status', \App\Models\BusinessFact::STATUS_VERIFIED)
            ->count();
    @endphp

    <div class="mx-auto flex w-full max-w-4xl flex-col gap-8">
        <!-- Editorial Identity Banner matching Public Landing -->
        <section class="flex flex-col justify-between gap-6 rounded-[12px] border border-[#D8DDD1] bg-gradient-to-r from-[#FFFCF5] via-[#F6F2E8] to-[#E0E8D6] p-6 shadow-[0px_12px_32px_0px_rgba(33,56,43,0.05)] sm:flex-row sm:items-center sm:p-8">
            <div class="flex items-center gap-4">
                <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-[#285447] font-serif text-[22px] font-normal text-[#FFFCF5]">
                    {{ $initials }}
                </span>
                <div class="flex flex-col gap-0.5">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="font-serif text-[30px] font-normal leading-tight tracking-[-0.02em] text-[#243C32]">
                            {{ $user->name }}
                        </h1>
                        <span class="rounded-[4px] border border-[#D8DDD1] bg-[#FFFCF5] px-2.5 py-0.5 text-[11px] font-medium text-[#243C32]">
                            Personal Workspace
                        </span>
                    </div>
                    <span class="text-[13px] text-[#647166]">
                        {{ $user->email }}
                        @if ($user->created_at)
                            &middot; Member since {{ $user->created_at->format('M Y') }}
                        @endif
                    </span>
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-6 tabular-nums">
                <div class="flex flex-col">
                    <span class="font-serif text-[26px] font-normal text-[#243C32]">{{ $websiteCount }}</span>
                    <span class="text-[12px] text-[#647166]">{{ \Illuminate\Support\Str::plural('Website', $websiteCount) }}</span>
                </div>
                <span class="h-8 w-px bg-[#D8DDD1]" aria-hidden="true"></span>
                <div class="flex flex-col">
                    <span class="font-serif text-[26px] font-normal text-[#243C32]">{{ $verifiedFactsCount }}</span>
                    <span class="text-[12px] text-[#647166]">Verified Facts</span>
                </div>
            </div>
        </section>

        <!-- Profile Information Section -->
        <section aria-labelledby="profile-info-heading" class="grid grid-cols-1 items-start gap-6 border-t border-[#D8DDD1] pt-6 lg:grid-cols-12">
            <div class="flex flex-col gap-1.5 pt-2 lg:col-span-4">
                <h2 id="profile-info-heading" class="font-serif text-[22px] font-normal text-[#243C32]">
                    Profile Information
                </h2>
                <p class="text-[13px] leading-[1.5] text-[#647166]">
                    Update your account&rsquo;s profile information and email address used for workspace notifications.
                </p>
            </div>

            <div class="card-surface p-6 sm:p-8 lg:col-span-8">
                @include('profile.partials.update-profile-information-form')
            </div>
        </section>

        <!-- Update Password Section -->
        <section aria-labelledby="update-password-heading" class="grid grid-cols-1 items-start gap-6 border-t border-[#D8DDD1] pt-6 lg:grid-cols-12">
            <div class="flex flex-col gap-1.5 pt-2 lg:col-span-4">
                <h2 id="update-password-heading" class="font-serif text-[22px] font-normal text-[#243C32]">
                    Update Password
                </h2>
                <p class="text-[13px] leading-[1.5] text-[#647166]">
                    Ensure your account is using a long, random password to keep your business documents secure.
                </p>
            </div>

            <div class="card-surface p-6 sm:p-8 lg:col-span-8">
                @include('profile.partials.update-password-form')
            </div>
        </section>

        <!-- Delete Account Section -->
        <section aria-labelledby="delete-account-heading" class="grid grid-cols-1 items-start gap-6 border-t border-[#D8DDD1] pt-6 lg:grid-cols-12">
            <div class="flex flex-col gap-1.5 pt-2 lg:col-span-4">
                <h2 id="delete-account-heading" class="font-serif text-[22px] font-normal text-[#B34444]">
                    Delete Account
                </h2>
                <p class="text-[13px] leading-[1.5] text-[#647166]">
                    Permanently remove your account, uploaded sources, and generated websites.
                </p>
            </div>

            <div class="card-surface p-6 sm:p-8 lg:col-span-8">
                @include('profile.partials.delete-user-form')
            </div>
        </section>
    </div>
</x-app-layout>
