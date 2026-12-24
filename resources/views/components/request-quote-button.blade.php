@props(['product'])

{{-- Opens the request form for this product. Only buyers, and guests on their way to signing in, can ask. --}}
@if (! auth()->user() || auth()->user()->isBuyer())
    <a href="{{ route('buyer.rfqs.create', ['product' => $product->id]) }}" {{ $attributes->class('btn btn-accent') }}>
        <x-lucide name="file-text" :size="15" />
        {{ __('marketplace.request_quote') }}
    </a>
@endif
