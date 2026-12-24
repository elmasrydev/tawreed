@props(['tender'])

<article class="relative flex flex-col gap-3 rounded-card border border-gray-200 bg-white p-4 transition hover:border-brand-500 hover:shadow-card-hover sm:p-5" data-testid="tender-row">
    <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-gray-500">
        <span class="font-semibold tabular">{{ __('tenders.number_label') }} <span dir="ltr">{{ $tender->number }}</span></span>
        <x-countdown-chip :until="$tender->deadline_at" size="sm" />
    </div>
    <div class="min-w-0">
        <h3 class="text-base leading-snug font-semibold text-gray-900">
            <a href="{{ route('tenders.show', $tender) }}" class="after:absolute after:inset-0 hover:text-brand-700">{{ $tender->localized('title') }}</a>
        </h3>
        <p class="mt-1 text-[13px] text-gray-600">{{ $tender->localized('entity') }}</p>
    </div>
    <p class="mt-auto flex flex-wrap gap-x-3 gap-y-1 text-[13px] text-gray-500">
        @if ($tender->category)
            <span class="inline-flex items-center gap-1"><x-lucide name="package" :size="13" />{{ $tender->category->name }}</span>
        @endif
        @if ($tender->governorate)
            <span class="inline-flex items-center gap-1"><x-lucide name="map-pin" :size="13" />{{ $tender->governorate->name }}</span>
        @endif
        <span class="inline-flex items-center gap-1 tabular"><x-lucide name="calendar" :size="13" />{{ $tender->deadline_at->translatedFormat('j F Y') }}</span>
    </p>
</article>
