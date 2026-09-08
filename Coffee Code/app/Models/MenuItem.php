<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class MenuItem extends Model
{
    use HasFactory;

    protected $fillable = ['menu_category_id', 'name', 'slug', 'description', 'price', 'old_price', 'image_path', 'badge', 'size_label', 'signature', 'home_bites', 'featured', 'available', 'active', 'sort_order'];

    protected $casts = ['price' => 'decimal:2', 'old_price' => 'decimal:2', 'signature' => 'boolean', 'home_bites' => 'boolean', 'featured' => 'boolean', 'available' => 'boolean', 'active' => 'boolean'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(MenuCategory::class, 'menu_category_id');
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image_path ? (str_starts_with($this->image_path, 'reference/') || str_starts_with($this->image_path, 'images/') ? asset($this->image_path) : Storage::url($this->image_path)) : null;
    }
}
