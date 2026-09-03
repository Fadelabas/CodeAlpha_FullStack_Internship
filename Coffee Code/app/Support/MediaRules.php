<?php

namespace App\Support;

final class MediaRules
{
    /** @return array<int, string> */
    public static function image(bool $required = false, int $maxKilobytes = 5120, int $minWidth = 200, int $minHeight = 200): array
    {
        return [
            $required ? 'required' : 'nullable',
            'file',
            'image',
            'mimes:jpg,jpeg,png,webp',
            "max:{$maxKilobytes}",
            "dimensions:min_width={$minWidth},min_height={$minHeight},max_width=6000,max_height=6000",
        ];
    }

    /** @return array<int, string> */
    public static function favicon(): array
    {
        return ['nullable', 'file', 'image', 'mimes:png,webp', 'max:1024', 'dimensions:min_width=32,min_height=32,max_width=1024,max_height=1024'];
    }

    /** @return array<int, string> */
    public static function heroVideo(): array
    {
        return ['nullable', 'file', 'mimetypes:video/mp4,video/webm', 'mimes:mp4,webm', 'max:30720'];
    }
}
