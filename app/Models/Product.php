<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Something a supplier sells, listed publicly while their company is verified.
 * A discount applies through the end of its last day, then ends on its own.
 */
#[Fillable([
    'supplier_profile_id', 'category_id', 'unit_id', 'name', 'description', 'price',
    'discount_price', 'discount_ends_at', 'available_quantity', 'min_order_quantity',
    'lead_time_days', 'is_active',
])]
class Product extends Model implements HasMedia
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, InteractsWithMedia, SoftDeletes;

    public const MAX_IMAGES = 6;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'discount_price' => 'decimal:2',
            'discount_ends_at' => 'date',
            'available_quantity' => 'decimal:3',
            'min_order_quantity' => 'decimal:3',
            'lead_time_days' => 'integer',
            'is_active' => 'boolean',
            'hidden_at' => 'datetime',
        ];
    }

    public function supplierProfile(): BelongsTo
    {
        return $this->belongsTo(SupplierProfile::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function isDiscounted(): bool
    {
        return $this->price !== null
            && $this->discount_price !== null
            && (float) $this->discount_price < (float) $this->price
            && $this->discount_ends_at !== null
            && $this->discount_ends_at->toDateString() >= now()->toDateString();
    }

    /**
     * What a buyer pays today, or null when the price is on request.
     */
    public function currentPrice(): ?float
    {
        $price = $this->isDiscounted() ? $this->discount_price : $this->price;

        return $price === null ? null : (float) $price;
    }

    /**
     * Rounded down, and at least 1, so a discount is never overstated.
     */
    public function discountPercent(): int
    {
        if (! $this->isDiscounted()) {
            return 0;
        }

        return max(1, (int) floor((1 - (float) $this->discount_price / (float) $this->price) * 100));
    }

    /**
     * Hidden by an admin, whatever the supplier's own setting.
     */
    public function isHiddenByAdmin(): bool
    {
        return $this->hidden_at !== null;
    }

    public function isPubliclyVisible(): bool
    {
        return self::query()->whereKey($this->getKey())->published()->exists();
    }

    public function imageUrl(string $conversion = 'thumb'): ?string
    {
        $media = $this->getFirstMedia('images');

        return $media?->getAvailableUrl([$conversion]);
    }

    /**
     * A quantity without trailing zeros, e.g. "500" or "2.5".
     */
    public static function formatQuantity(string|float|null $quantity): ?string
    {
        return $quantity === null ? null : rtrim(rtrim(number_format((float) $quantity, 3), '0'), '.');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('images')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')->width(600)->height(450)->nonQueued();
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_active', true)
            ->whereNull('hidden_at')
            ->whereHas('supplierProfile', fn (Builder $profile) => $profile->listed());
    }

    #[Scope]
    protected function discounted(Builder $query): void
    {
        $query->whereNotNull('price')
            ->whereColumn('discount_price', '<', 'price')
            ->whereDate('discount_ends_at', '>=', now()->toDateString());
    }

    #[Scope]
    protected function search(Builder $query, string $term): void
    {
        $query->where(fn (Builder $inner) => $inner
            ->where('name', 'like', "%{$term}%")
            ->orWhere('description', 'like', "%{$term}%"));
    }
}
