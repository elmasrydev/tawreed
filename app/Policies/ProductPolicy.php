<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    /**
     * Suppliers manage only their own products.
     */
    public function manage(User $user, Product $product): bool
    {
        return $user->id === $product->supplierProfile->user_id;
    }
}
