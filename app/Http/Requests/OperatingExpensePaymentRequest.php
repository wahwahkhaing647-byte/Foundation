<?php

namespace App\Http\Requests;

use App\Models\OperatingExpensePayment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OperatingExpensePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('record operating expense payments') ?? false;
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'integer', 'min:1'],
            'payment_method' => ['required', Rule::in(array_keys(OperatingExpensePayment::METHODS))],
            'payment_date' => ['required', 'date'],
            'transaction_reference' => ['nullable', 'string', 'max:255'],
            'payment_provider' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'payment_proof' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png,webp',
                'max:5120',
            ],
        ];
    }
}
