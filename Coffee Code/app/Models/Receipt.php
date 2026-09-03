<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Receipt extends Model { protected $fillable=['receipt_number','issued_by','issued_at']; protected $casts=['issued_at'=>'datetime']; public function order():BelongsTo{return $this->belongsTo(Order::class);} public function issuer():BelongsTo{return $this->belongsTo(User::class,'issued_by');} }
