<?php

namespace App\Http\Requests;

use App\Models\Donation;
use Illuminate\Foundation\Http\FormRequest;

class DonationReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage', Donation::class) ?? false;
    }

    public function rules(): array
    {
        return match ($this->route()->getActionMethod()) {
            'approve' => [
                'review_note' => ['nullable', 'string', 'max:2000'],
            ],
            'reject' => [
                'review_note' => ['required', 'string', 'min:5', 'max:2000'],
            ],
            default => [],
        };
    }
}
