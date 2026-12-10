<?php
namespace App\Http\Requests;

use App\Models\FinancialAssistanceApplication;
use Illuminate\Foundation\Http\FormRequest;

class FinancialAssistanceApplicationServiceRequest extends FormRequest
{
    protected function action(): string
    {
        return $this->route()->getActionMethod();
    }

    public function authorize(): bool
    {
        $application = $this->route('application');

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
            'requested_amount'       => [
                'required',
                'numeric',
                'gt:0',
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
