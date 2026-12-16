<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ContactMessageSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $identityRules = $this->user()
            ? []
            : [
                'visitor_name' => ['required', 'string', 'max:150'],
                'visitor_email' => ['required', 'email', 'max:255'],
            ];

        return [
            ...$identityRules,
            'message' => [
                'required',
                'string',
                'max:5000',
            ],
            'status_id' => ['prohibited'],
            'user_id' => ['prohibited'],
            'reviewed_by' => ['prohibited'],
            'reviewed_at' => ['prohibited'],
        ];
    }
}
