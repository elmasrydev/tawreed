<?php

namespace App\Models;

use App\Enums\RfqStatus;
use App\Enums\SupplyType;
use Database\Factories\RfqFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

#[Fillable([
    'target_supplier_id', 'product_id', 'buyer_id', 'category_id', 'subcategory_id', 'unit_id', 'governorate_id',
    'title', 'product_name', 'specs', 'quantity', 'delivery_date', 'supply_type', 'recurrence_note',
    'quote_deadline', 'notes', 'status',
])]
class Rfq extends Model implements HasMedia
{
    /** @use HasFactory<RfqFactory> */
    use HasFactory, InteractsWithMedia, SoftDeletes;

    /**
     * A request is flagged "ending soon" this many days before its quote deadline.
     */
    public const ENDING_SOON_DAYS = 2;

    protected static function booted(): void
    {
        static::creating(function (self $rfq): void {
            $rfq->reference ??= self::nextReference();
        });
    }

    /**
     * Sequential per-year reference shown to both sides, e.g. RFQ-2026-00042.
     */
    public static function nextReference(): string
    {
        $prefix = 'RFQ-'.now()->year.'-';

        $latest = self::withTrashed()
            ->where('reference', 'like', $prefix.'%')
            ->orderByDesc('reference')
            ->value('reference');

        $next = $latest ? ((int) substr($latest, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'delivery_date' => 'date',
            'quote_deadline' => 'date',
            'published_at' => 'datetime',
            'awarded_at' => 'datetime',
            'quantity' => 'decimal:3',
            'quotes_count' => 'integer',
            'best_price' => 'decimal:2',
            'status' => RfqStatus::class,
            'supply_type' => SupplyType::class,
        ];
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    /**
     * The one supplier this request is addressed to, or null when it is open
     * to every supplier.
     */
    public function targetSupplier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_supplier_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function isTargeted(): bool
    {
        return $this->target_supplier_id !== null;
    }

    /**
     * A request addressed to one supplier is kept from every other supplier.
     */
    public function isVisibleToSupplier(User $supplier): bool
    {
        return ! $this->isTargeted() || $this->target_supplier_id === $supplier->id;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'subcategory_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class);
    }

    public function awardedQuote(): BelongsTo
    {
        return $this->belongsTo(Quote::class, 'awarded_quote_id');
    }

    public function conversation(): HasOne
    {
        return $this->hasOne(Conversation::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function isOpen(): bool
    {
        return $this->status === RfqStatus::Open;
    }

    /**
     * An unpublished request the buyer can still resume in the wizard. Drafts
     * may be incomplete, so every field other than the title can be null.
     */
    public function isDraft(): bool
    {
        return $this->status === RfqStatus::Draft;
    }

    public function acceptsQuotes(): bool
    {
        return $this->status->acceptsQuotes()
            && $this->quote_deadline !== null
            && ! $this->quote_deadline->isPast();
    }

    public function isEndingSoon(): bool
    {
        return $this->isOpen()
            && $this->quote_deadline?->isFuture() === true
            && now()->diffInDays($this->quote_deadline, absolute: true) <= self::ENDING_SOON_DAYS;
    }

    /**
     * The quantity without trailing zeros, e.g. "500" or "2.5", or null while a
     * draft has none yet.
     */
    public function formattedQuantity(): ?string
    {
        if ($this->quantity === null) {
            return null;
        }

        return rtrim(rtrim(number_format((float) $this->quantity, 3), '0'), '.');
    }

    /**
     * "Category › Sub-category", or null while a draft has no category yet.
     */
    public function categoryPath(): ?string
    {
        if ($this->category === null) {
            return null;
        }

        return collect([$this->category->name, $this->subcategory?->name])->filter()->implode(' › ');
    }

    /**
     * What a supplier is allowed to see about the buyer while the request is open.
     */
    public function anonymousBuyerLabel(): string
    {
        return $this->buyer->buyerProfile?->anonymousLabel() ?? '';
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('attachments');
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')->width(600)->height(600)->nonQueued();
    }

    #[Scope]
    protected function browsable(Builder $query): void
    {
        $query->whereIn('status', RfqStatus::browsable())
            ->whereDate('quote_deadline', '>=', now()->toDateString());
    }

    /**
     * Open requests anyone may see, leaving out those sent to one supplier.
     */
    #[Scope]
    protected function publiclyListed(Builder $query): void
    {
        $query->browsable()->whereNull('target_supplier_id');
    }

    /**
     * Matches the term against the title, the product name and the specs.
     */
    #[Scope]
    protected function search(Builder $query, string $term): void
    {
        $query->where(fn (Builder $inner) => $inner
            ->where('title', 'like', "%{$term}%")
            ->orWhere('product_name', 'like', "%{$term}%")
            ->orWhere('specs', 'like', "%{$term}%"));
    }

    /**
     * Requests filed under the category, whether it is a main category or
     * one of its sub-categories.
     */
    #[Scope]
    protected function inCategory(Builder $query, Category $category): void
    {
        $query->where($category->isMain() ? 'category_id' : 'subcategory_id', $category->id);
    }

    /**
     * Requests the supplier may browse and quote: every public one, whatever
     * its category or governorate, and those addressed to them alone.
     */
    #[Scope]
    protected function visibleToSupplier(Builder $query, User $supplier): void
    {
        $query->where(fn (Builder $either) => $either
            ->whereNull('target_supplier_id')
            ->orWhere('target_supplier_id', $supplier->id));
    }

    /**
     * Requests in the supplier's line of work: their categories and coverage
     * governorates. This decides who is notified, not what a supplier may see
     * or quote. A supplier with no categories on file is matched on coverage
     * alone. A request addressed to one supplier matches that supplier
     * whatever their categories, and nobody else.
     */
    #[Scope]
    protected function matchingSupplier(Builder $query, ?SupplierProfile $profile): void
    {
        if ($profile === null) {
            $query->whereRaw('1 = 0');

            return;
        }

        $categoryIds = $profile->categories()->pluck('categories.id')->all();
        $governorateIds = $profile->governorates()->pluck('governorates.id')->all();

        $query->where(fn (Builder $either) => $either
            ->where('target_supplier_id', $profile->user_id)
            ->orWhere(fn (Builder $public) => $public
                ->whereNull('target_supplier_id')
                ->when($categoryIds !== [], fn (Builder $query) => $query->where(
                    fn (Builder $inner) => $inner->whereIn('category_id', $categoryIds)->orWhereIn('subcategory_id', $categoryIds)
                ))
                ->when($governorateIds !== [], fn (Builder $query) => $query->whereIn('governorate_id', $governorateIds))));
    }

    /**
     * Hides requests the supplier posted themselves from a buyer account that
     * shares their email or phone.
     */
    #[Scope]
    protected function notPostedByLinkedAccountOf(Builder $query, User $supplier): void
    {
        $query->whereNotIn('buyer_id', $supplier->linkedAccounts()->modelKeys());
    }

    /**
     * Whether the request was posted from the supplier's own buyer account,
     * recognised by a shared email or phone.
     */
    public function isPostedByLinkedAccountOf(User $supplier): bool
    {
        return $this->buyer !== null
            && $this->buyer_id !== $supplier->id
            && $this->buyer->sharesContactWith($supplier);
    }

    #[Scope]
    protected function forBuyer(Builder $query, User $buyer): void
    {
        $query->where('buyer_id', $buyer->id);
    }
}
