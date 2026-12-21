<?php

namespace App\Http\Requests;

use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class permissionsRequest extends FormRequest
{
    private const ADMINISTRATIVE_PERMISSION_NAMES = [
        'manage users',
        'manage roles',
        'manage permissions',
        'manage system permissions',
        'manage master data',
    ];

    public function authorize(): bool
    {
        return $this->user()?->can('manage permissions') ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('permissions', 'name')
                    ->where('guard_name', 'web')
                    ->ignore($this->route('permission')),
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $permission = $this->route('permission');
            $oldNameIsAdministrativeCapability = is_object($permission)
                && in_array(
                    $permission->name,
                    self::ADMINISTRATIVE_PERMISSION_NAMES,
                    true
                );
            $newNameIsAdministrativeCapability = in_array(
                trim((string) $this->input('name')),
                self::ADMINISTRATIVE_PERMISSION_NAMES,
                true
            );

            if (($oldNameIsAdministrativeCapability || $newNameIsAdministrativeCapability)
                && ! AdminDashboardAccess::isSuperAdmin($this->user())) {
                $validator->errors()->add(
                    'name',
                    'Only a system administrator can create, rename, or modify the system permission.'
                );
            }
        });
    }
}
