@props(['product', 'size' => 'md'])

{{-- Today's price per unit, with the original struck through during a discount. --}}
@php
    $price = $product->currentPrice();
    $decimals = fn (float $amount): int => fmod($amount, 1.0) === 0.0 ? 0 : 2;
@endphp

<div {{ $attributes->class('flex flex-wrap items-baseline gap-x-2 gap-y-0.5') }}>
    @if ($price === null)
        <span class="text-sm font-semibold text-gray-600">{{ __('marketplace.price_on_request') }}</span>
    @else
        <x-buyer.money :amount="$price" :decimals="$decimals($price)"
                       @class(['font-bold text-brand-700', 'text-[17px]' => $size === 'md', 'text-[28px]' => $size === 'lg']) />
        <span class="text-xs text-gray-500">/ {{ $product->unit?->name }}</span>
        @if ($product->isDiscounted())
            <span class="basis-full text-[13px] text-gray-400">
                <span class="sr-only">{{ __('marketplace.price_before') }}</span>
                <del><x-buyer.money :amount="$product->price" :decimals="$decimals((float) $product->price)" /></del>
            </span>
        @endif
    @endif
</div>
