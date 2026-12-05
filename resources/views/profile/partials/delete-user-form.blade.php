<section class="flex flex-col gap-4">
    <p class="text-[13px] leading-[1.5] text-[#647166]">
        {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Before deleting your account, please download any data or information that you wish to retain.') }}
    </p>

    <div class="flex justify-end">
        <button
            type="button"
            x-data=""
            x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
            class="inline-flex items-center justify-center rounded-[6px] border border-[#B34444]/30 bg-[#FCEEEE] px-4 py-2 text-sm font-medium text-[#B34444] transition hover:bg-[#B34444] hover:text-white focus:outline-none focus:ring-2 focus:ring-[#B34444] focus:ring-offset-2"
        >
            {{ __('Delete Account') }}
        </button>
    </div>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="bg-[#FFFCF5] p-6">
            @csrf
            @method('delete')

            <h2 class="font-serif text-[22px] font-normal text-[#243C32]">
                {{ __('Are you sure you want to delete your account?') }}
            </h2>

            <p class="mt-1.5 text-[13px] text-[#647166]">
                {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.') }}
            </p>

            <div class="mt-5 flex flex-col gap-1.5">
                <label for="password" class="sr-only">{{ __('Password') }}</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    placeholder="{{ __('Password') }}"
                    class="w-full max-w-sm rounded-[6px] border border-[#D8DDD1] bg-white px-3.5 py-2.5 text-[14px] text-[#243C32] focus:border-[#285447] focus:outline-none focus:ring-1 focus:ring-[#285447]"
                >
                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-0.5" />
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <button
                    type="button"
                    x-on:click="$dispatch('close')"
                    class="btn-secondary"
                >
                    {{ __('Cancel') }}
                </button>

                <button
                    type="submit"
                    class="rounded-[6px] bg-[#B34444] px-4 py-2 text-sm font-medium text-white transition hover:opacity-90"
                >
                    {{ __('Delete Account') }}
                </button>
            </div>
        </form>
    </x-modal>
</section>
