@php($images = $initiative->imageUrls())

<x-landing.public-page :title="$initiative->localized('title')">
    <x-public-heading :title="$initiative->localized('title')" :body="$initiative->localized('summary')" :back="route('initiatives.index')" :back-label="__('initiatives.title')">
        @if ($initiative->held_on)
            <p class="text-sm text-gray-500 tabular">{{ $initiative->held_on->translatedFormat('j F Y') }}</p>
        @endif
    </x-public-heading>

    @if ($images)
        <div @class(['grid gap-3', 'sm:grid-cols-2' => count($images) > 1])>
            @foreach ($images as $image)
                <img src="{{ $image }}" alt="" @if (! $loop->first) loading="lazy" @endif
                     @class(['w-full rounded-2xl bg-gray-100 object-cover', 'aspect-video' => count($images) > 1, 'max-h-[520px]' => count($images) === 1])>
            @endforeach
        </div>
    @endif

    @if ($body = $initiative->localized('body'))
        <p class="max-w-3xl text-base leading-relaxed break-words whitespace-pre-line text-gray-700">{{ $body }}</p>
    @endif

    @if ($companies->isNotEmpty())
        <section class="flex flex-col gap-3 pt-2">
            <h2 class="text-lg font-bold text-brand-700">{{ __('initiatives.companies') }}</h2>
            <div class="flex flex-wrap gap-3">
                @foreach ($companies as $company)
                    <a href="{{ route('companies.show', $company) }}" class="card flex items-center gap-2.5 px-3.5 py-2.5 text-sm font-semibold text-gray-900 hover:border-brand-500">
                        <x-avatar :name="$company->company_name" :src="$company->getFirstMediaUrl('logo') ?: null" :size="32" tone="light" />
                        {{ $company->company_name }}
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</x-landing.public-page>
