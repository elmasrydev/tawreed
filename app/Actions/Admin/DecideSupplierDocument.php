<?php

namespace App\Actions\Admin;

use App\Enums\DocumentStatus;
use App\Enums\NotificationType;
use App\Models\SupplierDocument;
use App\Services\Notifier;

class DecideSupplierDocument
{
    public function __construct(private Notifier $notifier) {}

    /**
     * Records the review of one legal document. A rejection note is shown to
     * the supplier next to the document so they know what to re-upload; an
     * optional acceptance note stays on the admin's review trail.
     */
    public function handle(SupplierDocument $document, DocumentStatus $status, ?string $note = null): SupplierDocument
    {
        $document->forceFill([
            'status' => $status,
            'note' => filled($note) ? $note : null,
            'reviewed_at' => now(),
        ])->save();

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
