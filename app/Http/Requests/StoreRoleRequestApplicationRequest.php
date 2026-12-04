<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreRoleRequestApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'role'                         => [
                'required',
                'string',
                'max:100',
            ],

            'request_reason'               => [
                'required',
                'string',
                'min:10',
                'max:2000',
            ],

            'organization_name'            => [
                'nullable',
                'string',
                'max:200',
            ],

            'job_title'                    => [
                'nullable',
                'string',
                'max:150',
            ],

            'years_of_experience'          => [
                'nullable',
                'integer',
                'min:0',
                'max:80',
            ],

            'education'                    => [
                'nullable',
                'string',
                'max:150',
            ],

            'experience_summary'           => [
                'nullable',
                'string',
                'max:3000',
            ],
            'documents'                    => [
                'nullable',
                'array',
            ],

            'documents.*.document_type_id' => [
                'required',
                'integer',
                Rule::exists('master_data_items', 'id')->where(function ($query): void {
                    $query->where('is_active', true)
                        ->whereIn(
                            'master_data_category_id',
                            \App\Models\MasterDataCategory::query()
                                ->select('id')
                                ->where('key', 'document_type')
                                ->where('is_active', true)
                        );
                }),
            ],

            'documents.*.file'             => [
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'role.required'               => 'Please select a role.',
            'request_reason.required'     => 'Please provide a reason for your application.',
            'request_reason.min'          => 'Your reason must contain at least 10 characters.',
            'years_of_experience.integer' => 'Years of experience must be a whole number.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $uploadedDocuments = collect($this->file('documents', []))
                    ->filter(static fn ($document): bool => is_array($document)
                        && ($document['file'] ?? null) instanceof UploadedFile)
                    ->count();

                if ($uploadedDocuments > 5) {
                    $validator->errors()->add('documents', 'Upload no more than five supporting documents.');
                }
            },
        ];
    }
}
