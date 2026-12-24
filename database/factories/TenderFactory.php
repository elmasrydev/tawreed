<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Governorate;
use App\Models\Tender;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tender>
 */
class TenderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'number' => 'T-'.fake()->unique()->numerify('######'),
            'title_ar' => 'مناقصة '.fake()->word(),
            'title_en' => fake()->sentence(4),
            'entity_ar' => 'جهة '.fake()->word(),
            'entity_en' => fake()->company(),
            'category_id' => fn (): int => Category::query()->whereNull('parent_id')->value('id') ?? Category::factory()->create()->id,
            'governorate_id' => fn (): int => Governorate::query()->value('id') ?? Governorate::factory()->create()->id,
            'deadline_at' => now()->addMonth(),
            'deposit_egp' => 5000,
            'is_published' => true,
        ];
    }

    public function unpublished(): static
    {
        return $this->state(fn (array $attributes): array => ['is_published' => false]);
    }

    public function closed(): static
    {
        return $this->state(fn (array $attributes): array => ['deadline_at' => now()->subDay()]);
    }
}
