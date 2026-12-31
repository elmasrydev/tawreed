<?php

namespace App\Policies;

use App\Enums\AdminPermission;
use App\Enums\SampleStatus;
use App\Models\Quote;
use App\Models\User;

class QuotePolicy
{
    /**
     * A quote is visible to the supplier who wrote it, the buyer who owns the
     * request, and admins. Competing suppliers never see it.
     */
    public function view(User $user, Quote $quote): bool
    {
        return $user->id === $quote->supplier_id
            || $user->id === $quote->rfq->buyer_id
            || $user->hasAdminPermission(AdminPermission::Rfqs);
    }

    /**
     * Only the buyer who owns the request may shortlist, reject or select.
     */
    public function decide(User $user, Quote $quote): bool
    {
        return $user->id === $quote->rfq->buyer_id
            && $quote->isActionable()
            && $quote->rfq->isOpen();
    }

    /**
     * One sample request per quote, while the buyer is still deciding.
     */
    public function requestSample(User $user, Quote $quote): bool
    {
        return $quote->sample_status === null && $this->decide($user, $quote);
    }

    public function answerSample(User $user, Quote $quote): bool
    {
        return $user->id === $quote->supplier_id && $quote->sample_status === SampleStatus::Requested;
    }

    public function withdraw(User $user, Quote $quote): bool
    {
        return $user->id === $quote->supplier_id && $quote->isActionable();
    }
}
