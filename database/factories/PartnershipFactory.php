<?php

namespace Database\Factories;

use App\Models\Partnership;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Partnership>
 */
class PartnershipFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->supplier(),
            'starts_on' => now()->subMonth(),
            'ends_on' => now()->addYear(),
            'priority' => 0,
            'is_active' => true,
        ];
    }
}
