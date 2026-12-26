<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OperatingExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $method = $this->route()->getActionMethod();

        return match ($method) {
            'storeExpense', 'store' => $this->user()?->can('create operating expenses') ?? false,
            'updateExpense', 'update' => $this->user()?->can('edit operating expenses') ?? false,
            'submit' => $this->user()?->can('create operating expenses') ?? false,
            'cancel' => $this->user()?->can('edit operating expenses') ?? false,
            default => false,
        };
    }

    public function rules(): array
    {
        if (in_array($this->route()->getActionMethod(), ['cancel', 'cancelExpense'], true)) {
            return [
                'cancel_note' => ['nullable', 'string', 'max:2000'],
            ];
        }

        if ($this->route()->getActionMethod() === 'submit') {
            return [];
        }

        $rules = [
            'category_id' => [
                'required',
                'integer',
                Rule::exists('master_data_items', 'id'),
            ],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'amount' => ['required', 'integer', 'min:1000', 'multiple_of:1000'],
            'expense_date' => ['required', 'date'],
            'payee_name' => ['required', 'string', 'max:255'],
            'payee_reference' => ['nullable', 'string', 'max:255'],
            'supporting_documents' => ['nullable', 'array', 'max:10'],
            'supporting_documents.*' => [
                'file',
                'mimes:pdf,jpg,jpeg,png,webp',
                'max:5120',
            ],
        ];

        if (in_array($this->route()->getActionMethod(), ['updateExpense', 'update'], true)) {
            $rules['remove_supporting_documents'] = ['nullable', 'array'];
            $rules['remove_supporting_documents.*'] = [
                'required',
                'integer',
                'distinct',
                Rule::exists('media', 'id'),
            ];
        }

        return $rules;
    }
}
