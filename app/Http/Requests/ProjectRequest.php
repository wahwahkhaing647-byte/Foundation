<?php

namespace App\Http\Requests;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProjectRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => Str::slug($this->input('slug') ?: $this->input('title', '')),
            'is_published' => $this->boolean('is_published'),
        ]);
    }

    public function authorize(): bool
    {
        return $this->user()?->can('manage projects') ?? false;
    }

    public function rules(): array
    {
        $project = $this->route('project');
        $projectId = $project instanceof Project ? $project->getKey() : $project;

        return [
            'title' => ['required', 'string', 'max:180'],
            'slug' => [
                'required',
                'string',
                'max:200',
                'regex:/^[A-Za-z0-9-]+$/',
                Rule::unique('projects', 'slug')->ignore($projectId),
            ],
            'category' => ['required', 'string', 'max:100'],
            'summary' => ['required', 'string', 'max:10000'],
            'status' => ['required', Rule::in(['ongoing', 'completed'])],
            'raised_percent' => ['required', 'integer', 'between:0,100'],
            'window' => ['nullable', 'string', 'max:120'],
            'period' => ['nullable', 'string', 'max:120'],
            'outcome' => ['nullable', 'string', 'max:10000'],
            'note' => ['nullable', 'string', 'max:500'],
            'is_published' => ['required', 'boolean'],
        ];
    }
}
