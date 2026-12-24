<?php

namespace App\Actions\Supplier;

use App\Enums\NotificationType;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use App\Models\SupplierProfile;
use App\Services\Notifier;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class SaveProduct
{
    public function __construct(private Notifier $notifier) {}

    /**
     * Creates or updates a product with its images, and tells the team when
     * a new discount goes live.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $images
     * @param  array<int, int>  $removedImageIds
     */
    public function handle(SupplierProfile $profile, array $data, array $images = [], array $removedImageIds = [], ?Product $product = null): Product
    {
        return DB::transaction(function () use ($profile, $data, $images, $removedImageIds, $product): Product {
            $product ??= $profile->products()->make();
            $product->fill($data);

            $isNewDiscount = $product->isDirty(['discount_price', 'discount_ends_at']);
            $product->save();

            $product->getMedia('images')->whereIn('id', $removedImageIds)->each->delete();

            foreach ($images as $image) {
                $product->addMedia($image)->toMediaCollection('images');
            }

            if ($isNewDiscount && $product->isDiscounted()) {
                $this->notifier->sendToAdmins(NotificationType::AdminDiscount, 'admin_product_discounted', [
                    'company' => $profile->company_name,
                    'product' => $product->name,
                    'percent' => $product->discountPercent(),
                ], ProductResource::getUrl());
            }

            return $product;
        });
    }
}
