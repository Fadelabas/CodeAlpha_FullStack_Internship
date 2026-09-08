<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MediaService
{
    private const IMAGE_DIRECTORIES = ['menu', 'brand', 'hero', 'story', 'gallery', 'testimonials', 'bean-moment'];

    public function storeImage(UploadedFile $file, string $directory): string
    {
        $this->assertDirectory($directory, self::IMAGE_DIRECTORIES);
        $info = @getimagesize($file->getRealPath());
        if (! $info || ! isset($info[0], $info[1], $info[2]) || $info[0] > 6000 || $info[1] > 6000 || ($info[0] * $info[1]) > 24_000_000 || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw ValidationException::withMessages(['image' => 'The image is invalid or its pixel dimensions are too large.']);
        }

        $image = @match ($info[2]) {
            IMAGETYPE_JPEG => imagecreatefromjpeg($file->getRealPath()),
            IMAGETYPE_PNG => imagecreatefrompng($file->getRealPath()),
            IMAGETYPE_WEBP => imagecreatefromwebp($file->getRealPath()),
        };
        if ($image === false) {
            throw ValidationException::withMessages(['image' => 'The image could not be decoded safely.']);
        }

        $maxEdge = match ($directory) { 'menu' => 960, 'testimonials' => 480, default => 1400 };
        if (in_array($directory, ['bean-moment', 'gallery', 'menu', 'testimonials'], true) && max($info[0], $info[1]) > $maxEdge) {
            $scale = $maxEdge / max($info[0], $info[1]);
            $resized = imagescale($image, (int) round($info[0] * $scale), (int) round($info[1] * $scale));
            if ($resized !== false) {
                imagedestroy($image);
                $image = $resized;
            }
        }

        $path = trim($directory, '/').'/'.Str::uuid().'.webp';
        $bufferLevel = ob_get_level();
        try {
            ob_start();
            $encoded = imagewebp($image, null, 84);
            $content = ob_get_clean();
            if (! $encoded || ! is_string($content) || $content === '') {
                throw ValidationException::withMessages(['image' => 'The image could not be processed.']);
            }
            if (! Storage::disk('public')->put($path, $content)) {
                throw ValidationException::withMessages(['image' => 'The image could not be stored.']);
            }
        } finally {
            while (ob_get_level() > $bufferLevel) {
                ob_end_clean();
            }
            imagedestroy($image);
        }

        return $path;
    }

    public function storeVideo(UploadedFile $file): string
    {
        $extension = strtolower($file->extension());
        if (! in_array($extension, ['mp4', 'webm'], true)) {
            throw ValidationException::withMessages(['hero_video' => 'The hero video must be an MP4 or WebM file.']);
        }

        $path = $file->storeAs('hero', Str::uuid().'.'.$extension, 'public');
        if (! is_string($path)) {
            throw ValidationException::withMessages(['hero_video' => 'The hero video could not be stored.']);
        }

        return $path;
    }

    public function deleteOwned(?string $path, string $directory): void
    {
        $this->assertDirectory($directory, array_merge(self::IMAGE_DIRECTORIES, ['hero']));
        if ($path && preg_match('/^'.preg_quote(trim($directory, '/'), '/').'\/[A-Za-z0-9._-]+$/', $path) === 1) {
            Storage::disk('public')->delete($path);
        }
    }

    private function assertDirectory(string $directory, array $allowed): void
    {
        if (! in_array(trim($directory, '/'), $allowed, true)) {
            throw new \InvalidArgumentException('Unsupported managed media directory.');
        }
    }
}
