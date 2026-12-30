<?php

namespace App\Actions\Admin;

use App\Enums\DocumentStatus;
use App\Enums\NotificationType;
use App\Enums\SupplierDocumentType;
use App\Models\SupplierDocument;
use App\Services\Notifier;
use Illuminate\Support\Facades\DB;

class DecideSupplierDocument
{
    public function __construct(private Notifier $notifier) {}

    /**
     * Records the review of one legal document. A rejection note is shown to
     * the supplier next to the document so they know what to re-upload; an
     * optional acceptance note stays on the admin's review trail. A verified
     * supplier cannot keep the badge without their mandatory documents.
     */
    public function handle(SupplierDocument $document, DocumentStatus $status, ?string $note = null): SupplierDocument
    {
        DB::transaction(function () use ($document, $status, $note): void {
            $document->forceFill([
                'status' => $status,
                'note' => filled($note) ? $note : null,
                'reviewed_at' => now(),
            ])->save();

            if ($status === DocumentStatus::Rejected && in_array($document->type, SupplierDocumentType::required(), true)) {
                $document->supplierProfile->returnToReview();
            }
        });

        $this->notifier->send(
            $document->supplierProfile->user,
            NotificationType::AccountReviewed,
            $status === DocumentStatus::Rejected ? 'document_rejected' : 'document_accepted',
            ['document' => "trans:enums.supplier_document_type.{$document->type->value}"],
            route('supplier.account', ['tab' => 'documents']),
        );

        return $document;
    }
}
