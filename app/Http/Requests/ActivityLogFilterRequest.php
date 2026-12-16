<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActivityLogFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('view activity logs') ?? false;
    }

    public function rules(): array
    {
        return [
            // 'search' => ['nullable', 'string', 'max:255'],
            // 'user_id'  => ['nullable', 'integer', Rule::exists('users', 'id')],
            'module'   => ['nullable', 'string', 'max:100'],
            // 'action'   => ['nullable', 'string', 'max:100'],
            'from'     => ['nullable', 'date'],
            'to'       => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', Rule::in(config('pagination.options', [10, 20, 50, 100]))],
        ];
    }
}
