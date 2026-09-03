<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class DeliveryArea extends Model { protected $fillable=['name','fee','minimum_order','estimated_min_minutes','estimated_max_minutes','is_active','sort_order','internal_note']; protected $casts=['fee'=>'decimal:2','minimum_order'=>'decimal:2','is_active'=>'boolean']; }
