<?php

namespace App\Http\Requests;

use App\Rules\MasterDataItemRule;
use Illuminate\Foundation\Http\FormRequest;

class ContactMessageStatusUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage contact messages') ?? false;
    }

    public function rules(): array
    {
        return [
            'status_id' => [
                'required',
                'integer',
                MasterDataItemRule::inCategory(
                    'contact-message-status',
                    ['in-progress', 'reviewed', 'closed']
                ),
            ],
            'reviewed_by' => ['prohibited'],
            'reviewed_at' => ['prohibited'],
        ];
    }
}
