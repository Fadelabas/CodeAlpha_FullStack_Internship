<?php

namespace App\Http\Requests;

use App\Support\MediaRules;
use Illuminate\Foundation\Http\FormRequest;

class ContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        $type = (string) $this->route('type');
        $isCreate = $this->isMethod('post');
        $common = [
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'active' => ['nullable', 'boolean'],
            'image' => MediaRules::image($type === 'gallery' && $isCreate),
        ];

        return match ($type) {
            'story' => $common + [
                'title' => ['required', 'string', 'max:100'],
                'eyebrow' => ['nullable', 'string', 'max:100'],
                'body' => ['required', 'string', 'max:1500'],
            ],
            'gallery' => $common + [
                'alt_text' => ['required', 'string', 'max:180'],
                'caption' => ['nullable', 'string', 'max:255'],
            ],
            'testimonials' => $common + [
                'customer_name' => ['required', 'string', 'max:100'],
                'quote' => ['required', 'string', 'max:1000'],
                'rating' => ['nullable', 'integer', 'between:1,5'],
            ],
            default => abort(404),
        };
    }
}
