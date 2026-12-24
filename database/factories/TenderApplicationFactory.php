<?php

namespace Database\Factories;

use App\Enums\TenderApplicationStatus;
use App\Enums\TenderDepositStatus;
use App\Models\Tender;
use App\Models\TenderApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TenderApplication>
 */
class TenderApplicationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tender_id' => Tender::factory(),
            'supplier_id' => User::factory()->supplier(),
            'company_name' => fake()->company(),
            'commercial_reg_no' => fake()->numerify('######'),
            'tax_number' => fake()->numerify('###-###-###'),
            'contact_name' => fake()->name(),
            'contact_phone' => '01012345678',
            'contact_email' => fake()->safeEmail(),
            'status' => TenderApplicationStatus::New,
            'deposit_status' => TenderDepositStatus::Pending,
        ];
    }
}
