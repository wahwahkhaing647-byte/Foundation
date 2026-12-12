<?php

namespace App\Http\Requests;

use App\Models\FinancialAssistanceApplication;
use Illuminate\Foundation\Http\FormRequest;

class FinancialAssistancePaymentSelectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $application = FinancialAssistanceApplication::query()->find($this->route('id'));

        return $application && $this->user()?->can('view', $application);
    }

    public function rules(): array
    {
        return [
            'payment_method' => ['required', 'in:transfer,collection'],
            'payment_provider' => ['required_if:payment_method,transfer', 'nullable', 'in:AYA Bank,KBZ Bank,KBZPay,WavePay'],
            'account_holder' => ['required_if:payment_method,transfer', 'nullable', 'string', 'max:255'],
            'account_number' => ['required_if:payment_method,transfer', 'nullable', 'string', 'max:100'],
            'contact_phone' => ['required_if:payment_method,collection', 'nullable', 'string', 'max:40'],
            'collection_date' => ['nullable', 'date', 'after_or_equal:today'],
            'collection_instructions' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
