<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OperatingExpenseReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('review operating expenses') ?? false;
    }

    public function rules(): array
    {
        $decision = $this->input('decision');

        return [
            'decision' => ['required', 'in:approved,rejected'],
            'review_note' => [
                $decision === 'rejected' ? 'required' : 'nullable',
                'string',
                'max:2000',
            ],
        ];
    }
}
