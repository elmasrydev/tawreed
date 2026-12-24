<?php

namespace App\Actions\Supplier;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class UpdateSupplierCompany
{
    /**
     * Saves the supplier's own company details. The phone and email are
     * sign-in credentials, so only an admin changes them.
     *
     * @param  array{company_name: string, name: string, facility_address: ?string, activity_description: ?string, company_type?: string, governorate_id?: ?int, industrial_zone_id?: ?int}  $data
     */
    public function handle(User $supplier, array $data, ?UploadedFile $logo = null): void
    {
        DB::transaction(function () use ($supplier, $data, $logo): void {
            $supplier->update(['name' => $data['name']]);

            $supplier->supplierProfile->update([
                ...Arr::only($data, ['company_type', 'governorate_id', 'industrial_zone_id']),
                'company_name' => $data['company_name'],
                'facility_address' => $data['facility_address'] ?? null,
                'activity_description' => $data['activity_description'] ?? null,
            ]);

            if ($logo) {
                $supplier->supplierProfile->addMedia($logo)->toMediaCollection('logo');
            }
        });
    }
}
