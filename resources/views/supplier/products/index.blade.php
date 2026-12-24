<x-layouts.supplier current="products" :title="__('common.nav_products')">
    <div class="shell-page">
        <x-page-header :title="__('common.nav_products')" icon="package" :subtitle="__('marketplace.my_products_body')">
            <x-slot:actions>
                @if ($profile->isListed())
                    <a href="{{ route('companies.show', $profile) }}" class="btn btn-secondary">
                        <x-lucide name="eye" :size="15" />
                        {{ __('marketplace.view_public_page') }}
                    </a>
                @endif
                <a href="{{ route('supplier.products.create') }}" wire:navigate class="btn btn-primary">
                    <x-lucide name="plus" :size="15" />
                    {{ __('marketplace.add_product') }}
                </a>
            </x-slot:actions>
        </x-page-header>

        @unless ($profile->isListed())
            <x-alert tone="warning">{{ __('marketplace.products_hidden_until_verified') }}</x-alert>
        @endunless

        @if ($products->isEmpty())
            <x-empty-state icon="package" :title="__('marketplace.my_products_empty')" :body="__('marketplace.my_products_empty_body')">
                <a href="{{ route('supplier.products.create') }}" wire:navigate class="btn btn-primary btn-sm">{{ __('marketplace.add_product') }}</a>
            </x-empty-state>
        @else
            <div class="card divide-y divide-gray-100 overflow-hidden">
                @foreach ($products as $product)
                    <article class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center">
                        <div class="flex min-w-0 flex-1 items-center gap-3">
                            <span class="block size-16 shrink-0 overflow-hidden rounded-lg bg-gray-100">
                                @if ($image = $product->imageUrl())
                                    <img src="{{ $image }}" alt="" loading="lazy" class="size-full object-cover">
                                @endif
                            </span>
                            <div class="min-w-0">
                                <h2 class="truncate text-sm font-semibold text-gray-900">{{ $product->name }}</h2>
                                <p class="text-xs text-gray-500">{{ $product->category?->name }}</p>
                                <div class="mt-1 flex flex-wrap gap-1.5">
                                    @if ($product->isHiddenByAdmin())
                                        <x-badge tone="danger" size="sm">{{ __('marketplace.hidden_by_admin') }}</x-badge>
                                    @elseif ($product->is_active)
                                        <x-badge tone="success" size="sm">{{ __('marketplace.active') }}</x-badge>
                                    @else
                                        <x-badge size="sm">{{ __('marketplace.inactive') }}</x-badge>
                                    @endif
                                    @if ($product->isDiscounted())
                                        <x-badge tone="accent" size="sm">
                                            {{ __('marketplace.discount_badge', ['percent' => $product->discountPercent()]) }}
                                            · {{ __('marketplace.offer_ends', ['date' => $product->discount_ends_at->translatedFormat('j M')]) }}
                                        </x-badge>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <x-product-price :product="$product" class="sm:w-48" />
                        <div class="flex gap-2">
                            <a href="{{ route('supplier.products.edit', $product) }}" wire:navigate class="btn btn-secondary btn-sm">
                                <x-lucide name="edit" :size="14" />
                                {{ __('common.edit') }}
                            </a>
                            <form method="POST" action="{{ route('supplier.products.destroy', $product) }}"
                                  x-data x-on:submit="confirm(@js(__('marketplace.delete_product_confirm'))) || $event.preventDefault()">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger-outline btn-sm" aria-label="{{ __('marketplace.delete_product') }}">
                                    <x-lucide name="trash" :size="14" />
                                </button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>
            {{ $products->links() }}
        @endif
    </div>
</x-layouts.supplier>
