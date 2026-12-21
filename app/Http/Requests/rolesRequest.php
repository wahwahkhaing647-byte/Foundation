<?php

namespace App\Http\Requests;

use App\Support\AdminDashboardAccess;
use App\Models\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class rolesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage roles') ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('roles', 'name')
                    ->where('guard_name', 'web')
                    ->ignore($this->route('role')),
            ],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => [
                'integer',
                'distinct',
                Rule::exists('permissions', 'id')->where('guard_name', 'web'),
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $requestedPermissionIds = collect($this->input('permissions', []))
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->all();

            $roleName = trim((string) $this->input('name'));
            $hasDisbursementPermission = Permission::query()
                ->where('guard_name', 'web')
                ->where('name', AdminDashboardAccess::DISBURSEMENT_PERMISSION)
                ->whereKey($requestedPermissionIds)
                ->exists();

            if (
                $hasDisbursementPermission
                && ! AdminDashboardAccess::canAssignRolePermission(
                    $roleName,
                    AdminDashboardAccess::DISBURSEMENT_PERMISSION
                )
            ) {
                $validator->errors()->add(
                    'permissions',
                    'Manage disbursements can only be assigned to Super Admin and Fund Manager roles.'
                );
            }

            if (AdminDashboardAccess::isSuperAdmin($this->user())) {
                return;
            }

            if (array_diff(
                $requestedPermissionIds,
                AdminDashboardAccess::rolePermissions($this->user())->modelKeys()
            ) !== []) {
                $validator->errors()->add('permissions', 'You cannot grant permissions you do not have.');
            }
        });
    }
}
