<?php

namespace App\Http\Requests\Supplier;

use App\Enums\CompanyType;
use App\Rules\NoContactDetails;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCompanyProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The registration rules for the fields a supplier may change themselves.
     * The phone and email are sign-in credentials, and the commercial
     * registration and tax numbers are verified identifiers, so only an
     * admin changes them.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:180'],
            'name' => ['required', 'string', 'max:120'],
            'facility_address' => ['nullable', 'string', 'max:255'],
            'activity_description' => ['nullable', 'string', 'max:1000', new NoContactDetails],
            ...self::locationRules($this->input('governorate_id')),
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * What the company is and where it is based, shared with registration.
     * An industrial zone must lie in the chosen governorate.
     *
     * @return array<string, mixed>
     */
    public static function locationRules(mixed $governorateId): array
    {
        return [
            'company_type' => ['sometimes', 'required', Rule::enum(CompanyType::class)],
            'governorate_id' => ['nullable', 'exists:governorates,id'],
            'industrial_zone_id' => [
                'nullable',
                Rule::exists('industrial_zones', 'id')->where('governorate_id', $governorateId)->where('is_active', true),
            ],
        ];
    }
}
