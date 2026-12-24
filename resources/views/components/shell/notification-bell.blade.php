{{-- Opens the notification centre, with the number still unread. --}}
@php($unread = auth()->user()->unreadNotifications()->count())

<a href="{{ route('notifications.index') }}" wire:navigate data-testid="notification-bell"
   class="relative flex size-9 items-center justify-center rounded-lg text-gray-600 hover:bg-gray-100 hover:text-brand-700"
   aria-label="{{ $unread > 0 ? trans_choice('notifications.unread_count', $unread, ['count' => $unread]) : __('notifications.title') }}">
    <x-lucide name="bell" :size="19" />
    @if ($unread > 0)
        <span class="absolute -end-0.5 -top-0.5 min-w-[18px] rounded-full bg-accent-500 px-1 text-center text-[10px] leading-[18px] font-bold text-white tabular">{{ $unread > 99 ? '99+' : $unread }}</span>
    @endif
</a>
