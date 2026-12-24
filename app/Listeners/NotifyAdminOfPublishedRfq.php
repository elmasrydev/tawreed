<?php

namespace App\Listeners;

use App\Enums\NotificationType;
use App\Events\RfqPublished;
use App\Filament\Resources\Rfqs\RfqResource;
use App\Mail\RfqPublishedMail;
use App\Services\Notifier;
use Illuminate\Support\Facades\Mail;

class NotifyAdminOfPublishedRfq
{
    public function __construct(private Notifier $notifier) {}

    /**
     * Emails the admin inbox a copy of every newly published request so the
     * team can track it. A mail failure is reported but never blocks the
     * buyer's publish.
     */
    public function handle(RfqPublished $event): void
    {
        $this->notifier->sendToAdmins(
            NotificationType::AdminRfq,
            'admin_rfq_published',
            ['title' => $event->rfq->title, 'reference' => $event->rfq->reference],
            RfqResource::getUrl(),
        );

        rescue(fn () => Mail::to(config('mail.admin_address'))->send(new RfqPublishedMail($event->rfq)));
    }
}
