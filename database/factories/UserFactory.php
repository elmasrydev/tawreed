<?php

namespace Database\Factories;

use App\Enums\AdminPermission;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '01'.fake()->unique()->numerify('#########'),
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::Buyer,
            'locale' => 'ar',
            'status' => UserStatus::Active,
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes): array => [
            'email_verified_at' => null,
            'phone_verified_at' => null,
        ]);
    }

    public function buyer(): static
    {
        return $this->state(fn (array $attributes): array => ['role' => UserRole::Buyer])
            ->has(BuyerProfileFactory::new(), 'buyerProfile');
    }

    public function supplier(): static
    {
        return $this->state(fn (array $attributes): array => ['role' => UserRole::Supplier])
            ->has(SupplierProfileFactory::new(), 'supplierProfile');
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes): array => ['role' => UserRole::Admin, 'is_super_admin' => true]);
    }

    /**
     * An admin limited to some sections of the panel.
     */
    public function limitedAdmin(AdminPermission ...$permissions): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Admin,
            'is_super_admin' => false,
            'admin_permissions' => array_map(fn (AdminPermission $permission): string => $permission->value, $permissions),
        ]);
    }

    public function suspended(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => UserStatus::Suspended]);
    }
}
