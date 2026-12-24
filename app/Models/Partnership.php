<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Concerns\HasLocalizedText;
use Database\Factories\PartnershipFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * An admin's decision to show a company as a partner of the platform. Whether
 * it is a supplier or a buyer partner follows from the company's account.
 */
#[Fillable([
    'user_id', 'logo_path', 'description_ar', 'description_en',
    'starts_on', 'ends_on', 'priority', 'is_active',
])]
class Partnership extends Model
{
    /** @use HasFactory<PartnershipFactory> */
    use HasFactory, HasLocalizedText;

    public const LOGO_DISK = 'public';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'priority' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function companyName(): string
    {
        return (string) ($this->user?->supplierProfile?->company_name
            ?? $this->user?->buyerProfile?->company_name
            ?? $this->user?->name);
    }

    /**
     * The logo uploaded for the partnership, or the supplier's own.
     */
    public function logoUrl(): ?string
    {
        if ($this->logo_path) {
            return Storage::disk(self::LOGO_DISK)->url($this->logo_path);
        }

        return $this->user?->supplierProfile?->getFirstMediaUrl('logo') ?: null;
    }

    /**
     * Supplier partners open their company page; buyers have none, so theirs
     * is the partner page.
     */
    public function profileUrl(): string
    {
        return $this->user?->supplierProfile
            ? route('companies.show', $this->user->supplierProfile)
            : route('partners.show', $this);
    }

    /**
     * Partnerships running today, highest priority first. A supplier must
     * still be verified, and no suspended account is shown.
     */
    #[Scope]
    protected function current(Builder $query): void
    {
        $query->where('is_active', true)
            ->whereDate('starts_on', '<=', now()->toDateString())
            ->where(fn (Builder $q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', now()->toDateString()))
            ->whereHas('user', fn (Builder $user) => $user
                ->where('status', UserStatus::Active)
                ->where(fn (Builder $q) => $q
                    ->where(fn (Builder $buyer) => $buyer->where('role', UserRole::Buyer)->whereHas('buyerProfile'))
                    ->orWhereHas('supplierProfile', fn (Builder $profile) => $profile->listed())))
            ->orderByDesc('priority')
            ->orderBy('id');
    }
}
