<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreFinancialAssistanceApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('submit assistance applications') ?? false;
    }

    public function rules(): array
    {
        return [
            'requested_amount' => ['required', 'numeric', 'gt:0', 'max:9999999999999.99'],
            'contact_phone' => ['required', 'string', 'max:40'],
            'home_address' => ['required', 'string', 'max:2000'],
            'family_member_count' => ['required', 'integer', 'min:1', 'max:100'],
            'reason' => ['required', 'string', 'min:10', 'max:5000'],
            'current_situation' => ['required', 'string', 'min:10', 'max:5000'],
            'supporting_documents' => ['nullable', 'array', 'max:5'],
            'supporting_documents.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'requested_amount.gt' => 'Enter an amount greater than zero.',
            'family_member_count.min' => 'The household must include at least one person.',
            'supporting_documents.max' => 'Upload no more than five supporting documents.',
            'supporting_documents.*.mimes' => 'Supporting documents must be PDF, JPG, JPEG, or PNG files.',
            'supporting_documents.*.max' => 'Each supporting document must be 5 MB or smaller.',
        ];
    }
}
