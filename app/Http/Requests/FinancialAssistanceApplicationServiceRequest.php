<?php
namespace App\Http\Requests;

use App\Models\FinancialAssistanceApplication;
use Illuminate\Foundation\Http\FormRequest;

class FinancialAssistanceApplicationServiceRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (in_array($this->route()->getActionMethod(), ['submit', 'store'], true)) {
            $this->merge([
                'project_id' => $this->route('project'),
            ]);
        }
    }

    protected function action(): string
    {
        return $this->route()->getActionMethod();
    }

    public function authorize(): bool
    {
        $application = $this->route('application');

        if (
            ! $application instanceof FinancialAssistanceApplication
            && is_numeric($application)
        ) {
            $application = FinancialAssistanceApplication::query()->find($application);
        }

        return match ($this->action()) {
            'submit', 'store'     => $this->user()
            ?->can('create', FinancialAssistanceApplication::class) ?? false,

            'updateOwn', 'update' => $application
            && $this->user()?->can('update', $application),

            'approve', 'reject'   => $application
            && $this->user()?->can('review', $application),

            default => false,
        };
    }

    public function rules(): array
    {
        return match ($this->action()) {
            'submit', 'store'     => $this->submissionRules(),

            'updateOwn', 'update' => $this->updateRules(),

            'approve' => [
                'approved_amount' => [
                    'required',
                    'numeric',
                    'gt:0',
                    'lte:application_requested_amount',
                ],
                'review_note'     => [
                    'nullable',
                    'string',
                    'max:2000',
                ],
            ],

            'reject'  => [
                'review_note' => [
                    'required',
                    'string',
                    'max:2000',
                ],
            ],

            default   => [],
        };
    }

    private function submissionRules(): array
    {
        return [
            'project_id'             => [
                'required',
                'integer',
                'exists:projects,id',
            ],
            'requested_amount'       => [
                'required',
                'numeric',
                'gt:0',
            ],
            'contact_phone'          => [
                'required',
                'string',
                'max:40',
            ],
            'home_address'           => [
                'required',
                'string',
                'max:5000',
            ],
            'family_member_count'    => [
                'required',
                'integer',
                'min:1',
                'max:65535',
            ],
            'reason'                 => [
                'required',
                'string',
                'max:2000',
            ],
            'current_situation'      => [
                'required',
                'string',
                'max:5000',
            ],
            'supporting_documents'   => [
                'nullable',
                'array',
                'max:5',
            ],
            'supporting_documents.*' => [
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
            ],
        ];
    }

    private function updateRules(): array
    {
        return [
            'requested_amount'       => [
                'sometimes',
                'numeric',
                'gt:0',
            ],
            'contact_phone'          => [
                'sometimes',
                'required',
                'string',
                'max:40',
            ],
            'home_address'           => [
                'sometimes',
                'required',
                'string',
                'max:5000',
            ],
            'family_member_count'    => [
                'sometimes',
                'required',
                'integer',
                'min:1',
                'max:65535',
            ],
            'reason'                 => [
                'sometimes',
                'required',
                'string',
                'max:2000',
            ],
            'current_situation'      => [
                'sometimes',
                'required',
                'string',
                'max:5000',
            ],
            'supporting_documents'   => [
                'nullable',
                'array',
                'max:5',
            ],
            'supporting_documents.*' => [
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
            ],
        ];
    }
}
