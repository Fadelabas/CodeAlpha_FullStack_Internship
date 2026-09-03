<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
class CoffeeTable extends Model { protected $fillable=['name','table_number','is_active','sort_order','public_token']; protected $casts=['is_active'=>'boolean']; protected static function booted():void{static::creating(fn($m)=>$m->public_token??=Str::uuid()->toString());} public function orders():HasMany{return $this->hasMany(Order::class);} }
