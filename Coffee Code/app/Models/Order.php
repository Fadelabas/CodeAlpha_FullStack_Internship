<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $fillable = ['public_reference','submission_token','accepted_at','accepted_by','customer_name','phone','order_type','table_number','note','subtotal','status','ordered_at','coffee_table_id','delivery_area_id','source','table_name_snapshot','table_number_snapshot','delivery_area_snapshot','delivery_address','building','floor_apartment','landmark','maps_url','delivery_fee','discount_amount','discount_type','discount_reason','discounted_by','grand_total','payment_status','payment_method','paid_at','paid_by','cancellation_reason','cancelled_at','cancelled_by','completed_at','completed_by'];

    protected $casts = ['accepted_at'=>'datetime','subtotal'=>'decimal:2','delivery_fee'=>'decimal:2','discount_amount'=>'decimal:2','grand_total'=>'decimal:2','ordered_at'=>'datetime','paid_at'=>'datetime','cancelled_at'=>'datetime','completed_at'=>'datetime'];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
    public function coffeeTable(): BelongsTo { return $this->belongsTo(CoffeeTable::class); }
    public function deliveryArea(): BelongsTo { return $this->belongsTo(DeliveryArea::class); }
    public function statusEvents(): HasMany { return $this->hasMany(OrderStatusEvent::class); }
    public function receipt(): HasOne { return $this->hasOne(Receipt::class); }
    public function payer(): BelongsTo { return $this->belongsTo(User::class, 'paid_by'); }
    public function accepter(): BelongsTo { return $this->belongsTo(User::class, 'accepted_by'); }
    public function canceller(): BelongsTo { return $this->belongsTo(User::class, 'cancelled_by'); }
    public function normalizedType(): string { return $this->order_type === 'pickup' ? 'takeaway' : $this->order_type; }
}
