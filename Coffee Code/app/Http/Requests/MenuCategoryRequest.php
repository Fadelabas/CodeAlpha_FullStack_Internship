<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MenuCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        $id = $this->route('menu_category')?->id;

        return ['name' => ['required', 'string', 'max:100'], 'slug' => ['required', 'alpha_dash', 'max:120', Rule::unique('menu_categories')->ignore($id)], 'sort_order' => ['required', 'integer', 'min:0', 'max:9999'], 'active' => ['nullable', 'boolean']];
    }
}
