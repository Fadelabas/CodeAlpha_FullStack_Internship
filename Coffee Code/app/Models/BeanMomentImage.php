<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class BeanMomentImage extends Model
{
    protected $fillable = ['image_path', 'alt_text', 'sort_order', 'active'];

    protected $casts = ['active' => 'boolean'];

    public function getImageUrlAttribute(): string
    {
        return Storage::url($this->image_path);
    }
}
