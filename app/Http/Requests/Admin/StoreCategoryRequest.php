<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage-categories');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'form_type' => ['required', Rule::in(array_keys(Category::FORM_TYPES))],
            'color' => ['required', Rule::in(array_keys(Category::COLOR_OPTIONS))],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
