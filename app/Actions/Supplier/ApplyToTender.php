<?php

namespace App\Actions\Supplier;

use App\Enums\NotificationType;
use App\Enums\TenderApplicationStatus;
use App\Enums\TenderDepositStatus;
use App\Filament\Resources\TenderApplications\TenderApplicationResource;
use App\Models\SupplierDocument;
use App\Models\Tender;
use App\Models\TenderApplication;
use App\Models\User;
use App\Services\Notifier;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class ApplyToTender
{
    public function __construct(private Notifier $notifier) {}

    /**
     * Files the application for the team to take over. No deposit is taken
     * here; the team arranges it and records where it stands.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $documents
     * @param  iterable<SupplierDocument>  $savedDocuments  copied, so replacing one later leaves the application as it was sent
     */
    public function handle(Tender $tender, User $supplier, array $data, array $documents, iterable $savedDocuments = []): TenderApplication
    {
        return DB::transaction(function () use ($tender, $supplier, $data, $documents, $savedDocuments): TenderApplication {
            $application = $tender->applications()->create([
                ...$data,
                'supplier_id' => $supplier->id,
                'status' => TenderApplicationStatus::New,
                'deposit_status' => $tender->requiresDeposit() ? TenderDepositStatus::Pending : TenderDepositStatus::NotRequired,
            ]);

            foreach ($documents as $document) {
                $application->addMedia($document)->toMediaCollection('documents');
            }

            foreach ($savedDocuments as $savedDocument) {
                $savedDocument->getFirstMedia('file')->copy($application, 'documents', config('filesystems.documents_disk'));
            }

            $this->notifier->sendToAdmins(NotificationType::AdminTender, 'admin_tender_applied', [
                'company' => $application->company_name,
                'number' => $tender->number,
            ], TenderApplicationResource::getUrl());

            return $application;
        });
    }
}
