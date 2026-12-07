<?php
namespace App\Http\Requests;

use App\Rules\MasterDataItemRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoriesRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->routeIs('*.index')) {
            return $this->user()?->can('viewAny', \App\Models\Category::class) ?? false;
        }

        return $this->user()?->can('manage categories') ?? false;
    }

    public function rules(): array
    {
        if ($this->routeIs('*.index')) {
            return $this->indexRules();
        }

        return $this->formRules();
    }

    private function indexRules(): array
    {
        return [
            'search'    => ['nullable', 'string', 'max:120'],
            'status_id' => [
                'nullable',
                'integer',
                Rule::in(
                    app(\App\Services\Categories::class)
                        ->statusOptions()
                        ->modelKeys()
                ),
            ],
        ];
    }

    private function formRules(): array
    {
        $categoryId = $this->route('id');

        return [
            'name'        => [
                'required',
                'string',
                'max:100',
                Rule::unique('categories', 'name')->ignore($categoryId),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'image'       => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
            'status_id'   => [
                'required',
                'integer',
                MasterDataItemRule::inCategory(
                    'category-status',
                    ['active', 'inactive']
                ),
            ],
        ];
    }
}
