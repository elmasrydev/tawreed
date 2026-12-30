<?php

namespace App\Actions\Supplier;

use App\Enums\DocumentStatus;
use App\Enums\NotificationType;
use App\Enums\SupplierDocumentType;
use App\Enums\VerificationStatus;
use App\Filament\Resources\SupplierProfiles\SupplierProfileResource;
use App\Models\SupplierDocument;
use App\Models\SupplierProfile;
use App\Services\Notifier;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class UploadSupplierDocument
{
    public function __construct(private Notifier $notifier) {}

    /**
     * Adds a legal document, or replaces the one of the same type. Any new file
     * needs a fresh review. A rejected supplier who re-uploads goes back into
     * the verification queue, and so does a verified one who replaces an
     * accepted mandatory document: their badge waits for the new file.
     */
    public function handle(SupplierProfile $profile, SupplierDocumentType $type, UploadedFile $file): SupplierDocument
    {
        return DB::transaction(function () use ($profile, $type, $file): SupplierDocument {
            $document = $profile->documents()->firstOrNew(['type' => $type]);

            $replacesAccepted = $document->status === DocumentStatus::Accepted
                && in_array($type, SupplierDocumentType::required(), true);

            $document->forceFill([
                'status' => DocumentStatus::Pending,
                'note' => null,
                'uploaded_at' => now(),
                'reviewed_at' => null,
            ])->save();

            $document->addMedia($file)->toMediaCollection('file');

            if ($profile->verification_status === VerificationStatus::Rejected) {
                $profile->forceFill(['verification_status' => VerificationStatus::Pending])->save();
            }

            if ($replacesAccepted) {
                $profile->returnToReview();
            }

            if (! auth()->user()?->isAdmin()) {
                $this->notifier->sendToAdmins(NotificationType::AdminDocument, 'admin_document_uploaded', [
                    'company' => $profile->company_name,
                    'document' => "trans:enums.supplier_document_type.{$type->value}",
                ], SupplierProfileResource::getUrl('view', ['record' => $profile]));
            }

            return $document;
        });
    }
}
