<?php

namespace App\Actions\Quote;

use App\Enums\NotificationType;
use App\Enums\SampleStatus;
use App\Models\Quote;
use App\Services\Notifier;

class AnswerSampleRequest
{
    public function __construct(private Notifier $notifier) {}

    public function handle(Quote $quote, bool $accepts): Quote
    {
        $quote->forceFill([
            'sample_status' => $accepts ? SampleStatus::Accepted : SampleStatus::Declined,
            'sample_answered_at' => now(),
        ])->save();

        $this->notifier->send($quote->rfq->buyer, NotificationType::SampleUpdated, $accepts ? 'sample_accepted' : 'sample_declined', [
            'supplier' => $quote->supplier->supplierProfile?->company_name ?? $quote->supplier->name,
            'title' => $quote->rfq->title,
        ], route('buyer.rfqs.quotes', $quote->rfq));

        return $quote;
    }
}
