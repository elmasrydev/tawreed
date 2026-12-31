<?php

namespace App\Models;

use App\Enums\CompanyType;
use App\Enums\DocumentStatus;
use App\Enums\QuoteStatus;
use App\Enums\RfqStatus;
use App\Enums\SupplierDocumentType;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use Database\Factories\SupplierProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

#[Fillable([
    'user_id', 'company_name', 'company_type', 'governorate_id', 'industrial_zone_id', 'commercial_reg_no', 'tax_number', 'facility_address',
    'activity_description', 'payment_method', 'years_active',
    'verification_status', 'verification_note',
])]
class SupplierProfile extends Model implements HasMedia
{
    /** @use HasFactory<SupplierProfileFactory> */
    use HasFactory, InteractsWithMedia;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'verification_status' => VerificationStatus::class,
            'company_type' => CompanyType::class,
            'verified_at' => 'datetime',
            'first_verified_at' => 'datetime',
            'catalog_approved_at' => 'datetime',
            'rating_avg' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Where the company is based, as opposed to the governorates it serves.
     */
    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }

    public function industrialZone(): BelongsTo
    {
        return $this->belongsTo(IndustrialZone::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function governorates(): BelongsToMany
    {
        return $this->belongsToMany(Governorate::class, 'supplier_governorate');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(SupplierDocument::class);
    }

    /**
     * Accepted documents the supplier can attach again without uploading them.
     *
     * @return Collection<int, SupplierDocument>
     */
    public function reusableDocuments(): Collection
    {
        return $this->documents()
            ->where('status', DocumentStatus::Accepted)
            ->with('media')
            ->get()
            ->filter(fn (SupplierDocument $document): bool => $document->hasMedia('file'))
            ->values();
    }

    public function portfolioItems(): HasMany
    {
        return $this->hasMany(PortfolioItem::class)->latest();
    }

    /**
     * Requests this supplier won, newest first: the "successful deals" shown
     * on the profile. Removed requests are left out.
     */
    public function awardedRfqs(): HasManyThrough
    {
        return $this->hasManyThrough(Rfq::class, Quote::class, 'supplier_id', 'awarded_quote_id', 'user_id', 'id')
            ->where('quotes.status', QuoteStatus::Selected)
            ->where('rfqs.status', RfqStatus::Awarded)
            ->latest('rfqs.awarded_at');
    }

    /**
     * The catalogue is an uploaded file that could carry contact details, so
     * nobody else sees it until an admin has checked it.
     */
    public function hasPublicCatalog(): bool
    {
        return $this->catalog_approved_at !== null && $this->hasMedia('catalog');
    }

    /**
     * Whether the company has a public page.
     */
    public function isListed(): bool
    {
        return $this->isVerified() && $this->user !== null && ! $this->user->isSuspended();
    }

    public function isVerified(): bool
    {
        return $this->verification_status === VerificationStatus::Verified;
    }

    public function canSubmitQuotes(): bool
    {
        return $this->verification_status->allowsQuoting();
    }

    /**
     * A supplier may only be verified once every required legal document has
     * been reviewed and accepted.
     */
    public function hasAcceptedRequiredDocuments(): bool
    {
        $required = SupplierDocumentType::required();

        return $this->documents()
            ->whereIn('type', $required)
            ->where('status', DocumentStatus::Accepted)
            ->distinct()
            ->count('type') === count($required);
    }

    /**
     * Takes the badge from a verified supplier until an admin approves them
     * again. Anyone else keeps their status. Returns whether it changed.
     */
    public function returnToReview(): bool
    {
        if (! $this->isVerified()) {
            return false;
        }

        return $this->forceFill([
            'verification_status' => VerificationStatus::Pending,
            'verification_note' => null,
            'verified_at' => null,
        ])->save();
    }

    /**
     * Lifting a suspension restores the verified badge only when the documents
     * still back it; otherwise the supplier goes back into the review queue.
     */
    public function statusAfterReactivation(): VerificationStatus
    {
        return $this->hasAcceptedRequiredDocuments() ? VerificationStatus::Verified : VerificationStatus::Pending;
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('logo')->singleFile();
        $this->addMediaCollection('catalog')->singleFile()->useDisk(config('filesystems.documents_disk'));
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')->width(400)->height(400)->performOnCollections('logo')->nonQueued();
    }

    /**
     * Companies shown publicly: verified, with an account in good standing.
     */
    #[Scope]
    protected function listed(Builder $query): void
    {
        $query->where('verification_status', VerificationStatus::Verified)
            ->whereHas('user', fn (Builder $user) => $user->where('status', UserStatus::Active));
    }

    /**
     * Companies based in the governorate. One that has not said where it is
     * based counts wherever it delivers.
     */
    #[Scope]
    protected function inGovernorate(Builder $query, Governorate $governorate): void
    {
        $query->where(fn (Builder $inner) => $inner
            ->where('governorate_id', $governorate->id)
            ->orWhere(fn (Builder $unset) => $unset
                ->whereNull('governorate_id')
                ->whereHas('governorates', fn (Builder $covered) => $covered->whereKey($governorate->id))));
    }

    /**
     * Suppliers to notify about a request: the one it is addressed to, or for a
     * public request everyone whose categories and coverage fit. The mirror
     * of Rfq::matchingSupplier().
     */
    #[Scope]
    protected function matchingRfq(Builder $query, Rfq $rfq): void
    {
        if ($rfq->target_supplier_id !== null) {
            $query->where('user_id', $rfq->target_supplier_id);

            return;
        }

        $categoryIds = array_values(array_filter([$rfq->category_id, $rfq->subcategory_id]));

        $query
            ->where(fn (Builder $inner) => $inner->doesntHave('categories')
                ->orWhereHas('categories', fn (Builder $category) => $category->whereKey($categoryIds)))
            ->where(fn (Builder $inner) => $inner->doesntHave('governorates')
                ->orWhereHas('governorates', fn (Builder $governorate) => $governorate->whereKey($rfq->governorate_id)));
    }

    #[Scope]
    protected function verified(Builder $query): void
    {
        $query->where('verification_status', VerificationStatus::Verified);
    }

    #[Scope]
    protected function awaitingReview(Builder $query): void
    {
        $query->where('verification_status', VerificationStatus::Pending);
    }
}
