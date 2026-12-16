<?php

namespace App\Http\Requests;

use App\Rules\MasterDataItemRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContactMessageFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('view contact messages') ?? false;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'status_id' => [
                'nullable',
                'integer',
                MasterDataItemRule::inCategory('contact-message-status'),
            ],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'per_page' => [
                'nullable',
                'integer',
                Rule::in(config('pagination.options', [10, 20, 50, 100])),
            ],
        ];
    }
}
