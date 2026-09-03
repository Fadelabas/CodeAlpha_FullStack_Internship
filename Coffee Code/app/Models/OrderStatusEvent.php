<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class OrderStatusEvent extends Model { public $timestamps=false; protected $fillable=['from_status','to_status','changed_by_user_id','created_at']; protected $casts=['created_at'=>'datetime']; }
