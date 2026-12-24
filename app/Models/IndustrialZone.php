<?php

namespace App\Models;

use App\Models\Concerns\HasBilingualName;
use Database\Factories\IndustrialZoneFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['governorate_id', 'slug', 'name_ar', 'name_en', 'is_active', 'sort'])]
class IndustrialZone extends Model
{
    /** @use HasFactory<IndustrialZoneFactory> */
    use HasBilingualName, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }

    public function supplierProfiles(): HasMany
    {
        return $this->hasMany(SupplierProfile::class);
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort')->orderBy('id');
    }
}
