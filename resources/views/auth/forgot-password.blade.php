<x-layouts.auth :title="__('auth_ui.forgot_title')" context="login">
    <div>
        <h1 class="text-[28px] font-bold tracking-[-0.5px] text-brand-700">{{ __('auth_ui.forgot_title') }}</h1>
        <p class="mt-1.5 text-[15px] text-gray-500">{{ __('auth_ui.forgot_sub') }}</p>
    </div>

    <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-[22px]">
        @csrf

        <x-field name="login" :label="__('ui.login_field')" required autocomplete="username" dir="auto"
                 :placeholder="__('auth_ui.login_placeholder')" class="h-[46px] text-[15px]" autofocus />

        <button type="submit" class="btn btn-accent h-12 rounded-card text-[15px]">
            {{ __('auth_ui.forgot_button') }}
        </button>
    </form>

    <a href="{{ route('login') }}" class="link self-center text-[13px]">{{ __('auth_ui.back_to_login') }}</a>
</x-layouts.auth>
