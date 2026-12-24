<?php

namespace App\Actions\Quote;

use App\Enums\NotificationType;
use App\Enums\QuoteStatus;
use App\Models\Quote;
use App\Models\RejectionReason;
use App\Services\Notifier;

class RejectQuote
{
    public function __construct(private Notifier $notifier) {}

    public function handle(Quote $quote, RejectionReason $reason): Quote
    {
        $quote->forceFill([
            'status' => QuoteStatus::Rejected,
            'rejection_reason_id' => $reason->id,
            'rejected_at' => now(),
        ])->save();

        $this->notifier->send($quote->supplier, NotificationType::QuoteUpdated, 'quote_rejected', [
            'title' => $quote->rfq->title,
        ], route('supplier.quotes.index'));

        return $quote;
    }
}
