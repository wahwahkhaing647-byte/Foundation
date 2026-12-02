<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProjectsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage projects') ?? false;
    }

    public function rules(): array
    {
        $projectId = $this->route('id');

        return [
            'category_id'                 => [
                'required',
                'integer',
                Rule::exists('categories', 'id'),
            ],
            'project_code'                => [
                'required',
                'string',
                'max:50',
                Rule::unique('projects', 'project_code')->ignore($projectId),
            ],
            'name'                        => ['required', 'string', 'max:200'],
            'description'                 => ['nullable', 'string'],
            'target_fund_amount'          => [
                'required',
                'numeric',
                'min:0',
            ],
            'start_date'                  => ['nullable', 'date'],
            'end_date'                    => [
                'nullable',
                'date',
                'after_or_equal:start_date',
            ],
            'application_start_date'      => ['nullable', 'date'],
            'application_deadline'        => [
                'nullable',
                'date',
                'after_or_equal:application_start_date',
            ],
            'status_id'                   => [
                'required',
                'integer',
                Rule::exists('master_data_items', 'id'),
            ],
            'donation_availability_id'    => [
                'required',
                'integer',
                Rule::exists('master_data_items', 'id'),
            ],
            'application_availability_id' => [
                'required',
                'integer',
                Rule::exists('master_data_items', 'id'),
            ],
        ];
    }
}
