{{-- Contact bar above the public nav. Details left blank in config are not shown. --}}
@php
    ['phone' => $phone, 'email' => $email, 'whatsapp' => $whatsapp] = config('contact');
@endphp

@if ($phone || $email || $whatsapp)
    <div class="bg-brand-700 text-[11px] text-white sm:text-[13px]" data-testid="contact-bar">
        <div class="mx-auto flex min-h-10 w-full max-w-7xl flex-wrap items-center gap-x-3 gap-y-1 px-4 sm:gap-x-5 py-1.5 sm:px-8 lg:px-16">
            @if ($phone)
                <a href="tel:{{ $phone }}" class="inline-flex items-center gap-1.5 hover:text-accent-200" aria-label="{{ __('landing.call_us') }}">
                    <x-lucide name="phone" :size="14" />
                    <span dir="ltr" class="tabular">{{ $phone }}</span>
                </a>
            @endif
            @if ($email)
                <a href="mailto:{{ $email }}" class="inline-flex min-w-0 items-center gap-1.5 hover:text-accent-200" aria-label="{{ __('landing.email_us') }}">
                    <x-lucide name="mail" :size="14" />
                    <span dir="ltr" class="truncate">{{ $email }}</span>
                </a>
            @endif
            @if ($whatsapp)
                <a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener"
                   class="ms-auto inline-flex items-center gap-1.5 font-semibold hover:text-accent-200" aria-label="{{ __('landing.whatsapp_us') }}">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true">
                        <path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18.2a8.2 8.2 0 0 1-4.2-1.1l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8s-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.8 12 12 0 0 0 4.6 4c1.7.7 2.4.8 3.2.7a2.7 2.7 0 0 0 1.8-1.3 2.2 2.2 0 0 0 .2-1.3c-.1-.1-.3-.2-.5-.3z"/>
                    </svg>
                    <span class="max-sm:sr-only">{{ __('landing.whatsapp') }}</span>
                </a>
            @endif
        </div>
    </div>
@endif
