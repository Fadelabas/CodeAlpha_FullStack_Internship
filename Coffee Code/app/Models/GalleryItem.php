<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class GalleryItem extends Model
{
    protected $fillable = ['image_path', 'alt_text', 'caption', 'sort_order', 'active'];

    protected $casts = ['active' => 'boolean'];

    public function getImageUrlAttribute(): string
    {
        return str_starts_with($this->image_path, 'reference/') ? asset($this->image_path) : Storage::url($this->image_path);
    }
}
