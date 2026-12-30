<?php

namespace Database\Factories;

use App\Enums\AdminAbility;
use App\Enums\AdminPermission;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\AdminRole;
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

    /**
     * A super admin who has already set up two-factor sign-in.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Admin,
            'is_super_admin' => true,
            'app_authentication_secret' => 'JBSWY3DPEHPK3PXP',
        ]);
    }

    public function withoutTwoFactor(): static
    {
        return $this->state(fn (array $attributes): array => ['app_authentication_secret' => null]);
    }

    /**
     * An admin who may do everything, but only in some sections of the panel.
     */
    public function limitedAdmin(AdminPermission ...$permissions): static
    {
        return $this->adminWithRole(AdminRole::factory()->state([
            'permissions' => collect($permissions)
                ->mapWithKeys(fn (AdminPermission $permission): array => [
                    $permission->value => array_map(fn (AdminAbility $ability): string => $ability->value, $permission->abilities()),
                ])
                ->all(),
        ]));
    }

    public function adminWithRole(AdminRole|AdminRoleFactory $role): static
    {
        return $this->admin()->state(fn (array $attributes): array => [
            'is_super_admin' => false,
            'admin_role_id' => $role,
        ]);
    }

    public function suspended(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => UserStatus::Suspended]);
    }
}
