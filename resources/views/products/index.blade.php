<x-landing.public-page :title="__('marketplace.products_title')">
    <x-public-heading :title="$onlyOffers ? __('marketplace.offers_title') : __('marketplace.products_title')" :body="__('marketplace.products_body')" />

    <form method="GET" action="{{ route('products.index') }}" role="search"
          class="grid gap-2.5 rounded-card border border-gray-200 bg-gray-50 p-3 sm:grid-cols-[minmax(0,1fr)_minmax(0,220px)_auto_auto] sm:items-center sm:gap-3">
        <input type="search" name="q" value="{{ $term }}" maxlength="100" class="input" aria-label="{{ __('marketplace.search_products') }}" placeholder="{{ __('marketplace.search_products') }}">
        <select name="category" class="input" aria-label="{{ __('marketplace.sector') }}">
            <option value="">{{ __('marketplace.all_sectors') }}</option>
            @foreach ($categories as $option)
                <option value="{{ $option->slug }}" @selected($category?->slug === $option->slug)>{{ $option->name }}</option>
            @endforeach
        </select>
        <label class="flex h-10 items-center gap-2 text-sm font-medium text-gray-700">
            <input type="checkbox" name="offers" value="1" class="size-4 accent-brand-500" @checked($onlyOffers)>
            {{ __('marketplace.only_offers') }}
        </label>
        <div class="flex gap-2">
            <button type="submit" class="btn btn-primary h-10 flex-1">{{ __('landing.search_button') }}</button>
            @if ($term !== '' || $category || $onlyOffers)
                <a href="{{ route('products.index') }}" class="btn btn-ghost h-10">{{ __('landing.rfqs_clear') }}</a>
            @endif
        </div>
    </form>

    @if ($products->isEmpty())
        <x-empty-state icon="package" :title="__('marketplace.no_products')" :body="__('marketplace.no_products_body')" />
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($products as $product)
                <x-product-card :product="$product" />
            @endforeach
        </div>
        {{ $products->links() }}
    @endif
</x-landing.public-page>
