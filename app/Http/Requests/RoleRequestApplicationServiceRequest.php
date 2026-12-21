<?php

namespace App\Http\Requests;

use App\Models\RoleRequestApplication;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RoleRequestApplicationServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return match ($this->route()->getActionMethod()) {
            'store' => $this->user()?->can(
                'create',
                RoleRequestApplication::class
            ) ?? false,
            'approve', 'reject' => $this->canReviewApplication(),
            default => false,
        };
    }

    public function rules(): array
    {
        return match ($this->route()->getActionMethod()) {
            'store' => $this->submissionRules(),
            'approve' => [
                'review_note' => ['nullable', 'string', 'max:2000'],
            ],
            'reject' => [
                'review_note' => ['required', 'string', 'min:5', 'max:2000'],
            ],
            default => [],
        };
    }

    private function submissionRules(): array
    {
        return [
            'role' => [
                'required',
                'string',
                'max:100',
                Rule::in(config('foundation.roles.approval_required', [])),
                Rule::exists('roles', 'name')->where('guard_name', 'web'),
            ],
            'request_reason' => ['required', 'string', 'min:10', 'max:2000'],
            'organization_name' => ['nullable', 'string', 'max:200'],
            'job_title' => ['nullable', 'string', 'max:150'],
            'years_of_experience' => ['nullable', 'integer', 'min:0', 'max:80'],
            'education' => ['nullable', 'string', 'max:150'],
            'experience_summary' => ['nullable', 'string', 'max:3000'],
            'documents' => ['nullable', 'array', 'max:5'],
            'documents.*' => [
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
            ],
        ];
    }

    private function application(): ?RoleRequestApplication
    {
        $application = $this->route('roleRequestApplication');

        if ($application instanceof RoleRequestApplication) {
            return $application;
        }

        if (! is_numeric($application)) {
            return null;
        }

        return RoleRequestApplication::query()->find($application);
    }

    private function canReviewApplication(): bool
    {
        $application = $this->application();

        return $application !== null
            && ($this->user()?->can('review', $application) ?? false);
    }
}
