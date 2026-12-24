<?php

namespace App\Actions\Quote;

use App\Enums\NotificationType;
use App\Enums\SampleStatus;
use App\Models\Quote;
use App\Services\Notifier;

class RequestSample
{
    public function __construct(private Notifier $notifier) {}

    /**
     * Asks the supplier for a sample before deciding. The buyer stays
     * anonymous.
     */
    public function handle(Quote $quote): Quote
    {
        $quote->forceFill(['sample_status' => SampleStatus::Requested, 'sample_requested_at' => now()])->save();

        $this->notifier->send($quote->supplier, NotificationType::SampleUpdated, 'sample_requested', [
            'title' => $quote->rfq->title,
        ], route('supplier.quotes.index'));

        return $quote;
    }
}
