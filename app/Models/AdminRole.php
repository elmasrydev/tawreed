<?php

namespace App\Models;

use App\Enums\AdminAbility;
use App\Enums\AdminPermission;
use App\Models\Concerns\HasBilingualName;
use Database\Factories\AdminRoleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One row of the admin permission matrix: what its holders may do in each
 * section of the panel. Super admins are above roles and have none.
 */
#[Fillable(['name_ar', 'name_en', 'permissions'])]
class AdminRole extends Model
{
    /** @use HasFactory<AdminRoleFactory> */
    use HasBilingualName, HasFactory;

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function allows(AdminPermission $permission, AdminAbility $ability): bool
    {
        $granted = $this->permissions[$permission->value] ?? [];

        return in_array(AdminAbility::View->value, $granted, true)
            && in_array($ability->value, $granted, true);
    }

    /**
     * Section => abilities. Whatever a section does not support is dropped,
     * and holding any ability in a section includes seeing it.
     *
     * @return Attribute<array<string, list<string>>, array<string, list<string>>|null>
     */
    protected function permissions(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): array => json_decode($value ?? '[]', true),
            set: fn (?array $value): string => json_encode((object) self::normalize($value ?? [])),
        );
    }

    /**
     * @param  array<string, mixed>  $permissions
     * @return array<string, list<string>>
     */
    private static function normalize(array $permissions): array
    {
        $normalized = [];

        foreach (AdminPermission::cases() as $section) {
            $supported = array_map(fn (AdminAbility $ability): string => $ability->value, $section->abilities());
            $granted = array_intersect($supported, (array) ($permissions[$section->value] ?? []));

            if ($granted !== []) {
                $normalized[$section->value] = array_values(array_unique([AdminAbility::View->value, ...$granted]));
            }
        }

        return $normalized;
    }
}
