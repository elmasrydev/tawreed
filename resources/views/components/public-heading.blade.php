@props(['title', 'body' => null, 'back' => null, 'backLabel' => null])

{{-- Title block at the top of a public page. --}}
<div class="flex flex-col gap-2">
    @if ($back)
        <a href="{{ $back }}" class="inline-flex items-center gap-1.5 self-start text-[13px] font-medium text-gray-500 hover:text-brand-700">
            <x-lucide name="arrow-left" :size="14" />
            {{ $backLabel }}
        </a>
    @endif
    <h1 class="text-[28px] leading-tight font-bold tracking-[-0.6px] break-words text-brand-700 sm:text-[34px]">{{ $title }}</h1>
    @if ($body)
        <p class="max-w-2xl text-[15px] leading-relaxed text-gray-600">{{ $body }}</p>
    @endif
    {{ $slot }}
</div>
