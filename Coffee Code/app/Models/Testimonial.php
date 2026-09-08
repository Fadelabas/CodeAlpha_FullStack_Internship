<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    protected $fillable = ['status', 'phone', 'email', 'customer_name', 'quote', 'rating', 'image_path', 'sort_order', 'active'];

    protected $casts = ['active' => 'boolean', 'rating' => 'integer'];
}
