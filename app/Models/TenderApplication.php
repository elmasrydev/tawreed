<?php

namespace App\Models;

use App\Enums\TenderApplicationStatus;
use App\Enums\TenderDepositStatus;
use Database\Factories\TenderApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * A supplier's application to a tender. Company details are copied as they
 * were submitted, so later profile edits do not rewrite the application.
 */
#[Fillable([
    'tender_id', 'supplier_id', 'company_name', 'commercial_reg_no', 'tax_number',
    'contact_name', 'contact_phone', 'contact_email', 'notes', 'status', 'admin_note',
    'deposit_status', 'handled_by',
])]
class TenderApplication extends Model implements HasMedia
{
    /** @use HasFactory<TenderApplicationFactory> */
    use HasFactory, InteractsWithMedia;

    public const MAX_DOCUMENTS = 8;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TenderApplicationStatus::class,
            'deposit_status' => TenderDepositStatus::class,
        ];
    }

    public function tender(): BelongsTo
    {
        return $this->belongsTo(Tender::class)->withTrashed();
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supplier_id');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    /**
     * Private, like the legal documents: only the applicant and admins.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('documents')->useDisk(config('filesystems.documents_disk'));
    }
}
