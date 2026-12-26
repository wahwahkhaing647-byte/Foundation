<?php

namespace App\Http\Requests;

use App\Models\GeneralSupportSetting;
use Illuminate\Foundation\Http\FormRequest;

class GeneralSupportSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', GeneralSupportSetting::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'allocation_percentage' => ['required', 'integer', 'min:10', 'max:100'],
        ];
    }
}
