<section>
    <form method="post" action="{{ route('password.update') }}" class="flex flex-col gap-4">
        @csrf
        @method('put')

        <div class="flex flex-col gap-1.5">
            <label for="update_password_current_password" class="text-[13px] font-medium text-[#243C32]">{{ __('Current Password') }}</label>
            <input
                id="update_password_current_password"
                name="current_password"
                type="password"
                autocomplete="current-password"
                class="w-full rounded-[6px] border border-[#D8DDD1] bg-white px-3.5 py-2.5 text-[14px] text-[#243C32] focus:border-[#285447] focus:outline-none focus:ring-1 focus:ring-[#285447]"
            >
            <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-0.5" />
        </div>

        <div class="flex flex-col gap-1.5">
            <label for="update_password_password" class="text-[13px] font-medium text-[#243C32]">{{ __('New Password') }}</label>
            <input
                id="update_password_password"
                name="password"
                type="password"
                autocomplete="new-password"
                class="w-full rounded-[6px] border border-[#D8DDD1] bg-white px-3.5 py-2.5 text-[14px] text-[#243C32] focus:border-[#285447] focus:outline-none focus:ring-1 focus:ring-[#285447]"
            >
            <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-0.5" />
        </div>

        <div class="flex flex-col gap-1.5">
            <label for="update_password_password_confirmation" class="text-[13px] font-medium text-[#243C32]">{{ __('Confirm Password') }}</label>
            <input
                id="update_password_password_confirmation"
                name="password_confirmation"
                type="password"
                autocomplete="new-password"
                class="w-full rounded-[6px] border border-[#D8DDD1] bg-white px-3.5 py-2.5 text-[14px] text-[#243C32] focus:border-[#285447] focus:outline-none focus:ring-1 focus:ring-[#285447]"
            >
            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-0.5" />
        </div>

        <div class="flex items-center justify-end gap-4 pt-2">
            @if (session('status') === 'password-updated')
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
                class="btn-secondary"
            >
                {{ __('Save') }}
            </button>
        </div>
    </form>
</section>
