<?php

namespace App\Http\Requests\Supplier;

use App\Models\Product;
use App\Rules\NoContactDetails;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * A discount needs an original price, a lower one and an end date. A
     * discount that has already ended may stay as it is while other fields
     * are edited.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Product|null $product */
        $product = $this->route('product');
        $kept = $product ? $product->getMedia('images')->whereNotIn('id', $this->input('remove_images', []))->count() : 0;
        $endDateIsUnchanged = $product?->discount_ends_at !== null
            && $this->input('discount_ends_at') === $product->discount_ends_at->toDateString();

        return [
            'name' => ['required', 'string', 'max:180', new NoContactDetails],
            'description' => ['required', 'string', 'min:20', 'max:4000', new NoContactDetails],
            'category_id' => ['required', Rule::exists('categories', 'id')->whereNull('parent_id')->where('is_active', true)],
            'unit_id' => ['required', 'exists:units,id'],
            'price' => ['nullable', 'required_with:discount_price', 'numeric', 'gt:0', 'max:999999999'],
            'discount_price' => ['nullable', 'required_with:discount_ends_at', 'numeric', 'gt:0', 'lt:price'],
            'discount_ends_at' => array_filter([
                'nullable', 'required_with:discount_price', 'date_format:Y-m-d',
                $endDateIsUnchanged ? null : 'after_or_equal:today',
            ]),
            'available_quantity' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'min_order_quantity' => ['nullable', 'numeric', 'gt:0', 'max:99999999'],
            'lead_time_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'is_active' => ['boolean'],
            'images' => [$kept > 0 ? 'nullable' : 'required', 'array', 'max:'.max(0, Product::MAX_IMAGES - $kept)],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return collect([
            'name', 'description', 'category_id', 'unit_id', 'price', 'discount_price', 'discount_ends_at',
            'available_quantity', 'min_order_quantity', 'lead_time_days', 'images',
        ])->mapWithKeys(fn (string $field): array => [$field => __("marketplace.field_{$field}")])
            ->put('images.*', __('marketplace.field_images'))
            ->all();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
            'remove_images' => array_map('intval', (array) $this->input('remove_images', [])),
        ]);
    }
}
