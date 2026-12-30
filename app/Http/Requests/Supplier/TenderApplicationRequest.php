<?php

namespace App\Http\Requests\Supplier;

use App\Models\Tender;
use App\Models\TenderApplication;
use App\Rules\EgyptianMobile;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TenderApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Tender $tender */
        $tender = $this->route('tender');

        return [
            'tender_number' => ['required', 'string', Rule::in([$tender->number])],
            'company_name' => ['required', 'string', 'max:180'],
            'commercial_reg_no' => ['required', 'string', 'max:60'],
            'tax_number' => ['required', 'string', 'max:60'],
            'contact_name' => ['required', 'string', 'max:120'],
            'contact_phone' => ['required', 'string', new EgyptianMobile],
            'contact_email' => ['required', 'email', 'max:180'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'documents' => [Rule::requiredIf(blank($this->input('saved_document_ids'))), 'array', 'max:'.(TenderApplication::MAX_DOCUMENTS - count((array) $this->input('saved_document_ids')))],
            'documents.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'saved_document_ids' => ['nullable', 'array'],
            'saved_document_ids.*' => ['distinct', Rule::in($this->user()->supplierProfile->reusableDocuments()->modelKeys())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'tender_number' => __('tenders.number'),
            'company_name' => __('ui.company_name'),
            'commercial_reg_no' => __('ui.commercial_reg'),
            'tax_number' => __('ui.tax_number'),
            'contact_name' => __('ui.responsible_person'),
            'contact_phone' => __('ui.phone'),
            'contact_email' => __('ui.email'),
            'notes' => __('tenders.notes'),
            'documents' => __('tenders.documents'),
            'documents.*' => __('tenders.documents'),
            'saved_document_ids.*' => __('tenders.saved_documents'),
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('contact_phone')) {
            $this->merge(['contact_phone' => PhoneNumber::normalize($this->string('contact_phone')->toString())]);
        }
    }
}
