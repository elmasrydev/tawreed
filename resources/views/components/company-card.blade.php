@props(['profile'])

{{-- A verified company in a directory. No contact details are ever shown. --}}
<article class="group relative flex min-w-0 flex-col gap-3 rounded-[14px] border border-gray-200 bg-white p-4 transition hover:border-brand-500 hover:shadow-card-hover"
         data-testid="company-card">
    <div class="flex items-center gap-3">
        <x-avatar :name="$profile->company_name" :src="$profile->getFirstMediaUrl('logo') ?: null" :size="48" tone="light" />
        <div class="min-w-0">
            <h3 class="flex items-center gap-1.5 text-[15px] font-semibold text-gray-900">
                <a href="{{ route('companies.show', $profile) }}" class="truncate after:absolute after:inset-0 group-hover:text-brand-700">{{ $profile->company_name }}</a>
                <x-verified-seal :size="15" />
            </h3>
            <p class="truncate text-[13px] text-gray-500">
                {{ collect([$profile->company_type->label(), $profile->governorate?->name, $profile->industrialZone?->name])->filter()->implode(' · ') }}
            </p>
        </div>
    </div>
    @if ($profile->categories->isNotEmpty())
        <div class="flex flex-wrap gap-1.5">
            @foreach ($profile->categories->take(3) as $category)
                <span class="inline-flex h-6 items-center rounded-md bg-gray-100 px-2 text-xs font-medium text-gray-700">{{ $category->name }}</span>
            @endforeach
        </div>
    @endif
    <p class="mt-auto flex flex-wrap gap-x-3 text-xs text-gray-500 tabular">
        @if ($profile->products_count > 0)
            <span>{{ trans_choice('marketplace.products_count', $profile->products_count, ['count' => $profile->products_count]) }}</span>
        @endif
        @if ($profile->reviews_count > 0)
            <span><span class="text-accent-500">★</span> {{ number_format((float) $profile->rating_avg, 1) }} ({{ $profile->reviews_count }})</span>
        @endif
    </p>
</article>
