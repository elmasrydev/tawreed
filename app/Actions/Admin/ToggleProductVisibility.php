<?php

namespace App\Actions\Admin;

use App\Enums\NotificationType;
use App\Models\Product;
use App\Services\Notifier;

class ToggleProductVisibility
{
    public function __construct(private Notifier $notifier) {}

    /**
     * Hides a product from the public site, or lifts that. The supplier's own
     * on/off setting is untouched.
     */
    public function handle(Product $product): Product
    {
        $product->forceFill(['hidden_at' => $product->isHiddenByAdmin() ? null : now()])->save();

        $this->notifier->send(
            $product->supplierProfile->user,
            NotificationType::AccountReviewed,
            $product->isHiddenByAdmin() ? 'product_hidden' : 'product_restored',
            ['product' => $product->name],
            route('supplier.products.index'),
        );

        return $product;
    }
}
