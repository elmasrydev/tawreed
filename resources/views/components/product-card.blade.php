@props(['product', 'showCompany' => true])

{{-- One product in a grid or strip. The whole card opens the product. --}}
<article {{ $attributes->class('group relative flex min-w-0 flex-col overflow-hidden rounded-[14px] border border-gray-200 bg-white transition hover:border-brand-500 hover:shadow-card-hover') }}
         data-testid="product-card">
    <div class="relative aspect-[4/3] bg-gray-100">
        @if ($image = $product->imageUrl())
            <img src="{{ $image }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover">
        @else
            <div class="placeholder-stripes absolute inset-0"></div>
        @endif
        @if ($product->isDiscounted())
            <span class="absolute start-2.5 top-2.5 rounded-md bg-accent-500 px-2 py-1 text-xs font-bold text-white tabular">
                {{ __('marketplace.discount_badge', ['percent' => $product->discountPercent()]) }}
            </span>
        @endif
    </div>

    <div class="flex flex-1 flex-col gap-2 p-3.5">
        <h3 class="line-clamp-2 text-[15px] leading-snug font-semibold text-gray-900">
            <a href="{{ route('products.show', $product) }}" class="after:absolute after:inset-0 group-hover:text-brand-700">{{ $product->name }}</a>
        </h3>
        @if ($showCompany)
            <p class="flex min-w-0 items-center gap-1.5 text-[13px] text-gray-500">
                <x-verified-seal :size="14" />
                <span class="truncate">{{ $product->supplierProfile->company_name }}</span>
            </p>
        @endif
        <x-product-price :product="$product" class="mt-auto" />
        @if ($product->isDiscounted())
            <p class="text-xs font-medium text-accent-800">{{ __('marketplace.offer_ends', ['date' => $product->discount_ends_at->translatedFormat('j F')]) }}</p>
        @endif
        <x-request-quote-button :product="$product" class="relative z-10 mt-1 w-full" />
    </div>
</article>
