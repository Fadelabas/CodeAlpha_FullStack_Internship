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
            'image' => MediaRules::image($type === 'gallery' && $isCreate && !$this->hasFile('images')),
        ];

        return match ($type) {
            'bean-moment' => $common + [
                'alt_text' => ['required', 'string', 'max:180'],
                'story_stage_id' => ['prohibited'],
                'images' => [$isCreate ? 'required' : 'prohibited', 'array', 'min:1', 'max:10'],
                'images.*' => MediaRules::image(true),
            ],
            'story' => $common + [
                'title' => ['required', 'string', 'max:100'],
                'eyebrow' => ['nullable', 'string', 'max:100'],
                'body' => ['required', 'string', 'max:1500'],
            ],
            'gallery' => $common + [
                'images' => ['nullable', 'array', 'min:1', 'max:20'],
                'images.*' => MediaRules::image(true),
                'alt_text' => ['required', 'string', 'max:180'],
                'caption' => ['nullable', 'string', 'max:255'],
            ],
            'testimonials' => $common + [
                'status' => ['required', 'in:pending,approved,rejected'], 'customer_name' => ['required', 'string', 'max:100'],
                'quote' => ['required', 'string', 'max:1000'],
                'rating' => ['nullable', 'integer', 'between:1,5'],
            ],
            default => abort(404),
        };
    }
}
