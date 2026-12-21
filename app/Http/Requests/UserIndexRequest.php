<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', User::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'role' => ['nullable', 'integer', Rule::exists('roles', 'id')->where('guard_name', 'web')],
            'verified' => ['nullable', 'in:verified,unverified'],
            'sort' => ['nullable', Rule::in(['name', 'email', 'email_verified_at', 'created_at', 'roles_count'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ];
    }
}
