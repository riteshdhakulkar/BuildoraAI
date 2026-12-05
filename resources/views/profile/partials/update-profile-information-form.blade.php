<section>
    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="flex flex-col gap-4">
        @csrf
        @method('patch')

        <div class="flex flex-col gap-1.5">
            <label for="name" class="text-[13px] font-medium text-[#243C32]">{{ __('Name') }}</label>
            <input
                id="name"
                name="name"
                type="text"
                value="{{ old('name', $user->name) }}"
                required
                autofocus
                autocomplete="name"
                class="w-full rounded-[6px] border border-[#D8DDD1] bg-white px-3.5 py-2.5 text-[14px] text-[#243C32] focus:border-[#285447] focus:outline-none focus:ring-1 focus:ring-[#285447]"
            >
            <x-input-error class="mt-0.5" :messages="$errors->get('name')" />
        </div>

        <div class="flex flex-col gap-1.5">
            <label for="email" class="text-[13px] font-medium text-[#243C32]">{{ __('Email') }}</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email', $user->email) }}"
                required
                autocomplete="username"
                class="w-full rounded-[6px] border border-[#D8DDD1] bg-white px-3.5 py-2.5 text-[14px] text-[#243C32] focus:border-[#285447] focus:outline-none focus:ring-1 focus:ring-[#285447]"
            >
            <x-input-error class="mt-0.5" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div class="mt-2 rounded-[6px] border border-[#94620D]/20 bg-[#FFF5DF] p-3 text-[13px] text-[#94620D]">
                    <p>
                        {{ __('Your email address is unverified.') }}
                        <button form="send-verification" class="ml-1 font-medium underline underline-offset-4 hover:opacity-80 focus:outline-none">
                            {{ __('Click here to re-send the verification email.') }}
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-1.5 font-medium text-[#267152]">
                            {{ __('A new verification link has been sent to your email address.') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex items-center justify-end gap-4 pt-2">
            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-[13px] font-medium text-[#267152]"
                >{{ __('Saved.') }}</p>
            @endif

            <button
                type="submit"
                class="btn-gradient"
            >
                {{ __('Save') }}
            </button>
        </div>
    </form>
</section>
