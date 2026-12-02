<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoriesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage categories') ?? false;
    }

    public function rules(): array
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
            'status_id'   => [
                'required',
                'integer',
                Rule::exists('master_data_items', 'id'),
            ],
        ];
    }
}
