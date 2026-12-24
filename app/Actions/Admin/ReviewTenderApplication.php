<?php

namespace App\Actions\Admin;

use App\Enums\NotificationType;
use App\Models\TenderApplication;
use App\Models\User;
use App\Services\Notifier;

class ReviewTenderApplication
{
    public function __construct(private Notifier $notifier) {}

    /**
     * Records where an application and its deposit stand, and tells the
     * supplier when the application itself moved.
     *
     * @param  array{status: string, deposit_status: string, admin_note?: ?string}  $data
     */
    public function handle(TenderApplication $application, array $data, User $admin): TenderApplication
    {
        $application->update([...$data, 'handled_by' => $admin->id]);

        if ($application->wasChanged('status')) {
            $this->notifier->send($application->supplier, NotificationType::TenderUpdated, 'tender_status_changed', [
                'number' => $application->tender->number,
                'status' => "trans:enums.tender_application_status.{$application->status->value}",
            ], route('supplier.tenders.index'));
        }

        return $application;
    }
}
