<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoryStage extends Model
{
    protected $fillable = ['title', 'eyebrow', 'body', 'image_path', 'sort_order', 'active'];

    protected $casts = ['active' => 'boolean'];
}
