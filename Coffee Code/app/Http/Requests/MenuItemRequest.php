<?php

namespace App\Http\Requests;

use App\Support\MediaRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MenuItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        $id = $this->route('menu_item')?->id;

        return ['menu_category_id' => ['required', 'exists:menu_categories,id'], 'name' => ['required', 'string', 'max:120'], 'slug' => ['required', 'alpha_dash', 'max:140', Rule::unique('menu_items')->ignore($id)], 'description' => ['nullable', 'string', 'max:1000'], 'price' => ['required', 'decimal:0,2', 'min:0', 'max:99999.99'], 'old_price' => ['nullable', 'decimal:0,2', 'gte:price', 'max:99999.99'], 'badge' => ['nullable', 'string', 'max:40'], 'size_label' => ['nullable', 'string', 'max:40'], 'sort_order' => ['required', 'integer', 'min:0', 'max:9999'], 'signature' => ['nullable', 'boolean'], 'home_bites' => ['nullable', 'boolean'], 'featured' => ['nullable', 'boolean'], 'available' => ['nullable', 'boolean'], 'active' => ['nullable', 'boolean'], 'image' => MediaRules::image(false, 5120, 300, 300)];
    }
}
