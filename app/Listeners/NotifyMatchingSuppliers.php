<?php

namespace App\Listeners;

use App\Enums\NotificationType;
use App\Events\RfqPublished;
use App\Models\SupplierProfile;
use App\Models\User;
use App\Services\Notifier;
use Illuminate\Support\Collection;

class NotifyMatchingSuppliers
{
    public function __construct(private Notifier $notifier) {}

    /**
     * Tells every listed supplier the new request fits. Someone who posted it
     * from their own buyer account is left out, as they cannot quote it.
     */
    public function handle(RfqPublished $event): void
    {
        $rfq = $event->rfq->loadMissing(['buyer', 'category', 'governorate']);

        SupplierProfile::query()
            ->listed()
            ->matchingRfq($rfq)
            ->with('user')
            ->chunkById(200, function (Collection $profiles) use ($rfq): void {
                $this->notifier->send(
                    $profiles->pluck('user')->reject(fn (User $supplier): bool => $rfq->isPostedByLinkedAccountOf($supplier)),
                    NotificationType::MatchingRfq,
                    $rfq->isTargeted() ? 'rfq_addressed_to_you' : 'rfq_matching',
                    ['title' => $rfq->title, 'category' => $rfq->category?->name, 'governorate' => $rfq->governorate?->name],
                    route('supplier.rfqs.show', $rfq),
                );
            });
    }
}
