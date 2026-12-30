<?php

namespace Database\Factories;

use App\Models\AdminRole;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AdminRole>
 */
class AdminRoleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name_ar' => 'دور '.fake()->unique()->numerify('####'),
            'name_en' => fake()->unique()->jobTitle(),
            'permissions' => [],
        ];
    }
}
