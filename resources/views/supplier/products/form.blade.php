@php
    $title = $product ? __('marketplace.edit_product') : __('marketplace.add_product');
    $number = fn (string $field): ?string => $product?->{$field} === null ? null : str_replace(',', '', App\Models\Product::formatQuantity($product->{$field}));
    $images = $product?->getMedia('images') ?? collect();
    $removed = array_map('intval', (array) old('remove_images', []));
@endphp

<x-layouts.supplier current="products" :title="$title">
    <div class="shell-page max-w-[900px]">
        <x-page-header :title="$title" :back="route('supplier.products.index')" :back-label="__('common.nav_products')" />

        @if ($product?->isHiddenByAdmin())
            <x-alert tone="danger">{{ __('marketplace.hidden_by_admin_hint') }}</x-alert>
        @endif

        <form method="POST" enctype="multipart/form-data" class="flex flex-col gap-5"
              action="{{ $product ? route('supplier.products.update', $product) : route('supplier.products.store') }}">
            @csrf
            @if ($product) @method('PUT') @endif

            <section class="card grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
                <div class="sm:col-span-2">
                    <x-field name="name" :label="__('marketplace.field_name')" :value="$product?->name" required maxlength="180" />
                </div>
                <div>
                    <label for="category_id" class="label">{{ __('marketplace.field_category_id') }}</label>
                    <select id="category_id" name="category_id" required @class(['input', 'input-error' => $errors->has('category_id')])>
                        <option value="">—</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((int) old('category_id', $product?->category_id) === $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id') <p class="error-text">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="unit_id" class="label">{{ __('marketplace.field_unit_id') }}</label>
                    <select id="unit_id" name="unit_id" required @class(['input', 'input-error' => $errors->has('unit_id')])>
                        <option value="">—</option>
                        @foreach ($units as $unit)
                            <option value="{{ $unit->id }}" @selected((int) old('unit_id', $product?->unit_id) === $unit->id)>{{ $unit->name }}</option>
                        @endforeach
                    </select>
                    @error('unit_id') <p class="error-text">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="description" class="label">{{ __('marketplace.field_description') }}</label>
                    <textarea id="description" name="description" rows="6" required minlength="20" maxlength="4000"
                              @class(['input', 'input-error' => $errors->has('description')])>{{ old('description', $product?->description) }}</textarea>
                    <p class="helper">{{ __('marketplace.no_contact_hint') }}</p>
                    @error('description') <p class="error-text">{{ $message }}</p> @enderror
                </div>
            </section>

            <section class="card grid gap-4 p-5 sm:grid-cols-3 sm:p-6">
                <h2 class="card-title sm:col-span-3"><x-lucide name="tag" :size="16" class="text-brand-500" />{{ __('marketplace.price_section') }}</h2>
                <x-field name="price" type="number" step="0.01" min="0.01" :label="__('marketplace.field_price')" :value="$product?->price" :hint="__('marketplace.price_hint')" />
                <x-field name="discount_price" type="number" step="0.01" min="0.01" :label="__('marketplace.field_discount_price')" :value="$product?->discount_price" />
                <x-field name="discount_ends_at" type="date" :label="__('marketplace.field_discount_ends_at')" :value="$product?->discount_ends_at?->toDateString()" :hint="__('marketplace.discount_hint')" />
            </section>

            <section class="card grid gap-4 p-5 sm:grid-cols-3 sm:p-6">
                <h2 class="card-title sm:col-span-3"><x-lucide name="truck" :size="16" class="text-brand-500" />{{ __('marketplace.supply_section') }}</h2>
                <x-field name="available_quantity" type="number" step="any" min="0" :label="__('marketplace.field_available_quantity')" :value="$number('available_quantity')" />
                <x-field name="min_order_quantity" type="number" step="any" min="0" :label="__('marketplace.field_min_order_quantity')" :value="$number('min_order_quantity')" />
                <x-field name="lead_time_days" type="number" min="0" max="365" :label="__('marketplace.field_lead_time_days')" :value="$product?->lead_time_days" :hint="__('marketplace.in_days')" />
            </section>

            <section class="card flex flex-col gap-4 p-5 sm:p-6">
                <h2 class="card-title"><x-lucide name="image" :size="16" class="text-brand-500" />{{ __('marketplace.field_images') }}</h2>
                @if ($images->isNotEmpty())
                    <div class="flex flex-wrap gap-3">
                        @foreach ($images as $image)
                            <label class="flex cursor-pointer flex-col gap-1.5 text-xs text-gray-600">
                                <img src="{{ $image->getAvailableUrl(['thumb']) }}" alt="" class="h-20 w-28 rounded-lg border border-gray-200 object-cover">
                                <span class="flex items-center gap-1.5">
                                    <input type="checkbox" name="remove_images[]" value="{{ $image->id }}" class="accent-danger-600" @checked(in_array($image->id, $removed, true))>
                                    {{ __('marketplace.remove_image') }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                @endif
                <x-file-drop name="images[]" id="images" multiple accept=".jpg,.jpeg,.png,.webp" :hint="__('marketplace.images_hint', ['count' => App\Models\Product::MAX_IMAGES])" />
                @error('images') <p class="error-text">{{ $message }}</p> @enderror
                @error('images.*') <p class="error-text">{{ $message }}</p> @enderror
            </section>

            <label class="card flex cursor-pointer items-center gap-3 p-5 text-sm font-medium text-gray-700">
                <input type="checkbox" name="is_active" value="1" class="size-4 accent-brand-500" @checked($errors->any() ? old('is_active') : ($product?->is_active ?? true))>
                {{ __('marketplace.show_product') }}
            </label>

            <div class="flex justify-end gap-2">
                <a href="{{ route('supplier.products.index') }}" wire:navigate class="btn btn-secondary">{{ __('ui.cancel') }}</a>
                <button type="submit" class="btn btn-primary">{{ __('ui.save') }}</button>
            </div>
        </form>
    </div>
</x-layouts.supplier>
