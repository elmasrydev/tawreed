<?php

namespace Database\Factories;

use App\Models\Initiative;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Initiative>
 */
class InitiativeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title_ar' => 'مبادرة '.fake()->word(),
            'title_en' => fake()->sentence(4),
            'summary_ar' => 'ملخص '.fake()->sentence(),
            'summary_en' => fake()->sentence(),
            'body_ar' => fake()->paragraph(),
            'body_en' => fake()->paragraph(),
            'held_on' => now()->subWeek(),
            'is_published' => true,
            'sort' => 0,
        ];
    }

    public function unpublished(): static
    {
        return $this->state(fn (array $attributes): array => ['is_published' => false]);
    }
}
