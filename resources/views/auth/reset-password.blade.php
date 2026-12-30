<x-layouts.auth :title="__('auth_ui.reset_title')" context="login">
    <div>
        <h1 class="text-[28px] font-bold tracking-[-0.5px] text-brand-700">{{ __('auth_ui.reset_title') }}</h1>
        <p class="mt-1.5 text-[15px] text-gray-500">
            {{ $user->role->label() }} · <span dir="ltr" class="font-semibold break-all text-gray-900">{{ $user->email }}</span>
        </p>
    </div>

    <form method="POST" action="{{ $action }}" class="flex flex-col gap-[22px]">
        @csrf

        <div class="flex flex-col gap-3.5">
            <x-field name="password" type="password" :label="__('auth_ui.new_password')" :hint="$user->isAdmin() ? __('auth_ui.admin_password_hint') : __('auth_ui.password_hint')"
                     required autocomplete="new-password" class="h-[46px] text-[15px]" autofocus />
            <x-field name="password_confirmation" type="password" :label="__('ui.password_confirm')"
                     required autocomplete="new-password" class="h-[46px] text-[15px]" />
        </div>

        <button type="submit" class="btn btn-accent h-12 rounded-card text-[15px]">
            {{ __('auth_ui.reset_button') }}
        </button>
    </form>
</x-layouts.auth>
