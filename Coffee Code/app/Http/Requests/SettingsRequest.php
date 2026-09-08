<?php

namespace App\Http\Requests;

use App\Support\MediaRules;
use Illuminate\Foundation\Http\FormRequest;

class SettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'home_seasonal_item_id' => ['nullable', 'integer', 'exists:menu_items,id'], 'business_name' => ['required', 'string', 'max:100'], 'short_name' => ['required', 'string', 'max:20'],
            'tagline' => ['required', 'string', 'max:160'], 'phone' => ['required', 'regex:/^[+0-9 ()-]{7,30}$/'],
            'whatsapp' => ['nullable', 'regex:/^[+0-9 ()-]{7,30}$/'], 'instagram' => ['nullable', 'regex:~^(?:@?[A-Za-z0-9._]{1,79}|https://(?:www\.)?instagram\.com/[^\s]*)$~'], 'tiktok' => ['nullable', 'url:https', 'max:500'],
            'address' => ['required', 'string', 'max:255'], 'opening_hours' => ['required', 'string', 'max:255'],
            'directions_url' => ['required', 'url:http,https', 'max:1000'], 'footer_copy' => ['nullable', 'string', 'max:255'],
            'seo_title' => ['required', 'string', 'max:70'], 'seo_description' => ['required', 'string', 'max:170'],
            'hero_eyebrow' => ['required', 'string', 'max:120'], 'hero_headline' => ['required', 'string', 'max:160'],
            'hero_copy' => ['required', 'string', 'max:500'], 'hero_cta_primary_label' => ['required', 'string', 'max:50'],
            'hero_cta_primary_url' => ['required', 'regex:/^(\/[^\s]*|https?:\/\/[^\s]+)$/i', 'max:1000'],
            'hero_cta_secondary_label' => ['required', 'string', 'max:50'],
            'hero_cta_secondary_url' => ['required', 'regex:/^(\/[^\s]*|https?:\/\/[^\s]+)$/i', 'max:1000'],
            'signature_heading' => ['required', 'string', 'max:160'], 'signature_copy' => ['required', 'string', 'max:500'],
            'logo' => MediaRules::image(false, 3072, 100, 100), 'favicon' => MediaRules::favicon(),
            'hero_image' => MediaRules::image(), 'hero_mobile_image' => MediaRules::image(), 'hero_video' => MediaRules::heroVideo(),
        ];
    }
}
