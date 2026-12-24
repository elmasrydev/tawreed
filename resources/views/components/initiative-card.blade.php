@props(['initiative'])

<article class="group relative flex min-w-0 flex-col overflow-hidden rounded-[14px] border border-gray-200 bg-white transition hover:border-brand-500 hover:shadow-card-hover" data-testid="initiative-card">
    <div class="relative aspect-video bg-gray-100">
        @if ($image = $initiative->imageUrls()[0] ?? null)
            <img src="{{ $image }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover">
        @else
            <div class="absolute inset-0 flex items-center justify-center bg-success-50 text-success-600"><x-lucide name="heart" :size="40" /></div>
        @endif
    </div>
    <div class="flex flex-1 flex-col gap-2 p-4">
        @if ($initiative->held_on)
            <p class="text-xs text-gray-500 tabular">{{ $initiative->held_on->translatedFormat('j F Y') }}</p>
        @endif
        <h3 class="text-base leading-snug font-semibold text-gray-900">
            <a href="{{ route('initiatives.show', $initiative) }}" class="after:absolute after:inset-0 group-hover:text-brand-700">{{ $initiative->localized('title') }}</a>
        </h3>
        @if ($summary = $initiative->localized('summary'))
            <p class="line-clamp-3 text-sm leading-relaxed text-gray-600">{{ $summary }}</p>
        @endif
    </div>
</article>
