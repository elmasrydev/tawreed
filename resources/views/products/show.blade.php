@php
    $images = $product->getMedia('images');
    $profile = $product->supplierProfile;
    $facts = array_filter([
        __('marketplace.field_available_quantity') => $product->available_quantity !== null
            ? App\Models\Product::formatQuantity($product->available_quantity).' '.$product->unit?->name : null,
        __('marketplace.field_min_order_quantity') => $product->min_order_quantity !== null
            ? App\Models\Product::formatQuantity($product->min_order_quantity).' '.$product->unit?->name : null,
        __('marketplace.field_lead_time_days') => $product->lead_time_days !== null
            ? trans_choice('marketplace.days_count', $product->lead_time_days, ['count' => $product->lead_time_days]) : null,
        __('marketplace.field_category_id') => $product->category?->name,
    ]);
@endphp

<x-landing.public-page :title="$product->name">
    @unless ($product->isPubliclyVisible())
        <x-alert tone="warning">{{ __('marketplace.product_preview') }}</x-alert>
    @endunless

    <a href="{{ route('products.index') }}" class="inline-flex items-center gap-1.5 self-start text-[13px] font-medium text-gray-500 hover:text-brand-700">
        <x-lucide name="arrow-left" :size="14" />
        {{ __('marketplace.products_title') }}
    </a>

    <div class="grid items-start gap-8 lg:grid-cols-2">
        <div x-data="{ current: 0 }" class="flex flex-col gap-3">
            <div class="relative aspect-[4/3] overflow-hidden rounded-2xl border border-gray-200 bg-gray-100">
                @forelse ($images as $image)
                    <img src="{{ $image->getUrl() }}" alt="{{ $product->name }}" x-show="current === {{ $loop->index }}"
                         @if (! $loop->first) style="display: none" @endif class="absolute inset-0 size-full object-contain">
                @empty
                    <div class="placeholder-stripes absolute inset-0"></div>
                @endforelse
            </div>
            @if ($images->count() > 1)
                <div class="flex flex-wrap gap-2">
                    @foreach ($images as $image)
                        <button type="button" x-on:click="current = {{ $loop->index }}" aria-label="{{ __('marketplace.show_image', ['number' => $loop->iteration]) }}"
                                class="size-16 cursor-pointer overflow-hidden rounded-lg border-2" :class="current === {{ $loop->index }} ? 'border-brand-500' : 'border-gray-200'">
                            <img src="{{ $image->getAvailableUrl(['thumb']) }}" alt="" class="size-full object-cover">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="flex min-w-0 flex-col gap-5">
            <div class="flex flex-col gap-3">
                @if ($product->isDiscounted())
                    <x-badge tone="accent" class="self-start">
                        {{ __('marketplace.discount_badge', ['percent' => $product->discountPercent()]) }}
                        · {{ __('marketplace.offer_ends', ['date' => $product->discount_ends_at->translatedFormat('j F Y')]) }}
                    </x-badge>
                @endif
                <h1 class="text-[26px] leading-tight font-bold tracking-[-0.5px] break-words text-brand-700 sm:text-[32px]">{{ $product->name }}</h1>
                <x-product-price :product="$product" size="lg" />
            </div>

            <dl class="grid grid-cols-2 gap-3">
                @foreach ($facts as $label => $value)
                    <div class="rounded-lg bg-gray-50 px-3.5 py-2.5">
                        <dt class="text-xs text-gray-500">{{ $label }}</dt>
                        <dd class="mt-0.5 text-sm font-semibold text-gray-900 tabular">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>

            <div class="flex flex-col gap-2">
                <x-request-quote-button :product="$product" class="h-12 text-base" />
                <p class="flex items-center gap-1.5 text-[13px] text-gray-500">
                    <x-lucide name="lock" :size="13" />
                    {{ __('marketplace.request_quote_hint') }}
                </p>
            </div>

            <a href="{{ route('companies.show', $profile) }}" class="card flex items-center gap-3 p-4 transition hover:border-brand-500">
                <x-avatar :name="$profile->company_name" :src="$profile->getFirstMediaUrl('logo') ?: null" :size="48" tone="light" />
                <span class="min-w-0 flex-1">
                    <span class="flex items-center gap-1.5 text-[15px] font-semibold text-gray-900"><span class="truncate">{{ $profile->company_name }}</span><x-verified-seal /></span>
                    <span class="text-[13px] text-gray-500">{{ collect([$profile->company_type->label(), $profile->governorate?->name])->filter()->implode(' · ') }}</span>
                </span>
                <x-lucide name="chevron-right" :size="18" class="text-gray-400" />
            </a>
        </div>
    </div>

    <section class="flex max-w-3xl flex-col gap-2">
        <h2 class="text-lg font-bold text-brand-700">{{ __('marketplace.field_description') }}</h2>
        <p class="text-[15px] leading-relaxed break-words whitespace-pre-line text-gray-700">{{ $product->description }}</p>
    </section>

    @if ($related->isNotEmpty())
        <section class="flex flex-col gap-4 pt-4">
            <h2 class="text-lg font-bold text-brand-700">{{ __('marketplace.more_from_company') }}</h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($related as $item)
                    <x-product-card :product="$item" :show-company="false" />
                @endforeach
            </div>
        </section>
    @endif
</x-landing.public-page>
