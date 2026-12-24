<x-landing.public-page :title="$profile->company_name">
    <section class="card flex flex-col gap-5 rounded-2xl p-5 sm:flex-row sm:items-center sm:p-7">
        <x-avatar :name="$profile->company_name" :src="$profile->getFirstMediaUrl('logo') ?: null" :size="96" tone="light" />
        <div class="flex min-w-0 flex-1 flex-col gap-2">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                <h1 class="min-w-0 text-[26px] leading-tight font-bold tracking-[-0.5px] break-words text-brand-700 sm:text-[32px]">{{ $profile->company_name }}</h1>
                <x-badge tone="success-solid" icon="check" pill>{{ __('marketplace.verified_company') }}</x-badge>
            </div>
            <p class="flex flex-wrap gap-x-4 gap-y-1 text-sm text-gray-600">
                <span class="inline-flex items-center gap-1.5"><x-lucide name="factory" :size="15" />{{ $profile->company_type->label() }}</span>
                @if ($profile->governorate)
                    <span class="inline-flex items-center gap-1.5">
                        <x-lucide name="map-pin" :size="15" />
                        {{ collect([$profile->governorate->name, $profile->industrialZone?->name])->filter()->implode(' · ') }}
                    </span>
                @endif
                @if ($profile->reviews_count > 0)
                    <span class="tabular"><span class="text-accent-500">★</span> {{ number_format((float) $profile->rating_avg, 1) }} ({{ $profile->reviews_count }})</span>
                @endif
            </p>
        </div>
        @if ($profile->hasPublicCatalog())
            <a href="{{ route('companies.catalog', $profile) }}" target="_blank" rel="noopener" class="btn btn-secondary h-11">
                <x-lucide name="download" :size="16" />
                {{ __('marketplace.catalog') }}
            </a>
        @endif
    </section>

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
        <div class="flex min-w-0 flex-col gap-6">
            @if ($about)
                <section class="flex flex-col gap-2">
                    <h2 class="text-lg font-bold text-brand-700">{{ __('marketplace.about_company') }}</h2>
                    <p class="text-[15px] leading-relaxed break-words whitespace-pre-line text-gray-700">{{ $about }}</p>
                </section>
            @endif

            <section class="flex flex-col gap-4">
                <h2 class="text-lg font-bold text-brand-700">{{ __('marketplace.products_title') }}</h2>
                @if ($products->isEmpty())
                    <x-empty-state icon="package" :title="__('marketplace.company_no_products')" />
                @else
                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($products as $product)
                            <x-product-card :product="$product" :show-company="false" />
                        @endforeach
                    </div>
                    {{ $products->links() }}
                @endif
            </section>
        </div>

        <aside class="card flex flex-col gap-4 p-5">
            @foreach ([[__('ui.categories_supplied'), $profile->categories], [__('ui.coverage_areas'), $profile->governorates]] as [$label, $items])
                @continue($items->isEmpty())
                <div class="flex flex-col gap-2">
                    <h2 class="text-[13px] font-semibold text-gray-700">{{ $label }}</h2>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($items as $item)
                            <span class="inline-flex h-7 items-center rounded-md bg-brand-100 px-2.5 text-[13px] font-medium text-brand-700">{{ $item->name }}</span>
                        @endforeach
                    </div>
                </div>
            @endforeach
            <p class="flex items-start gap-2 border-t border-gray-100 pt-4 text-xs leading-relaxed text-gray-500 first:border-0 first:pt-0">
                <x-lucide name="lock" :size="13" class="mt-0.5" />
                {{ __('marketplace.contact_through_platform') }}
            </p>
        </aside>
    </div>
</x-landing.public-page>
