<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('website')) {
            $this->merge(['spam_detected' => true]);
        }
    }

    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:100'], 'email' => ['nullable', 'email', 'max:255'], 'phone' => ['nullable', 'string', 'max:30'], 'rating' => ['required', 'integer', 'between:1,5'], 'feedback' => ['required', 'string', 'min:10', 'max:1000'], 'website' => ['nullable', 'max:0'], 'spam_detected' => ['prohibited']];
    }
}
