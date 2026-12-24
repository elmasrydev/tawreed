<x-dynamic-component :component="'layouts.'.$user->role->value" current="notifications" :title="__('notifications.title')">
    <div class="shell-page">
        <x-page-header :title="__('notifications.title')" icon="bell">
            @if ($unreadCount > 0)
                <x-slot:actions>
                    <form method="POST" action="{{ route('notifications.read-all') }}">
                        @csrf
                        <button type="submit" class="btn btn-secondary btn-sm">
                            <x-lucide name="check" :size="14" />
                            {{ __('notifications.mark_all_read') }}
                        </button>
                    </form>
                </x-slot:actions>
            @endif
        </x-page-header>

        <x-tabs :current="$onlyUnread ? 'unread' : 'all'" :items="[
            ['key' => 'all', 'label' => __('common.all'), 'url' => route('notifications.index')],
            ['key' => 'unread', 'label' => __('notifications.unread'), 'count' => $unreadCount, 'url' => route('notifications.index', ['show' => 'unread'])],
        ]" />

        <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_340px]">
            <div class="flex min-w-0 flex-col gap-4">
                @if ($notifications->isEmpty())
                    <x-empty-state icon="bell" :title="$onlyUnread ? __('notifications.empty_unread') : __('notifications.empty')" />
                @else
                    <ul class="card divide-y divide-gray-100 overflow-hidden">
                        @foreach ($notifications as $notification)
                            @php
                                $data = $notification->data;
                                $type = App\Enums\NotificationType::tryFrom($data['type'] ?? '');
                                $isUnread = $notification->unread();
                            @endphp
                            <li>
                                <a href="{{ route('notifications.open', $notification->id) }}" @class(['flex gap-3 px-4 py-3.5 transition-colors hover:bg-gray-50', 'bg-brand-100/40' => $isUnread])>
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-brand-100 text-brand-700">
                                        <x-lucide :name="$type?->icon() ?? 'bell'" :size="17" />
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span @class(['block text-sm break-words text-gray-900', 'font-semibold' => $isUnread])>
                                            {{ App\Notifications\PlatformNotification::text($data['event'] ?? '', 'title', $data['params'] ?? []) }}
                                        </span>
                                        <span class="mt-0.5 block text-[13px] leading-relaxed break-words text-gray-600">
                                            {{ App\Notifications\PlatformNotification::text($data['event'] ?? '', 'body', $data['params'] ?? []) }}
                                        </span>
                                        <span class="mt-1 block text-xs text-gray-400">{{ $notification->created_at->diffForHumans() }}</span>
                                    </span>
                                    @if ($isUnread)
                                        <span class="mt-1.5 size-2 shrink-0 rounded-full bg-accent-500"><span class="sr-only">{{ __('notifications.unread') }}</span></span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    {{ $notifications->links() }}
                @endif
            </div>

            <form method="POST" action="{{ route('notifications.preferences') }}" class="card flex flex-col gap-3 p-5">
                @csrf
                @method('PUT')
                <h2 class="card-title">
                    <x-lucide name="mail" :size="16" class="text-brand-500" />
                    {{ __('notifications.email_preferences') }}
                </h2>
                <p class="text-[13px] leading-relaxed text-gray-500">{{ __('notifications.email_preferences_hint') }}</p>
                @foreach ($types as $type)
                    <label class="flex cursor-pointer items-center gap-2.5 text-sm text-gray-700">
                        <input type="checkbox" name="email[]" value="{{ $type->value }}" class="size-4 accent-brand-500" @checked($user->wantsEmailFor($type))>
                        {{ $type->label() }}
                    </label>
                @endforeach
                <button type="submit" class="btn btn-primary mt-1">{{ __('ui.save') }}</button>
            </form>
        </div>
    </div>
</x-dynamic-component>
