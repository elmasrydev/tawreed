<?php

namespace App\Console\Commands;

use App\Enums\NotificationType;
use App\Enums\RfqStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Rfq;
use App\Models\Subscription;
use App\Services\Notifier;
use Illuminate\Console\Command;

/**
 * Runs once a day. Each query matches a single date, so nobody is reminded of
 * the same thing twice.
 */
class SendReminders extends Command
{
    private const SUBSCRIPTION_NOTICE_DAYS = 3;

    protected $signature = 'notifications:remind';

    protected $description = 'Notify suppliers of expiring plans and buyers of requests whose quote deadline has passed';

    public function handle(Notifier $notifier): int
    {
        $this->remindSuppliers($notifier);
        $this->remindBuyers($notifier);

        return self::SUCCESS;
    }

    /**
     * A plan already extended by a later one is not about to run out.
     */
    private function remindSuppliers(Notifier $notifier): void
    {
        Subscription::query()
            ->whereIn('status', SubscriptionStatus::unlockingValues())
            ->whereDate('ends_at', now()->addDays(self::SUBSCRIPTION_NOTICE_DAYS)->toDateString())
            ->with('supplier')
            ->get()
            ->filter(fn (Subscription $subscription): bool => (bool) $subscription->supplier?->activeSubscription()?->is($subscription))
            ->each(fn (Subscription $subscription) => $notifier->send(
                $subscription->supplier,
                NotificationType::SubscriptionUpdated,
                'subscription_expiring',
                ['date' => $subscription->ends_at->toDateString()],
                route('supplier.subscription'),
            ));
    }

    private function remindBuyers(Notifier $notifier): void
    {
        Rfq::query()
            ->where('status', RfqStatus::Open)
            ->whereDate('quote_deadline', now()->subDay()->toDateString())
            ->with('buyer')
            ->get()
            ->each(fn (Rfq $rfq) => $notifier->send(
                $rfq->buyer,
                NotificationType::RfqUpdated,
                'rfq_deadline_passed',
                ['title' => $rfq->title],
                route('buyer.rfqs.quotes', $rfq),
            ));
    }
}
