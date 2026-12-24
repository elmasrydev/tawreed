<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'supplier_profile_id' => fn (): int => User::factory()->supplier()->create()->supplierProfile->id,
            'category_id' => fn (): int => Category::query()->whereNull('parent_id')->value('id') ?? Category::factory()->create()->id,
            'unit_id' => fn (): int => Unit::query()->value('id') ?? Unit::factory()->create()->id,
            'name' => ucfirst(fake()->words(3, true)),
            'description' => fake()->paragraph(),
            'price' => 200,
            'available_quantity' => 500,
            'min_order_quantity' => 10,
            'lead_time_days' => 7,
            'is_active' => true,
        ];
    }

    public function discounted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'price' => 200,
            'discount_price' => 150,
            'discount_ends_at' => now()->addWeek(),
        ]);
    }

    public function expiredDiscount(): static
    {
        return $this->state(fn (array $attributes): array => [
            'price' => 200,
            'discount_price' => 150,
            'discount_ends_at' => now()->subDay(),
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => ['is_active' => false]);
    }
}
