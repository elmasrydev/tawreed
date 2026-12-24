<?php

namespace App\Actions\Auth;

use App\Enums\CompanyType;
use App\Enums\NotificationType;
use App\Enums\SupplierDocumentType;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Filament\Resources\SupplierProfiles\SupplierProfileResource;
use App\Models\SupplierDocument;
use App\Models\SupplierProfile;
use App\Models\User;
use App\Services\Notifier;
use App\Services\OtpService;
use App\Support\PhoneNumber;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class RegisterSupplier
{
    public function __construct(private OtpService $otp, private Notifier $notifier) {}

    /**
     * Suppliers land in the verification queue; they may browse requests but
     * cannot quote until an admin approves their documents. The logo is not a
     * legal document, so it goes straight onto the public profile.
     *
     * @param  array{name: string, phone: string, email: string, password: string, company_name: string, company_type?: string, governorate_id?: ?int, industrial_zone_id?: ?int, commercial_reg_no: string, tax_number: string, facility_address: ?string, activity_description: ?string, payment_method: ?string, governorate_ids: array<int, int>, category_ids?: array<int, int>, locale?: string}  $data
     * @param  array<string, UploadedFile>  $documents  keyed by SupplierDocumentType value
     */
    public function handle(array $data, array $documents = []): User
    {
        $user = DB::transaction(function () use ($data, $documents): User {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => PhoneNumber::normalize($data['phone']),
                'password' => $data['password'],
                'role' => UserRole::Supplier,
                'locale' => $data['locale'] ?? app()->getLocale(),
            ]);

            $profile = SupplierProfile::create([
                'user_id' => $user->id,
                'company_name' => $data['company_name'],
                'company_type' => $data['company_type'] ?? CompanyType::Supplier,
                'governorate_id' => $data['governorate_id'] ?? null,
                'industrial_zone_id' => $data['industrial_zone_id'] ?? null,
                'commercial_reg_no' => $data['commercial_reg_no'],
                'tax_number' => $data['tax_number'],
                'facility_address' => $data['facility_address'] ?? null,
                'activity_description' => $data['activity_description'] ?? null,
                'payment_method' => $data['payment_method'] ?? null,
                'verification_status' => VerificationStatus::Pending,
            ]);

            $profile->governorates()->sync($data['governorate_ids']);
            $profile->categories()->sync($data['category_ids'] ?? []);

            if (isset($documents[SupplierDocumentType::Logo->value])) {
                $profile->addMedia($documents[SupplierDocumentType::Logo->value])->toMediaCollection('logo');
            }

            foreach (Arr::except($documents, SupplierDocumentType::Logo->value) as $type => $file) {
                $document = SupplierDocument::create([
                    'supplier_profile_id' => $profile->id,
                    'type' => SupplierDocumentType::from($type),
                    'uploaded_at' => now(),
                ]);

                $document->addMedia($file)->toMediaCollection('file');
            }

            return $user;
        });

        $this->notifier->sendToAdmins(NotificationType::AdminRegistration, 'admin_supplier_registered', [
            'company' => $data['company_name'],
        ], SupplierProfileResource::getUrl('view', ['record' => $user->supplierProfile]));

        $this->otp->startVerification($user);

        return $user;
    }
}
