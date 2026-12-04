<?php
namespace App\Http\Requests;

use App\Models\Project;
use App\Rules\MasterDataItemRule;
use App\Services\Projects;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProjectsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage projects') ?? false;
    }

    public function rules(): array
    {
        // Index Filter
        if ($this->isMethod('GET')) {
            return [
                'search'                      => ['nullable', 'string', 'max:120'],

                'category_id'                 => [
                    'nullable',
                    'integer',
                    Rule::exists('categories', 'id'),
                ],

                'status_id'                   => [
                    'nullable',
                    'integer',
                    MasterDataItemRule::inCategory('status'),
                ],

                'donation_availability_id'    => [
                    'nullable',
                    'integer',
                    MasterDataItemRule::inCategory('status', ['active', 'inactive']),
                ],

                'application_availability_id' => [
                    'nullable',
                    'integer',
                    MasterDataItemRule::inCategory('status', ['active', 'inactive']),
                ],
            ];
        }

        // Store / Update
        $projectId = $this->route('id');

        $project = is_numeric($projectId)
            ? Project::query()->findOrFail((int) $projectId)
            : null;

        $imageRequirement = $project
        && $project->media()
            ->where('mime_type', 'like', 'image/%')
            ->exists()
            ? 'nullable'
            : 'required';

        return [
            'category_id'                 => [
                'required',
                'integer',
                Rule::exists('categories', 'id'),
            ],

            'name'                        => ['required', 'string', 'max:200'],
            'description'                 => ['nullable', 'string'],

            'image'                       => [
                $imageRequirement,
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],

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
                MasterDataItemRule::inCategory('status'),
            ],

            'donation_availability_id'    => [
                'required',
                'integer',
                MasterDataItemRule::inCategory('status', ['active', 'inactive']),
            ],

            'application_availability_id' => [
                'required',
                'integer',
                MasterDataItemRule::inCategory('status', ['active', 'inactive']),
            ],
        ];
    }

    public function after(): array
    {
        if ($this->isMethod('GET')) {
            return [];
        }

        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('category_id')) {
                    return;
                }

                $categoryId = $this->input('category_id');

                if (! is_numeric($categoryId)) {
                    return;
                }

                $projectId = $this->route('id');
                $projectId = is_numeric($projectId)
                    ? (int) $projectId
                    : null;

                if (! app(Projects::class)->canSelectCategory(
                    (int) $categoryId,
                    $projectId
                )) {
                    $validator->errors()->add(
                        'category_id',
                        'Select an active category for this project.'
                    );
                }
            },
        ];
    }
}
