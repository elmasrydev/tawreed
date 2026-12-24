<?php

namespace Database\Factories;

use App\Models\Governorate;
use App\Models\IndustrialZone;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IndustrialZone>
 */
class IndustrialZoneFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'governorate_id' => Governorate::factory(),
            'slug' => fake()->unique()->slug(3),
            'name_ar' => 'منطقة '.fake()->unique()->city(),
            'name_en' => fake()->unique()->city().' Industrial Zone',
            'is_active' => true,
            'sort' => 0,
        ];
    }
}
