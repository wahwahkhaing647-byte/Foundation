<?php
namespace App\Http\Requests;

use App\Models\MasterDataCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class RoleRequestApplicationServiceRequest extends FormRequest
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
                Rule::exists('master_data_items', 'id')
                    ->where(fn($query) => $query
                            ->where('is_active', true)
                            ->whereIn(
                                'master_data_category_id',
                                MasterDataCategory::query()
                                    ->select('id')
                                    ->where('key', 'document_type')
                                    ->where('is_active', true)
                            )),
            ],

            'documents.*.file'             => [
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $uploadedDocuments = collect(
                    $this->file('documents', [])
                )->filter(
                    static fn($document): bool =>
                    is_array($document)
                    && ($document['file'] ?? null) instanceof UploadedFile
                )->count();

                if ($uploadedDocuments > 5) {
                    $validator->errors()->add(
                        'documents',
                        'Upload no more than five supporting documents.'
                    );
                }
            },
        ];
    }
}
