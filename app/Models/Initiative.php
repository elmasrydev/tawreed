<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedText;
use Database\Factories\InitiativeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

/**
 * A charity or community initiative, with the companies that took part.
 */
#[Fillable([
    'title_ar', 'title_en', 'summary_ar', 'summary_en', 'body_ar', 'body_en',
    'image_paths', 'held_on', 'is_published', 'sort',
])]
class Initiative extends Model
{
    /** @use HasFactory<InitiativeFactory> */
    use HasFactory, HasLocalizedText;

    public const IMAGE_DISK = 'public';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'image_paths' => 'array',
            'held_on' => 'date',
            'is_published' => 'boolean',
        ];
    }

    public function supplierProfiles(): BelongsToMany
    {
        return $this->belongsToMany(SupplierProfile::class);
    }

    /**
     * @return list<string>
     */
    public function imageUrls(): array
    {
        return array_map(
            fn (string $path): string => Storage::disk(self::IMAGE_DISK)->url($path),
            array_values($this->image_paths ?? []),
        );
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true)->orderBy('sort')->orderByDesc('held_on')->orderByDesc('id');
    }
}
