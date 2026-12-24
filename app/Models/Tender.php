<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedText;
use Database\Factories\TenderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * A tender the team lists. Suppliers apply through the platform and the team
 * takes the application from there.
 */
#[Fillable([
    'number', 'title_ar', 'title_en', 'entity_ar', 'entity_en', 'description_ar', 'description_en',
    'category_id', 'governorate_id', 'deadline_at', 'booklet_price_egp', 'deposit_egp', 'is_published',
])]
class Tender extends Model implements HasMedia
{
    /** @use HasFactory<TenderFactory> */
    use HasFactory, HasLocalizedText, InteractsWithMedia, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'deadline_at' => 'datetime',
            'booklet_price_egp' => 'decimal:2',
            'deposit_egp' => 'decimal:2',
            'is_published' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(TenderApplication::class);
    }

    public function acceptsApplications(): bool
    {
        return $this->is_published && $this->deadline_at->isFuture();
    }

    public function requiresDeposit(): bool
    {
        return (float) $this->deposit_egp > 0;
    }

    /**
     * The conditions booklet is public; it is streamed through the app so an
     * unpublished tender's file cannot be reached.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('booklet')
            ->singleFile()
            ->useDisk(config('filesystems.documents_disk'));
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true);
    }

    #[Scope]
    protected function open(Builder $query): void
    {
        $query->where('is_published', true)->where('deadline_at', '>', now());
    }
}
